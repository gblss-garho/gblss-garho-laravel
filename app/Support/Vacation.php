<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Reads config/vacation.php. While the school vacation is on, the school is off:
 * no student or teacher attendance is expected and pages show an "off" notice.
 */
class Vacation
{
    /** The vacation settings while it is on today (Asia/Karachi), otherwise null. */
    public static function current(): ?array
    {
        $v = (array) config('vacation', []);
        if (empty($v['start']) || empty($v['end'])) {
            return null;
        }
        try {
            $now = now('Asia/Karachi');
            $on = $now->between(Carbon::parse($v['start'], 'Asia/Karachi')->startOfDay(), Carbon::parse($v['end'], 'Asia/Karachi')->endOfDay());
        } catch (\Throwable $e) {
            return null;
        }

        return $on ? $v : null;
    }

    /** True when the given date falls inside the vacation (school off: no attendance, no absence alerts). */
    public static function covers(\DateTimeInterface $date): bool
    {
        $v = (array) config('vacation', []);
        if (empty($v['start']) || empty($v['end'])) {
            return false;
        }
        try {
            $d = Carbon::instance($date)->setTimezone('Asia/Karachi');

            return $d->between(Carbon::parse($v['start'], 'Asia/Karachi')->startOfDay(), Carbon::parse($v['end'], 'Asia/Karachi')->endOfDay());
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function active(): bool
    {
        return self::current() !== null;
    }
}
