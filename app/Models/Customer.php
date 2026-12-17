<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Mail\CustomerPasswordResetMail;
use App\Services\MailConfigManager;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;

/**
 * Isolated storefront Customer account model (`customers` table, `customer` guard).
 * Strictly separated from admin `User` (`users` table, `web` guard) so a customer
 * can never access Filament `/admin` under any circumstance.
 */
#[Fillable([
    'name',
    'phone',
    'email',
    'email_verified_at',
    'password',
    'locale',
    'is_active',
    'consent_accepted_at',
    'last_login_at',
])]
class Customer extends Authenticatable implements CanResetPassword
{
    use CanResetPasswordTrait;
    use Notifiable;

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'consent_accepted_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    /**
     * Normalize Egyptian/international phone input into a canonical digits-only string
     * so `010-1234-5678`, `+20 101 234 5678`, and `01012345678` match consistently.
     */
    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim($raw)) ?? '';

        if (str_starts_with($digits, '0020') && strlen($digits) === 14) {
            return '0'.substr($digits, 4);
        }

        if (str_starts_with($digits, '20') && strlen($digits) === 12) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    /**
     * @return HasMany<CustomerAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class)
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at');
    }

    /**
     * @return HasOne<CustomerAddress, $this>
     */
    public function defaultAddress(): HasOne
    {
        return $this->hasOne(CustomerAddress::class)
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    /**
     * @return HasMany<CustomerWishlist, $this>
     */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(CustomerWishlist::class)->latest('id');
    }

    /**
     * True when the customer has an in-flight order that has not yet been delivered or cancelled.
     * Used to protect active fulfilments during self-service PDPL account deletion.
     */
    public function hasActiveOrder(): bool
    {
        return $this->orders()
            ->whereIn('status', [
                OrderStatus::New->value,
                OrderStatus::Confirmed->value,
                OrderStatus::Preparing->value,
                OrderStatus::OutForDelivery->value,
            ])
            ->exists();
    }

    /**
     * Send a localized password reset link using the configured SMTP transport.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $locale = in_array($this->locale, ['ar', 'en'], true) ? $this->locale : 'ar';
        $routeName = $locale === 'en' ? 'public.en.account.password.reset' : 'public.account.password.reset';
        $resetUrl = route($routeName, [
            'token' => $token,
            'email' => $this->email,
        ]);

        app(MailConfigManager::class)->apply();

        Mail::to($this->email)->send(new CustomerPasswordResetMail($this, $resetUrl, $locale));
    }
}
