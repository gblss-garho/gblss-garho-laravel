<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Appreciation certificates for staff: fill a short form, print an A4 landscape certificate, keep a history. */
class AdminCertificateController extends Controller
{
    /** The table is created on first use, so no migration has to be run on the server. */
    private function ensureTable(): void
    {
        if (! Schema::hasTable('appreciation_certificates')) {
            Schema::create('appreciation_certificates', function ($t) {
                $t->id();
                $t->string('serial', 30)->index();
                $t->string('teacher_id', 32)->nullable();
                $t->string('recipient_name', 120);
                $t->string('designation', 120)->nullable();
                $t->string('title', 80)->default('Certificate of Appreciation');
                $t->text('reason');
                $t->date('issued_on');
                $t->timestamps();
            });
        }
    }

    public function index()
    {
        $this->ensureTable();

        return view('admin.certificates.index', [
            'teachers' => Teacher::orderBy('name')->get(['id', 'name', 'designation']),
            'items' => DB::table('appreciation_certificates')->orderByDesc('id')->limit(100)->get(),
        ]);
    }

    public function store(Request $r)
    {
        $this->ensureTable();
        $d = $r->validate([
            'teacher_id' => 'nullable|string|max:32',
            'recipient_name' => 'required|string|max:120',
            'designation' => 'nullable|string|max:120',
            'title' => 'required|string|max:80',
            'reason' => 'required|string|max:600',
            'issued_on' => 'required|date',
        ]);
        $year = date('Y', strtotime($d['issued_on']));
        $n = DB::table('appreciation_certificates')->whereYear('issued_on', $year)->count() + 1;
        $id = DB::table('appreciation_certificates')->insertGetId($d + [
            'serial' => sprintf('AC-%s-%03d', $year, $n), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect(route('admin.certificates.show', $id, false));
    }

    public function show(int $id)
    {
        $this->ensureTable();
        $c = DB::table('appreciation_certificates')->where('id', $id)->first();
        abort_unless($c, 404);

        return view('admin.certificates.print', ['c' => $c, 'info' => DB::table('school_info')->first()]);
    }

    public function destroy(int $id)
    {
        $this->ensureTable();
        DB::table('appreciation_certificates')->where('id', $id)->delete();

        return redirect(route('admin.certificates.index', [], false))->with('success', 'Certificate deleted. / سرٽيفڪيٽ ڊليٽ ٿيو.');
    }
}
