<?php

namespace App\Http\Controllers;

use App\Services\LeaveBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminLeaveController extends Controller
{
    public function index()
    {
        LeaveBalance::ensure();
        $items = DB::table('leave_requests')->orderByRaw("case status when 'pending' then 0 else 1 end")->orderByDesc('date')->limit(100)->get();
        return view('admin.leave', ['items' => $items, 'types' => LeaveBalance::TYPES]);
    }

    public function update(Request $r, string $id)
    {
        LeaveBalance::ensure();
        $d = $r->validate(['status' => 'required|in:approved,rejected,pending', 'leave_type' => ['nullable', 'string', 'in:'.implode(',', array_keys(LeaveBalance::TYPES))]]);
        $upd = ['status' => $d['status'], 'updated_at' => now()];
        if (! empty($d['leave_type']) && \Illuminate\Support\Facades\Schema::hasColumn('leave_requests', 'leave_type')) {
            $upd['leave_type'] = $d['leave_type'];
        }
        DB::table('leave_requests')->where('id', $id)->update($upd);
        return redirect()->route('admin.leave.index')->with('ok', 'Status changed. / حالت بدلجي وئي.');
    }
}
