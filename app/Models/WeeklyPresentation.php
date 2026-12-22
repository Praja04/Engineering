<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyPresentation extends Model
{
    protected $table = 'weekly_presentations';

    protected $fillable = [
        'title',
        'period_start',
        'period_end',
        'week_label',
        'deck_json',
        'created_by',
        'created_by_name',
    ];

    protected $casts = [
        'period_start' => 'date:Y-m-d',
        'period_end' => 'date:Y-m-d',
        'deck_json' => 'array',
    ];
}
