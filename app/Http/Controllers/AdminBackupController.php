<?php

namespace App\Http\Controllers;

use App\Support\BackupCheck;
use Illuminate\Support\Facades\Artisan;

/** Database backups: make one, list them, check them, download any. */
class AdminBackupController extends Controller
{
    public function index()
    {
        $rows = collect(BackupCheck::files())->map(fn ($f) => [
            'name' => basename($f),
            'kb' => round(filesize($f) / 1024),
            'at' => \Carbon\Carbon::createFromTimestamp(filemtime($f), 'Asia/Karachi'),
            'check' => BackupCheck::inspect($f),
        ]);
        $newest = $rows->first();
        $stale = ! $newest || $newest['at']->lt(now('Asia/Karachi')->subHours((int) config('backup.stale_hours')));

        return view('admin.backups', [
            'rows' => $rows,
            'stale' => $stale,
            'emailTo' => config('backup.email_to'),
            'mailReady' => ! in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    /** Make a fresh backup and hand it over. */
    public function download()
    {
        $code = Artisan::call('db:backup');
        $files = BackupCheck::files();
        if ($code !== 0 || ! $files) {
            return back()->with('err', 'Backup could not be made / بيڪ اپ نه ٺهي سگهيو: '.trim(Artisan::output()));
        }

        return response()->download($files[0]);
    }

    /** Download an existing backup by name (strict file-name pattern, no paths). */
    public function file(string $name)
    {
        $path = storage_path('app/backups/'.$name);
        abort_unless(preg_match('/^db-[0-9_-]+\.sql\.gz$/', $name) && is_file($path), 404);

        return response()->download($path);
    }
}
