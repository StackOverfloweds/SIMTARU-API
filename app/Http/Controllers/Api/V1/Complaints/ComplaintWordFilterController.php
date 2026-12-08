<?php

namespace App\Http\Controllers\Api\V1\Complaints;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\ComplaintWordFilter;
use App\Services\ComplaintProfanityFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComplaintWordFilterController extends Controller
{
    public function index(): JsonResponse
    {
        $filters = ComplaintWordFilter::query()
            ->orderBy('word')
            ->paginate(100);

        return ApiResponse::success('Daftar filter kata.', $filters);
    }

    public function store(Request $request, ComplaintProfanityFilter $filter): JsonResponse
    {
        $data = $request->validate([
            'word' => ['required', 'string', 'min:2', 'max:80', 'unique:complaint_word_filters,word'],
        ]);

        $data['normalized_word'] = $filter->normalize($data['word']);
        $data['created_by'] = $request->user()->getAuthIdentifier();

        $item = ComplaintWordFilter::create($data);

        return ApiResponse::success('Kata filter berhasil ditambahkan.', $item, 201);
    }

    public function update(Request $request, string $filter, ComplaintProfanityFilter $normalizer): JsonResponse
    {
        $item = ComplaintWordFilter::findOrFail($filter);

        $data = $request->validate([
            'word' => [
                'sometimes',
                'required',
                'string',
                'min:2',
                'max:80',
                Rule::unique('complaint_word_filters', 'word')->ignore($item->id),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('word', $data)) {
            $data['normalized_word'] = $normalizer->normalize($data['word']);
        }

        $item->update($data);

        return ApiResponse::success('Filter kata berhasil diperbarui.', $item->refresh());
    }

    public function destroy(string $filter): JsonResponse
    {
        ComplaintWordFilter::findOrFail($filter)->delete();

        return ApiResponse::success('Filter kata berhasil dihapus.');
    }
}