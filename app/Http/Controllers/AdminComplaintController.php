<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;

class AdminComplaintController extends Controller
{
    public function index(Request $r)
    {
        $status = (string) $r->query('status', '');
        $kind = (string) $r->query('kind', '');

        $items = Complaint::query()
            ->when(array_key_exists($status, Complaint::STATUSES), fn ($q) => $q->where('status', $status))
            ->when(array_key_exists($kind, Complaint::KINDS), fn ($q) => $q->where('kind', $kind))
            ->orderByRaw("case status when 'new' then 0 when 'review' then 1 else 2 end")
            ->orderByDesc('id')->paginate(30)->withQueryString();

        $counts = Complaint::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.complaints.index', compact('items', 'counts', 'status', 'kind'));
    }

    public function show(int $id)
    {
        return view('admin.complaints.show', ['c' => Complaint::findOrFail($id)]);
    }

    public function update(Request $r, int $id)
    {
        $c = Complaint::findOrFail($id);
        $d = $r->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(Complaint::STATUSES))],
            'reply' => ['nullable', 'string', 'max:1500'],
            'internal_note' => ['nullable', 'string', 'max:1500'],
        ]);

        $c->status = $d['status'];
        $c->reply = filled($d['reply'] ?? null) ? trim($d['reply']) : null;
        $c->internal_note = filled($d['internal_note'] ?? null) ? trim($d['internal_note']) : null;
        $c->resolved_at = $d['status'] === 'resolved' ? ($c->resolved_at ?? now()) : null;
        $c->save();

        return redirect(route('admin.complaints.show', $c->id, false))->with('ok', 'Updated. / اپڊيٽ ٿي ويو.');
    }

    public function destroy(int $id)
    {
        Complaint::findOrFail($id)->delete();

        return redirect(route('admin.complaints.index', [], false))->with('ok', 'Deleted. / ڊليٽ ٿي ويو.');
    }
}
