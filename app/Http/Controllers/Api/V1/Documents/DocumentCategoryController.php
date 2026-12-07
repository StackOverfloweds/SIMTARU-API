<?php

namespace App\Http\Controllers\Api\V1\Documents;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Documents\StoreDocumentCategoryRequest;
use App\Http\Requests\Api\V1\Documents\UpdateDocumentCategoryRequest;
use App\Http\Resources\Documents\DocumentCategoryResource;
use App\Models\DocumentCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DocumentCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query=DocumentCategory::query()->withCount('documents')->orderBy('name');
        if ($search=$request->string('search')->trim()->toString()) $query->where(fn($q)=>$q->where('name','ilike',"%{$search}%")->orWhere('slug','ilike',"%{$search}%"));
        $perPage=min(max((int)$request->query('per_page',15),1),100);
        return DocumentCategoryResource::collection($query->paginate($perPage));
    }
    public function store(StoreDocumentCategoryRequest $request)
    {
        $data=$request->validated();
        $data['slug']=$data['slug'] ?? Str::slug($data['name']);
        if (DocumentCategory::where('slug',$data['slug'])->exists()) return ApiResponse::validationError(['slug'=>['Slug sudah digunakan.']]);
        $category=DocumentCategory::create($data);
        return ApiResponse::success('Kategori dokumen berhasil dibuat.',new DocumentCategoryResource($category),201);
    }
    public function show(DocumentCategory $category) { return ApiResponse::success('Detail kategori dokumen.',new DocumentCategoryResource($category->loadCount('documents'))); }
    public function update(UpdateDocumentCategoryRequest $request, DocumentCategory $category)
    {
        $data=$request->validated();
        if (isset($data['name']) && !isset($data['slug'])) $data['slug']=Str::slug($data['name']);
        if (isset($data['slug']) && DocumentCategory::where('slug',$data['slug'])->whereKeyNot($category->id)->exists()) return ApiResponse::validationError(['slug'=>['Slug sudah digunakan.']]);
        $category->update($data);
        return ApiResponse::success('Kategori dokumen berhasil diperbarui.',new DocumentCategoryResource($category->refresh()));
    }
    public function destroy(DocumentCategory $category)
    {
        if ($category->documents()->exists()) return ApiResponse::error('Kategori tidak dapat dihapus karena masih digunakan oleh dokumen.',null,409);
        $category->delete();
        return ApiResponse::success('Kategori dokumen berhasil dihapus.');
    }
}
