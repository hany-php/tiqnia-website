<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'date',
    'source_category',
    'source_host',
    'visits_count',
])]
class AnalyticsDailyReferrer extends Model
{
    public $timestamps = false;

    protected $table = 'analytics_daily_referrers';

    /** @var array<string, string> */
    protected $casts = [
        'date' => 'date',
        'visits_count' => 'integer',
    ];
}
