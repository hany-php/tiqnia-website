<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreProductReviewRequest extends FormRequest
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
            'author_name' => ['required', 'string', 'min:2', 'max:100'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:10', 'max:1500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'author_name.required' => __('ui.review_error_name'),
            'author_name.min' => __('ui.review_error_name'),
            'rating.required' => __('ui.review_error_rating'),
            'rating.min' => __('ui.review_error_rating'),
            'rating.max' => __('ui.review_error_rating'),
            'body.required' => __('ui.review_error_body'),
            'body.min' => __('ui.review_error_body_min'),
        ];
    }
}
