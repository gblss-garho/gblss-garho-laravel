<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonPlan extends Model
{
    protected $fillable = [
        'user_id', 'teacher_name', 'class_name', 'subject', 'plan_date', 'topic', 'duration',
        'slos', 'materials', 'introduction', 'activities', 'assessment', 'homework', 'reflection',
    ];

    protected function casts(): array
    {
        return ['plan_date' => 'date'];
    }
}
