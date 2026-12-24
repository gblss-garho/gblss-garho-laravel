<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class PublicHomeController extends Controller
{
    public function index()
    {
        // The home page is the busiest page; its data changes slowly, so build it once and reuse for 2 minutes
        $ttl = (int) env('HOME_CACHE_TTL', 120);
        $data = $ttl > 0 ? \Illuminate\Support\Facades\Cache::remember('home:data', $ttl, fn () => $this->data()) : $this->data();

        return view('pages.home', ['festive' => $this->festive()] + $data);
    }

    private function data(): array
    {
        $classes = ['VI', 'VII', 'VIII'];
        $counts = DB::table('students')->where('passed_out', false)->whereIn('class', $classes)
            ->selectRaw('class, count(*) as c')->groupBy('class')->pluck('c', 'class');

        return [
            'info' => DB::table('school_info')->where('id', 1)->first(),
            'students' => DB::table('students')->where('passed_out', false)->count(),
            'teachers' => DB::table('teachers')->count(),
            'team' => DB::table('teachers')->select('name', 'designation', 'subject', 'photo_url', 'intro_line')->orderBy('name')->limit(6)->get(),
            'classCounts' => collect($classes)->mapWithKeys(fn ($c) => [$c => (int) ($counts[$c] ?? 0)]),
            'notices' => \App\Models\Notice::active()->orderByDesc('pinned')->orderByDesc('date')->limit(4)->get(),
            'events' => DB::table('calendar_events')->whereDate('date', '>=', now()->toDateString())->orderBy('date')->limit(4)->get(),
            'nextHoliday' => DB::table('calendar_events')->where('type', 'holiday')->whereDate('date', '>=', now()->toDateString())->orderBy('date')->first(),
            'attToday' => $this->attendanceToday(),
            'papers' => \App\Models\DateSheet::upcoming(null, 6),
            'awards' => app(\App\Services\MonthlyAwards::class)->forHome(),
            'wotd' => \App\Support\WordOfTheDay::today(),
            'photos' => DB::table('gallery')->orderByDesc('created_at')->limit(8)->get(),
        ];
    }

    /** School-wide attendance of today (counts only, no names). Null until some class has been marked. */
    private function attendanceToday(): ?array
    {
        $today = now()->toDateString();
        $rows = DB::table('attendance_marks')
            ->join('attendance_records', 'attendance_records.id', '=', 'attendance_marks.attendance_record_id')
            ->where('attendance_records.date', 'like', $today.'%')
            ->selectRaw('attendance_marks.status as s, count(*) as c')
            ->groupBy('attendance_marks.status')->pluck('c', 's');

        // same rule as the parent portal: P (present) and L (leave) both count as present
        $present = (int) ($rows['P'] ?? 0) + (int) ($rows['L'] ?? 0);
        $absent = (int) ($rows['A'] ?? 0);
        $total = $present + $absent;
        if ($total === 0) {
            return null;
        }

        return [
            'present' => $present,
            'absent' => $absent,
            'percent' => (int) round($present / $total * 100),
            'classes' => (int) DB::table('attendance_records')->where('date', 'like', $today.'%')->distinct()->count('class_name'),
        ];
    }

    /** Which festive theme (if any) the home page should wear today. */
    private function festive(): ?string
    {
        $force = request()->query('festive');
        if ($force === 'off') {
            return null;
        }
        if ($force === 'sindhi') {
            return 'sindhi';
        }
        $today = now()->toDateString();
        $w = config('festive.sindhi');

        return ($today >= $w['from'] && $today <= $w['to']) ? 'sindhi' : null;
    }
}
