<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'date',
    'locale',
    'device_type',
    'views_count',
    'unique_visitors_count',
])]
class AnalyticsDailyTraffic extends Model
{
    public $timestamps = false;

    protected $table = 'analytics_daily_traffic';

    /** @var array<string, string> */
    protected $casts = [
        'date' => 'date',
        'views_count' => 'integer',
        'unique_visitors_count' => 'integer',
    ];
}
