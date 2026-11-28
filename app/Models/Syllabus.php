<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Syllabus extends Model
{
    public const TERMS = ['Mid Term', 'Annual', 'Poora saal'];

    protected $table = 'syllabi';

    protected $guarded = [];
}
