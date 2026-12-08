<?php

namespace App\Http\Controllers;

use App\Models\DictionaryWord;
use Illuminate\Http\Request;

class DictionaryController extends Controller
{
    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');
        $cat = (string) $request->query('cat', 'All');
        $letter = strtoupper((string) $request->query('letter', ''));
        $letter = preg_match('/^[A-Z]$/', $letter) ? $letter : '';
        $words = DictionaryWord::search($q, $cat, $letter)->paginate(60)->withQueryString();
        $counts = DictionaryWord::selectRaw('UPPER(SUBSTR(en, 1, 1)) as l, COUNT(*) as c')->groupBy('l')->pluck('c', 'l');
        $cats = DictionaryWord::distinct()->orderBy('cat')->pluck('cat');
        $total = DictionaryWord::count();

        return view('pages.dictionary', compact('words', 'cats', 'q', 'cat', 'total', 'letter', 'counts'));
    }
}
