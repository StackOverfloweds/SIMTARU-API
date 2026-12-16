<?php

namespace App\Http\Controllers\Api\V1\Gallery;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Gallery\GalleryMediaResource;
use App\Models\GalleryCategory;
use App\Models\GalleryMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GalleryController extends Controller
{
    public function categories()
    {
        return ApiResponse::success('Kategori galeri berhasil diambil.', GalleryCategory::query()
            ->orderBy('sort_order')->orderBy('name')->get());
    }

    public function publicCategories()
    {
        return ApiResponse::success('Kategori galeri berhasil diambil.', GalleryCategory::query()
            ->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get());
    }

    public function publicIndex(Request $request)
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(['photo','video'])],
            'category_id' => ['nullable','uuid','exists:gallery_categories,id'],
            'search' => ['nullable','string','max:200'],
            'per_page' => ['nullable','integer','min:1','max:60'],
        ]);
        $query = GalleryMedia::query()->with('category')
            ->where('status','published')
            ->whereHas('category', fn($q) => $q->where('is_active', true))
            ->orderBy('sort_order')->orderByDesc('documented_at')->orderByDesc('created_at');
        foreach (['type','category_id'] as $field) if (!empty($data[$field])) $query->where($field,$data[$field]);
        if (!empty($data['search'])) $query->where(fn($q) => $q->where('title','ilike','%'.$data['search'].'%')->orWhere('description','ilike','%'.$data['search'].'%'));
        return GalleryMediaResource::collection($query->paginate($data['per_page'] ?? 18)->withQueryString());
    }

    public function index(Request $request)
    {
        $query = GalleryMedia::query()->with('category')->orderBy('sort_order')->orderByDesc('created_at');
        if ($request->filled('type')) $query->where('type',$request->query('type'));
        if ($request->filled('status')) $query->where('status',$request->query('status'));
        if ($request->filled('search')) $query->where('title','ilike','%'.$request->query('search').'%');
        return GalleryMediaResource::collection($query->paginate(min(max((int)$request->query('per_page',20),1),100))->withQueryString());
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['name'=>['required','string','max:150'],'description'=>['nullable','string','max:3000'],'sort_order'=>['nullable','integer','min:0'],'is_active'=>['sometimes','boolean']]);
        $slug = Str::slug($data['name']);
        $base = $slug; $i = 1;
        while (GalleryCategory::where('slug',$slug)->exists()) $slug = $base.'-'.$i++;
        $category = GalleryCategory::create([...$data,'slug'=>$slug]);
        return ApiResponse::success('Kategori galeri berhasil dibuat.',$category,201);
    }

    public function updateCategory(Request $request, GalleryCategory $category)
    {
        $data = $request->validate(['name'=>['sometimes','required','string','max:150'],'description'=>['nullable','string','max:3000'],'sort_order'=>['nullable','integer','min:0'],'is_active'=>['sometimes','boolean']]);
        if (isset($data['name'])) $data['slug'] = Str::slug($data['name']).'-'.substr((string)$category->id,0,6);
        $category->update($data);
        return ApiResponse::success('Kategori galeri berhasil diperbarui.',$category->fresh());
    }

    public function destroyCategory(GalleryCategory $category)
    {
        if ($category->media()->exists()) return ApiResponse::error('Kategori masih digunakan oleh media galeri.',null,409);
        $category->delete();
        return ApiResponse::success('Kategori galeri berhasil dihapus.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id'=>['required','uuid','exists:gallery_categories,id'],
            'type'=>['required',Rule::in(['photo','video'])],
            'title'=>['required','string','max:255'],'description'=>['nullable','string','max:10000'],
            'documented_at'=>['nullable','date'],'sort_order'=>['nullable','integer','min:0'],
            'status'=>['sometimes',Rule::in(['draft','published','archived'])],
            'file'=>['required','file', $request->input('type') === 'video' ? 'mimetypes:video/mp4,video/webm,video/quicktime' : 'mimetypes:image/jpeg,image/png,image/webp,image/gif', $request->input('type') === 'video' ? 'max:204800' : 'max:20480'],
            'thumbnail'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        $file = $request->file('file');
        $processed = $data['type'] === 'photo'
            ? app(\App\Services\Gallery\GalleryImageProcessor::class)->store($file)
            : [
                'media_path' => $file->store('gallery/media', 'local'),
                'thumbnail_path' => null,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ];
        $manualThumb = $request->file('thumbnail')?->store('gallery/thumbnails', 'local');
        if ($manualThumb && $processed['thumbnail_path']) Storage::disk('local')->delete($processed['thumbnail_path']);
        $thumb = $manualThumb ?: $processed['thumbnail_path'];
        try {
            $media = GalleryMedia::create([
                ...collect($data)->except(['file','thumbnail'])->all(),
                'media_path'=>$processed['media_path'],'thumbnail_path'=>$thumb,'mime_type'=>$processed['mime_type'],
                'file_size'=>$processed['file_size'],'created_by'=>$request->user('api')?->getAuthIdentifier(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_filter([$processed['media_path'], $processed['thumbnail_path'], $manualThumb]));
            throw $exception;
        }
        return ApiResponse::success('Media galeri berhasil diunggah.',$media->load('category'),201);
    }

    public function update(Request $request, GalleryMedia $media)
    {
        $data = $request->validate([
            'category_id'=>['sometimes','uuid','exists:gallery_categories,id'],'title'=>['sometimes','required','string','max:255'],
            'description'=>['nullable','string','max:10000'],'documented_at'=>['nullable','date'],
            'sort_order'=>['nullable','integer','min:0'],'status'=>['sometimes',Rule::in(['draft','published','archived'])],
            'thumbnail'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'file'=>['nullable','file',$media->type === 'video' ? 'mimetypes:video/mp4,video/webm,video/quicktime' : 'mimetypes:image/jpeg,image/png,image/webp,image/gif',$media->type === 'video' ? 'max:204800' : 'max:20480'],
        ]);
        $oldPaths = [];
        $newPaths = [];
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $processed = $media->type === 'photo'
                ? app(\App\Services\Gallery\GalleryImageProcessor::class)->store($file)
                : [
                    'media_path' => $file->store('gallery/media', 'local'),
                    'thumbnail_path' => null,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ];
            $newPaths[] = $processed['media_path'];
            if ($processed['thumbnail_path']) $newPaths[] = $processed['thumbnail_path'];
            $data['media_path'] = $processed['media_path'];
            $data['mime_type'] = $processed['mime_type'];
            $data['file_size'] = $processed['file_size'];
            $oldPaths[] = $media->media_path;
            if ($media->type === 'photo') {
                $data['thumbnail_path'] = $processed['thumbnail_path'];
                if ($media->thumbnail_path) $oldPaths[] = $media->thumbnail_path;
            }
        }
        unset($data['file']);
        if ($request->hasFile('thumbnail')) {
            $newThumb = $request->file('thumbnail')->store('gallery/thumbnails', 'local');
            $newPaths[] = $newThumb;
            if (!empty($data['thumbnail_path'])) {
                Storage::disk('local')->delete($data['thumbnail_path']);
                $newPaths = array_values(array_diff($newPaths, [$data['thumbnail_path']]));
            }
            $data['thumbnail_path'] = $newThumb;
            if ($media->thumbnail_path) $oldPaths[] = $media->thumbnail_path;
        }
        try {
            $media->update($data);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }
        Storage::disk('local')->delete(array_unique($oldPaths));
        return ApiResponse::success('Media galeri berhasil diperbarui.',$media->fresh()->load('category'));
    }

    public function destroy(GalleryMedia $media)
    {
        Storage::disk('local')->delete(array_filter([$media->media_path,$media->thumbnail_path]));
        $media->delete();
        return ApiResponse::success('Media galeri berhasil dihapus.');
    }

    public function file(GalleryMedia $media)
    {
        abort_unless($media->status === 'published' && $media->category()->where('is_active', true)->exists(),404);
        return $this->streamPath($media->media_path,$media->mime_type);
    }
    public function thumbnail(GalleryMedia $media)
    {
        abort_unless($media->status === 'published' && $media->thumbnail_path && $media->category()->where('is_active', true)->exists(),404);
        return $this->streamPath($media->thumbnail_path,Storage::disk('local')->mimeType($media->thumbnail_path) ?: 'image/jpeg');
    }
    private function streamPath(string $path,string $mime)
    {
        abort_unless(Storage::disk('local')->exists($path),404);
        // Symfony BinaryFileResponse supports HTTP range requests, allowing native video seeking.
        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
