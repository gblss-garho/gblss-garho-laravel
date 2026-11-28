<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['id', 'date', 'text', 'type', 'pinned', 'expires_on'];

    protected function casts(): array
    {
        return ['date' => 'datetime', 'pinned' => 'boolean', 'expires_on' => 'date'];
    }

    /** Today in school time, as Y-m-d. */
    public static function today(): string
    {
        return now('Asia/Karachi')->toDateString();
    }

    /** Notices that have not expired (no expiry date, or expiry is today or later). */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where(function ($w) {
            $w->whereNull('expires_on')->orWhereDate('expires_on', '>=', self::today());
        });
    }

    /** Notices whose expiry date has passed. */
    public function scopeExpired(Builder $q): Builder
    {
        return $q->whereNotNull('expires_on')->whereDate('expires_on', '<', self::today());
    }

    public function isExpired(): bool
    {
        return $this->expires_on !== null && $this->expires_on->toDateString() < self::today();
    }
}
