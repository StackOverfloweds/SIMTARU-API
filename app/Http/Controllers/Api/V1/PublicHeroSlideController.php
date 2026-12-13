<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Models\HeroSlide;
use App\Http\Controllers\Controller;

class PublicHeroSlideController extends Controller
{
    public function index()
    {
        $slides = HeroSlide::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'alt_text', 'image_path', 'sort_order']);

        return ApiResponse::success('Background beranda berhasil dimuat.', $slides);
    }
}
