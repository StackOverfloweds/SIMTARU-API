<?php

namespace App\Http\Requests\Api\V1\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentCategoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { $id=$this->route('category')?->id; return ['name' => ['sometimes','required','string','max:150'], 'slug' => ['sometimes','required','string','max:150','alpha_dash',Rule::unique('document_categories','slug')->ignore($id)], 'description' => ['sometimes','nullable','string','max:5000']]; }
}
