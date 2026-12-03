<?php

namespace App\Support;

use Carbon\Carbon;

/** One English vocabulary word per day (same word for everybody), cycling through resources/data/vocabulary.php. */
class WordOfTheDay
{
    public static function all(): array
    {
        static $list = null;
        $list ??= array_map(fn ($r) => [
            'word' => $r[0], 'pos' => $r[1], 'meaning' => $r[2], 'urdu' => $r[3], 'example' => $r[4], 'synonym' => $r[5], 'antonym' => $r[6],
        ], require resource_path('data/vocabulary.php'));

        return $list;
    }

    public static function today(?Carbon $date = null): array
    {
        $date ??= Carbon::now();
        $all = self::all();
        $n = (int) Carbon::create(2026, 1, 1)->diffInDays($date->copy()->startOfDay(), false);

        return $all[(($n % count($all)) + count($all)) % count($all)] + ['date' => $date->toDateString()];
    }
}
