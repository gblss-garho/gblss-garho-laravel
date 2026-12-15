<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Services\LeaveBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Leave balance of every teacher for a calendar year, one printable statement per teacher, and the yearly quotas. */
class AdminLeaveBalanceController extends Controller
{
    private function year(Request $r): int
    {
        $y = (int) $r->query('year', now()->year);

        return $y >= 2020 && $y <= 2100 ? $y : (int) now()->year;
    }

    public function index(Request $request)
    {
        LeaveBalance::ensure();
        $year = $this->year($request);

        return view('admin.leave-balance.index', [
            'year' => $year,
            'teachers' => Teacher::orderBy('name')->get(['id', 'name', 'designation']),
            'used' => LeaveBalance::used($year),
            'quotas' => LeaveBalance::quotas(),
            'types' => LeaveBalance::TYPES,
            'core' => LeaveBalance::CORE,
        ]);
    }

    public function show(Request $request, string $id)
    {
        LeaveBalance::ensure();
        $year = $this->year($request);
        $t = Teacher::findOrFail($id);
        $quotas = LeaveBalance::quotas();
        $used = LeaveBalance::used($year, $t->id)[$t->id] ?? [];
        $rows = LeaveBalance::rowsFor($used, $quotas);
        $taken = DB::table('leave_requests')->where('teacher_id', $t->id)->where('status', 'approved')
            ->whereBetween('date', [$year.'-01-01', $year.'-12-31'])->orderBy('date')->get();

        return view('admin.leave-balance.statement', [
            't' => $t, 'year' => $year, 'rows' => $rows, 'taken' => $taken,
            'total' => array_sum(array_column($rows, 'total')),
            'usedTotal' => array_sum(array_map(fn ($r) => $r['total'] > 0 ? $r['used'] : 0, $rows)),
            'optional' => array_sum(array_map(fn ($r) => $r['total'] > 0 ? 0 : $r['used'], $rows)),
            'school' => DB::table('school_info')->first(),
        ]);
    }

    public function quotas(Request $request)
    {
        LeaveBalance::ensure();
        $in = (array) $request->input('quota', []);
        foreach (array_keys(LeaveBalance::TYPES) as $i => $name) {
            if (! array_key_exists($i, $in)) {
                continue;
            }
            $v = max(0, min(5000, (int) $in[$i]));
            DB::table('leave_quotas')->updateOrInsert(['leave_type' => $name], ['total' => $v, 'updated_at' => now(), 'created_at' => now()]);
        }

        return redirect(route('admin.leave-balance', [], false))->with('success', 'Leave quotas save ho gaye.');
    }
}
