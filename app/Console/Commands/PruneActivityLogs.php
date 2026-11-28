<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

class PruneActivityLogs extends Command
{
    protected $signature = 'activity:prune {--days=180}';

    protected $description = 'Delete activity log rows older than N days';

    public function handle(): int
    {
        $n = ActivityLog::where('created_at', '<', now()->subDays(max(30, (int) $this->option('days'))))->delete();
        $this->info("Removed {$n} old log rows.");

        return self::SUCCESS;
    }
}
