<?php

namespace App\Http\Requests\Api\V1\Complaints;

use App\Services\ComplaintProfanityFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StorePublicSpatialReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'category' => ['required', 'string', 'max:100', 'in:Pemanfaatan Ruang,Pelanggaran Tata Ruang,Infrastruktur,Informasi Tata Ruang,Lainnya'],
            'location_label' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'attachments' => ['sometimes', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    protected function passedValidation(): void
    {
        $message = (string) $this->input('message');
        if (app(ComplaintProfanityFilter::class)->matches($message) !== []) {
            throw ValidationException::withMessages([
                'message' => ['Pesan mengandung kata atau ungkapan yang tidak pantas. Silakan ubah pesan Anda.'],
            ]);
        }
    }
}
