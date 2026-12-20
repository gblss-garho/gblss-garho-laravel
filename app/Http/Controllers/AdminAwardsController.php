<?php

namespace App\Http\Controllers;

use App\Services\MonthlyAwards;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Student / Teacher of the Month: see the ranking, pick a different winner, hide or recompute. */
class AdminAwardsController extends Controller
{
    private function month(Request $r): string
    {
        $m = (string) $r->input('month', '');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : MonthlyAwards::previousMonth();
    }

    public function index(Request $request, MonthlyAwards $awards)
    {
        $month = $this->month($request);
        $awards->compute($month);
        $cand = ['student' => array_slice($awards->studentCandidates($month), 0, 10), 'teacher' => array_slice($awards->teacherCandidates($month), 0, 10)];
        $current = DB::table('monthly_awards')->where('month', $month)->get()->keyBy('kind');

        return view('admin.awards', [
            'month' => $month, 'label' => Carbon::createFromFormat('Y-m-d', $month.'-01')->format('F Y'),
            'cand' => $cand, 'current' => $current, 'min' => MonthlyAwards::MIN_DAYS,
        ]);
    }

    public function pick(Request $request, MonthlyAwards $awards)
    {
        \Illuminate\Support\Facades\Cache::forget('home:data');
        $d = $request->validate(['kind' => 'required|in:student,teacher', 'id' => 'required|string']);
        $month = $this->month($request);
        $list = $d['kind'] === 'student' ? $awards->studentCandidates($month) : $awards->teacherCandidates($month);
        $c = collect($list)->firstWhere('id', $d['id']);
        abort_unless($c, 404);
        $hidden = (bool) DB::table('monthly_awards')->where('kind', $d['kind'])->where('month', $month)->value('hidden');
        $awards->save($d['kind'], $month, $c, true, $hidden);
        Cache::forget('awards:checked:'.$month);

        return back()->with('success', $c['name'].' ko '.$month.' ka winner bana diya.');
    }

    public function hide(Request $request)
    {
        \Illuminate\Support\Facades\Cache::forget('home:data');
        $d = $request->validate(['kind' => 'required|in:student,teacher']);
        $month = $this->month($request);
        $row = DB::table('monthly_awards')->where('kind', $d['kind'])->where('month', $month)->first();
        abort_unless($row, 404);
        DB::table('monthly_awards')->where('id', $row->id)->update(['hidden' => ! $row->hidden]);

        return back()->with('success', $row->hidden ? 'Will be shown on the home page again. / هوم پيج تي ٻيهر ڏيکاريو ويندو.' : 'Hidden from the home page. / هوم پيج تان لڪايو ويو.');
    }

    public function recompute(Request $request, MonthlyAwards $awards)
    {
        $month = $this->month($request);
        DB::table('monthly_awards')->where('month', $month)->delete();
        $awards->compute($month);
        Cache::forget('awards:checked:'.$month);

        return back()->with('success', 'Recalculated. / ٻيهر حساب ٿي ويو.');
    }
}
