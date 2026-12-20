<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Support\CardData;
use Illuminate\Http\Request;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/** Public ID Cards page: student (GR + DOB) and staff (CNIC / PID) lookup with an on-page preview. */
class PublicCardsController extends PublicLookupController
{
    public function show()
    {
        return view('pages.id-cards', ['error' => null, 'terror' => null, 'card' => null, 'tab' => 'student']);
    }

    /** Teacher ID tab: only for signed-in staff (the route sends guests to the login page). */
    public function staff()
    {
        return view('pages.id-cards', ['error' => null, 'terror' => null, 'card' => null, 'tab' => 'teacher']);
    }

    /** Student: search, then show the card on the page. */
    public function download(Request $request)
    {
        $error = null;
        $student = $this->lookupStudent($request, $error);
        if ($student && $student->passed_out) {
            $student = null;
            $error = 'This student is no longer enrolled (passed out / LC issued), so an ID card cannot be issued. / هي شاگرد هاڻي اسڪول ۾ داخل ناهي (پاس آئوٽ / LC جاري)، تنهنڪري ID ڪارڊ جاري نٿو ٿي سگهي.';
        }
        if (! $student) {
            return view('pages.id-cards', ['error' => $error, 'terror' => null, 'card' => null, 'tab' => 'student']);
        }

        return view('pages.id-cards', [
            'error' => null, 'terror' => null, 'tab' => 'student',
            'card' => ['type' => 'student', 'person' => $student, 'idText' => CardData::studentId($student), 'qr' => CardData::qr($student),
                'pdfUrl' => URL::temporarySignedRoute('public.id-cards.pdf', now()->addMinutes(30), ['student' => $student->id], false)],
        ]);
    }

    /** Signed GET link (works with Android Chrome downloads); the student was already verified by GR + DOB. */
    public function pdf(Student $student)
    {
        return app(AdminIdCardController::class)->pdf($student, true);
    }

    /** Staff: find by PID or CNIC (dashes/spaces ignored). */
    private function lookupTeacher(Request $request, ?string &$error): ?Teacher
    {
        $key = preg_replace('/[\s-]+/', '', trim((string) $request->validate(['cnic_pid' => ['required', 'string', 'max:30']])['cnic_pid']));

        $tries = DB::table('lookup_attempts')->where('scope', 'teacher')->where('identifier', $key)
            ->where('created_at', '>', now()->subMinutes(15)->toDateTimeString())->count();
        if ($tries >= 8) {
            $error = 'Too many attempts. Try again after 15 minutes. / ڪوششون تمام گهڻيون ٿي ويون. 15 منٽن کان پوءِ ٻيهر ڪوشش ڪريو.';

            return null;
        }
        DB::table('lookup_attempts')->insert(['scope' => 'teacher', 'identifier' => $key, 'created_at' => now()->toDateTimeString()]);

        $teacher = Teacher::all()->first(fn ($t) => $key !== '' && (
            preg_replace('/[\s-]+/', '', (string) $t->pid) === $key || preg_replace('/[\s-]+/', '', (string) $t->getRawOriginal('cnic')) === $key
        ));
        if (! $teacher) {
            $error = 'No staff record found for this CNIC / PID. / هن CNIC / PID جو ڪو اسٽاف رڪارڊ ڪونه مليو.';
        }

        return $teacher;
    }

    public function teacher(Request $request)
    {
        $error = null;
        $teacher = $this->lookupTeacher($request, $error);
        if (! $teacher) {
            return view('pages.id-cards', ['error' => null, 'terror' => $error, 'card' => null, 'tab' => 'teacher']);
        }
        $card = $teacher->replicate();          // preview copy: never print the CNIC on a public page
        $card->id = $teacher->id; $card->cnic = null; $card->photo_url = $teacher->photo_url;

        return view('pages.id-cards', [
            'error' => null, 'terror' => null, 'tab' => 'teacher',
            'card' => ['type' => 'teacher', 'person' => $card, 'idText' => CardData::staffId($teacher, true), 'qr' => CardData::staffQr($teacher),
                'pdfUrl' => URL::temporarySignedRoute('public.id-cards.teacher.pdf', now()->addMinutes(30), ['teacher' => $teacher->id], false)],
        ]);
    }

    public function teacherPdf(Teacher $teacher)
    {
        return app(AdminStaffIdCardController::class)->pdf($teacher, true);
    }
}
