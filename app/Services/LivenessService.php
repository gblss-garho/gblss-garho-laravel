<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Challenge-response liveness for face enrol / check-in / check-out.
 * The server picks one random action (blink, turn left or turn right) and remembers it in the session;
 * the browser must report that exact action as completed, and not instantly. A still photo cannot blink or turn.
 * (A determined attacker with a pre-recorded video of the right actions is a harder, separate problem.)
 */
class LivenessService
{
    private const KEY = 'liveness';
    private const MIN_SECONDS = 3;
    private const MAX_SECONDS = 600;

    /** @return string[] */
    public function issue(Request $request): array
    {
        $options = ['blink', 'turn_left', 'turn_right'];
        $list = [$options[random_int(0, 2)]];
        $request->session()->put(self::KEY, ['c' => $list, 't' => now()->timestamp]);

        return $list;
    }

    /** Returns null when the proof is valid, otherwise a user-facing error. Always consumes the challenge. */
    public function verify(Request $request, $teacher, string $type): ?string
    {
        $issued = $request->session()->pull(self::KEY);
        $proof = json_decode((string) $request->input('liveness'), true);

        $reason = null;
        if (! is_array($issued)) {
            $reason = 'liveness_no_challenge';
        } elseif (! is_array($proof) || ($proof['ok'] ?? false) !== true || ($proof['c'] ?? null) !== $issued['c']) {
            $reason = 'liveness_not_passed';
        } else {
            $age = now()->timestamp - (int) $issued['t'];
            if ($age < self::MIN_SECONDS) {
                $reason = 'liveness_too_fast';
            } elseif ($age > self::MAX_SECONDS) {
                $reason = 'liveness_expired';
            }
        }

        if ($reason === null) {
            return null;
        }

        if ($teacher) {
            DB::table('teacher_liveness_failures')->insert([
                'teacher_id' => (string) $teacher->id,
                'reason' => $reason,
                'failure_type' => $type,
                'session_id' => substr((string) $request->session()->getId(), 0, 40),
                'occurred_at' => now(),
            ]);
        }

        return 'Liveness check failed (blink or turn your head as instructed). Reopen the page and scan again. / زندگي جي جاچ ناڪام ٿي (هدايت مطابق اک ڇنڀيو يا مٿو ڦيرايو). صفحو ٻيهر کوليو ۽ اسڪين ڪريو.';
    }
}
