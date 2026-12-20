<?php

namespace App\Http\Controllers;

use App\Models\DictionaryWord;
use Illuminate\Http\Request;

class AdminDictionaryController extends Controller
{
    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');
        $words = DictionaryWord::search($q)->paginate(40)->withQueryString();
        $cats = DictionaryWord::distinct()->orderBy('cat')->pluck('cat');

        return view('admin.dictionary', compact('words', 'cats', 'q'));
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'en' => 'required|string|max:120', 'ur' => 'nullable|string|max:200', 'sd' => 'nullable|string|max:200', 'cat' => 'nullable|string|max:60',
        ]);
        $w = DictionaryWord::updateOrCreate(['en' => trim($d['en'])], ['ur' => trim($d['ur'] ?? ''), 'sd' => trim($d['sd'] ?? ''), 'cat' => trim($d['cat'] ?? '') ?: 'General']);

        return back()->with('success', '"'.$w->en.'" saved. / محفوظ ٿيو.');
    }

    public function update(Request $request, DictionaryWord $word)
    {
        $d = $request->validate([
            'en' => 'required|string|max:120|unique:dictionary_words,en,'.$word->id,
            'ur' => 'nullable|string|max:200', 'sd' => 'nullable|string|max:200', 'cat' => 'nullable|string|max:60',
        ]);
        $word->update(['en' => trim($d['en']), 'ur' => trim($d['ur'] ?? ''), 'sd' => trim($d['sd'] ?? ''), 'cat' => trim($d['cat'] ?? '') ?: 'General']);

        return back()->with('success', '"'.$word->en.'" updated. / اپڊيٽ ٿيو.');
    }

    public function destroy(DictionaryWord $word)
    {
        $word->delete();

        return back()->with('success', 'Word deleted. / لفظ ڊليٽ ٿيو.');
    }

    /** Paste many words, one per line:  English | Urdu | Sindhi | Category  (Category optional). */
    public function import(Request $request)
    {
        $request->validate(['lines' => 'required|string|max:200000']);
        $added = 0;
        $bad = 0;
        foreach (preg_split('/\R/u', $request->input('lines')) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $p = array_map('trim', preg_split('/\s*[|\t]\s*/u', $line));
            if (count($p) < 3 || $p[0] === '') {
                $bad++;

                continue;
            }
            DictionaryWord::updateOrCreate(['en' => mb_substr($p[0], 0, 120)], ['ur' => mb_substr($p[1], 0, 200), 'sd' => mb_substr($p[2], 0, 200), 'cat' => mb_substr($p[3] ?? '', 0, 60) ?: 'General']);
            $added++;
        }

        return back()->with('success', $added.' words saved / لفظ محفوظ ٿيا'.($bad ? ", $bad lines not understood (3 parts needed: English | Urdu | Sindhi) / سٽون سمجهه ۾ نه آيون (3 حصا گهرجن: English | Urdu | Sindhi)." : '.'));
    }
}
