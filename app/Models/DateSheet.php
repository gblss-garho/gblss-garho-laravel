<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DateSheet extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    public function entries()
    {
        return $this->hasMany(DateSheetEntry::class)->orderBy('paper_date')->orderBy('id');
    }

    /**
     * Papers still to come (today included) from PUBLISHED date sheets, soonest first.
     * $classes: null = every class, or an array like ['VII'].
     */
    public static function upcoming(?array $classes = null, int $limit = 6)
    {
        return DateSheetEntry::with('sheet')
            ->whereHas('sheet', fn ($q) => $q->where('published', true))
            ->whereDate('paper_date', '>=', now('Asia/Karachi')->toDateString())
            ->when($classes, fn ($q) => $q->whereIn('class_name', $classes))
            ->orderBy('paper_date')->orderBy('class_name')->orderBy('id')
            ->limit($limit)->get();
    }
}
