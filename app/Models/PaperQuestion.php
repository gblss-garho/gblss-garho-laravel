<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaperQuestion extends Model
{
    protected $fillable = [
        'class_name',
        'subject',
        'paper_chapter_id',
        'teacher_id',
        'type',
        'difficulty',
        'source',
        'question_text',
        'options',
        'correct_answer',
        'default_marks',
    ];

    protected $casts = [
        'options' => 'array',
        'default_marks' => 'decimal:2',
    ];

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(PaperChapter::class, 'paper_chapter_id');
    }
}
