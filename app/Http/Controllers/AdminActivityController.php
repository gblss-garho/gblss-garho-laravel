<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class AdminActivityController extends Controller
{
    public function index(Request $r)
    {
        $days = max(1, min(365, (int) $r->query('days', 14)));
        $type = (string) $r->query('type', '');
        $q = trim((string) $r->query('q', ''));

        $logs = ActivityLog::query()
            ->where('created_at', '>=', now()->subDays($days))
            ->when($type === 'logins', fn ($b) => $b->whereIn('action', ['login', 'login_failed', 'logout']))
            ->when($type === 'changes', fn ($b) => $b->where('action', 'change'))
            ->when($type === 'passwords', fn ($b) => $b->where('action', 'password_changed'))
            ->when($q !== '', fn ($b) => $b->where(function ($w) use ($q) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $w->where('user_name', 'like', $like)->orWhere('route', 'like', $like)
                    ->orWhere('detail', 'like', $like)->orWhere('ip', 'like', $like);
            }))
            ->orderByDesc('id')->paginate(40)->withQueryString();

        return view('admin.activity', compact('logs', 'days', 'type', 'q'));
    }
}
