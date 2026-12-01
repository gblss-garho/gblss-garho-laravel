<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeneratedPaper extends Model
{
    protected $fillable = [
        'class_name',
        'subject',
        'medium',
        'direction',
        'teacher_id',
        'exam_title',
        'version_label',
        'exam_date',
        'duration',
        'total_marks',
        'passing_marks',
        'instructions',
        'layout',
    ];

    protected $casts = [
        'exam_date' => 'date',
        'total_marks' => 'decimal:2',
        'passing_marks' => 'decimal:2',
        'layout' => 'array',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(GeneratedPaperItem::class)->orderBy('sort_order');
    }
}
