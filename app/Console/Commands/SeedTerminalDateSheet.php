<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Directorate's rescheduled Terminal Examination 2026-27 time table, Classes VI-VIII (same for all three). */
class SeedTerminalDateSheet extends Command
{
    private const TITLE = 'Terminal Examination 2026-2027';

    protected $signature = 'datesheet:seed-terminal';
    protected $description = 'Publish the Terminal Examination 2026-27 date sheet for Classes VI, VII and VIII (safe to re-run)';

    public function handle(): int
    {
        if (DB::table('date_sheets')->where('title', self::TITLE)->exists()) {
            $this->info('Pehle se maujood hai.');

            return self::SUCCESS;
        }
        $now = now();
        $id = DB::table('date_sheets')->insertGetId([
            'title' => self::TITLE,
            'notes' => 'Rescheduled by Directorate of Schools Education, Hyderabad Region: 07 December 2026 to 15 December 2026.',
            'published' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $am = '9:00 AM to 11:00 AM';
        $pm = '11:30 AM to 1:30 PM';
        $rows = [
            ['2026-12-07', $am, 'English'], ['2026-12-07', $pm, 'Drawing'],
            ['2026-12-08', $am, 'General Science'], ['2026-12-08', $pm, 'Agriculture / Home Economics'],
            ['2026-12-09', $am, 'Social Studies'], ['2026-12-09', $pm, 'Arabic'],
            ['2026-12-10', $am, 'Maths'],
            ['2026-12-11', $am, 'Islamiyat'],
            ['2026-12-14', $am, 'M.T'], ['2026-12-14', $pm, 'N.M.T'],
            ['2026-12-15', $am, 'Computer Education'],
        ];
        foreach (['VI', 'VII', 'VIII'] as $c) {
            foreach ($rows as [$d, $t, $s]) {
                DB::table('date_sheet_entries')->insert([
                    'date_sheet_id' => $id, 'class_name' => $c, 'paper_date' => $d, 'subject' => $s,
                    'time_text' => $t, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $this->info('Date sheet publish ho gayi.');

        return self::SUCCESS;
    }
}
