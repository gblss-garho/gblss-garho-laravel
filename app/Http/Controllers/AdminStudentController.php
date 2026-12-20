<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminStudentController extends Controller
{
    private function rules(?Student $student = null): array
    {
        return [
            'gr_number' => ['required', 'string', 'max:50', Rule::unique('students', 'gr_number')->ignore($student?->id, 'id')],
            'name' => ['required', 'string', 'max:150'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'dob' => ['nullable', 'date'],
            'class' => ['required', 'string', 'max:50'],
            'section' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', 'in:M,F'],
            'address' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'admission_date' => ['nullable', 'date'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'photo_link' => ['nullable', 'url', 'max:240'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    /** Turns the photo_file / photo_link / remove_photo inputs into a photo_url value (or leaves it untouched). */
    private function applyPhoto(Request $request, array $data, string $id, ?string $current = null): array
    {
        $file = $data['photo_file'] ?? null;
        $link = trim((string) ($data['photo_link'] ?? ''));
        $remove = ! empty($data['remove_photo']);
        unset($data['photo_file'], $data['photo_link'], $data['remove_photo']);

        if ($file) {
            $data['photo_url'] = \App\Support\PdfPhoto::saveUpload($file, $id);
        } elseif ($link !== '') {
            $data['photo_url'] = $link;
        } elseif ($remove) {
            $data['photo_url'] = null;
        }

        return $data;
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $class = (string) $request->query('class', '');
        $classes = Student::where('passed_out', 0)->distinct()->orderBy('class')->pluck('class');
        $students = Student::where('passed_out', 0)
            ->when($q !== '', fn ($x) => $x->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('gr_number', 'like', "%{$q}%")->orWhere('father_name', 'like', "%{$q}%");
            }))
            ->when($class !== '', fn ($x) => $x->where('class', $class))
            ->orderBy('class')->orderByRaw('CAST(gr_number AS UNSIGNED)')->orderBy('gr_number')
            ->simplePaginate(30)->withQueryString();

        $byClass = Student::where('passed_out', 0)->selectRaw('class, count(*) as n')->groupBy('class')->orderBy('class')->pluck('n', 'class');
        $passedOut = Student::where('passed_out', 1)->count();

        return view('admin.students.index', compact('students', 'q', 'class', 'classes', 'byClass', 'passedOut'));
    }

    /** Next free GR number: one above the highest in the students table or the GR register. */
    public function peekNextGr(): int
    {
        return $this->nextGr();
    }

    private function nextGr(): int
    {
        $max = (int) DB::table('students')->max(DB::raw('CAST(gr_number AS UNSIGNED)'));
        if (Schema::hasTable('gr_register')) {
            $max = max($max, (int) DB::table('gr_register')->max('reg_no'));
        }

        return $max + 1;
    }

    /** Several provisional students at once (one per line: name | father's name), taking the next free seat numbers in order. */
    public function bulkProvisionalForm(Request $request)
    {
        $class = trim((string) $request->query('class', 'VI'));

        return view('admin.students.provisional-bulk', ['class' => $class, 'nextSeat' => $this->nextSeatFor($class), 'unseated' => $this->unseatedCount($class)]);
    }

    private function nextSeatFor(string $class): ?int
    {
        $base = \App\Services\SeatNumbers::BASE[$class] ?? null;

        return $base === null ? null : max($base, (int) Student::where('class', $class)->max('seat_no')) + 1;
    }

    private function unseatedCount(string $class): int
    {
        return Student::where('class', $class)->where('passed_out', false)->where(fn ($q) => $q->whereNull('seat_no')->orWhere('seat_no', ''))->count();
    }

    public function bulkProvisionalStore(Request $request)
    {
        $data = $request->validate(['class' => ['required', 'string', 'max:50'], 'lines' => ['required', 'string', 'max:5000']]);
        $class = trim($data['class']);
        $base = \App\Services\SeatNumbers::BASE[$class] ?? null;
        if ($base === null) {
            return back()->withInput()->withErrors(['class' => 'Select Class VI, VII or VIII. / ڪلاس VI، VII يا VIII چونڊيو.']);
        }
        if ($this->unseatedCount($class) > 0) {
            return back()->withInput()->withErrors(['lines' => 'First give seat numbers to current students of this class (Admit Cards > "Seat No"), otherwise seat numbers will clash. / پهرين هن ڪلاس جي موجوده شاگردن کي سيٽ نمبر ڏيو (Admit Cards > "Seat No")، ٻي صورت ۾ سيٽ نمبر ٽڪرائجي ويندا.']);
        }
        $rows = collect(preg_split('/\r\n|\r|\n/', $data['lines']))->map(fn ($l) => trim($l))->filter()->values();
        $seat = $this->nextSeatFor($class);
        if ($seat + $rows->count() - 1 > $base + \App\Services\SeatNumbers::MAX_PER_CLASS) {
            return back()->withInput()->withErrors(['lines' => 'Not enough seat numbers left in this class. / هن ڪلاس ۾ ايترا سيٽ نمبر باقي ناهن.']);
        }
        DB::transaction(function () use ($rows, $class, &$seat) {
            foreach ($rows as $line) {
                [$name, $father] = array_pad(array_map('trim', explode('|', $line, 2)), 2, null);
                Student::create([
                    'id' => str_replace('-', '', (string) Str::uuid()), 'gr_number' => 'P-'.$seat, 'name' => $name,
                    'father_name' => $father ?: null, 'class' => $class, 'seat_no' => $seat, 'passed_out' => 0,
                ]);
                $seat++;
            }
        });

        return redirect(route('admin.students.index', ['q' => 'P-'], false))->with('ok', $rows->count().' عارضي students add ho gaye (seat '.($seat - $rows->count()).' se '.($seat - 1).').');
    }

    public function create(Request $request)
    {
        $gr = (int) $request->query('gr', 0);

        return view('admin.students.form', ['student' => null, 'nextGr' => $gr > 0 ? $gr : $this->nextGr()]);
    }

    /** Next temporary number for a student whose documents are incomplete (P-1, P-2 ...). */
    private function nextProvisional(): string
    {
        $max = 0;
        foreach (DB::table('students')->where('gr_number', 'like', 'P-%')->pluck('gr_number') as $g) {
            $max = max($max, (int) substr((string) $g, 2));
        }

        return 'P-'.($max + 1);
    }

    /** Documents are now complete: give the student a real GR number and enter him in the General Register. Results stay attached. */
    public function enroll(Request $request, Student $student)
    {
        abort_unless($student->isProvisional(), 404);
        $gr = (int) $request->input('gr_number', 0) ?: $this->nextGr();
        $hasReg = Schema::hasTable('gr_register');
        if (DB::table('students')->where('gr_number', (string) $gr)->exists() || ($hasReg && DB::table('gr_register')->where('reg_no', $gr)->exists())) {
            return back()->withErrors(['gr_number' => "GR {$gr} already exists. Enter another GR number. / GR {$gr} اڳ ۾ ئي موجود آهي. ٻيو GR نمبر لکو."]);
        }
        DB::transaction(function () use ($student, $gr, $hasReg) {
            $student->update(['gr_number' => (string) $gr]);
            if ($hasReg) {
                DB::table('gr_register')->insert([
                    'reg_no' => $gr, 'name' => $student->name, 'father_name' => $student->father_name,
                    'dob' => $student->dob, 'address' => $student->address,
                    'admission_date' => $student->admission_date ?? now()->toDateString(), 'admission_class' => $student->class,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        return redirect(route('admin.gr-register', ['q' => $gr], false))->with('ok', "Student got GR {$gr} and was entered in the General Register. Result stays as before. / شاگرد کي GR {$gr} مليو ۽ جنرل رجسٽر ۾ درج ٿيو. نتيجو اڳ جهڙو ئي رهندو.");
    }

    public function store(Request $request)
    {
        $seat = null;
        if ($request->boolean('provisional')) {
            // The temporary number is "P-" + the exam seat number (P-601 ...), so the seat number doubles as the student's ID until a GR is given.
            $class = trim((string) $request->input('class'));
            $base = \App\Services\SeatNumbers::BASE[$class] ?? null;
            if ($base !== null) {
                $next = max($base, (int) Student::where('class', $class)->max('seat_no')) + 1;
                if ($next <= $base + \App\Services\SeatNumbers::MAX_PER_CLASS && ! Student::where('gr_number', 'P-'.$next)->exists()) {
                    $seat = $next;
                }
            }
            $request->merge(['gr_number' => $seat ? 'P-'.$seat : $this->nextProvisional()]);
        }
        $data = $request->validate($this->rules());
        $reg = ctype_digit(trim($data['gr_number'])) ? (int) $data['gr_number'] : null;   // provisional (P-n) students stay out of the register
        $hasReg = Schema::hasTable('gr_register');
        if ($reg && $hasReg && DB::table('gr_register')->where('reg_no', $reg)->exists()) {
            return back()->withInput()->withErrors(['gr_number' => "GR {$reg} already exists in the General Register (old/left student). Enter a new GR number. / GR {$reg} جنرل رجسٽر ۾ اڳ ۾ ئي موجود آهي (پراڻو/ڇڏي ويل شاگرد). نئون GR نمبر لکو."]);
        }
        $data['id'] = str_replace('-', '', (string) Str::uuid());   // students.id is varchar(32)
        $data = $this->applyPhoto($request, $data, $data['id']);
        $data['passed_out'] = 0;
        if ($seat) {
            $data['seat_no'] = $seat;
        }
        DB::transaction(function () use ($data, $reg, $hasReg) {
            Student::create($data);
            if ($reg && $hasReg) {
                DB::table('gr_register')->insert([
                    'reg_no' => $reg, 'name' => $data['name'], 'father_name' => $data['father_name'] ?? null,
                    'dob' => $data['dob'] ?? null, 'address' => $data['address'] ?? null,
                    'admission_date' => $data['admission_date'] ?? now()->toDateString(), 'admission_class' => $data['class'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('admin.gr-register', ['q' => $data['gr_number']])->with('ok', $reg ? 'New student added and entered in GR register / نئون شاگرد شامل ٿيو ۽ GR رجسٽر ۾ درج ٿيو (GR '.$data['gr_number'].').' : 'Student added (no GR yet, number '.$data['gr_number'].'). He will appear in marks entry and results; when documents are complete press "Give GR" in Edit. / شاگرد شامل ٿيو (اڃا GR ناهي، نمبر '.$data['gr_number'].'). مارڪس انٽري ۽ نتيجي ۾ ايندو؛ دستاويز پورا ٿين ته Edit ۾ "Give GR" دٻايو.');
    }

    public function edit(Student $student)
    {
        return view('admin.students.form', compact('student'));
    }

    public function update(Request $request, Student $student)
    {
        $data = $request->validate($this->rules($student) + ($student->isProvisional() ? [] : \App\Services\StudentStatusService::rules()));
        $data = $this->applyPhoto($request, $data, $student->id, $student->photo_url);
        $status = \Illuminate\Support\Arr::only($data, array_keys(\App\Services\StudentStatusService::rules()));
        $student->update(\Illuminate\Support\Arr::except($data, array_keys($status)));
        if (! $student->isProvisional()) {
            app(\App\Services\StudentStatusService::class)->apply((int) $student->gr_number, $student->fresh(), $status);
        }

        return redirect()->route('admin.students.index')->with('ok', 'Student updated. / شاگرد اپڊيٽ ٿيو.');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()->route('admin.students.index')->with('ok', 'Student deleted. / شاگرد ڊليٽ ٿيو.');
    }
}
