<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityNotification;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user('api');
        $isAdmin = $user && (
            $user->hasRole('super-admin') ||
            $user->hasRole('admin') ||
            $user->hasRole('operator')
        );
        if (!$isAdmin) {
            return ApiResponse::forbidden('Notifikasi hanya dapat diakses oleh administrator.');
        }

        // Hapus record yang sudah melewati masa tampil 5 menit.
        AdminActivityNotification::where('expires_at', '<=', now())->delete();

        $items = AdminActivityNotification::query()
            ->where('expires_at', '>', now())
            ->latest('created_at')
            ->limit(30)
            ->get([
                'id', 'actor_name', 'module', 'action', 'title', 'message',
                'subject_type', 'subject_id', 'created_at', 'expires_at',
            ]);

        return ApiResponse::success('Notifikasi aktivitas berhasil diambil.', [
            'items' => $items,
            'count' => $items->count(),
        ]);
    }
}
