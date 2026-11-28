<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;

/** Public side: send a complaint/suggestion, get a tracking code, check its status later. */
class ComplaintController extends Controller
{
    public function create()
    {
        return view('pages.complaints', ['kinds' => Complaint::KINDS, 'categories' => Complaint::CATEGORIES]);
    }

    public function store(Request $r)
    {
        // Honeypot: real people never fill the hidden "website" field.
        if ($r->filled('website')) {
            return redirect(route('public.complaints', [], false));
        }

        $d = $r->validate([
            'kind' => ['required', 'in:'.implode(',', array_keys(Complaint::KINDS))],
            'category' => ['required', 'in:'.implode(',', Complaint::CATEGORIES)],
            'name' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $c = Complaint::create([
            'code' => Complaint::newCode(),
            'kind' => $d['kind'], 'category' => $d['category'],
            'name' => filled($d['name'] ?? null) ? trim($d['name']) : null,
            'phone' => filled($d['phone'] ?? null) ? trim($d['phone']) : null,
            'message' => trim($d['message']),
        ]);

        return redirect(route('public.complaints.track', ['code' => $c->code], false))->with('submitted', true);
    }

    public function track(Request $r)
    {
        $raw = trim((string) $r->query('code', ''));
        $complaint = $raw !== '' ? Complaint::where('code', Complaint::normalizeCode($raw))->first() : null;

        return view('pages.complaint-track', ['complaint' => $complaint, 'searched' => $raw !== '', 'code' => $raw]);
    }
}
