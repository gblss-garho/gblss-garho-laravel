<?php

namespace App\Support;

/** The classes this school runs (used by date sheets and syllabus). */
class ExamClasses
{
    public const ALL = ['VI', 'VII', 'VIII'];

    public static function valid(?string $class): ?string
    {
        return $class !== null && in_array($class, self::ALL, true) ? $class : null;
    }

    /** "VII", "vii", "Class VII", "class 7" -> 'VII' (null if it is not one of our classes). */
    public static function from(?string $raw): ?string
    {
        $c = strtoupper(preg_replace('/^CLASS|[\s\-]+/i', '', trim((string) $raw)));
        $c = ['6' => 'VI', '7' => 'VII', '8' => 'VIII'][$c] ?? $c;

        return in_array($c, self::ALL, true) ? $c : null;
    }
}
