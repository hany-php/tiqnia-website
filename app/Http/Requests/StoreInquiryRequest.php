<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreInquiryRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'service_slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('ui.contact_error_name'),
            'name.min' => __('ui.contact_error_name'),
            'phone.required' => __('ui.contact_error_phone'),
            'phone.regex' => __('ui.contact_error_phone'),
            'email.email' => __('ui.contact_error_email'),
            'message.required' => __('ui.contact_error_message'),
            'message.min' => __('ui.contact_error_message'),
            'consent.accepted' => __('ui.contact_error_consent'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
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
