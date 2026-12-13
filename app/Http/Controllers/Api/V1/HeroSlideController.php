<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\HeroSlide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class HeroSlideController extends Controller
{
    public function index()
    {
        return ApiResponse::success('Daftar background beranda berhasil dimuat.',
            HeroSlide::query()->orderBy('sort_order')->orderBy('id')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'title' => ['nullable', 'string', 'max:150'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $path = $request->file('image')->store('hero-slides', 'public');
        $slide = HeroSlide::create([
            'title' => $data['title'] ?? null,
            'alt_text' => $data['alt_text'] ?? $data['title'] ?? null,
            'image_path' => $path,
            'sort_order' => $data['sort_order'] ?? ((int) HeroSlide::max('sort_order') + 1),
            'is_active' => $data['is_active'] ?? true,
        ]);

        return ApiResponse::success('Foto background berhasil ditambahkan.', $slide, 201);
    }

    public function update(Request $request, HeroSlide $heroSlide)
    {
        $data = $request->validate([
            'image' => ['sometimes', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'title' => ['sometimes', 'nullable', 'string', 'max:150'],
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('hero-slides', 'public');
            if ($heroSlide->image_path) Storage::disk('public')->delete($heroSlide->image_path);
            $data['image_path'] = $newPath;
        }
        unset($data['image']);
        $heroSlide->update($data);

        return ApiResponse::success('Background berhasil diperbarui.', $heroSlide->fresh());
    }

    public function destroy(HeroSlide $heroSlide)
    {
        if ($heroSlide->image_path) Storage::disk('public')->delete($heroSlide->image_path);
        $heroSlide->delete();
        return ApiResponse::success('Foto background berhasil dihapus.');
    }
}
