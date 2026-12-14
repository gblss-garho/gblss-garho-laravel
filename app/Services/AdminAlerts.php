<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Things that need the admin's attention today. Never throws: the dashboard must always open. */
class AdminAlerts
{
    public function __construct(protected SchoolScheduleService $schedule)
    {
    }

    /** @return array<int, array{level:string, text:string, sub:string, url:string, btn:string}> */
    public function build(Carbon $now): array
    {
        $out = [];

        try {
            if ($this->schedule->isSchoolDay($now)) {
                $all = Student::where('passed_out', false)->distinct()->pluck('class')->filter()->values();
                $done = AttendanceRecord::whereDate('date', $now->toDateString())->pluck('class_name')->unique();
                $missing = $all->diff($done)->values();
                if ($missing->isNotEmpty()) {
                    $out[] = ['level' => 'warn', 'text' => 'Attendance pending: '.$missing->count().' class(es)',
                        'sub' => 'ڪلاسن جي اڄ جي حاضري نه لڳي: '.$missing->take(6)->implode('، ').($missing->count() > 6 ? '…' : ''),
                        'url' => route('admin.attendance-overview', [], false), 'btn' => 'Open'];
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Alerts attendance: '.$e->getMessage());
        }

        $out = array_merge($out,
            $this->count('leave_requests', fn ($q) => $q->where('status', 'pending'), 'Teacher leave requests pending', 'استادن جون موڪل جون درخواستون جواب ٿيڻ باقي', route('admin.leave.index', [], false), 'info'),
            $this->count('student_leave_applications', fn ($q) => $q->where('status', 'pending'), 'Student leave applications pending', 'شاگردن جون موڪل جون درخواستون جواب ٿيڻ باقي', route('admin.student-leave.index', [], false), 'info'),
            $this->count('complaints', fn ($q) => $q->where('status', 'new'), 'New complaints', 'نيون شڪايتون / صلاحون جيڪي اڃا نه ڏٺيون ويون', route('admin.complaints.index', [], false), 'bad'),
        );

        return $out;
    }

    private function count(string $table, \Closure $where, string $text, string $sub, string $url, string $level): array
    {
        try {
            $n = $where(DB::table($table))->count();
        } catch (\Throwable $e) {
            \Log::warning("Alerts {$table}: ".$e->getMessage());

            return [];
        }

        return $n > 0 ? [['level' => $level, 'text' => "{$text}: {$n}", 'sub' => $sub, 'url' => $url, 'btn' => 'Open']] : [];
    }
}
