<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialPlanResource;
use App\Models\SpatialLayer;
use App\Models\SpatialPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpatialPlanController extends Controller
{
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
            ->with(['dataset:id,name,code,status', 'layer:id,name,geometry_type,feature_count', 'document:id,title,status,visibility'])
            ->where('plan_type', $validated['plan_type'])
            ->when($validated['q'] ?? null, function (Builder $query, string $term) {
                $query->where(function (Builder $query) use ($term) {
                    $query->where('name', 'ILIKE', "%{$term}%")
                        ->orWhere('code', 'ILIKE', "%{$term}%")
                        ->orWhere('area', 'ILIKE', "%{$term}%")
                        ->orWhere('source', 'ILIKE', "%{$term}%");
                });
            })
            ->when($validated['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest();

        return SpatialPlanResource::collection($query->paginate($validated['per_page'] ?? 15)->withQueryString());
    }

    public function show(SpatialPlan $plan): SpatialPlanResource
    {
        $plan->load(['dataset:id,name,code,status', 'layer:id,name,geometry_type,feature_count', 'document:id,title,status,visibility']);
        return new SpatialPlanResource($plan);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);
        $validated = $this->normalizeSpatialReferences($validated);
        $validated['created_by'] = $request->user('api')?->getAuthIdentifier();
        $plan = SpatialPlan::create($validated);
        $plan->load(['dataset:id,name,code,status', 'layer:id,name,geometry_type,feature_count', 'document:id,title,status,visibility']);

        return (new SpatialPlanResource($plan))->response()->setStatusCode(201);
    }

    public function update(Request $request, SpatialPlan $plan): SpatialPlanResource
    {
        $validated = $this->validatedData($request, $plan);
        $validated = $this->normalizeSpatialReferences($validated);
        $plan->update($validated);
        $plan->load(['dataset:id,name,code,status', 'layer:id,name,geometry_type,feature_count', 'document:id,title,status,visibility']);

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

        return $request->validate([
            'plan_type' => [$plan ? 'sometimes' : 'required', Rule::in(['rtrw', 'rdtr'])],
            'name' => [$plan ? 'sometimes' : 'required', 'string', 'max:200'],
            'code' => [$plan ? 'sometimes' : 'required', 'string', 'max:100', $uniqueCode],
            'category' => [$plan ? 'sometimes' : 'required', 'string', 'max:100'],
            'area' => ['sometimes', 'nullable', 'string', 'max:200'],
            'status' => ['sometimes', Rule::in(['draft', 'review', 'published'])],
            'period' => ['sometimes', 'nullable', 'string', 'max:50'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'source' => ['sometimes', 'nullable', 'string', 'max:255'],
            'dataset_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_datasets,id'],
            'layer_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_layers,id'],
            'document_id' => ['sometimes', 'nullable', 'uuid', 'exists:documents,id'],
        ]);
    }

    private function normalizeSpatialReferences(array $data): array
    {
        if (empty($data['layer_id'])) return $data;

        $layer = SpatialLayer::query()->findOrFail($data['layer_id']);
        $datasetId = $data['dataset_id'] ?? null;
        if ($datasetId && $layer->dataset_id !== $datasetId) {
            abort(422, 'Layer yang dipilih tidak termasuk dalam dataset tersebut.');
        }

        // Simpan dataset induk otomatis jika pemanggil hanya mengirim layer.
        $data['dataset_id'] = $datasetId ?: $layer->dataset_id;
        return $data;
    }
}
