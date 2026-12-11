<?php

namespace App\Http\Controllers\Api\V1\Complaints;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Services\Logging\ActivityLogService;

class AdminComplaintController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Complaint::withTrashed()->with(['moderator:id,username'])->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('handling_status')) {
            $query->where('handling_status', $request->query('handling_status'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        match ($request->query('visibility')) {
            'hidden' => $query->where('is_hidden', true),
            'visible' => $query->where('is_hidden', false)->whereNull('deleted_at'),
            default => null,
        };

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        return ApiResponse::success('Daftar komentar dan aduan masyarakat.', $query->with('attachments')->paginate($perPage)->withQueryString());
    }

    public function show(string $complaint): JsonResponse
    {
        $item = Complaint::withTrashed()
            ->with(['moderator:id,username', 'attachments', 'histories.changedBy:id,username'])
            ->findOrFail($complaint);

        return ApiResponse::success('Detail Complaint.', $item);
    }

    public function updateHandlingStatus(Request $request, string $complaint): JsonResponse
    {
        $item = Complaint::query()->where('type', 'spatial_report')->findOrFail($complaint);
        $data = $request->validate([
            'handling_status' => ['required', Rule::in(['submitted', 'verified', 'in_progress', 'resolved', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'public_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $previous = $item->handling_status;
        $item->update(['handling_status' => $data['handling_status']]);

        if (filled($data['notes'] ?? null)) {
            $item->histories()->create([
                'previous_status' => $previous,
                'current_status' => $data['handling_status'],
                'notes' => $data['notes'],
                'is_public' => false,
                'changed_by' => $request->user()->getAuthIdentifier(),
            ]);
        }

        $item->histories()->create([
            'previous_status' => $previous,
            'current_status' => $data['handling_status'],
            'notes' => $data['public_note'] ?? null,
            'is_public' => true,
            'changed_by' => $request->user()->getAuthIdentifier(),
        ]);

        app(ActivityLogService::class)->log(
            action: 'handling_status_updated',
            module: 'complaints',
            description: 'Status tindak lanjut aduan tata ruang diperbarui.',
            subject: $item,
            properties: ['previous_status' => $previous, 'current_status' => $data['handling_status']],
            actor: $request->user()
        );

        return ApiResponse::success('Status tindak lanjut berhasil diperbarui.', $item->fresh('histories'));
    }

    public function downloadAttachment(string $complaint, string $attachment)
    {
        $item = Complaint::findOrFail($complaint);
        $file = $item->attachments()->findOrFail($attachment);
        abort_unless(Storage::disk($file->storage_disk)->exists($file->storage_path), 404);

        return Storage::disk($file->storage_disk)->download($file->storage_path, $file->file_name);
    }

    public function hide(Request $request, string $complaint): JsonResponse
    {
        $item = Complaint::withTrashed()->findOrFail($complaint);
        $item->forceFill([
            'is_hidden' => true,
            'moderated_by' => $request->user()->getAuthIdentifier(),
            'moderation_note' => $request->input('note'),
        ])->save();

        app(ActivityLogService::class)->log(
            action: 'hidden', module: 'complaints',
            description: 'Menyembunyikan komentar atau aduan masyarakat.',
            subject: $item, properties: ['moderation_note' => $item->moderation_note],
            actor: $request->user()
        );
        return ApiResponse::success('Data berhasil disembunyikan.');
    }

    public function restore(Request $request, string $complaint): JsonResponse
    {
        $item = Complaint::withTrashed()->findOrFail($complaint);
        if ($item->trashed()) $item->restore();
        $item->forceFill(['is_hidden' => false, 'moderated_by' => null, 'moderation_note' => null])->save();

        app(ActivityLogService::class)->log(
            action: 'restored', module: 'complaints',
            description: 'Menampilkan kembali komentar atau aduan masyarakat.',
            subject: $item, actor: $request->user()
        );
        return ApiResponse::success('Data berhasil ditampilkan kembali.');
    }

    public function destroy(Request $request, string $complaint): JsonResponse
    {
        $item = Complaint::withTrashed()->findOrFail($complaint);
        if (!$item->trashed()) {
            $item->forceFill([
                'moderated_by' => $request->user()->getAuthIdentifier(),
                'moderation_note' => $request->input('note'),
            ])->save();
            $item->delete();
            app(ActivityLogService::class)->log(
                action: 'deleted', module: 'complaints',
                description: 'Menghapus komentar atau aduan masyarakat.',
                subject: $item, properties: ['moderation_note' => $item->moderation_note],
                actor: $request->user()
            );
        }
        return ApiResponse::success('Data berhasil dihapus.');
    }
}
