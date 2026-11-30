<?php

namespace App\Support;

/** Ready-made paper layouts (a teacher can still save their own). Keys are 'p:<key>' for these and 'f:<id>' for saved ones. */
class PaperFormats
{
    public const TYPES = ['mcq' => 'MCQ', 'fill_blank' => 'Fill in blank', 'true_false' => 'True/False', 'short' => 'Short', 'long' => 'Long'];

    public const PRESETS = [
        'class_test' => ['name' => 'Class Test', 'exam_title' => 'Class Test', 'duration' => '30 Minutes',
            'counts' => ['mcq' => 10, 'short' => 3]],
        'monthly' => ['name' => 'Monthly Test', 'exam_title' => 'Monthly Test', 'duration' => '1 Hour',
            'counts' => ['mcq' => 5, 'fill_blank' => 3, 'short' => 4, 'long' => 1]],
        'terminal' => ['name' => 'Terminal Exam', 'exam_title' => 'Terminal Examination', 'duration' => '2 Hours',
            'counts' => ['mcq' => 10, 'fill_blank' => 5, 'true_false' => 5, 'short' => 6, 'long' => 2]],
        'annual' => ['name' => 'Annual Exam', 'exam_title' => 'Annual Examination', 'duration' => '3 Hours',
            'counts' => ['mcq' => 15, 'fill_blank' => 5, 'true_false' => 5, 'short' => 8, 'long' => 3]],
    ];

    /** @param array<string,int> $counts */
    public static function describe(array $counts): string
    {
        $parts = [];
        foreach (self::TYPES as $k => $label) {
            if (($counts[$k] ?? 0) > 0) {
                $parts[] = (int) $counts[$k].' '.$label;
            }
        }

        return $parts ? implode(' + ', $parts) : '-';
    }

    /** @return array{name:string,exam_title:string,duration:string,instructions:?string,medium:?string,counts:array<string,int>}|null */
    public static function resolve(string $key): ?array
    {
        if (str_starts_with($key, 'p:')) {
            $p = self::PRESETS[substr($key, 2)] ?? null;

            return $p ? $p + ['instructions' => null, 'medium' => null] : null;
        }
        if (str_starts_with($key, 'f:') && ctype_digit(substr($key, 2))) {
            $f = \App\Models\PaperFormat::find((int) substr($key, 2));

            return $f ? ['name' => $f->name, 'exam_title' => $f->exam_title, 'duration' => $f->duration,
                'instructions' => $f->instructions, 'medium' => $f->medium, 'counts' => (array) $f->counts] : null;
        }

        return null;
    }
}
