<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Inward / Outward (dak) register of the school office. The admin makes the entries; teachers can only look. */
class OfficeRegisterController extends Controller
{
    public const MODES = ['By hand' => 'هٿ مرفت', 'Post' => 'ڊاڪ', 'Courier' => 'ڪوريئر', 'Email' => 'اي ميل', 'WhatsApp' => 'واٽس ايپ', 'Other' => 'ٻيو'];

    /** The table is created on first use, so no migration has to be run on the server. */
    private function ensureTable(): void
    {
        if (! Schema::hasTable('office_register')) {
            Schema::create('office_register', function ($t) {
                $t->id();
                $t->string('direction', 3);            // in = inward, out = outward
                $t->string('diary_no', 24)->nullable()->index();
                $t->date('entry_date')->index();
                $t->string('letter_no', 60)->nullable();
                $t->date('letter_date')->nullable();
                $t->string('party', 160);              // received from (in) / sent to (out)
                $t->string('subject', 240);
                $t->string('mode', 20)->nullable();
                $t->string('status', 10)->default('Pending');
                $t->string('remarks', 300)->nullable();
                $t->timestamps();
            });
        }
    }

    private function isAdmin(Request $r): bool
    {
        return $r->user()->role === 'admin';
    }

    private function filters(Request $r): array
    {
        $dir = (string) $r->query('dir', '');
        $date = fn ($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->query($k)) ? (string) $r->query($k) : '';

        return [
            'dir' => in_array($dir, ['in', 'out'], true) ? $dir : '',
            'q' => trim((string) $r->query('q', '')),
            'status' => in_array($r->query('status'), ['Pending', 'Done'], true) ? (string) $r->query('status') : '',
            'from' => $date('from'), 'to' => $date('to'),
        ];
    }

    private function query(array $f)
    {
        $q = DB::table('office_register');
        if ($f['dir'] !== '') {
            $q->where('direction', $f['dir']);
        }
        if ($f['status'] !== '') {
            $q->where('status', $f['status']);
        }
        if ($f['from'] !== '') {
            $q->where('entry_date', '>=', $f['from']);
        }
        if ($f['to'] !== '') {
            $q->where('entry_date', '<=', $f['to']);
        }
        if ($f['q'] !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $f['q']).'%';
            $q->where(fn ($w) => $w->where('subject', 'like', $like)->orWhere('party', 'like', $like)->orWhere('letter_no', 'like', $like)->orWhere('diary_no', 'like', $like)->orWhere('remarks', 'like', $like));
        }

        return $q->orderByDesc('entry_date')->orderByDesc('id');
    }

    private function rules(): array
    {
        return [
            'direction' => 'required|in:in,out',
            'entry_date' => 'required|date|before_or_equal:today',
            'letter_no' => 'nullable|string|max:60',
            'letter_date' => 'nullable|date',
            'party' => 'required|string|max:160',
            'subject' => 'required|string|max:240',
            'mode' => 'nullable|in:'.implode(',', array_keys(self::MODES)),
            'status' => 'required|in:Pending,Done',
            'remarks' => 'nullable|string|max:300',
        ];
    }

    /** IN-2026-001 / OUT-2026-001: numbering restarts every year, separately for inward and outward. */
    private function nextDiary(string $dir, string $date): string
    {
        $year = substr($date, 0, 4);
        $prefix = strtoupper($dir).'-'.$year.'-';
        $last = DB::table('office_register')->where('diary_no', 'like', $prefix.'%')->orderByDesc('diary_no')->value('diary_no');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 3, '0', STR_PAD_LEFT);
    }

    public function index(Request $request)
    {
        $this->ensureTable();
        $f = $this->filters($request);
        $base = DB::table('office_register');

        return view('register.index', [
            'items' => $this->query($f)->limit(500)->get(), 'f' => $f, 'isAdmin' => $this->isAdmin($request), 'a' => null,
            'counts' => [
                'in' => (clone $base)->where('direction', 'in')->count(), 'out' => (clone $base)->where('direction', 'out')->count(),
                'pending' => (clone $base)->where('status', 'Pending')->count(),
            ],
        ]);
    }

    public function print(Request $request)
    {
        $this->ensureTable();
        $f = $this->filters($request);

        return view('register.print', ['items' => $this->query($f)->get()->reverse()->values(), 'f' => $f, 'school' => DB::table('school_info')->first()]);
    }

    public function store(Request $request)
    {
        $this->ensureTable();
        $d = $request->validate($this->rules());
        $diary = $this->nextDiary($d['direction'], $d['entry_date']);
        DB::table('office_register')->insert($d + ['diary_no' => $diary, 'created_at' => now(), 'updated_at' => now()]);

        return redirect(route('admin.register.index', ['dir' => $d['direction']], false))->with('success', 'Entered in register / رجسٽر ۾ درج ٿيو: '.$diary);
    }

    public function edit(int $id)
    {
        $this->ensureTable();

        return view('register.edit', ['a' => DB::table('office_register')->where('id', $id)->firstOrFail()]);
    }

    public function update(Request $request, int $id)
    {
        $this->ensureTable();
        $d = $request->validate($this->rules());
        $row = DB::table('office_register')->where('id', $id)->firstOrFail();
        unset($d['direction']);   // the diary number belongs to the direction it was made in
        DB::table('office_register')->where('id', $row->id)->update($d + ['updated_at' => now()]);

        return redirect(route('admin.register.index', ['dir' => $row->direction], false))->with('success', 'Updated. / اپڊيٽ ٿي ويو.');
    }

    public function done(int $id)
    {
        $this->ensureTable();
        $row = DB::table('office_register')->where('id', $id)->firstOrFail();
        DB::table('office_register')->where('id', $id)->update(['status' => $row->status === 'Done' ? 'Pending' : 'Done', 'updated_at' => now()]);

        return back();
    }

    public function destroy(int $id)
    {
        $this->ensureTable();
        DB::table('office_register')->where('id', $id)->delete();

        return back()->with('success', 'Removed. / هٽايو ويو.');
    }
}
