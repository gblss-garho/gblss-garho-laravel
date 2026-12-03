<?php

namespace App\Services;

use App\Models\AttendanceMark;
use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Student / Teacher of the Month: the most regular and punctual person of a finished month.
 * Score = attendance % (present / (present + absent)) minus 1.5 for every late day.
 * Leave days are not counted against anybody. Needs at least MIN_DAYS counted days.
 */
class MonthlyAwards
{
    public const MIN_DAYS = 8;

    public const LATE_PENALTY = 1.5;

    public function __construct(
        protected SchoolScheduleService $schedule,
        protected ClassAttendanceReport $classReport,
        protected AttendanceOverview $overview,
    ) {
    }

    public static function previousMonth(?Carbon $now = null): string
    {
        return ($now ?? Carbon::now())->copy()->startOfMonth()->subMonth()->format('Y-m');
    }

    private function score(int $present, int $absent, int $late): array
    {
        $counted = $present + $absent;
        $pct = $counted > 0 ? $present * 100 / $counted : 0;

        return [round($pct - self::LATE_PENALTY * $late, 2), (int) round($pct), $counted];
    }

    private function sorted(array $rows): array
    {
        usort($rows, fn ($a, $b) => [$b['score'], $a['late'], $b['present'], $a['name']] <=> [$a['score'], $b['late'], $a['present'], $b['name']]);

        return $rows;
    }

    /** Ranked students of the month (best first). */
    public function studentCandidates(string $month): array
    {
        $from = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        $to = $from->copy()->endOfMonth();

        // late days: a QR scan after the on-time window counts as late (hand-marked days carry no arrival time)
        $dateOf = AttendanceRecord::whereBetween('date', [$from->toDateString(), $to->toDateString()])->pluck('date', 'id');
        $late = [];
        if ($dateOf->isNotEmpty()) {
            foreach (AttendanceMark::whereIn('attendance_record_id', $dateOf->keys())->where('marked_via', 'qr_code')->where('status', 'P')->get(['student_id', 'updated_at']) as $m) {
                if ($m->updated_at && $this->schedule->lateMinutes(Carbon::parse($m->updated_at)) > 0) {
                    $late[$m->student_id] = ($late[$m->student_id] ?? 0) + 1;
                }
            }
        }

        $rows = [];
        $classes = Student::where('passed_out', false)->distinct()->pluck('class')->filter();
        foreach ($classes as $class) {
            foreach ($this->classReport->build($class, $from, $to, 'month')['students'] as $r) {
                [$score, $pct, $counted] = $this->score($r['p'], $r['a'], $late[$r['student']->id] ?? 0);
                if ($counted < self::MIN_DAYS) {
                    continue;
                }
                $rows[] = [
                    'id' => $r['student']->id, 'name' => $r['student']->name, 'label' => $class, 'score' => $score, 'pct' => $pct,
                    'present' => $r['p'], 'absent' => $r['a'], 'leave' => $r['l'], 'late' => $late[$r['student']->id] ?? 0,
                ];
            }
        }

        return $this->sorted($rows);
    }

    public function teacherCandidates(string $month): array
    {
        $from = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        $to = $from->copy()->endOfMonth();
        $rows = [];
        foreach ($this->overview->staff($from, $to, Carbon::now(), 'month')['rows'] as $r) {
            [$score, $pct, $counted] = $this->score($r['present'], $r['absent'], $r['late']);
            if ($counted < self::MIN_DAYS) {
                continue;
            }
            $rows[] = [
                'id' => $r['teacher']->id, 'name' => $r['teacher']->name, 'label' => $r['teacher']->designation, 'score' => $score, 'pct' => $pct,
                'present' => $r['present'], 'absent' => $r['absent'], 'leave' => $r['leave'], 'late' => $r['late'],
            ];
        }

        return $this->sorted($rows);
    }

    /** Save the computed winners for a month (never replaces a winner the admin picked). */
    public function compute(string $month, bool $force = false): void
    {
        foreach (['student' => $this->studentCandidates($month), 'teacher' => $this->teacherCandidates($month)] as $kind => $cands) {
            $old = DB::table('monthly_awards')->where('kind', $kind)->where('month', $month)->first();
            if ($old && ($old->manual || ! $force)) {
                continue;
            }
            if (! $cands) {
                if ($old) {
                    DB::table('monthly_awards')->where('id', $old->id)->delete();
                }

                continue;
            }
            $this->save($kind, $month, $cands[0], false, $old->hidden ?? false);
        }
    }

    public function save(string $kind, string $month, array $c, bool $manual, bool $hidden = false): void
    {
        $data = [
            'subject_id' => $c['id'], 'name' => $c['name'], 'label' => $c['label'], 'manual' => $manual, 'hidden' => $hidden,
            'stats' => json_encode(array_intersect_key($c, array_flip(['score', 'pct', 'present', 'absent', 'leave', 'late']))), 'updated_at' => now(),
        ];
        DB::table('monthly_awards')->updateOrInsert(['kind' => $kind, 'month' => $month], $data + ['created_at' => now()]);
    }

    /** Winners to show on the home page (last finished month). Never throws: the home page must always open. */
    public function forHome(?Carbon $now = null): array
    {
        try {
            $month = self::previousMonth($now);
            Cache::remember('awards:checked:'.$month, 6 * 3600, function () use ($month) {
                $this->compute($month);

                return true;
            });
            $rows = DB::table('monthly_awards')->where('month', $month)->where('hidden', false)->get()->keyBy('kind');
            $out = [];
            foreach (['student', 'teacher'] as $kind) {
                $a = $rows->get($kind);
                if (! $a) {
                    continue;
                }
                $p = $kind === 'student' ? Student::find($a->subject_id) : Teacher::find($a->subject_id);
                $out[$kind] = [
                    'name' => $a->name, 'label' => $a->label, 'photo' => $p?->photo_url ? \App\Support\PdfPhoto::small($p->photo_url, 300, false, true) ?: (str_starts_with((string) $p->photo_url, 'data:') ? null : $p->photo_url) : null,
                    'month' => Carbon::createFromFormat('Y-m-d', $a->month.'-01')->format('F Y'), 'stats' => json_decode((string) $a->stats, true) ?: [],
                ];
            }

            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
