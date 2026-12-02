<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A saved paper layout: how many questions of each type, plus title, time and language. */
class PaperFormat extends Model
{
    protected $guarded = [];

    protected $casts = ['counts' => 'array', 'question_ids' => 'array', 'layout' => 'array'];

    /** A past paper kept as reference: its own questions, in order. */
    public function hasReference(): bool
    {
        return ! empty($this->question_ids);
    }

    /** "5 MCQ + 4 Short" style summary. */
    public function summary(): string
    {
        return \App\Support\PaperFormats::describe((array) $this->counts);
    }
}
