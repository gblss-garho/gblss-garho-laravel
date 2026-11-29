<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DateSheetEntry extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['paper_date' => 'date'];
    }

    public function sheet()
    {
        return $this->belongsTo(DateSheet::class, 'date_sheet_id');
    }
}
