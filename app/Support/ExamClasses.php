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
}
