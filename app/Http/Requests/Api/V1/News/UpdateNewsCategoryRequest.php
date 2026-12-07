<?php

namespace App\Http\Requests\Api\V1\News;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNewsCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $categoryId = $this->route('category')?->id;

        return [
            'name'        => ['sometimes', 'required', 'string', 'max:150'],
            'slug'        => [
                'sometimes',
                'nullable',
                'string',
                'max:160',
                'alpha_dash',
                Rule::unique('news_categories', 'slug')->ignore($categoryId),
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}