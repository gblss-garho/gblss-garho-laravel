<?php

namespace App\Http\Controllers;

use App\Support\WordOfTheDay;

class WordOfTheDayController extends Controller
{
    public function show()
    {
        $word = WordOfTheDay::today();
        // wrong choices for the little quizzes: other words' synonyms / words (never the answer itself)
        $others = collect(WordOfTheDay::all())->reject(fn ($w) => $w['word'] === $word['word'])->values();
        $seed = crc32($word['date']);
        mt_srand($seed);
        $pick = fn (string $key) => $others->pluck($key)->reject(fn ($v) => $v === '-' || strcasecmp($v, $word[$key] ?? '') === 0)->unique()->shuffle()->take(3)->values()->all();
        $words = $pick('word');
        $syns = $pick('synonym');
        mt_srand();

        return view('pages.word-of-the-day', ['w' => $word, 'wrongWords' => $words, 'wrongSyns' => $syns]);
    }
}
