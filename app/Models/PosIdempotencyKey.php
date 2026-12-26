<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $created_at
 * @property Carbon|null $expires_at
 */
#[Fillable([
    'client_id',
    'endpoint',
    'idempotency_key',
    'request_hash',
    'response_status',
    'response_body',
    'created_at',
    'expires_at',
])]
class PosIdempotencyKey extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'response_status' => 'integer',
            'created_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
