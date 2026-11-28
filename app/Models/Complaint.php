<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Complaint extends Model
{
    public const KINDS = ['complaint' => 'Shikayat', 'suggestion' => 'Mashwara'];

    public const CATEGORIES = [
        'Parhai / Teaching', 'Anuzabat / Behaviour', 'Imarat aur sahulaten (paani, washroom)',
        'Safai', 'Hazri / Chhutti', 'Kitaben / Samaan', 'Dusra',
    ];

    public const STATUSES = ['new' => 'Naya', 'review' => 'Dekha ja raha hai', 'resolved' => 'Hal ho gaya'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /** Short tracking code like GB-7K4M2Q (no look-alike characters). */
    public static function newCode(): string
    {
        do {
            $code = 'GB-'.collect(range(1, 6))->map(fn () => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)])->implode('');
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public static function normalizeCode(string $raw): string
    {
        $c = Str::upper(preg_replace('/\s+/', '', $raw));

        return str_starts_with($c, 'GB-') ? $c : 'GB-'.ltrim($c, '-');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }
}
