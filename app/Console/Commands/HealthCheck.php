<?php

namespace App\Console\Commands;

use App\Support\HealthChecks;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class HealthCheck extends Command
{
    protected $signature = 'site:health {--test : Send only a test email} {--always : Send the email even when everything is fine}';

    protected $description = 'Check database, backup, disk, SSL and errors; email the admin when something is wrong (and a short OK note every Sunday)';

    public function handle(): int
    {
        $to = config('monitor.email_to') ?: config('backup.email_to');
        $site = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'site';

        if ($this->option('test')) {
            return $this->send($to, "[{$site}] Test email", 'ھي هڪ آزمائشي ميل آهي. جيڪڏهن توهان کي ملي ته الرٽ صحيح ڪم ڪندا.') ? self::SUCCESS : self::FAILURE;
        }

        $checks = [
            HealthChecks::database(),
            HealthChecks::backup((int) config('monitor.backup_max_hours', 36)),
            HealthChecks::disk((float) config('monitor.disk_min_percent', 10)),
            HealthChecks::ssl((string) config('app.url'), (int) config('monitor.ssl_warn_days', 14)),
            HealthChecks::errors((int) config('monitor.error_threshold', 10)),
        ];

        $lines = [];
        $bad = 0;
        foreach ($checks as $c) {
            $lines[] = ($c['ok'] ? '✔ ' : '✘ ').$c['msg'];
            $bad += $c['ok'] ? 0 : 1;
        }
        foreach ($lines as $l) {
            $this->line($l);
        }

        $sunday = now('Asia/Karachi')->isSunday();
        if ($bad === 0 && ! $sunday && ! $this->option('always')) {
            return self::SUCCESS;
        }

        $subject = $bad
            ? "[{$site}] ڌيان: {$bad} مسئلا"
            : "[{$site}] سڀ ٺيڪ آهي (هفتيوار رپورٽ)";
        $body = implode("\n", $lines)."\n\n".now('Asia/Karachi')->format('Y-m-d H:i').' (Asia/Karachi)';

        if ($bad) {
            Log::warning('site:health found '.$bad.' problem(s)');
        }
        $this->send($to, $subject, $body);

        return $bad ? self::FAILURE : self::SUCCESS;
    }

    private function send(?string $to, string $subject, string $body): bool
    {
        if (! $to) {
            $this->warn('MONITOR_EMAIL_TO سيٽ ناهي، ميل نه موڪلي وئي.');

            return false;
        }
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $this->warn('MAIL_MAILER اڃا "log" آهي، ميل نه موڪلي وئي.');

            return false;
        }
        try {
            Mail::raw($body, fn ($m) => $m->to($to)->subject($subject));
            $this->info('ميل موڪلي وئي.');

            return true;
        } catch (\Throwable $e) {
            $this->warn('ميل نه وڃي سگهي: '.$e->getMessage());

            return false;
        }
    }
}
