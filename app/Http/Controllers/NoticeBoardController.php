<?php

namespace App\Http\Controllers;

use App\Models\Notice;

class NoticeBoardController extends Controller
{
    public function index()
    {
        $active = Notice::active()->orderByDesc('pinned')->orderByDesc('date')->get();

        return view('pages.notices', [
            'pinned' => $active->where('pinned', true)->values(),
            'recent' => $active->where('pinned', false)->values(),
            'archive' => Notice::expired()->orderByDesc('date')->paginate(15),
        ]);
    }
}
