<?php

namespace App\Http\Controllers;

use App\Models\AttendanceMark;
use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Services\SchoolScheduleService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TeacherQrScanController extends Controller
{
    public function __construct(
        protected SchoolScheduleService $schedule,
    ) {
    }

    public function show(Request $request)
    {
        $teacher = $request->user()->teacher;
        $isAdmin = $request->user()->role === 'admin';

        return view('teacher.qr-scan', [
            'teacher' => $teacher,
            'isAdmin' => $isAdmin,
            'canScan' => ($teacher || $isAdmin) && $this->schedule->isWithinSchoolHours(Carbon::now()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $teacher = $request->user()->teacher;
        $isAdmin = $request->user()->role === 'admin';
        if (! $teacher && ! $isAdmin) {
            return $this->error('No teacher record is linked to your account. / توهان جي اڪائونٽ سان ڪو استاد رڪارڊ ڳنڍيل ناهي.', 403);
        }

        $now = Carbon::now();
        if (! $this->schedule->isWithinSchoolHours($now)) {
            return $this->error('QR attendance is possible only during school hours. / QR حاضري رڳو اسڪول جي وقت ۾ ٿي سگهي ٿي.', 422);
        }

        $code = strtoupper(trim((string) $request->input('qr_code')));
        if ($code === '' || strlen($code) > 64) {
            return $this->error('QR code is not valid. / QR ڪوڊ صحيح ناهي.', 422);
        }

        $student = Student::where('qr_code', $code)->first();
        // Cards printed before a qr_code was assigned carry GBLSS-GARHO-<year>-<GR>.
        if (! $student && preg_match('/^GBLSS-GARHO-\d{4}-(\d+)$/', $code, $m)) {
            $student = Student::all()->first(fn ($s) => (int) $s->gr_number === (int) $m[1]);
        }
        if (! $student) {
            return $this->error('This QR code does not belong to any student. / هي QR ڪوڊ ڪنهن شاگرد جو ناهي.', 404);
        }
        if ($student->passed_out) {
            return $this->error($student->name.' has passed out; attendance cannot be marked. / پاس آئوٽ ٿي چڪو آهي، حاضري نٿي لڳائي سگهجي.', 422);
        }
        $norm = fn ($c) => mb_strtolower(preg_replace('/\s+/', '', (string) $c));
        // Head master / admin can scan any class at the gate; a teacher only her own classes.
        if (! $isAdmin && ! in_array($norm($student->class), array_map($norm, $teacher->assigned_classes_list), true)) {
            return $this->error($student->name.' is not a student of your class. / توهان جي ڪلاس جو شاگرد ناهي.', 403);
        }

        $record = $this->recordFor($now->toDateString(), $student->class);
        [$state, $message, $mark] = $this->markPresent($record, $student);

        // Time and lateness come from the moment of the mark (a QR mark is the arrival time).
        $at = $mark && $mark->updated_at ? Carbon::parse($mark->updated_at) : $now;
        $via = $mark?->marked_via ?? 'qr_code';
        $late = ($state !== 'on_leave' && $via === 'qr_code') ? $this->schedule->lateMinutes($at->copy()) : 0;
        if ($state === 'already_present') {
            $message = $student->name.' - attendance already marked / حاضري اڳ ۾ ئي لڳل آهي ('.($via === 'manual' ? 'manual' : 'QR').', '.$at->format('g:i A').').';
        }

        return response()->json([
            'status' => $state,
            'message' => $message,
            'time' => $at->format('g:i A'),
            'via' => $via,
            'late' => $late > 0,
            'late_minutes' => $late,
            'student' => [
                'name' => $student->name,
                'father_name' => $student->father_name,
                'gr_number' => $student->gr_number,
                'class' => $student->class,
                'section' => $student->section,
                'photo' => $this->photo($student),
            ],
        ]);
    }

    /** Small passport-style photo for the scan card; null when the student has none. */
    private function photo(Student $s): ?string
    {
        $src = trim((string) $s->photo_url);
        if ($src === '') {
            return null;
        }
        try {
            $small = \App\Support\PdfPhoto::small($src, 260, false, true);
        } catch (\Throwable $e) {
            $small = null;
        }
        if ($small) {
            return $small;
        }

        return str_starts_with($src, 'data:') ? null : (preg_match('#^(https?:)?/#', $src) ? $src : '/'.$src);
    }

    /** Find or create the class's attendance record for the day. */
    private function recordFor(string $date, string $class): AttendanceRecord
    {
        $find = fn () => AttendanceRecord::whereDate('date', $date)
            ->where('class_name', $class)
            ->first();

        $record = $find();
        if ($record) {
            return $record;
        }

        try {
            return AttendanceRecord::create([
                'id' => str_replace('-', '', (string) Str::uuid()),
                'date' => $date,
                'class_name' => $class,
            ]);
        } catch (QueryException $e) {
            // Another scan created the same record at the same moment.
            return $find() ?? throw $e;
        }
    }

    /** @return array{0: string, 1: string, 2: ?AttendanceMark} [state, message, mark] */
    private function markPresent(AttendanceRecord $record, Student $student): array
    {
        $keys = ['attendance_record_id' => $record->id, 'student_id' => $student->id];
        $mark = AttendanceMark::where($keys)->first();

        if (! $mark) {
            try {
                $new = AttendanceMark::create($keys + ['status' => 'P', 'marked_via' => 'qr_code']);

                return ['marked', $student->name.' - attendance marked. / حاضري لڳي وئي.', $new];
            } catch (QueryException $e) {
                // A concurrent scan inserted the same mark; re-read it below.
                $mark = AttendanceMark::where($keys)->first();
                if (! $mark) {
                    throw $e;
                }
            }
        }

        if ($mark->status === 'P') {
            return ['already_present', $student->name.' is already present. / اڳ ۾ ئي حاضر آهي.', $mark];
        }
        if ($mark->status === 'L') {
            return ['on_leave', $student->name.' is on leave; attendance not changed. / موڪل تي آهي، حاضري نه بدلي وئي.', $mark];
        }

        $mark->update(['status' => 'P', 'marked_via' => 'qr_code']);

        return ['marked', $student->name.' - attendance marked. / حاضري لڳي وئي.', $mark->fresh()];
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], $status);
    }
}
