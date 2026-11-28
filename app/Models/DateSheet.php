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
}
