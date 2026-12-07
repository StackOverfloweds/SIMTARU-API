<?php

namespace App\Http\Requests\Api\V1\Documents;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentCategoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['name' => ['required','string','max:150'], 'slug' => ['nullable','string','max:150','alpha_dash','unique:document_categories,slug'], 'description' => ['nullable','string','max:5000']]; }
}
