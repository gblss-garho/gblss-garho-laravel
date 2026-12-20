<?php

namespace App\Support;

/** Opens a db-*.sql.gz file and checks it really is a complete mysqldump. */
class BackupCheck
{
    /** @return array{ok:bool,tables:int,bytes:int,message:string} */
    public static function inspect(string $path): array
    {
        $bytes = is_file($path) ? (int) filesize($path) : 0;
        $fail = fn (string $m, int $t = 0) => ['ok' => false, 'tables' => $t, 'bytes' => $bytes, 'message' => $m];

        if (! is_file($path) || $bytes < 200) {
            return $fail('File not found or too small. / فائل ڪانه ملي يا تمام ننڍي آهي.');
        }
        $gz = @gzopen($path, 'rb');
        if (! $gz) {
            return $fail('Could not open gzip file. / gzip فائل کلي نه سگهي.');
        }

        $tables = 0;
        $completed = false;
        $any = false;
        while (($line = gzgets($gz, 65536)) !== false) {
            $any = true;
            if (str_starts_with($line, 'CREATE TABLE')) {
                $tables++;
            } elseif (str_starts_with($line, '-- Dump completed')) {
                $completed = true;
            }
        }
        $clean = gzeof($gz);
        gzclose($gz);

        if (! $any || ! $clean) {
            return $fail('File is incomplete or damaged (gzip error). / فائل اڻپوري يا خراب آهي (gzip error).', $tables);
        }
        if ($tables === 0) {
            return $fail('No table found in it. / ان ۾ ڪو ٽيبل ڪونه مليو.');
        }
        if (! $completed) {
            return $fail('Dump is incomplete (last line "Dump completed" missing). / ڊمپ اڻپورو آهي (آخري سٽ "Dump completed" ڪانه ملي).', $tables);
        }

        return ['ok' => true, 'tables' => $tables, 'bytes' => $bytes, 'message' => "OK / ٺيڪ: {$tables} tables."];
    }

    /** Newest-first list of backup files in storage. */
    public static function files(): array
    {
        $files = glob(storage_path('app/backups/db-*.sql.gz')) ?: [];
        rsort($files);

        return $files;
    }
}
