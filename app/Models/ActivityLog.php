<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Who did what: logins, password changes and every change an admin makes. Never stores field values. */
class ActivityLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public static function record(string $action, ?User $user = null, ?Request $request = null, array $extra = []): void
    {
        try {
            $request ??= request();
            static::create(array_merge([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'role' => $user?->role,
                'action' => $action,
                'ip' => $request?->ip(),
                'created_at' => now(),
            ], $extra));
        } catch (\Throwable $e) {
            // Logging must never break the real action.
            report($e);
        }
    }
}
