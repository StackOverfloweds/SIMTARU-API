<?php

namespace App\Http\Controllers\Api\V1\Complaints;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminComplaintController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Complaint::withTrashed()
            ->with('moderator:id,username')
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        match ($request->query('visibility')) {
            'hidden'  => $query->where('is_hidden', true),
            'visible' => $query->where('is_hidden', false)->whereNull('deleted_at'),
            default   => null,
        };

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        return ApiResponse::success(
            'Daftar komentar untuk moderasi.',
            $query->paginate($perPage)->withQueryString()
        );
    }

    public function hide(Request $request, string $complaint): JsonResponse
    {
        $item = Complaint::withTrashed()->findOrFail($complaint);

        $item->forceFill([
            'is_hidden'       => true,
            'moderated_by'    => $request->user()->getAuthIdentifier(),
            'moderation_note' => $request->input('note'),
        ])->save();

        return ApiResponse::success('Komentar berhasil disembunyikan.');
    }

    public function restore(string $complaint): JsonResponse
    {
        $item = Complaint::withTrashed()->findOrFail($complaint);

        if ($item->trashed()) {
            $item->restore();
        }

        $item->forceFill([
            'is_hidden'       => false,
            'moderated_by'    => null,
            'moderation_note' => null,
        ])->save();

        return ApiResponse::success('Komentar berhasil ditampilkan kembali.');
    }

    public function destroy(Request $request, string $complaint): JsonResponse
    {
        $item = Complaint::withTrashed()->findOrFail($complaint);

        if (! $item->trashed()) {
            $item->forceFill([
                'moderated_by'    => $request->user()->getAuthIdentifier(),
                'moderation_note' => $request->input('note'),
            ])->save();

            $item->delete();
        }

        return ApiResponse::success('Komentar berhasil dihapus.');
    }
}