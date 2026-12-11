<?php

namespace App\Http\Controllers\Api\V1\News;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\News\StoreNewsRequest;
use App\Http\Requests\Api\V1\News\UpdateNewsRequest;
use App\Http\Resources\News\NewsResource;
use App\Models\News;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Services\Logging\ActivityLogService;
class NewsController extends Controller
{
    private const RELATIONS = ['category', 'author', 'reviewer'];

    private function isAdmin($user): bool
    {
        return $user && ($user->hasRole('admin') || $user->hasRole('super-admin'));
    }

    private function canManage(News $news, $user): bool
    {
        return $this->isAdmin($user)
            || (string) $news->created_by === (string) $user?->getAuthIdentifier();
    }

    private function generateSlug(string $title): string
    {
        return Str::slug($title) . '-' . Str::lower(Str::random(6));
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = News::query()
            ->with(self::RELATIONS)
            ->orderByDesc('created_at');

        if (!$this->isAdmin($user)) {
            $query->where('created_by', $user->getAuthIdentifier());
        }

        foreach (['category_id', 'status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                  ->orWhere('content', 'ilike', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return NewsResource::collection(
            $query->paginate($perPage)->withQueryString()
        );
    }

    public function store(StoreNewsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $image = $data['thumbnail'] ?? null;
        unset($data['thumbnail']);

        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : $this->generateSlug($data['title']);
        $data['created_by'] = $request->user()->getAuthIdentifier();
        $data['status'] = $data['status'] ?? 'draft';

        if ($image) {
            $data['thumbnail'] = $image->store('news/thumbnails', 'public');
        }

        $news = News::create($data);

        app(ActivityLogService::class)->log(
            action: 'created',
            module: 'news',
            description: 'Membuat berita baru.',
            subject: $news,
            properties: [
                'title' => $news->title,
                'status' => $news->status,
            ],
            actor: $request->user()
        );

        return ApiResponse::success(
            'Berita berhasil dibuat.',
            new NewsResource($news->load(self::RELATIONS)),
            201
        );
    }

    public function show(Request $request, News $news): JsonResponse
    {
        if (!$this->canManage($news, $request->user())) {
            return ApiResponse::forbidden('Anda hanya dapat melihat berita yang Anda buat.');
        }

        return ApiResponse::success(
            'Detail berita.',
            new NewsResource($news->load(self::RELATIONS))
        );
    }

    public function update(UpdateNewsRequest $request, News $news): JsonResponse
    {
        $user = $request->user();

        if (!$this->canManage($news, $user)) {
            return ApiResponse::forbidden('Anda hanya dapat mengubah berita yang Anda buat.');
        }

        $isAdmin = $this->isAdmin($user);
        if (in_array($news->status, ['published', 'archived', 'scheduled'], true) && !$isAdmin) {
            return ApiResponse::error('Berita published, scheduled, atau archived hanya dapat diubah oleh Admin.', null, 403);
        }

        $data = $request->validated();
        if (array_key_exists('status', $data) && !$isAdmin && $data['status'] !== 'draft') {
            return ApiResponse::forbidden('Hanya Admin yang dapat mengubah status publikasi berita.');
        }
        $image = $data['thumbnail'] ?? null;
        unset($data['thumbnail']);

        if (array_key_exists('slug', $data) && blank($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['title'] ?? $news->title);
        }

        if ($image) {
            $newPath = $image->store('news/thumbnails', 'public');
            if ($news->thumbnail) {
                Storage::disk('public')->delete($news->thumbnail);
            }
            $data['thumbnail'] = $newPath;
        }

        $oldStatus = $news->status;
        if (array_key_exists('status', $data)) {
            if ($data['status'] === 'published') {
                $data['is_enabled'] = true;
                if ($oldStatus !== 'published' || !$news->published_at) {
                    $data['published_at'] = now();
                }
            } elseif (in_array($data['status'], ['scheduled', 'archived', 'draft'], true)) {
                $data['is_enabled'] = false;
                if ($data['status'] === 'scheduled') {
                    $data['published_at'] = null;
                }
            }
        }

        $news->update($data);

        app(ActivityLogService::class)->log(
            action: 'updated',
            module: 'news',
            description: 'Memperbarui berita.',
            subject: $news,
            properties: [
                'title' => $news->title,
                'old_status' => $oldStatus,
                'new_status' => $news->status,
            ],
            actor: $user
        );

        return ApiResponse::success(
            'Berita berhasil diperbarui.',
            new NewsResource($news->refresh()->load(self::RELATIONS))
        );
    }

    public function submit(Request $request, News $news): JsonResponse
    {
        if (!$this->canManage($news, $request->user())) {
            return ApiResponse::forbidden();
        }

        if (!in_array($news->status, ['draft', 'revision'], true)) {
            return ApiResponse::error('Hanya berita draft atau revision yang dapat dikirim untuk review.', null, 409);
        }

        $news->update([
            'status'       => 'in_review',
            'is_enabled'   => false,
            'reviewed_by'  => null,
            'reviewed_at'  => null,
            'review_notes' => null,
        ]);

        app(ActivityLogService::class)->log(
            action: 'submitted_for_review',
            module: 'news',
            description: 'Mengirim berita untuk proses review.',
            subject: $news,
            properties: ['title' => $news->title],
            actor: $request->user()
        );

        return ApiResponse::success(
            'Berita berhasil dikirim untuk review.',
            new NewsResource($news->refresh()->load(self::RELATIONS))
        );
    }

    public function approve(Request $request, News $news): JsonResponse
    {
        if (!$this->isAdmin($request->user())) {
            return ApiResponse::forbidden('Hanya Admin yang dapat melakukan review.');
        }

        if ($news->status !== 'in_review') {
            return ApiResponse::error('Berita tidak berada dalam status in_review.', null, 409);
        }

        $news->update([
            'status'       => 'published',
            'is_enabled'   => true,
            'published_at' => now(),
            'reviewed_by'  => $request->user()->getAuthIdentifier(),
            'reviewed_at'  => now(),
            'review_notes' => $request->input('review_notes'),
        ]);

        app(ActivityLogService::class)->log(
            action: 'approved',
            module: 'news',
            description: 'Menyetujui dan menerbitkan berita.',
            subject: $news,
            properties: ['title' => $news->title],
            actor: $request->user()
        );

        return ApiResponse::success(
            'Berita disetujui dan diterbitkan.',
            new NewsResource($news->refresh()->load(self::RELATIONS))
        );
    }

    public function requestRevision(Request $request, News $news): JsonResponse
    {
        if (!$this->isAdmin($request->user())) {
            return ApiResponse::forbidden('Hanya Admin yang dapat mengembalikan berita untuk revisi.');
        }

        if ($news->status !== 'in_review') {
            return ApiResponse::error('Berita tidak berada dalam status in_review.', null, 409);
        }

        $request->validate([
            'review_notes' => ['required', 'string', 'max:5000'],
        ]);

        $news->update([
            'status'       => 'revision',
            'is_enabled'   => false,
            'reviewed_by'  => $request->user()->getAuthIdentifier(),
            'reviewed_at'  => now(),
            'review_notes' => $request->input('review_notes'),
        ]);

        app(ActivityLogService::class)->log(
            action: 'revision_requested',
            module: 'news',
            description: 'Mengembalikan berita untuk revisi.',
            subject: $news,
            properties: ['title' => $news->title],
            actor: $request->user()
        );

        return ApiResponse::success(
            'Berita dikembalikan untuk revisi.',
            new NewsResource($news->refresh()->load(self::RELATIONS))
        );
    }

    public function publish(Request $request, News $news): JsonResponse
    {
        if (!$this->isAdmin($request->user())) {
            return ApiResponse::forbidden('Hanya Admin yang dapat menerbitkan berita.');
        }

        if (!in_array($news->status, ['draft', 'revision', 'in_review'], true)) {
            return ApiResponse::error('Status berita tidak dapat diterbitkan.', null, 409);
        }

        $news->update([
            'status'       => 'published',
            'is_enabled'   => true,
            'published_at' => now(),
            'reviewed_by'  => $request->user()->getAuthIdentifier(),
            'reviewed_at'  => now(),
            'review_notes' => $request->input('review_notes'),
        ]);

        app(ActivityLogService::class)->log(
            action: 'published',
            module: 'news',
            description: 'Menerbitkan berita secara langsung.',
            subject: $news,
            properties: ['title' => $news->title],
            actor: $request->user()
        );

        return ApiResponse::success(
            'Berita langsung diterbitkan oleh Admin.',
            new NewsResource($news->refresh()->load(self::RELATIONS))
        );
    }

    public function toggleEnabled(Request $request, News $news): JsonResponse
    {
        if (!$this->isAdmin($request->user())) {
            return ApiResponse::forbidden('Hanya Admin yang dapat mengubah status tampil berita.');
        }

        $request->validate([
            'is_enabled' => ['required', 'boolean'],
        ]);

        $isEnabled = $request->boolean('is_enabled');

        if ($news->status !== 'published' && $isEnabled) {
            return ApiResponse::error('Hanya berita published yang dapat diaktifkan.', null, 409);
        }

        $oldValue = $news->update(['is_enabled' => $isEnabled]);

        app(ActivityLogService::class)->log(
            action: 'visibility_changed',
            module: 'news',
            description: 'Mengubah status tampil berita.',
            subject: $news,
            properties: [
                'old_value' => $oldValue,
                'new_value' => $isEnabled,
            ],
            actor: $request->user()
        );

        return ApiResponse::success(
            'Pengaturan tampil berita diperbarui.',
            new NewsResource($news->refresh()->load(self::RELATIONS))
        );
    }

    public function archive(Request $request, News $news): JsonResponse
    {
        if (!$this->isAdmin($request->user())) {
            return ApiResponse::forbidden('Hanya Admin yang dapat mengarsipkan berita.');
        }

        $news->update([
            'status'     => 'archived',
            'is_enabled' => false,
        ]);

        app(ActivityLogService::class)->log(
            action: 'archived',
            module: 'news',
            description: 'Mengarsipkan berita.',
            subject: $news,
            properties: ['title' => $news->title],
            actor: $request->user()
        );

        return ApiResponse::success(
            'Berita berhasil diarsipkan.',
            new NewsResource($news->refresh()->load(self::RELATIONS))
        );
    }

    public function destroy(Request $request, News $news): JsonResponse
    {
        if (!$this->canManage($news, $request->user())) {
            return ApiResponse::forbidden();
        }

        if ($news->thumbnail) {
            Storage::disk('public')->delete($news->thumbnail);
        }

        $news->delete();

        app(ActivityLogService::class)->log(
            action: 'deleted',
            module: 'news',
            description: 'Menghapus berita.',
            subject: $news,
            properties: ['title' => $news->title],
            actor: $request->user()
        );

        return ApiResponse::success('Berita berhasil dihapus.');
    }
}