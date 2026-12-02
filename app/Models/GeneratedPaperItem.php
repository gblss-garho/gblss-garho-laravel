<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedPaperItem extends Model
{
    protected $fillable = [
        'generated_paper_id',
        'paper_question_id',
        'sort_order',
        'marks',
        'group_key',
    ];

    protected $casts = [
        'marks' => 'decimal:2',
    ];

    public function paper(): BelongsTo
    {
        return $this->belongsTo(GeneratedPaper::class, 'generated_paper_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(PaperQuestion::class, 'paper_question_id');
    }
}
