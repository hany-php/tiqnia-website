<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property array<int|string, int> $cart_items
 * @property array<int|string, int>|null $bundle_items
 * @property Carbon $consent_accepted_at
 * @property Carbon|null $contacted_at
 * @property Carbon|null $recovered_at
 * @property Carbon $expires_at
 */
#[Fillable([
    'customer_name',
    'contact_phone',
    'contact_email',
    'cart_items',
    'bundle_items',
    'locale',
    'consent_accepted_at',
    'contacted_at',
    'recovered_at',
    'expires_at',
])]
class AbandonedCart extends Model
{
    /** @var array<string, string> */
    protected $casts = [
        'cart_items' => 'array',
        'bundle_items' => 'array',
        'consent_accepted_at' => 'datetime',
        'contacted_at' => 'datetime',
        'recovered_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function totalItemsCount(): int
    {
        $products = array_sum(array_map('intval', $this->cart_items));
        $bundles = array_sum(array_map('intval', $this->bundle_items ?? []));

        return $products + $bundles;
    }

    public function whatsappUrl(string $companyName): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) ($this->contact_phone ?? '')) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '2'.$digits;
        }

        $locale = $this->locale === 'en' ? 'en' : 'ar';
        $cartUrl = url($locale === 'en' ? '/en/cart' : '/cart');
        $name = trim((string) ($this->customer_name ?? ''));
        $message = (string) __('ui.abandoned_cart_wa_message', [
            'name' => $name !== '' ? $name : ($locale === 'en' ? 'Customer' : 'عميلنا العزيز'),
            'company' => $companyName,
            'url' => $cartUrl,
        ], $locale);

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
