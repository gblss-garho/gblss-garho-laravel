<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ResetUserPassword extends Command
{
    protected $signature = 'user:reset-password {email : Login email of the admin/teacher} {--password= : New password (random one is generated if omitted)}';

    protected $description = 'Reset a staff password (for an admin who forgot theirs). Run from the Cron panel Test Command.';

    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();
        if (! $user) {
            $this->error('Is email ka koi user nahi mila.');

            return self::FAILURE;
        }

        $new = $this->option('password') ?: Str::password(12, symbols: false);
        if (strlen($new) < 8) {
            $this->error('Password kam az kam 8 characters ka ho.');

            return self::FAILURE;
        }

        $user->forceFill(['password' => $new, 'is_active' => true])->save();
        ActivityLog::record('password_changed', $user, null, ['detail' => 'Server se reset (user:reset-password)', 'ip' => 'cli']);

        $this->info("Password reset: {$user->email} ({$user->role})");
        $this->line('Naya password: '.$new);
        $this->warn('Login ke baad "Password" menu se apna password badal lein.');

        return self::SUCCESS;
    }
}
