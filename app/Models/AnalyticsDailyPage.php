<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'date',
    'entity_type',
    'entity_id',
    'path',
    'views_count',
    'unique_visitors_count',
])]
class AnalyticsDailyPage extends Model
{
    public $timestamps = false;

    protected $table = 'analytics_daily_pages';

    /** @var array<string, string> */
    protected $casts = [
        'date' => 'date',
        'entity_id' => 'integer',
        'views_count' => 'integer',
        'unique_visitors_count' => 'integer',
    ];
}
