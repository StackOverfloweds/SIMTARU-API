<?php

namespace App\Http\Requests\Api\V1\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['category_id' => ['sometimes','nullable','uuid','exists:document_categories,id'], 'title' => ['sometimes','required','string','max:255'], 'description' => ['sometimes','nullable','string','max:10000'], 'visibility' => ['sometimes',Rule::in(['private','public'])], 'status' => ['sometimes',Rule::in(['draft','published','archived'])], 'file' => ['sometimes','nullable','file','max:20480','mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,jpg,jpeg,png,zip']]; }
}
