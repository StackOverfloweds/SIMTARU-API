<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialPlanResource;
use App\Http\Resources\GIS\PublicSpatialPlanResource;
use App\Models\SpatialLayer;
use App\Models\SpatialCategory;
use App\Models\SpatialPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpatialPlanController extends Controller
{
    /**
     * Daftar publik rencana tata ruang yang sudah dipublikasikan.
     * Layer hanya disertakan jika aktif, terlihat, dan dataset sudah diimpor.
     */
    public function publicIndex(Request $request)
    {
        $validated = $request->validate([
            'plan_type' => ['nullable', Rule::in(['rtrw', 'rdtr'])],
            'category' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:150'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = SpatialPlan::query()
            ->where('status', 'published')
            ->with([
                'dataset' => fn ($query) => $query->whereIn('status', ['imported', 'import_failed']),
                'categoryRelation:id,name,slug,plan_types',
                // Cek status impor LAYER itu sendiri, bukan status dataset
                // secara keseluruhan — satu layer lain yang gagal impor
                // fiturnya tidak boleh ikut menyembunyikan layer ini yang
                // sebenarnya berhasil (dataset bisa ditandai 'import_failed'
                // walau sebagian besar layernya sukses).
                'layer' => fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_visible', true)
                    ->where('import_status', 'imported')
                    ->whereHas('dataset', fn ($dataset) => $dataset->whereIn('status', ['imported', 'import_failed'])),
                'document' => fn ($query) => $query
                    ->where('status', 'published')
                    ->where('visibility', 'public'),
            ])
            ->when($validated['plan_type'] ?? null, fn (Builder $query, string $type) => $query->where('plan_type', $type))
            ->when($validated['category'] ?? null, fn (Builder $query, string $category) => $query->where(function (Builder $q) use ($category) { $q->where('category', $category)->orWhereHas('categoryRelation', fn (Builder $c) => $c->where('name', $category)); }))
            ->when($validated['q'] ?? null, function (Builder $query, string $term) {
                $query->where(function (Builder $query) use ($term) {
                    $query->where('name', 'ILIKE', "%{$term}%")
                        ->orWhere('code', 'ILIKE', "%{$term}%")
                        ->orWhere('area', 'ILIKE', "%{$term}%");
                });
            })
            ->latest();

        return PublicSpatialPlanResource::collection(
            $query->paginate($validated['per_page'] ?? 50)->withQueryString()
        );
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'plan_type' => ['required', Rule::in(['rtrw', 'rdtr'])],
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'review', 'published'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = SpatialPlan::query()
            ->with(['dataset:id,name,code,status', 'layer:id,name,geometry_type,feature_count', 'document:id,title,status,visibility', 'categoryRelation:id,name,slug,plan_types'])
            ->where('plan_type', $validated['plan_type'])
            ->when($validated['q'] ?? null, function (Builder $query, string $term) {
                $query->where(function (Builder $query) use ($term) {
                    $query->where('name', 'ILIKE', "%{$term}%")
                        ->orWhere('code', 'ILIKE', "%{$term}%")
                        ->orWhere('area', 'ILIKE', "%{$term}%")
                        ->orWhere('source', 'ILIKE', "%{$term}%");
                });
            })
            ->when($validated['category'] ?? null, fn (Builder $query, string $category) => $query->where(function (Builder $q) use ($category) { $q->where('category', $category)->orWhereHas('categoryRelation', fn (Builder $c) => $c->where('name', $category)); }))
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest();

        return SpatialPlanResource::collection($query->paginate($validated['per_page'] ?? 15)->withQueryString());
    }

    public function show(SpatialPlan $plan): SpatialPlanResource
    {
        $plan->load(['dataset:id,name,code,status', 'layer:id,name,geometry_type,feature_count', 'document:id,title,status,visibility', 'categoryRelation:id,name,slug,plan_types']);
        return new SpatialPlanResource($plan);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);
        $validated = $this->normalizeSpatialReferences($validated);
        $validated['created_by'] = $request->user('api')?->getAuthIdentifier();
        $plan = SpatialPlan::create($validated);
        $plan->load(['dataset:id,name,code,status', 'layer:id,name,geometry_type,feature_count', 'document:id,title,status,visibility', 'categoryRelation:id,name,slug,plan_types']);

        return (new SpatialPlanResource($plan))->response()->setStatusCode(201);
    }

    public function update(Request $request, SpatialPlan $plan): SpatialPlanResource
    {
        $validated = $this->validatedData($request, $plan);
        $validated = $this->normalizeSpatialReferences($validated, $plan);
        $plan->update($validated);
        $plan->load(['dataset:id,name,code,status', 'layer:id,name,geometry_type,feature_count', 'document:id,title,status,visibility', 'categoryRelation:id,name,slug,plan_types']);

        return new SpatialPlanResource($plan);
    }

    public function destroy(SpatialPlan $plan)
    {
        $plan->delete();
        return response()->json(['message' => 'Data rencana tata ruang berhasil dihapus.']);
    }

    private function validatedData(Request $request, ?SpatialPlan $plan = null): array
    {
        $type = $request->input('plan_type', $plan?->plan_type);
        $uniqueCode = Rule::unique('spatial_plans', 'code')
            ->where(fn ($query) => $query->where('plan_type', $type));
        if ($plan) {
            $uniqueCode->ignore($plan->getKey());
        }

        $validated = $request->validate([
            'plan_type' => [$plan ? 'sometimes' : 'required', Rule::in(['rtrw', 'rdtr'])],
            'name' => [$plan ? 'sometimes' : 'required', 'string', 'max:200'],
            'code' => [$plan ? 'sometimes' : 'required', 'string', 'max:100', $uniqueCode],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            // category_id is optional only for legacy clients; the updated UI always sends it.
            'category_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_categories,id'],
            'area' => ['sometimes', 'nullable', 'string', 'max:200'],
            'status' => ['sometimes', Rule::in(['draft', 'review', 'published'])],
            'period' => ['sometimes', 'nullable', 'string', 'max:50'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'source' => ['sometimes', 'nullable', 'string', 'max:255'],
            'dataset_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_datasets,id'],
            'layer_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_layers,id'],
            'document_id' => ['sometimes', 'nullable', 'uuid', 'exists:documents,id'],
        ]);

        $planType = $validated['plan_type'] ?? $plan?->plan_type;
        if (!empty($validated['category_id'])) {
            $category = SpatialCategory::query()->findOrFail($validated['category_id']);
            if (!$category->is_active) {
                abort(422, 'Kategori yang dipilih sudah nonaktif.');
            }
            if (!in_array($planType, $category->plan_types ?? [], true)) {
                abort(422, 'Kategori tidak berlaku untuk jenis rencana ' . strtoupper((string) $planType) . '.');
            }
            $validated['category'] = $category->name;
        } elseif (!empty($validated['category'])) {
            // Keep old integrations working while linking known category labels to the master table.
            $category = SpatialCategory::query()->where('name', $validated['category'])->first();
            if ($category) {
                if (!$category->is_active || !in_array($planType, $category->plan_types ?? [], true)) {
                    abort(422, 'Kategori tidak aktif atau tidak berlaku untuk jenis rencana ini.');
                }
                $validated['category_id'] = $category->id;
                $validated['category'] = $category->name;
            }
        } elseif (!$plan) {
            abort(422, 'Klasifikasi kategori wajib dipilih.');
        }

        return $validated;
    }

    private function normalizeSpatialReferences(array $data, ?SpatialPlan $plan = null): array
    {
        $datasetId = $data['dataset_id'] ?? $plan?->dataset_id;
        $layerId = $data['layer_id'] ?? $plan?->layer_id;

        // Saat rencana otomatis dari import lama dipublikasikan, pulihkan relasi
        // layer berdasarkan dataset + kategori + nama. Jangan memilih secara
        // acak bila terdapat lebih dari satu kandidat.
        if (empty($layerId) && !empty($datasetId)) {
            $categoryId = $data['category_id'] ?? $plan?->category_id;
            $planName = trim((string) ($data['name'] ?? $plan?->name ?? ''));
            $candidateQuery = SpatialLayer::query()->where('dataset_id', $datasetId);
            if ($categoryId) $candidateQuery->where('category_id', $categoryId);
            $candidates = $candidateQuery->get();
            $exact = $candidates->filter(function (SpatialLayer $layer) use ($planName) {
                $names = [
                    $layer->name,
                    $layer->source_layer_name,
                    data_get($layer->metadata, 'source_name'),
                    $layer->slug,
                ];
                return collect($names)->filter()->contains(fn ($name) => mb_strtolower(trim((string) $name)) === mb_strtolower($planName));
            });
            if ($exact->count() === 1) {
                $layerId = $exact->first()->id;
            } elseif ($candidates->count() === 1) {
                $layerId = $candidates->first()->id;
            }
        }

        if (empty($layerId)) return $data;
        $layer = SpatialLayer::query()->findOrFail($layerId);
        if ($datasetId && (string) $layer->dataset_id !== (string) $datasetId) {
            abort(422, 'Layer yang dipilih tidak termasuk dalam dataset tersebut.');
        }
        $data['layer_id'] = $layer->id;
        $data['dataset_id'] = $datasetId ?: $layer->dataset_id;
        return $data;
    }
}
