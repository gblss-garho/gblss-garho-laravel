<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records every successful change (POST/PUT/PATCH/DELETE) made by an admin:
 * who, what route, which fields were sent (names only, never values), and from which IP.
 */
class LogAdminActions
{
    private const SKIP_FIELDS = ['_token', '_method', 'password', 'password_confirmation', 'current_password', 'pin'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if ($user && $user->role === 'admin' && ! $request->isMethodSafe() && $response->getStatusCode() < 400) {
            $fields = array_values(array_diff(array_keys($request->except(self::SKIP_FIELDS)), self::SKIP_FIELDS));
            $files = array_keys($request->allFiles());
            $params = collect($request->route()?->parameters() ?? [])
                ->map(fn ($v) => is_object($v) ? ($v->getKey() ?? '') : (string) $v)
                ->map(fn ($v) => mb_substr((string) $v, 0, 40))
                ->all();

            $detail = [];
            if ($params) {
                $detail[] = 'id: '.implode(', ', $params);
            }
            if ($fields) {
                $detail[] = 'fields: '.implode(', ', array_slice($fields, 0, 15));
            }
            if ($files) {
                $detail[] = 'files: '.implode(', ', $files);
            }

            ActivityLog::record('change', $user, $request, [
                'route' => $request->route()?->getName(),
                'method' => $request->method(),
                'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
                'detail' => mb_substr(implode(' | ', $detail), 0, 500) ?: null,
            ]);
        }

        return $response;
    }
}
