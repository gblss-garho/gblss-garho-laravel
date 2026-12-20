<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TimetableEntry;
use App\Services\SchoolScheduleService;
use App\Services\TimetableService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Relief roster: when a teacher is away, their timetable periods are covered by free teachers.
 * Suggestions prefer the same subject, then whoever has done the fewest relief duties this month.
 */
class AdminReliefController extends Controller
{
    /** The table is created on first use, so no migration has to be run on the server. */
    private function ensureTable(): void
    {
        if (! Schema::hasTable('relief_assignments')) {
            Schema::create('relief_assignments', function ($t) {
                $t->id();
                $t->date('date')->index();
                $t->unsignedTinyInteger('period');
                $t->string('class_name', 30);
                $t->string('subject', 60)->nullable();
                $t->string('absent_teacher_id', 32);
                $t->string('relief_teacher_id', 32)->nullable();
                $t->timestamps();
                $t->unique(['date', 'period', 'class_name']);
            });
        }
    }

    private function dateFrom(Request $r): Carbon
    {
        $v = (string) ($r->input('date') ?: $r->query('date', ''));
        try {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? Carbon::parse($v)->startOfDay() : Carbon::today();
        } catch (\Throwable $e) {
            return Carbon::today();
        }
    }

    private function build(Request $request, TimetableService $tt, SchoolScheduleService $sch): array
    {
        $this->ensureTable();
        $now = Carbon::now();
        $date = $this->dateFrom($request);
        $ds = $date->toDateString();
        $day = $date->dayOfWeekIso;
        $hasTT = isset(TimetableService::DAYS[$day]);

        $teachers = Teacher::orderBy('name')->get(['id', 'name', 'subject', 'designation']);
        $byId = $teachers->keyBy('id');
        $entries = $hasTT ? TimetableEntry::where('day', $day)->get() : collect();

        $busy = [];
        foreach ($entries as $e) {
            if ($e->teacher_id) {
                $busy[(int) $e->period][$e->teacher_id] = true;
            }
        }

        // Who is away: approved leave, or no check-in once the morning is over.
        $leaveIds = DB::table('leave_requests')->where('status', 'approved')->whereDate('date', $ds)->pluck('teacher_id')->filter()->all();
        $checked = TeacherAttendance::whereDate('date', $ds)->whereNotNull('check_in_at')->pluck('teacher_id')->all();
        $morningOver = $date->lt($now->copy()->startOfDay()) || ($date->isSameDay($now) && $now->hour >= 10);
        $reason = [];
        foreach ($teachers as $t) {
            if (in_array($t->id, $leaveIds, true)) {
                $reason[$t->id] = 'leave';
            } elseif ($morningOver && $sch->isSchoolDay($date) && ! in_array($t->id, $checked, true)) {
                $reason[$t->id] = 'nocheck';
            }
        }

        $saved = DB::table('relief_assignments')->where('date', $ds)->get()->keyBy(fn ($r) => $r->period.'|'.$r->class_name);
        if ($request->query('go')) {
            $absent = array_values(array_intersect((array) $request->query('absent', []), $teachers->pluck('id')->all()));
        } elseif ($saved->isNotEmpty()) {
            $absent = $saved->pluck('absent_teacher_id')->unique()->values()->all();
        } else {
            $absent = array_keys($reason);
        }

        // Relief duties already done this month (not counting this date), for fair sharing.
        $load = DB::table('relief_assignments')->whereBetween('date', [$date->copy()->startOfMonth()->toDateString(), $date->copy()->endOfMonth()->toDateString()])
            ->where('date', '!=', $ds)->whereNotNull('relief_teacher_id')->selectRaw('relief_teacher_id, count(*) c')->groupBy('relief_teacher_id')->pluck('c', 'relief_teacher_id')->all();

        $periods = $tt->periods();
        $needs = [];
        foreach ($entries->whereIn('teacher_id', $absent)->sortBy(fn ($e) => sprintf('%02d-%s', $e->period, $e->class_name)) as $e) {
            $p = (int) $e->period;
            $options = $teachers->filter(fn ($t) => ! isset($busy[$p][$t->id]) && ! in_array($t->id, $absent, true))->values();
            $needs[] = [
                'period' => $p, 'time' => trim(($periods[$p]['starts_at'] ?? '').' - '.($periods[$p]['ends_at'] ?? ''), ' -'),
                'class' => $e->class_name, 'subject' => $e->subject, 'absent' => $byId->get($e->teacher_id),
                'options' => $options, 'chosen' => null, 'saved' => false,
            ];
        }

        $used = [];
        foreach ($needs as $i => $n) {
            $key = $n['period'].'|'.$n['class'];
            $s = $saved->get($key);
            if ($s && $s->absent_teacher_id === $n['absent']?->id) {
                $needs[$i]['chosen'] = $s->relief_teacher_id;
                $needs[$i]['saved'] = true;
                if ($s->relief_teacher_id) {
                    $used[$n['period']][$s->relief_teacher_id] = true;
                    $load[$s->relief_teacher_id] = ($load[$s->relief_teacher_id] ?? 0) + 1;
                }
            }
        }
        foreach ($needs as $i => $n) {
            if ($n['saved']) {
                continue;
            }
            $subj = mb_strtolower(trim((string) $n['subject']));
            $cands = $n['options']->reject(fn ($t) => isset($used[$n['period']][$t->id]))
                ->sortBy(fn ($t) => [mb_strtolower(trim((string) $t->subject)) === $subj ? 0 : 1, $load[$t->id] ?? 0, $t->name])->values();
            $pick = $cands->first();
            if ($pick) {
                $needs[$i]['chosen'] = $pick->id;
                $used[$n['period']][$pick->id] = true;
                $load[$pick->id] = ($load[$pick->id] ?? 0) + 1;
            }
        }

        $month = DB::table('relief_assignments')->whereBetween('date', [$date->copy()->startOfMonth()->toDateString(), $date->copy()->endOfMonth()->toDateString()])
            ->whereNotNull('relief_teacher_id')->selectRaw('relief_teacher_id, count(*) c')->groupBy('relief_teacher_id')->orderByDesc('c')->pluck('c', 'relief_teacher_id')->all();

        return [
            'date' => $ds, 'dateLabel' => $date->format('d M Y'), 'dayName' => $hasTT ? TimetableService::DAYS[$day] : $date->format('l'),
            'hasTT' => $hasTT, 'teachers' => $teachers, 'byId' => $byId, 'absent' => $absent, 'reason' => $reason, 'needs' => $needs,
            'month' => $month, 'monthLabel' => $date->format('F Y'), 'savedAny' => $saved->isNotEmpty(),
            'school' => DB::table('school_info')->first(),
        ];
    }

