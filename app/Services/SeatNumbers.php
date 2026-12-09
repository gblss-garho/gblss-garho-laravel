<?php

namespace App\Services;

use App\Models\Student;

/** Exam seat numbers: Class VI 601-699, VII 701-799, VIII 801-899, in GR-number order. */
class SeatNumbers
{
    public const BASE = ['VI' => 600, 'VII' => 700, 'VIII' => 800];
    public const MAX_PER_CLASS = 99;

    /**
     * @param bool $reset true = renumber the whole class from 1; false = only give numbers to students that have none
     *                    (they continue after the highest number already used)
     * @return array{assigned:int, overflow:int}
     */
    public function assign(string $class, bool $reset = false): array
    {
        $base = self::BASE[$class] ?? null;
        if ($base === null) {
            return ['assigned' => 0, 'overflow' => 0];
        }
        $students = Student::query()->where('passed_out', false)->where('class', $class)
            ->orderByRaw("gr_number LIKE 'P-%'")->orderByRaw('CAST(gr_number AS UNSIGNED)')->orderBy('name')->orderBy('id')->get();

        if ($reset) {
            $students->each(fn ($s) => $s->forceFill(['seat_no' => null])->saveQuietly());
            $students = $students->fresh();
            $next = $base + 1;
        } else {
            $used = $students->pluck('seat_no')->filter()->map(fn ($n) => (int) $n);
            $next = max($base, (int) $used->max()) + 1;
            $students = $students->whereNull('seat_no');
        }

        $assigned = 0;
        $overflow = 0;
        foreach ($students as $s) {
            if ($next > $base + self::MAX_PER_CLASS) {
                $overflow++;
                continue;
            }
            $fill = ['seat_no' => $next];
            if ($s->isProvisional()) {
                $fill['gr_number'] = 'P-'.$next;   // a provisional student's temporary number follows his seat number
            }
            $s->forceFill($fill)->saveQuietly();
            $next++;
            $assigned++;
        }

        return ['assigned' => $assigned, 'overflow' => $overflow];
    }

    /** @return array<string,array{assigned:int,overflow:int}> */
    public function assignAll(bool $reset = false): array
    {
        $out = [];
        foreach (array_keys(self::BASE) as $class) {
            $out[$class] = $this->assign($class, $reset);
        }

        return $out;
    }
}
