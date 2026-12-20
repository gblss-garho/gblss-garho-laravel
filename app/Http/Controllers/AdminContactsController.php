<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\SimpleXlsx;

/** Parents' contact directory of the active students, straight from the live student records. */
class AdminContactsController extends Controller
{
    private static function phone(?string $p): string
    {
        $p = trim((string) $p);
        $digits = preg_replace('/\D+/', '', $p);

        if (strlen($digits) === 12 && str_starts_with($digits, '92')) {
            return '0'.substr($digits, 2);      // the site stores 923001234567; show it as 03001234567
        }

        return strlen($digits) === 11 ? $digits : $p;
    }

    public function download()
    {
        $students = Student::query()->where('passed_out', false)
            ->orderBy('class')->orderByRaw('CAST(gr_number AS UNSIGNED)')->get();
        $with = $students->filter(fn ($s) => trim((string) $s->guardian_phone) !== '')->values();
        $without = $students->reject(fn ($s) => trim((string) $s->guardian_phone) !== '')->values();
        $byPhone = $with->groupBy(fn ($s) => self::phone($s->guardian_phone));

        $rows = [['SN', 'Class', 'Section', 'GR No.', 'Student Name', 'Father / Guardian', 'Contact Number', 'Remark']];
        foreach ($with as $i => $s) {
            $ph = self::phone($s->guardian_phone);
            $others = $byPhone[$ph]->where('id', '!=', $s->id);
            $remark = $others->isEmpty() ? '' : 'Same number: '.$others->pluck('name')->implode(', ').($others->every(fn ($o) => $o->father_name === $s->father_name) ? ' (same father)' : ' (different father, please verify)');
            $rows[] = [$i + 1, (string) $s->class, (string) $s->section, (int) $s->gr_number, (string) $s->name, (string) $s->father_name, $ph, $remark];
        }
        $miss = [['SN', 'Class', 'Section', 'GR No.', 'Student Name', 'Father / Guardian', 'Contact Number (likhen)']];
        foreach ($without as $i => $s) {
            $miss[] = [$i + 1, (string) $s->class, (string) $s->section, (int) $s->gr_number, (string) $s->name, (string) $s->father_name, ''];
        }
        $sum = [['Class', 'Active students', 'Has number / نمبر آهي', 'No number / نمبر ناهي']];
        foreach ($students->groupBy('class') as $class => $g) {
            $has = $g->filter(fn ($s) => trim((string) $s->guardian_phone) !== '')->count();
            $sum[] = [(string) $class, $g->count(), $has, $g->count() - $has];
        }
        $sum[] = ['Total', $students->count(), $with->count(), $without->count()];

        $path = tempnam(sys_get_temp_dir(), 'ct').'.xlsx';
        (new SimpleXlsx)
            ->sheet('Parents Contacts', $rows, [5, 8, 9, 9, 26, 30, 16, 50])
            ->sheet('Numbers missing', $miss, [5, 8, 9, 9, 26, 30, 24])
            ->sheet('Summary', $sum, [14, 18, 14, 16])
            ->save($path);

        return response()->download($path, 'GBLSS_Garho_Parents_Contacts_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend(true);
    }
}
