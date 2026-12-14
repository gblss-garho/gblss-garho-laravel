<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;

/** One notice for the parents of all active students: a list with a WhatsApp / SMS button per phone number. */
class AdminParentsNoticeController extends Controller
{
    public const DEFAULT_MESSAGE = "السلام عليڪم!\nگورنمينٽ بوائز لوئر سيڪنڊري اسڪول ڳاڙهو جا ٽرمينل امتحان سومر (7 ڊسمبر 2026) کان شروع ٿي رهيا آهن.\nمهرباني ڪري پنهنجن ٻارن کي وقت تي اسڪول موڪليو. امتحان ۾ غير حاضر شاگردن کي فيل قرار ڏنو ويندو.\nهيڊ ماستر، GBLSS گڙهو";

    /** 0300 1234567 / 923001234567 -> 923001234567, or null when it is not a mobile number. */
    public static function wa(?string $p): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $p);
        if (preg_match('/^03\d{9}$/', $d)) {
            return '92'.substr($d, 1);
        }
        if (preg_match('/^923\d{9}$/', $d)) {
            return $d;
        }

        return null;
    }

    public function index(Request $request)
    {
        $class = (string) $request->query('class', '');
        $classes = Student::where('passed_out', false)->distinct()->orderBy('class')->pluck('class');
        $students = Student::where('passed_out', false)
            ->when($class !== '', fn ($q) => $q->where('class', $class))
            ->orderBy('class')->orderByRaw('CAST(gr_number AS UNSIGNED)')->get();

        $rows = [];
        $bad = [];
        $noNumber = 0;
        foreach ($students as $s) {
            if (trim((string) $s->guardian_phone) === '') {
                $noNumber++;

                continue;
            }
            $wa = self::wa($s->guardian_phone);
            if (! $wa) {
                $bad[] = $s;

                continue;
            }
            $rows[$wa]['phone'] = $wa;
            $rows[$wa]['students'][] = $s;
        }

        return view('admin.parents-notice', [
            'rows' => array_values($rows), 'bad' => $bad, 'noNumber' => $noNumber, 'classes' => $classes,
            'selected' => $class, 'message' => self::DEFAULT_MESSAGE, 'total' => $students->count(),
        ]);
    }
}
