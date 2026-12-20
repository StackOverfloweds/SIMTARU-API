<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\PermitApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicStatisticsController extends Controller
{
    public function summary(): JsonResponse
    {
        return ApiResponse::success('Statistik publik SIMTARU.', [
            'visitors' => (int) DB::table('website_visitors')->count(),
            'permit_applications' => (int) PermitApplication::query()->count(),
            'public_interactions' => (int) Complaint::query()->whereIn('type', ['comment', 'spatial_report'])->count(),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function visit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'visitor_token' => ['required', 'string', 'min:20', 'max:100'],
            'page' => ['nullable', 'string', 'max:120'],
        ]);

        $hash = hash('sha256', $data['visitor_token']);
        $now = now();
        $inserted = DB::table('website_visitors')->insertOrIgnore([
            'id' => (string) Str::uuid(),
            'visitor_hash' => $hash,
            'last_page' => $data['page'] ?? null,
            'visit_count' => 1,
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if ($inserted === 0) {
            DB::table('website_visitors')->where('visitor_hash', $hash)->update([
                'last_page' => $data['page'] ?? null,
                'last_seen_at' => $now,
                'updated_at' => $now,
                'visit_count' => DB::raw('visit_count + 1'),
            ]);
        }

        return ApiResponse::success('Kunjungan tercatat.', ['recorded' => true]);
    }
}
