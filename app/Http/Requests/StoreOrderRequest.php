<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\FulfilmentMethod;
use App\Models\ShippingZone;
use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

// Target path in repo: app/Http/Requests/StoreOrderRequest.php
// Pattern copied from App\Http\Requests\StoreInquiryRequest (rules,
// messages, Turnstile check in withValidator). Phone regex is identical
// to the inquiry form. The address is required only for Tahta delivery.

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'fulfilment' => ['required', Rule::enum(FulfilmentMethod::class)],
            'shipping_zone_id' => ['nullable', 'integer'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'delivery_address' => ['required_if:fulfilment,tahta_delivery', 'nullable', 'string', 'max:300'],
            'notes' => ['nullable', 'string', 'max:500'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('ui.store_checkout_error_name'),
            'name.min' => __('ui.store_checkout_error_name'),
            'phone.required' => __('ui.store_checkout_error_phone'),
            'phone.regex' => __('ui.store_checkout_error_phone'),
            'email.email' => __('ui.contact_error_email'),
            'fulfilment.required' => __('ui.store_checkout_error_fulfilment'),
            'fulfilment.enum' => __('ui.store_checkout_error_fulfilment'),
            'shipping_zone_id.integer' => __('ui.store_checkout_error_shipping_zone'),
            'delivery_address.required_if' => __('ui.store_checkout_error_address'),
            'consent.accepted' => __('ui.store_checkout_error_consent'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('fulfilment') === FulfilmentMethod::TahtaDelivery->value) {
                $zoneId = $this->input('shipping_zone_id');

                if ($zoneId !== null && $zoneId !== '') {
                    $exists = is_numeric($zoneId)
                        && ShippingZone::query()->active()->whereKey((int) $zoneId)->exists();

                    if (! $exists) {
                        $validator->errors()->add('shipping_zone_id', __('ui.store_checkout_error_shipping_zone'));
                    }
                }
            }

            $verifier = app(TurnstileVerifier::class);

            if (! $verifier->isConfigured()) {
                return;
            }

            $token = $this->input('cf-turnstile-response');

            if (! $verifier->verify(is_string($token) ? $token : null, $this->ip())) {
                $validator->errors()->add('cf-turnstile-response', __('ui.contact_turnstile_failed'));
            }
        });
    }
}
