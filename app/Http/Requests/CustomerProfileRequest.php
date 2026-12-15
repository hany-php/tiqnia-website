<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('customer')->check();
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
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $customerId = Auth::guard('customer')->id();

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => [
                'required',
                'string',
                'min:7',
                'max:25',
                'regex:/^[0-9]{7,25}$/',
                Rule::unique('customers', 'phone')->ignore($customerId),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('customers', 'email')->ignore($customerId),
            ],
            'locale' => ['required', 'string', Rule::in(['ar', 'en'])],
        ];
    }
}
