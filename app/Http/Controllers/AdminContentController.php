<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminContentController extends Controller
{
    public function index()
    {
        $notices = DB::table('notices')->orderByDesc('date')->limit(50)->get();
        $events = DB::table('calendar_events')->orderByDesc('date')->limit(100)->get();

        return view('admin.content.index', compact('notices', 'events'));
    }

    public function addNotice(Request $request)
    {
        $d = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'type' => ['nullable', 'string', 'max:30'],
            'date' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date'],
            'pinned' => ['nullable', 'boolean'],
        ]);
        $now = now()->toDateTimeString();
        DB::table('notices')->insert([
            'id' => Str::random(8),
            'date' => ! empty($d['date']) ? $d['date'].' 00:00:00' : $now,
            'text' => $d['text'],
            'type' => $d['type'] ?: 'info',
            'pinned' => $request->boolean('pinned'),
            'expires_on' => $d['expires_on'] ?? null,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return redirect()->route('admin.content.index')->with('ok', 'Notice added. / نوٽيس شامل ٿيو.');
    }

    public function editNotice(string $id)
    {
        $notice = DB::table('notices')->where('id', $id)->first();
        abort_if(! $notice, 404);

        return view('admin.content.notice-edit', compact('notice'));
    }

    public function updateNotice(Request $request, string $id)
    {
        abort_if(! DB::table('notices')->where('id', $id)->exists(), 404);
        $d = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'type' => ['nullable', 'string', 'max:30'],
            'date' => ['required', 'date'],
            'expires_on' => ['nullable', 'date', 'after_or_equal:date'],
        ]);
        DB::table('notices')->where('id', $id)->update([
            'text' => $d['text'],
            'type' => $d['type'] ?: 'info',
            'date' => $d['date'].' 00:00:00',
            'pinned' => $request->boolean('pinned'),
            'expires_on' => $d['expires_on'] ?? null,
            'updated_at' => now()->toDateTimeString(),
        ]);

        return redirect()->route('admin.content.index')->with('ok', 'Notice updated. / نوٽيس اپڊيٽ ٿيو.');
    }

    public function togglePin(string $id)
    {
        $n = DB::table('notices')->where('id', $id)->first();
        abort_if(! $n, 404);
        DB::table('notices')->where('id', $id)->update(['pinned' => ! $n->pinned, 'updated_at' => now()->toDateTimeString()]);

        return redirect()->route('admin.content.index')->with('ok', $n->pinned ? 'Notice unpinned. / نوٽيس اڻ پن ٿيو.' : 'Notice pinned (stays on top). / نوٽيس پن ٿيو (سڀ کان مٿي رهندو).');
    }

    public function deleteNotice(string $id)
    {
        DB::table('notices')->where('id', $id)->delete();

        return redirect()->route('admin.content.index')->with('ok', 'Notice deleted. / نوٽيس ڊليٽ ٿيو.');
    }

    public function addEvent(Request $request)
    {
        $d = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'date' => ['required', 'date'],
            'type' => ['nullable', 'string', 'max:30'],
        ]);
        $now = now()->toDateTimeString();
        DB::table('calendar_events')->insert([
            'id' => Str::random(8),
            'date' => $d['date'],
            'title' => $d['title'],
            'type' => $d['type'] ?: 'event',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return redirect()->route('admin.content.index')->with('ok', 'Event added. / ايونٽ شامل ٿيو.');
    }

    public function editEvent(string $id)
    {
        $event = DB::table('calendar_events')->where('id', $id)->first();
        abort_if(! $event, 404);

        return view('admin.content.event-edit', compact('event'));
    }

    public function updateEvent(Request $request, string $id)
    {
        abort_if(! DB::table('calendar_events')->where('id', $id)->exists(), 404);
        $d = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'date' => ['required', 'date'],
            'type' => ['nullable', 'string', 'max:30'],
        ]);
        DB::table('calendar_events')->where('id', $id)->update([
            'title' => $d['title'], 'date' => $d['date'], 'type' => $d['type'] ?: 'event',
            'updated_at' => now()->toDateTimeString(),
        ]);

        return redirect()->route('admin.content.index')->with('ok', 'Event updated. / ايونٽ اپڊيٽ ٿيو.');
    }

    public function deleteEvent(string $id)
    {
        DB::table('calendar_events')->where('id', $id)->delete();

        return redirect()->route('admin.content.index')->with('ok', 'Event deleted. / ايونٽ ڊليٽ ٿيو.');
    }
}
