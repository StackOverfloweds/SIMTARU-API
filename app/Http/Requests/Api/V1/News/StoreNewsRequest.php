<?php

namespace App\Http\Requests\Api\V1\News;

use Illuminate\Foundation\Http\FormRequest;

class StoreNewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'uuid', 'exists:news_categories,id'],
            'title'       => ['required', 'string', 'max:255'],
            'slug'        => ['nullable', 'string', 'max:220', 'alpha_dash', 'unique:news,slug'],
            'content'     => ['required', 'string', 'max:1000000'],
            'thumbnail'   => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status'      => ['sometimes', 'in:draft'],
        ];
    }
}