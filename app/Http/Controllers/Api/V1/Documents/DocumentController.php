<?php

namespace App\Http\Controllers\Api\V1\Documents;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Documents\StoreDocumentRequest;
use App\Http\Requests\Api\V1\Documents\UpdateDocumentRequest;
use App\Http\Resources\Documents\DocumentResource;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::query()->with(['category', 'creator', 'latestVersion'])->withCount('versions')->orderByDesc('created_at');
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(fn ($q) => $q->where('title', 'ilike', "%{$search}%")->orWhere('description', 'ilike', "%{$search}%"));
        }
        foreach (['category_id', 'status', 'visibility'] as $filter) {
            if ($request->filled($filter)) $query->where($filter, $request->query($filter));
        }
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        return DocumentResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function store(StoreDocumentRequest $request)
    {
        $data = $request->validated();
        $file = $data['file'] ?? null;
        unset($data['file']);
        $data['created_by'] = $request->user()?->getAuthIdentifier();
        $storedPath = null;

        try {
            $document = DB::transaction(function () use ($data, $file, $request, &$storedPath) {
                $document = Document::create($data);
                if ($file instanceof UploadedFile) {
                    $storedPath = $this->storeVersion($document, $file, $request);
                }
                return $document;
            });
        } catch (Throwable $exception) {
            if ($storedPath) Storage::disk('local')->delete($storedPath);
            throw $exception;
        }

        $document->load(['category', 'creator', 'latestVersion'])->loadCount('versions');
        return ApiResponse::success('Dokumen berhasil dibuat.', new DocumentResource($document), 201);
    }

    public function show(Document $document)
    {
        $document->load(['category', 'creator', 'latestVersion', 'versions.uploader'])->loadCount('versions');
        return ApiResponse::success('Detail dokumen.', new DocumentResource($document));
    }

    public function update(UpdateDocumentRequest $request, Document $document)
    {
        $data = $request->validated();
        $file = $data['file'] ?? null;
        unset($data['file']);
        $storedPath = null;

        try {
            DB::transaction(function () use ($document, $data, $file, $request, &$storedPath) {
                // Lock the parent row so simultaneous uploads cannot allocate the same version number.
                $lockedDocument = Document::query()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();
                if ($data !== []) $lockedDocument->update($data);
                if ($file instanceof UploadedFile) {
                    $storedPath = $this->storeVersion($lockedDocument, $file, $request);
                }
            });
        } catch (Throwable $exception) {
            if ($storedPath) Storage::disk('local')->delete($storedPath);
            throw $exception;
        }

        $document->refresh()->load(['category', 'creator', 'latestVersion'])->loadCount('versions');
        return ApiResponse::success('Dokumen berhasil diperbarui.', new DocumentResource($document));
    }

    public function destroy(Document $document)
    {
        if ($document->versions()->exists()) {
            return ApiResponse::error('Dokumen memiliki file versi. Hapus file versi melalui pengelolaan storage sebelum menghapus dokumen.', null, 409);
        }
        $document->delete();
        return ApiResponse::success('Dokumen berhasil dihapus.');
    }

    /** Store an uploaded file and its version metadata. Caller must be inside a DB transaction. */
    private function storeVersion(Document $document, UploadedFile $file, Request $request): string
    {
        $nextVersion = ((int) $document->versions()->max('version_number')) + 1;
        $directory = "documents/{$document->getKey()}";
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension();
        $filename = Str::uuid()->toString() . ($extension ? ".{$extension}" : '');
        $path = $file->storeAs($directory, $filename, 'local');

        if (! $path) {
            throw new \RuntimeException('File gagal disimpan ke storage.');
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
                'checksum' => hash_file('sha256', $file->getRealPath()),
                'uploaded_by' => $request->user()?->getAuthIdentifier(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return $path;
    }
}
