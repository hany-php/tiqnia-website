<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'phone',
    'email',
    'service_slug',
    'message',
    'locale',
    'status',
    'admin_notes',
    'email_sent_at',
    'consent_accepted_at',
])]
class Inquiry extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InquiryStatus::class,
            'email_sent_at' => 'datetime',
            'consent_accepted_at' => 'datetime',
        ];
    }
}