    public function index(Request $request, TimetableService $tt, SchoolScheduleService $sch)
    {
        return view('admin.relief.index', $this->build($request, $tt, $sch));
    }

    public function print(Request $request, TimetableService $tt, SchoolScheduleService $sch)
    {
        return view('admin.relief.print', $this->build($request, $tt, $sch));
    }

    public function save(Request $request)
    {
        $this->ensureTable();
        $date = $this->dateFrom($request);
        $ds = $date->toDateString();
        $day = $date->dayOfWeekIso;
        abort_unless(isset(TimetableService::DAYS[$day]), 422, 'No timetable on weekends. / هفتيوار موڪل تي ٽائيم ٽيبل ناهي.');

        $rows = (array) $request->input('rows', []);
        $entries = TimetableEntry::where('day', $day)->get();
        $lookup = $entries->keyBy(fn ($e) => $e->period.'|'.$e->class_name);
        $busy = [];
        foreach ($entries as $e) {
            if ($e->teacher_id) {
                $busy[(int) $e->period][$e->teacher_id] = true;
            }
        }
        $valid = Teacher::pluck('id')->all();

        $insert = [];
        $taken = [];
        foreach ($rows as $r) {
            $p = (int) ($r['period'] ?? 0);
            $class = (string) ($r['class'] ?? '');
            $e = $lookup->get($p.'|'.$class);
            if (! $e || ! $e->teacher_id) {
                continue;
            }
            $relief = (string) ($r['relief'] ?? '');
            if ($relief !== '') {
                if (! in_array($relief, $valid, true)) {
                    return back()->withErrors(['relief' => 'Invalid relief teacher. / ريليف استاد غلط آهي.'])->withInput();
                }
                if (isset($busy[$p][$relief])) {
                    return back()->withErrors(['relief' => "In period $p a selected teacher is already in class. / پيريڊ $p ۾ هڪ چونڊيل استاد اڳ ۾ ئي ڪلاس ۾ آهي."])->withInput();
                }
                if (isset($taken[$p][$relief])) {
                    return back()->withErrors(['relief' => "In period $p one teacher cannot be in two places. / پيريڊ $p ۾ هڪ ئي استاد ٻن هنڌن تي نٿو ٿي سگهي."])->withInput();
                }
                $taken[$p][$relief] = true;
            }
            $insert[] = ['date' => $ds, 'period' => $p, 'class_name' => $class, 'subject' => $e->subject, 'absent_teacher_id' => $e->teacher_id,
                'relief_teacher_id' => $relief === '' ? null : $relief, 'created_at' => now(), 'updated_at' => now()];
        }

        DB::transaction(function () use ($ds, $insert) {
            DB::table('relief_assignments')->where('date', $ds)->delete();
            if ($insert) {
                DB::table('relief_assignments')->insert($insert);
            }
        });

        return redirect(route('admin.relief', ['date' => $ds], false))->with('success', 'Relief roster saved. / ريليف روسٽر محفوظ ٿيو.');
    }
}
