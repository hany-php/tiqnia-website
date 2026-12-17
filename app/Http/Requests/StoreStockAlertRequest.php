<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Product;
use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStockAlertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer'],
            'email' => ['required', 'email', 'max:150'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => __('ui.stock_alert_error_email'),
            'email.email' => __('ui.contact_error_email'),
            'consent.accepted' => __('ui.store_checkout_error_consent'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $productId = (int) $this->input('product_id');
            $product = Product::query()->published()->find($productId);

            if ($product === null || $product->stock_quantity > 0) {
                $validator->errors()->add('product_id', __('ui.stock_alert_product_unavailable'));
            }

            $verifier = app(TurnstileVerifier::class);
            if ($verifier->isConfigured()) {
                $token = $this->input('cf-turnstile-response');
                if (! $verifier->verify(is_string($token) ? $token : null, $this->ip())) {
                    $validator->errors()->add('cf-turnstile-response', __('ui.contact_turnstile_failed'));
                }
            }
        });
    }
}
