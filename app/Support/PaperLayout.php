<?php

namespace App\Support;

use App\Models\GeneratedPaper;

/**
 * How a made paper is laid out: sections (A/B/C) holding numbered question groups (Q1, Q2 ...).
 * A group can carry an instruction, a reading passage, a word box, "attempt any N" and blank answer lines.
 * Questions without a group (older papers, questions added from the bank) fall into one automatic group per type.
 */
class PaperLayout
{
    public const SECTION_KEYS = ['objective', 'short', 'long'];

    public const TYPE_ORDER = ['mcq', 'fill_blank', 'true_false', 'short', 'long'];

    public const FIELDS = ['student' => 'Student Name', 'father' => "Father's Name", 'surname' => 'Surname', 'section' => 'Section', 'roll' => 'Roll No.', 'gr' => 'GR No.', 'seat' => 'Seat No.'];

    public const DEFAULT_FIELDS = ['student', 'father', 'section', 'gr', 'seat'];

    /** Number words used in "any FOUR". */
    public const NUMBER_WORDS = ['one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10];

    public static function sectionOfType(string $type): string
    {
        foreach (PaperLabels::SECTIONS as $sec => $types) {
            if (in_array($type, $types, true)) {
                return $sec;
            }
        }

        return 'short';
    }

    /** Header fields to print (student name, father, surname ...). */
    public static function fields(array $lay): array
    {
        $f = array_values(array_filter((array) ($lay['fields'] ?? []), fn ($k) => isset(self::FIELDS[$k])));

        return $f ?: self::DEFAULT_FIELDS;
    }

    /** Words in the word box, comma / line separated -> clean list. */
    public static function words(?string $raw): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,\n;،]+/u', (string) $raw)), fn ($w) => $w !== ''));
    }

    public static function fmt(float|int|string|null $n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    }

    /** Marks that count for a group: its own marks if set, "any N" times a question's marks, else the sum. */
    public static function countedMarks(array $g, $items): float
    {
        $n = $items->count();
        $sum = (float) $items->sum(fn ($i) => (float) $i->marks);
        $explicit = (float) ($g['marks'] ?? 0);
        if ($explicit > 0) {
            return $explicit;
        }
        $attempt = (int) ($g['attempt'] ?? 0);
        if ($attempt > 0 && $n > $attempt) {
            return $attempt * ($sum / $n);
        }

        return $sum;
    }

    /**
     * @return array{sections: array<string,array>, warnings: string[], total: float}
     */
    public static function build(GeneratedPaper $paper): array
    {
        $L = PaperLabels::for($paper->medium);
        $lay = (array) ($paper->layout ?? []);
        $board = ($lay['scheme'] ?? 'classic') === 'board';
        $items = $paper->items->filter(fn ($i) => $i->question)->sortBy('sort_order')->values();

        $groups = [];
        foreach ((array) ($lay['groups'] ?? []) as $g) {
            if (is_array($g) && ! empty($g['key'])) {
                $groups[$g['key']] = $g;
            }
        }
        $byKey = $items->groupBy(fn ($i) => (string) ($i->group_key ?? ''));

        $blocks = [];
        foreach ($groups as $key => $g) {
            $g += ['choice' => false, 'attempt' => null, 'marks' => null, 'lines' => 0, 'passage' => '', 'words' => [], 'heading' => '', 'instruction' => '', 'section' => 'short', 'type' => 'short'];
            $g['items'] = $byKey->get($key, collect())->values();
            $g['auto'] = false;
            $blocks[] = $g;
        }
        $loose = $items->filter(fn ($i) => ! isset($groups[(string) $i->group_key]))->groupBy(fn ($i) => $i->question->type);
        foreach (self::TYPE_ORDER as $t) {
            if ($loose->has($t)) {
                $blocks[] = [
                    'key' => null, 'auto' => true, 'section' => self::sectionOfType($t), 'type' => $t,
                    'heading' => $L['titles'][$t], 'instruction' => $L['instr'][$t] ?? '', 'passage' => '', 'words' => [],
                    'attempt' => null, 'choice' => false, 'marks' => null, 'lines' => 0, 'items' => $loose[$t]->values(),
                ];
            }
        }

        $sections = [];
        $warnings = [];
        $total = 0.0;
        $qNo = 0;
        foreach (self::SECTION_KEYS as $sec) {
            $rows = [];
            foreach ($blocks as $b) {
                if (($b['section'] ?? 'short') !== $sec) {
                    continue;
                }
                $has = $b['items']->isNotEmpty() || (int) ($b['lines'] ?? 0) > 0 || ! empty($b['words']) || filled($b['passage'] ?? '') || (float) ($b['marks'] ?? 0) > 0;
                if (! $has) {
                    continue;
                }
                $qNo++;
                $b['no'] = $qNo;
                $b['words'] = (array) ($b['words'] ?? []);
                $n = $b['items']->count();
                $sum = (float) $b['items']->sum(fn ($i) => (float) $i->marks);
                $b['counted'] = self::countedMarks($b, $b['items']);
                $marks = $b['items']->map(fn ($i) => round((float) $i->marks, 2))->unique();
                $b['each'] = ($n > 1 && ! (int) ($b['attempt'] ?? 0) && ! $b['choice'] && $marks->count() === 1) ? (float) $marks->first() : null;
                if ((float) ($b['marks'] ?? 0) > 0 && $n > 0 && ! (int) ($b['attempt'] ?? 0) && abs((float) $b['marks'] - $sum) > 0.01) {
                    $warnings[] = $L['q'].$qNo.': heading mein '.self::fmt($b['marks']).' marks hain lekin sawalon ke marks ka jod '.self::fmt($sum).' hai.';
                }
                $total += $b['counted'];
                $rows[] = $b;
            }
            if (! $rows) {
                continue;
            }
            $title = $lay['titles'][$sec] ?? ($board ? $L['board'][$sec] : ($sec === 'objective' ? $L['objective'] : $L['titles'][$sec]));
            $sections[$sec] = ['title' => $title, 'marks' => array_sum(array_column($rows, 'counted')), 'blocks' => $rows];
        }

        if (! empty($lay['total_manual']) && (float) $paper->total_marks > 0 && abs((float) $paper->total_marks - $total) > 0.01) {
            array_unshift($warnings, 'Header mein Total Marks '.self::fmt($paper->total_marks).' likha hai lekin sawalon ke marks ka jod '.self::fmt($total).' hai. Marks theek karen ya Total khali chhor den.');
        }

        return ['sections' => $sections, 'warnings' => $warnings, 'total' => $total];
    }

    public static function countedTotal(GeneratedPaper $paper): float
    {
        $paper->unsetRelation('items');
        $paper->load('items.question');

        return self::build($paper)['total'];
    }

    /** Group definitions for a new paper: drop the question ids; optionally shuffle the word box (sets B, C, D). */
    public static function cleanGroups(array $groups, bool $shuffleWords = false): array
    {
        $out = [];
        foreach ($groups as $g) {
            unset($g['qids']);
            if ($shuffleWords && count($g['words'] ?? []) > 1) {
                $w = $g['words'];
                shuffle($w);
                $g['words'] = $w;
            }
            $out[] = $g;
        }

        return $out;
    }

    public static function newKey(array $groups): string
    {
        $n = 1;
        $keys = array_column($groups, 'key');
        while (in_array('g'.$n, $keys, true)) {
            $n++;
        }

        return 'g'.$n;
    }
}
