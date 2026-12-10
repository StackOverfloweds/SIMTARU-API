<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\IntegrationLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (!$request->user('api')?->hasRole('super-admin')) {
            return ApiResponse::forbidden('Audit log hanya dapat diakses oleh Super Admin.');
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'module' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = ActivityLog::query()
            ->with(['user:id,username,email', 'user.profile:user_id,full_name'])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('action', 'ilike', "%{$search}%")
                        ->orWhere('module', 'ilike', "%{$search}%")
                        ->orWhere('description', 'ilike', "%{$search}%")
                        ->orWhere('ip_address', 'ilike', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('username', 'ilike', "%{$search}%")
                            ->orWhere('email', 'ilike', "%{$search}%")
                            ->orWhereHas('profile', fn ($profile) => $profile->where('full_name', 'ilike', "%{$search}%")));
                });
            })
            ->when($validated['module'] ?? null, fn ($q, $module) => $q->where('module', $module))
            ->when($validated['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at');

        return ApiResponse::success('Riwayat aktivitas berhasil diambil.', $query->paginate($validated['per_page'] ?? 25));
    }

    public function integrations(Request $request): JsonResponse
    {
        if (!$request->user('api')?->hasRole('super-admin')) {
            return ApiResponse::forbidden('Log integrasi hanya dapat diakses oleh Super Admin.');
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'integration_name' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = IntegrationLog::query()
            ->when($validated['search'] ?? null, function ($q, $search) {
                $q->where(fn ($sub) => $sub
                    ->where('integration_name', 'ilike', "%{$search}%")
                    ->orWhere('endpoint', 'ilike', "%{$search}%")
                    ->orWhere('request_id', 'ilike', "%{$search}%")
                    ->orWhere('error_message', 'ilike', "%{$search}%"));
            })
            ->when($validated['integration_name'] ?? null, fn ($q, $name) => $q->where('integration_name', $name))
            ->when($validated['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at');

        return ApiResponse::success('Log integrasi berhasil diambil.', $query->paginate($validated['per_page'] ?? 25));
    }
}
