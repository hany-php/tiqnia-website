<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AbandonedCart;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AbandonedCartController extends Controller
{
    public function store(Request $request, CartService $cart): RedirectResponse
    {
        if ($cart->isEmpty()) {
            return redirect()->back()->withErrors(['cart' => __('ui.store_cart_empty')]);
        }

        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'min:8', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'consent' => ['accepted'],
        ]);

        $phone = isset($validated['contact_phone']) ? trim((string) $validated['contact_phone']) : '';
        $email = isset($validated['contact_email']) ? mb_strtolower(trim((string) $validated['contact_email'])) : '';

        if ($phone === '' && $email === '') {
            return redirect()->back()->withInput()->withErrors([
                'abandoned_cart' => __('ui.abandoned_cart_contact_required'),
            ]);
        }

        AbandonedCart::query()->create([
            'customer_name' => isset($validated['customer_name']) && trim((string) $validated['customer_name']) !== ''
                ? trim((string) $validated['customer_name'])
                : null,
            'contact_phone' => $phone !== '' ? $phone : null,
            'contact_email' => $email !== '' ? $email : null,
            'cart_items' => $cart->lines(),
            'bundle_items' => $cart->bundleLines() !== [] ? $cart->bundleLines() : null,
            'locale' => $this->resolveLocale(),
            'consent_accepted_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        return redirect()
            ->back()
            ->with('abandoned_cart_saved', __('ui.abandoned_cart_optin_saved'));
    }
}
