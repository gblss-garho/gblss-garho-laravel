<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Small, read-only health checks used by `php artisan site:health`.
 * Each check returns ['ok' => bool, 'msg' => string] and never throws.
 * A check that cannot be performed returns ok=true with 'skip' => true.
 */
class HealthChecks
{
    public static function database(): array
    {
        try {
            DB::select('select 1');

            return ['ok' => true, 'msg' => 'Database ٺيڪ آهي'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'msg' => 'Database سان ڳنڍجي نٿو سگهجي'];
        }
    }

    public static function backup(int $maxHours = 36): array
    {
        try {
            $files = array_values(array_filter(BackupCheck::files(), 'is_file'));
        } catch (\Throwable $e) {
            return ['ok' => true, 'skip' => true, 'msg' => 'Backup جي جاچ ممڪن نه ٿي'];
        }
        if (! $files) {
            return ['ok' => false, 'msg' => 'ڪو به backup فائل نه ملي'];
        }
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        $f = $files[0];
        $hours = (time() - filemtime($f)) / 3600;
        if ($hours > $maxHours) {
            return ['ok' => false, 'msg' => sprintf('سڀ کان نئون backup %d ڪلاڪ پراڻو آهي (%s)', $hours, basename($f))];
        }

        return ['ok' => true, 'msg' => sprintf('Backup تازو آهي (%s، %d ڪلاڪ اڳ)', basename($f), round($hours))];
    }

    /** Alerts on absolute free space (a percentage is misleading on shared hosting: it is of the whole server partition). */
    public static function disk(int $minFreeMb = 2048, ?string $path = null): array
    {
        $path ??= storage_path();
        $free = @disk_free_space($path);
        if (! $free) {
            return ['ok' => true, 'skip' => true, 'msg' => 'Disk جي جاچ ممڪن نه ٿي'];
        }
        $mb = (int) round($free / 1048576);
        $gb = round($free / 1073741824, 1);
        if ($mb < $minFreeMb) {
            return ['ok' => false, 'msg' => "Disk تي رڳو {$mb} MB جاءِ بچي آهي"];
        }

        return ['ok' => true, 'msg' => "Disk تي {$gb} GB جاءِ خالي آهي"];
    }

    public static function ssl(?string $url, int $warnDays = 14): array
    {
        $skip = fn (string $m) => ['ok' => true, 'skip' => true, 'msg' => $m];
        $host = $url ? parse_url($url, PHP_URL_HOST) : null;
        if (! $host || parse_url($url, PHP_URL_SCHEME) !== 'https' || in_array($host, ['localhost', '127.0.0.1'], true)) {
            return $skip('SSL جي جاچ ڇڏي وئي (APP_URL https ناهي)');
        }
        if (! function_exists('openssl_x509_parse')) {
            return $skip('SSL جي جاچ ممڪن نه ٿي');
        }
        $ctx = stream_context_create(['ssl' => [
            'capture_peer_cert' => true, 'SNI_enabled' => true, 'peer_name' => $host,
            'verify_peer' => false, 'verify_peer_name' => false,
        ]]);
        $c = @stream_socket_client("ssl://{$host}:443", $en, $es, 5, STREAM_CLIENT_CONNECT, $ctx);
        if (! $c) {
            return $skip('SSL جي جاچ ممڪن نه ٿي (سرور کان ڳنڍ نه ٿي)');
        }
        $params = stream_context_get_params($c);
        fclose($c);
        $cert = $params['options']['ssl']['peer_certificate'] ?? null;
        $info = $cert ? @openssl_x509_parse($cert) : null;
        if (! $info || empty($info['validTo_time_t'])) {
            return $skip('SSL جي جاچ ممڪن نه ٿي');
        }
        $days = (int) floor(($info['validTo_time_t'] - time()) / 86400);
        if ($days < 0) {
            return ['ok' => false, 'msg' => 'SSL certificate ختم ٿي چڪو آهي'];
        }
        if ($days < $warnDays) {
            return ['ok' => false, 'msg' => "SSL certificate {$days} ڏينهن ۾ ختم ٿيندو، تجديد ڪريو"];
        }

        return ['ok' => true, 'msg' => "SSL certificate {$days} ڏينهن لاءِ صحيح آهي"];
    }

    /** Counts ERROR-or-worse lines written to storage/logs in the last $hours hours. Counts only, never message text. */
    public static function errors(int $threshold = 10, int $hours = 24, ?string $dir = null): array
    {
        $dir ??= storage_path('logs');
        $since = time() - $hours * 3600;
        $count = 0;
        foreach (glob($dir.'/laravel*.log') ?: [] as $f) {
            if (! is_file($f) || filemtime($f) < $since) {
                continue;
            }
            $fh = @fopen($f, 'rb');
            if (! $fh) {
                continue;
            }
            fseek($fh, max(0, filesize($f) - 1048576));
            $txt = (string) stream_get_contents($fh);
            fclose($fh);
            if (preg_match_all('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})[^\]]*\] \S+\.(?:ERROR|CRITICAL|ALERT|EMERGENCY):/m', $txt, $m)) {
                foreach ($m[1] as $ts) {
                    if (strtotime($ts) >= $since) {
                        $count++;
                    }
                }
            }
        }
        if ($count >= $threshold) {
            return ['ok' => false, 'msg' => "پويون {$hours} ڪلاڪن ۾ {$count} ايررون لاگ ۾ آيون، storage/logs ڏسو"];
        }

        return ['ok' => true, 'msg' => "پويون {$hours} ڪلاڪن ۾ {$count} ايررون"];
    }
}
