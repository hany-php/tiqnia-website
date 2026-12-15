<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Customer;
use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CustomerRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawPhone = is_string($this->input('phone')) ? $this->input('phone') : '';
        $rawEmail = is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : '';

        $this->merge([
            'phone' => Customer::normalizePhone($rawPhone),
            'email' => $rawEmail,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9]{7,25}$/', 'unique:customers,phone'],
            'email' => ['required', 'email', 'max:150', 'unique:customers,email'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
            'consent' => ['accepted'],
            'claim_order_reference' => ['nullable', 'string', 'regex:/^TQ-[A-Z0-9]{6}$/'],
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
            'phone.unique' => __('ui.customer_error_phone_taken'),
            'email.required' => __('ui.contact_error_email'),
            'email.email' => __('ui.contact_error_email'),
            'email.unique' => __('ui.customer_error_email_taken'),
            'password.required' => __('ui.customer_error_password_min'),
            'password.min' => __('ui.customer_error_password_min'),
            'password.confirmed' => __('ui.customer_error_password_confirmed'),
            'consent.accepted' => __('ui.store_checkout_error_consent'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var TurnstileVerifier $verifier */
            $verifier = app(TurnstileVerifier::class);
            $token = $this->input('cf-turnstile-response');

            if (! $verifier->verify(is_string($token) ? $token : null, $this->ip())) {
                $validator->errors()->add('turnstile', __('ui.contact_error_turnstile'));
            }
        });
    }
}
