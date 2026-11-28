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
            return $fail('File nahi mili ya bohat chhoti hai.');
        }
        $gz = @gzopen($path, 'rb');
        if (! $gz) {
            return $fail('gzip file khul nahi saki.');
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
            return $fail('File adhoori ya kharab hai (gzip error).', $tables);
        }
        if ($tables === 0) {
            return $fail('Is mein koi table nahi mili.');
        }
        if (! $completed) {
            return $fail('Dump mukammal nahi hua (aakhri line "Dump completed" nahi mili).', $tables);
        }

        return ['ok' => true, 'tables' => $tables, 'bytes' => $bytes, 'message' => "Theek hai: {$tables} tables."];
    }

    /** Newest-first list of backup files in storage. */
    public static function files(): array
    {
        $files = glob(storage_path('app/backups/db-*.sql.gz')) ?: [];
        rsort($files);

        return $files;
    }
}
