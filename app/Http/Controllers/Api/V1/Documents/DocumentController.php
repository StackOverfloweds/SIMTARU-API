<?php

namespace App\Http\Controllers\Api\V1\Documents;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Documents\StoreDocumentRequest;
use App\Http\Requests\Api\V1\Documents\UpdateDocumentRequest;
use App\Http\Resources\Documents\DocumentResource;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\Logging\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DocumentController extends Controller
{
    /**
     * Public catalogue: expose only published documents marked as public.
     * This endpoint intentionally does not expose internal documents.
     */
    public function publicIndex(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'uuid', 'exists:document_categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Document::query()
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->with(['category', 'latestVersion'])
            ->withCount('versions')
            ->orderByDesc('created_at');

        if ($search = trim($validated['search'] ?? '')) {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        if (! empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        return DocumentResource::collection(
            $query->paginate($validated['per_page'] ?? 15)->withQueryString()
        );
    }

    public function index(Request $request)
    {
        $query = Document::query()
            ->with(['category', 'creator', 'latestVersion'])
            ->withCount('versions')
            ->orderByDesc('created_at');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(fn ($q) => $q
                ->where('title', 'ilike', "%{$search}%")
                ->orWhere('description', 'ilike', "%{$search}%")
            );
        }

        foreach (['category_id', 'status', 'visibility'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return DocumentResource::collection(
            $query->paginate($perPage)->withQueryString()
        );
    }

    public function store(StoreDocumentRequest $request)
    {
        $data = $request->validated();
        $file = $data['file'] ?? null;

        unset($data['file']);

        $data['created_by'] = $request->user()?->getAuthIdentifier();

        $storedPath = null;

        try {
            $document = DB::transaction(function () use (
                $data,
                $file,
                $request,
                &$storedPath
            ) {
                $document = Document::create($data);

                if ($file instanceof UploadedFile) {
                    $storedPath = $this->storeVersion(
                        $document,
                        $file,
                        $request
                    );
                }

                // Log hanya dicatat setelah proses pembuatan dokumen
                // dan metadata file berhasil.
                app(ActivityLogService::class)->log(
                    action: 'created',
                    module: 'documents',
                    description: 'Membuat dokumen baru.',
                    subject: $document,
                    properties: [
                        'title' => $document->title,
                        'has_file' => $file instanceof UploadedFile,
                    ],
                    actor: $request->user()
                );

                if ($file instanceof UploadedFile) {
                    app(ActivityLogService::class)->log(
                        action: 'version_uploaded',
                        module: 'documents',
                        description: 'Mengunggah file versi pertama dokumen.',
                        subject: $document,
                        properties: [
                            'version_number' => 1,
                            'original_name' => $file->getClientOriginalName(),
                        ],
                        actor: $request->user()
                    );
                }

                return $document;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        $document->load([
            'category',
            'creator',
            'latestVersion',
        ])->loadCount('versions');

        return ApiResponse::success(
            'Dokumen berhasil dibuat.',
            new DocumentResource($document),
            201
        );
    }

    /**
     * Download the latest file version of a published public document.
     */
    public function download(Document $document)
    {
        if ($document->status !== 'published' || $document->visibility !== 'public') {
            return ApiResponse::error('Dokumen tidak tersedia untuk diunduh.', null, 404);
        }

        $version = $document->latestVersion;

        if (! $version) {
            return ApiResponse::error('File dokumen belum tersedia.', null, 404);
        }

        return $this->downloadStoredVersion($version);
    }

    /**
     * Download a specific version belonging to the requested document.
     */
    public function downloadVersion(Document $document, DocumentVersion $version)
    {
        if ($document->status !== 'published' || $document->visibility !== 'public') {
            return ApiResponse::error('Dokumen tidak tersedia untuk diunduh.', null, 404);
        }

        if ((string) $version->document_id !== (string) $document->getKey()) {
            return ApiResponse::error('Versi dokumen tidak ditemukan.', null, 404);
        }

        return $this->downloadStoredVersion($version);
    }

    /**
     * Stream a private file from its configured storage disk.
     */
    private function downloadStoredVersion(DocumentVersion $version)
    {
        $diskName = $version->storage_disk ?: 'local';
        $disk = Storage::disk($diskName);

        if (! $version->storage_path || ! $disk->exists($version->storage_path)) {
            return ApiResponse::error('File dokumen tidak ditemukan pada penyimpanan.', null, 404);
        }

        return $disk->download(
            $version->storage_path,
            $version->original_name ?: basename($version->storage_path),
            $version->mime_type ? ['Content-Type' => $version->mime_type] : []
        );
    }

    public function show(Document $document)
    {
        $document->load([
            'category',
            'creator',
            'latestVersion',
            'versions.uploader',
        ])->loadCount('versions');

        return ApiResponse::success(
            'Detail dokumen.',
            new DocumentResource($document)
        );
    }

    public function update(
        UpdateDocumentRequest $request,
        Document $document
    ) {
        $data = $request->validated();
        $file = $data['file'] ?? null;

        unset($data['file']);

        $storedPath = null;

        try {
            DB::transaction(function () use (
                $document,
                $data,
                $file,
                $request,
                &$storedPath
            ) {
                // Lock parent row agar upload bersamaan tidak
                // menghasilkan nomor versi yang sama.
                $lockedDocument = Document::query()
                    ->whereKey($document->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $oldTitle = $lockedDocument->title;
                $oldStatus = $lockedDocument->status;

                if ($data !== []) {
                    $lockedDocument->update($data);
                }

                if ($file instanceof UploadedFile) {
                    $storedPath = $this->storeVersion(
                        $lockedDocument,
                        $file,
                        $request
                    );
                }

                // Refresh nilai setelah update.
                $lockedDocument->refresh();

                if ($data !== []) {
                    app(ActivityLogService::class)->log(
                        action: 'updated',
                        module: 'documents',
                        description: 'Memperbarui informasi dokumen.',
                        subject: $lockedDocument,
                        properties: [
                            'old_title' => $oldTitle,
                            'new_title' => $lockedDocument->title,
                            'old_status' => $oldStatus,
                            'new_status' => $lockedDocument->status,
                        ],
                        actor: $request->user()
                    );
                }

                if ($file instanceof UploadedFile) {
                    $versionNumber = $lockedDocument
                        ->versions()
                        ->max('version_number');

                    app(ActivityLogService::class)->log(
                        action: 'version_uploaded',
                        module: 'documents',
                        description: 'Mengunggah versi baru dokumen.',
                        subject: $lockedDocument,
                        properties: [
                            'version_number' => (int) $versionNumber,
                            'original_name' => $file->getClientOriginalName(),
                        ],
                        actor: $request->user()
                    );
                }
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        $document->refresh()
            ->load([
                'category',
                'creator',
                'latestVersion',
            ])
            ->loadCount('versions');

        return ApiResponse::success(
            'Dokumen berhasil diperbarui.',
            new DocumentResource($document)
        );
    }

    public function destroy(Document $document)
    {
        if ($document->versions()->exists()) {
            return ApiResponse::error(
                'Dokumen memiliki file versi. Hapus file versi melalui pengelolaan storage sebelum menghapus dokumen.',
                null,
                409
            );
        }

        $document->delete();

        app(ActivityLogService::class)->log(
            action: 'deleted',
            module: 'documents',
            description: 'Menghapus dokumen.',
            subject: $document,
            properties: [
                'title' => $document->title,
            ],
            actor: request()->user()
        );

        return ApiResponse::success('Dokumen berhasil dihapus.');
    }

    /**
     * Store an uploaded file and its version metadata.
     * Caller must be inside a DB transaction.
     */
    private function storeVersion(
        Document $document,
        UploadedFile $file,
        Request $request
    ): string {
        $nextVersion = ((int) $document->versions()->max('version_number')) + 1;

        $directory = "documents/{$document->getKey()}";

        $extension = $file->guessExtension()
            ?: $file->getClientOriginalExtension();

        $filename = Str::uuid()->toString()
            . ($extension ? ".{$extension}" : '');

        $path = $file->storeAs(
            $directory,
            $filename,
            'local'
        );

        if (! $path) {
            throw new \RuntimeException(
                'File gagal disimpan ke storage.'
            );
        }

        try {
            DocumentVersion::create([
                'document_id' => $document->getKey(),
                'version_number' => $nextVersion,
                'original_name' => $file->getClientOriginalName(),
                'storage_disk' => 'local',
                'storage_path' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => (int) $file->getSize(),
                'checksum' => hash_file(
                    'sha256',
                    $file->getRealPath()
                ),
                'uploaded_by' => $request->user()?->getAuthIdentifier(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return $path;
    }
}
