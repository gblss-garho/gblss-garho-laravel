<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Builds the consolidated result sheet (class gazette) from the marks the teachers entered:
 * one column per subject, totals, percentage, pass/fail, rank and the roll statistics.
 */
class ResultSheet
{
    public const PASS_PERCENT = 33.0;

    /** Pass mark of a single subject's result (25 out of 100). */
    public const SUBJECT_PASS_PERCENT = 25.0;

    /**
     * Positions 1-3 by marks; equal marks share a position (1, 1, 3), as on the class gazette.
     *
     * @param array $marks  student id => marks, only those who passed
     * @return array        student id => 1, 2 or 3
     */
    public static function topRanks(array $marks): array
    {
        $marks = array_map('floatval', $marks);
        arsort($marks);
        $ranks = [];
        $rank = 0;
        $n = 0;
        $prev = null;
        foreach ($marks as $id => $m) {
            $n++;
            if ($prev === null || $m < $prev) {
                $rank = $n;
            }
            $prev = $m;
            if ($rank > 3) {
                break;
            }
            $ranks[$id] = $rank;
        }

        return $ranks;
    }

    /** Column order and short heading of the printed sheet; words are matched against the saved subject name. */
    private const SUBJECTS = [
        ['English', ['english']],
        ['Maths.', ['math', 'رياضي', 'ریاضی', 'حساب']],
        ['G. Science', ['science', 'سائنس']],
        ['S. Studies', ['social', 'سماجي', 'سماجی']],
        ['Islamiat', ['islam', 'اسلام']],
        ['Arabic', ['arabic', 'عربي', 'عربی']],
        ['Drawing', ['draw', 'ڊرائنگ', 'ڈرائنگ']],
        ['M.T', ['sindhi', 'سنڌي', 'سندھی']],
        ['N.M.T', ['urdu', 'اردو']],
        ['Computer', ['computer', 'ڪمپيوٽر', 'کمپیوٹر']],
        ['Home Eco./ Agriculture', ['home', 'agri', 'زراعت']],
    ];

    public static function label(string $subject): array
    {
        $s = mb_strtolower($subject);
        foreach (self::SUBJECTS as $i => [$label, $words]) {
            foreach ($words as $w) {
                if (str_contains($s, $w)) {
                    return [$i, $label];
                }
            }
        }

        return [100, mb_substr(trim(preg_replace('/\(.*?\)/u', '', $subject)) ?: $subject, 0, 14)];
    }

    /** Same subject written two ways ("Science" / "سائنس (Science)") gets the same key. */
    public static function key(string $subject): string
    {
        [$order] = self::label($subject);

        return $order < 100 ? 'k'.$order : 'x'.mb_strtolower(trim($subject));
    }

    /** "All" is not a subject (it was saved by mistake before the subject list was fixed). */
    public static function isReal(?string $subject): bool
    {
        $s = mb_strtolower(trim((string) $subject));

        return $s !== '' && $s !== 'all';
    }

    /** Two digits for subject marks (06), three for totals (032), like the printed sheets. */
    public static function fmt($n, int $pad = 2): string
    {
        $n = round((float) $n, 1);
        $t = $n == floor($n) ? (string) (int) $n : (string) $n;

        return $n < 10 ** $pad && $n == floor($n) ? str_pad($t, $pad, '0', STR_PAD_LEFT) : $t;
    }

    /**
     * Roll order: General Register numbers first (1, 2, 3 ...), then the provisional ones (P-1, P-2 ... P-10).
     */
    public static function sortStudents(Collection $students): Collection
    {
        $key = function ($s) {
            $gr = trim((string) ($s->gr_number ?? ''));
            preg_match('/\d+/', $gr, $m);

            return [str_starts_with(strtoupper($gr), 'P') ? 1 : 0, isset($m[0]) ? (int) $m[0] : PHP_INT_MAX, (string) ($s->name ?? ''), (string) ($s->id ?? '')];
        };

        return $students->sort(fn ($a, $b) => $key($a) <=> $key($b))->values();
    }

    /**
     * @param Collection $students  active students of the class, in the order they must be printed
     * @param Collection $results   student_results rows of this class / year / exam
     * @return array{columns:array,rows:array,stats:array,max:float,pending:array}
     */
    public static function build(Collection $students, Collection $results, float $perSubject = 100, array $allSubjects = [], bool $countAll = false): array
    {
        $results = $results->filter(fn ($r) => self::isReal($r->subject))->values();

        // one column per subject; two spellings of the same subject share a column
        $columns = [];
        // $allSubjects adds a column for a class subject even before its marks are entered
        foreach ($results->pluck('subject')->merge($allSubjects)->unique() as $subject) {
            $key = self::key($subject);
            if (! isset($columns[$key])) {
                [$order, $label] = self::label($subject);
                $columns[$key] = ['key' => $key, 'subject' => $subject, 'label' => $label, 'order' => $order];
            }
        }
        uasort($columns, fn ($a, $b) => [$a['order'], $a['subject']] <=> [$b['order'], $b['subject']]);
        $columns = array_values($columns);

        $by = $results->groupBy('student_id')->map(fn ($g) => $g->keyBy(fn ($r) => self::key($r->subject)));
        // a subject with no marks at all is printed as an empty column and is not counted in the total
        $entered = $results->map(fn ($r) => self::key($r->subject))->unique()->flip();
        $max = $perSubject * ($countAll ? count($columns) : count($entered));

        $rows = [];
        foreach ($students as $i => $st) {
            $marks = $by->get($st->id, collect());
            $cells = [];
            $total = 0.0;
            foreach ($columns as $c) {
                $row = $marks->get($c['key']);
                // null = absent in this subject, '' = nobody's marks entered yet
                $cells[] = $row ? (float) $row->score : ($entered->has($c['key']) ? null : '');
                $total += $row ? (float) $row->score : 0;
            }
            $appeared = $marks->isNotEmpty();
            $pct = $max > 0 ? $total / $max * 100 : 0;
            $rows[] = [
                'sr' => $i + 1, 'student' => $st, 'cells' => $cells, 'total' => $total, 'pct' => $pct,
                'appeared' => $appeared, 'pass' => $appeared && $pct >= self::PASS_PERCENT, 'rank' => null,
            ];
        }

        // rank: passed students by total marks, equal marks share a rank; only the first three are printed
        $passed = collect($rows)->filter(fn ($r) => $r['pass'])->sortByDesc('total');
        $rank = 0;
        $prev = null;
        $n = 0;
        foreach ($passed as $k => $r) {
            $n++;
            if ($prev === null || $r['total'] < $prev) {
                $rank = $n;
            }
            $prev = $r['total'];
            if ($rank <= 3) {
                $rows[$k]['rank'] = $rank;
            }
        }

        $pending = [];
        foreach ($columns as $c) {
            $done = $results->filter(fn ($r) => self::key($r->subject) === $c['key'])->pluck('student_id')->unique()->count();
            $pending[] = ['label' => $c['label'], 'subject' => $c['subject'], 'done' => $done, 'of' => count($rows)];
        }

        $stats = [
            'roll' => count($rows),
            'appeared' => count(array_filter($rows, fn ($r) => $r['appeared'])),
            'passed' => count(array_filter($rows, fn ($r) => $r['pass'])),
        ];
        $stats['failed'] = $stats['roll'] - $stats['passed'];

        return ['columns' => $columns, 'rows' => $rows, 'stats' => $stats, 'max' => $max, 'pending' => $pending];
    }
}
