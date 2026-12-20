<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class WarrantyLookupRequest extends FormRequest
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
        $mode = (string) $this->input('mode', 'serial');

        if ($mode === 'order') {
            return [
                'mode' => ['required', 'in:serial,order'],
                'reference' => ['required', 'string', 'regex:/^TQ-[A-Za-z0-9]{6}$/'],
                'phone' => ['required', 'string', 'min:8', 'max:25'],
            ];
        }

        return [
            'mode' => ['required', 'in:serial,order'],
            'serial_number' => ['required', 'string', 'min:3', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'serial_number.required' => __('ui.warranty_error_serial'),
            'serial_number.min' => __('ui.warranty_error_serial'),
            'reference.required' => __('ui.warranty_error_reference'),
            'reference.regex' => __('ui.warranty_error_reference'),
            'phone.required' => __('ui.warranty_error_phone'),
            'phone.min' => __('ui.warranty_error_phone'),
        ];
    }
}
