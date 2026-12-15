<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'date',
    'event_name',
    'locale',
    'events_count',
])]
class AnalyticsDailyEvent extends Model
{
    public $timestamps = false;

    protected $table = 'analytics_daily_events';

    /** @var array<string, string> */
    protected $casts = [
        'date' => 'date',
        'events_count' => 'integer',
    ];
}
