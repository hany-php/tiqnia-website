<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerAddressRequest extends FormRequest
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
            'label' => ['required', 'string', 'min:2', 'max:60'],
            'recipient_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'city' => ['required', 'string', 'min:2', 'max:80'],
            'address_line' => ['required', 'string', 'min:5', 'max:500'],
            'notes' => ['nullable', 'string', 'max:300'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
