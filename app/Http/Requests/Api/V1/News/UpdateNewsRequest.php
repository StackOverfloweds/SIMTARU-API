<?php

namespace App\Http\Requests\Api\V1\News;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $newsId = $this->route('news')?->id;

        return [
            'category_id' => ['sometimes', 'nullable', 'uuid', 'exists:news_categories,id'],
            'title'       => ['sometimes', 'required', 'string', 'max:255'],
            'slug'        => [
                'sometimes',
                'nullable',
                'string',
                'max:220',
                'alpha_dash',
                Rule::unique('news', 'slug')->ignore($newsId),
            ],
            'content'     => ['sometimes', 'required', 'string', 'max:1000000'],
            'thumbnail'   => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status'      => ['sometimes', 'in:draft,published,scheduled,archived'],
        ];
    }
}