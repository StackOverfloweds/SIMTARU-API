<?php

namespace App\Http\Requests\Api\V1\Complaints;

use App\Services\ComplaintProfanityFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StorePublicComplaintRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['message' => ['required', 'string', 'min:3', 'max:3000']];
    }

    protected function passedValidation(): void
    {
        $matches = app(ComplaintProfanityFilter::class)->matches((string) $this->input('message'));
        if ($matches !== []) {
            throw ValidationException::withMessages([
                'message' => ['Pesan mengandung kata atau ungkapan yang tidak pantas. Silakan ubah pesan Anda.'],
            ]);
        }
    }
}
