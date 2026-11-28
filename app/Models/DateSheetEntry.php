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
}
