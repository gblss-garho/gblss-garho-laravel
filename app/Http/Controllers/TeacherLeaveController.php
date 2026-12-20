<?php

namespace App\Http\Controllers;

use App\Services\LeaveBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TeacherLeaveController extends Controller
{
    public function index()
    {
        $t = auth()->user()->teacher;
        LeaveBalance::ensure();
        $items = $t ? DB::table('leave_requests')->where('teacher_id', $t->id)->orderByDesc('date')->limit(30)->get() : collect();
        $quotas = LeaveBalance::quotas();
        $year = (int) now()->year;
        $balance = $t ? LeaveBalance::rowsFor(LeaveBalance::used($year, $t->id)[$t->id] ?? [], $quotas) : [];
        $types = [];
        foreach (LeaveBalance::TYPES as $k => $v) {
            $types[$k] = [$v[0], $quotas[$k] ?? 0];
        }
        return view('teacher.leave', compact('items', 't', 'balance', 'types', 'year'));
    }

    public function store(Request $r)
    {
        $t = auth()->user()->teacher;
        abort_unless($t, 403);
        LeaveBalance::ensure();
        $d = $r->validate(['date' => 'required|date|after_or_equal:today', 'reason' => 'required|string|max:1000',
            'leave_type' => ['nullable', 'string', 'in:'.implode(',', array_keys(LeaveBalance::TYPES))]]);
        $extra = \Illuminate\Support\Facades\Schema::hasColumn('leave_requests', 'leave_type') ? ['leave_type' => $d['leave_type'] ?? LeaveBalance::DEFAULT] : [];
        DB::table('leave_requests')->insert($extra + [
            'id' => Str::random(12), 'teacher_id' => $t->id, 'teacher_name' => $t->name,
            'date' => $d['date'], 'reason' => $d['reason'], 'submitted_at' => now(),
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect()->route('teacher.leave.index')->with('ok', 'Request sent. / درخواست موڪلي وئي.');
    }
}
