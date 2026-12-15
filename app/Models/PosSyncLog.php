<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'mode',
    'source_ip_hash',
    'status',
    'total_items',
    'updated_count',
    'unmatched_count',
    'unmatched_barcodes_sample',
    'duration_ms',
    'created_at',
])]
class PosSyncLog extends Model
{
    public $timestamps = false;

    /** @var array<string, string> */
    protected $casts = [
        'total_items' => 'integer',
        'updated_count' => 'integer',
        'unmatched_count' => 'integer',
        'unmatched_barcodes_sample' => 'array',
        'duration_ms' => 'integer',
        'created_at' => 'datetime',
    ];
}
