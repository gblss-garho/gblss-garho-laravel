<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Yearly leave quotas (as in the Sindh Education app) and how much of each every teacher has used. */
class LeaveBalance
{
    public const DEFAULT = 'Casual Leave';

    /**
     * English name => [Sindhi name, default yearly total].
     * Only Casual Leave has a fixed yearly quota; every other type is optional and need-based (0 = no fixed quota),
     * unless the admin sets a quota for it.
     */
    public const TYPES = [
        'Casual Leave' => ['اتفاقي موڪل', 25],
        'Court Hearing' => ['عدالتي پيشي', 0],
        'Disability Leave' => ['معذوريءَ جي موڪل', 0],
        'Earned Leave' => ['استحقاقي موڪل', 0],
        'Emergency Leave' => ['هنگامي موڪل', 0],
        'Extra-ordinary Leave' => ['غير معمولي موڪل', 0],
        'Hajj Umrah Leave' => ['حج ۽ عمري جي موڪل', 0],
        'Iddat Leave' => ['عدت جي موڪل', 0],
        'Leave ex-Pakistan' => ['پاڪستان کان ٻاهر وڃڻ جي موڪل', 0],
        'Leave not due' => ['اڻ واجب الادا موڪل', 0],
        'Leave on abolition of post' => ['پوسٽ ختم ٿيڻ تي موڪل', 0],
        'Leave on full pay' => ['پوري پگهار تي موڪل', 0],
        'Leave on half pay' => ['اڌ پگهار تي موڪل', 0],
        'Maternity Leave' => ['زچگي جي موڪل', 0],
        'Medical Leave' => ['طبي موڪل', 0],
        'Official duty and training orders' => ['سرڪاري ڊيوٽي ۽ تربيتي حڪم', 0],
        'Paternity Leave' => ['پيءُ بڻجڻ تي موڪل', 0],
        'Quarantine Leave' => ['قرنطين جي موڪل', 0],
        'Recreation Leave' => ['تفريحي موڪل', 0],
        'Sick Leave' => ['بيماريءَ جي موڪل', 0],
        'Special leave to female civil servants' => ['عورت سرڪاري ملازمن لاءِ خاص موڪل', 0],
        'Study Leave' => ['تعليمي موڪل', 0],
    ];

    /** The type with a fixed quota shown as its own column; everything else is listed as optional leave taken. */
    public const CORE = ['Casual Leave'];

    /** Adds the leave_type column and the quotas table on first use, so no migration has to be run on the server. */
    public static function ensure(): void
    {
        try {
            if (Schema::hasTable('leave_requests') && ! Schema::hasColumn('leave_requests', 'leave_type')) {
                Schema::table('leave_requests', fn ($t) => $t->string('leave_type', 60)->nullable());
            }
            if (! Schema::hasTable('leave_quotas')) {
                Schema::create('leave_quotas', function ($t) {
                    $t->id();
                    $t->string('leave_type', 60)->unique();
                    $t->unsignedInteger('total')->default(0);
                    $t->timestamps();
                });
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** @return array<string,int> leave type => yearly total */
    public static function quotas(): array
    {
        $q = [];
        foreach (self::TYPES as $name => [, $total]) {
            $q[$name] = $total;
        }
        try {
            if (Schema::hasTable('leave_quotas')) {
                foreach (DB::table('leave_quotas')->get() as $r) {
                    if (isset($q[$r->leave_type])) {
                        $q[$r->leave_type] = (int) $r->total;
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $q;
    }

    /** Approved leave days in a calendar year: [teacher_id][leave type] => days. */
    public static function used(int $year, ?string $teacherId = null): array
    {
        $rows = DB::table('leave_requests')->where('status', 'approved')
            ->whereBetween('date', [$year.'-01-01', $year.'-12-31'])
            ->when($teacherId, fn ($q) => $q->where('teacher_id', $teacherId))->get();
        $out = [];
        foreach ($rows as $r) {
            $type = ($r->leave_type ?? null) ?: self::DEFAULT;
            $out[$r->teacher_id][$type] = ($out[$r->teacher_id][$type] ?? 0) + 1;
        }

        return $out;
    }

    /** One teacher's table: types that have a quota, plus optional types that have actually been used. Left is null when there is no fixed quota. */
    public static function rowsFor(array $usedByType, array $quotas): array
    {
        $rows = [];
        foreach (self::TYPES as $name => [$sd]) {
            $total = $quotas[$name] ?? 0;
            $used = $usedByType[$name] ?? 0;
            if ($total > 0 || $used > 0) {
                $rows[] = ['name' => $name, 'sd' => $sd, 'total' => $total, 'used' => $used, 'left' => $total > 0 ? $total - $used : null];
            }
        }

        return $rows;
    }
}
