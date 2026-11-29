<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaperChapter extends Model
{
    protected $fillable = [
        'class_name',
        'subject',
        'medium',
        'direction',
        'chapter_number',
        'title',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(PaperQuestion::class);
    }
}
