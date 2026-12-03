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
            'papers' => \App\Models\DateSheet::upcoming(null, 6),
            'awards' => app(\App\Services\MonthlyAwards::class)->forHome(),
            'wotd' => \App\Support\WordOfTheDay::today(),
            'photos' => DB::table('gallery')->orderByDesc('created_at')->limit(8)->get(),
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
