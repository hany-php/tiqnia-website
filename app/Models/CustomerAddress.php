<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id',
    'label',
    'recipient_name',
    'phone',
    'city',
    'address_line',
    'notes',
    'is_default',
])]
class CustomerAddress extends Model
{
    public const MAX_PER_CUSTOMER = 5;

    /** @var array<string, string> */
    protected $casts = [
        'customer_id' => 'integer',
        'is_default' => 'boolean',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function formattedFullAddress(): string
    {
        $parts = array_filter([
            trim($this->city),
            trim($this->address_line),
            $this->notes !== null && trim($this->notes) !== '' ? '('.trim($this->notes).')' : null,
        ], static fn (?string $v): bool => $v !== null && $v !== '');

        return implode(' — ', $parts);
    }
}
