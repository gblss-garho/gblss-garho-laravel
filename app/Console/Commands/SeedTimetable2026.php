<?php

namespace App\Console\Commands;

use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\TimetablePeriod;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Winter school time table (Classes VI-VIII): Mon-Thu 7 periods, Friday 4 periods then Sports, off at 12:30. */
class SeedTimetable2026 extends Command
{
    protected $signature = 'timetable:seed-2026 {--dry-run : sirf check karen, kuch badlen nahi}';
    protected $description = 'Load the new Class VI-VIII time table (teachers matched by name; safe to re-run)';

    /** Site subject names, as used in teaching assignments. */
    private const SUBJECT = ['Urdu' => 'Urdu', 'Maths' => 'Mathematics', 'Islamiat' => 'Islamiat', 'Science' => 'General Science',
        'Sindhi' => 'Sindhi', 'English' => 'English', 'P/Sst' => 'Social Studies'];

    /** [class][subject] => name words that must all appear in the teacher's name. */
    private const TEACHER = [
        'VI' => ['Urdu' => 'Rasheed Gulri', 'Maths' => 'Hyder Bux', 'Islamiat' => 'Abdul Rasheed', 'Science' => 'Shakeel Ahmed',
            'Sindhi' => 'Abdul Rasheed', 'English' => 'Imtiaz Ali', 'P/Sst' => 'Ahmed Ali Memon'],
        'VII' => ['Urdu' => 'Rasheed Gulri', 'Maths' => 'Hyder Bux', 'Islamiat' => 'Rasheed Gulri', 'Science' => 'Shakeel Ahmed',
            'Sindhi' => 'Abdul Rasheed', 'English' => 'Muhammad Waris', 'P/Sst' => 'Ahmed Ali Memon'],
        'VIII' => ['Urdu' => 'Rasheed Gulri', 'Maths' => 'Hyder Bux', 'Islamiat' => 'Ahmed Ali Memon', 'Science' => 'Shakeel Ahmed',
            'Sindhi' => 'Abdul Rasheed', 'English' => 'Muhammad Waris', 'P/Sst' => 'Ahmed Ali Memon'],
    ];

    /** Monday..Friday, periods 1..7 (Friday: 4 periods only). */
    public const GRID = [
        'VI' => [
            ['Urdu', 'Maths', 'Islamiat', 'Science', 'Sindhi', 'English', 'P/Sst'],
            ['P/Sst', 'English', 'Islamiat', 'Maths', 'Sindhi', 'Science', 'Urdu'],
            ['Sindhi', 'Science', 'Islamiat', 'Maths', 'P/Sst', 'Urdu', 'English'],
            ['P/Sst', 'Maths', 'Sindhi', 'Science', 'Islamiat', 'Urdu', 'English'],
            ['Science', 'Urdu', 'English', 'Islamiat'],
        ],
        'VII' => [
            ['Sindhi', 'Science', 'P/Sst', 'English', 'Islamiat', 'Urdu', 'Maths'],
            ['Science', 'Maths', 'Urdu', 'Islamiat', 'English', 'P/Sst', 'Sindhi'],
            ['Islamiat', 'Urdu', 'English', 'Science', 'Sindhi', 'Maths', 'P/Sst'],
            ['Urdu', 'English', 'Islamiat', 'Maths', 'P/Sst', 'Science', 'Sindhi'],
            ['Sindhi', 'English', 'Maths', 'Urdu'],
        ],
        'VIII' => [
            ['Islamiat', 'English', 'Urdu', 'Maths', 'P/Sst', 'Sindhi', 'Science'],
            ['Sindhi', 'English', 'P/Sst', 'Science', 'Urdu', 'Maths', 'Islamiat'],
            ['P/Sst', 'Maths', 'Islamiat', 'Urdu', 'English', 'Sindhi', 'Science'],
            ['Sindhi', 'Science', 'Islamiat', 'Urdu', 'English', 'P/Sst', 'Maths'],
            ['Islamiat', 'Sindhi', 'P/Sst', 'English'],
        ],
    ];

    public function handle(): int
    {
        $teachers = Teacher::query()->get(['id', 'name']);
        $ids = [];
        $problems = [];
        foreach (self::TEACHER as $class => $subjects) {
            foreach ($subjects as $subject => $words) {
                $key = $words;
                if (! isset($ids[$key])) {
                    $hits = $teachers->filter(function ($t) use ($words) {
                        $n = mb_strtolower((string) $t->name);
                        foreach (preg_split('/\s+/', mb_strtolower($words)) as $w) {
                            if (! str_contains($n, $w)) {
                                return false;
                            }
                        }

                        return true;
                    })->values();
                    if ($hits->count() !== 1) {
                        $problems[$key] = $hits->count() === 0 ? 'nahi mila' : 'kai mile: '.$hits->pluck('name')->implode(', ');
                    } else {
                        $ids[$key] = $hits->first();
                    }
                }
            }
        }
        foreach ($ids as $words => $t) {
            $this->line(sprintf('  %-18s -> %s (%s)', $words, $t->name, $t->id));
        }
        if ($problems) {
            foreach ($problems as $w => $why) {
                $this->error("Teacher '$w': $why");
            }
            $this->error('Kuch nahi badla. Teachers ke naam theek kar ke dobara chalaen.');

            return self::FAILURE;
        }
        if ($this->option('dry-run')) {
            $this->info('Dry run theek hai, sab teachers mil gaye. Kuch badla nahi gaya.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($ids) {
            foreach (self::GRID as $class => $days) {
                foreach (self::TEACHER[$class] as $subject => $words) {
                    TeachingAssignment::updateOrCreate(
                        ['class_name' => $class, 'subject' => self::SUBJECT[$subject]],
                        ['teacher_id' => $ids[$words]->id]
                    );
                }
                TimetableEntry::where('class_name', $class)->delete();
                foreach ($days as $di => $row) {
                    foreach ($row as $pi => $subject) {
                        TimetableEntry::create([
                            'class_name' => $class, 'day' => $di + 1, 'period' => $pi + 1,
                            'subject' => self::SUBJECT[$subject], 'teacher_id' => $ids[self::TEACHER[$class][$subject]]->id,
                        ]);
                    }
                }
            }
            foreach ([1 => ['08:45', '09:25'], 2 => ['09:25', '10:05'], 3 => ['10:05', '10:45'], 4 => ['10:45', '11:30'],
                5 => ['12:00', '12:40'], 6 => ['12:40', '13:20'], 7 => ['13:20', '14:00']] as $p => [$a, $b]) {
                TimetablePeriod::updateOrCreate(['period' => $p], ['starts_at' => $a, 'ends_at' => $b]);
            }
        });
        $this->info('Naya time table lag gaya (VI, VII, VIII).');

        return self::SUCCESS;
    }
}
