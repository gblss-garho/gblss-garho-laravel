<?php

namespace App\Console\Commands;

use App\Support\BackupCheck;
use Illuminate\Console\Command;

class VerifyBackup extends Command
{
    protected $signature = 'db:backup-verify {--file= : Backup file name (newest if omitted)}';

    protected $description = 'Check that the newest (or given) backup is a complete, readable dump';

    public function handle(): int
    {
        $name = $this->option('file');
        $path = $name ? storage_path('app/backups/'.basename($name)) : (BackupCheck::files()[0] ?? null);
        if (! $path) {
            $this->error('Koi backup file nahi mili.');

            return self::FAILURE;
        }

        $r = BackupCheck::inspect($path);
        $line = basename($path).' ('.round($r['bytes'] / 1024).' KB): '.$r['message'];
        $r['ok'] ? $this->info($line) : $this->error($line);

        return $r['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
