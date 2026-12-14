<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialThematicDataResource;
use App\Models\SpatialLayer;
use App\Models\SpatialThematicData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SpatialThematicDataController extends Controller
{
    /**
     * Public catalog: only published thematic records connected to an
     * imported dataset and an active, visible layer are exposed.
     * GET /public/gis/thematic-data
     */
    public function publicIndex(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2200'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = SpatialThematicData::query()
            ->where('status', 'published')
            ->whereNotNull('dataset_id')
            ->whereNotNull('layer_id')
            ->whereHas('dataset', fn (Builder $q) => $q->where('status', 'imported'))
            ->whereHas('layer', fn (Builder $q) => $q->where('is_active', true)->where('is_visible', true))
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(function (Builder $nested) use ($term) {
                    $nested->where('name', 'ILIKE', "%{$term}%")
                        ->orWhere('category', 'ILIKE', "%{$term}%")
                        ->orWhere('description', 'ILIKE', "%{$term}%");
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $q, string $category) => $q->where('category', $category))
            ->when($filters['year'] ?? null, fn (Builder $q, int $year) => $q->where('year', $year));

        $paginator = $query->with([
            'dataset:id,name,code,status',
            'layer:id,dataset_id,name,geometry_type,feature_count,is_active,is_visible,style',
        ])->latest()->paginate($filters['per_page'] ?? 100)->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Katalog data tematik publik berhasil dimuat.',
            'data' => SpatialThematicDataResource::collection($paginator->getCollection())->resolve(),
            'meta' => ['pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]],
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'review', 'published'])],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2200'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $base = SpatialThematicData::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $query->where(function (Builder $query) use ($term) {
                    $query->where('name', 'ILIKE', "%{$term}%")
                        ->orWhere('category', 'ILIKE', "%{$term}%")
                        ->orWhere('source', 'ILIKE', "%{$term}%")
                        ->orWhere('description', 'ILIKE', "%{$term}%");
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['year'] ?? null, fn (Builder $query, int $year) => $query->where('year', $year));

        $stats = [
            'total' => (clone $base)->count(),
            'published' => (clone $base)->where('status', 'published')->count(),
            'review' => (clone $base)->where('status', 'review')->count(),
        ];

        $paginator = $base->with([
            'dataset:id,name,code,status',
            'layer:id,dataset_id,name,geometry_type,feature_count',
        ])->latest()->paginate($filters['per_page'] ?? 15)->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Data tematik berhasil dimuat.',
            'data' => SpatialThematicDataResource::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
                'statistics' => $stats,
            ],
        ]);
    }

    public function show(SpatialThematicData $thematicData): SpatialThematicDataResource
    {
        $thematicData->load(['dataset:id,name,code,status', 'layer:id,dataset_id,name,geometry_type,feature_count']);
        return new SpatialThematicDataResource($thematicData);
    }

    public function store(Request $request)
    {
        $validated = $this->validatedData($request);
        $validated = $this->normalizeSpatialReferences($validated);
        $validated['created_by'] = $request->user('api')?->getAuthIdentifier();
        $record = DB::transaction(fn () => SpatialThematicData::create($validated));
        $record->load(['dataset:id,name,code,status', 'layer:id,dataset_id,name,geometry_type,feature_count']);
        return (new SpatialThematicDataResource($record))->response()->setStatusCode(201);
    }

    public function update(Request $request, SpatialThematicData $thematicData): SpatialThematicDataResource
    {
        $validated = $this->validatedData($request, $thematicData);
        $validated = $this->normalizeSpatialReferences($validated, $thematicData);
        $thematicData->update($validated);
        $thematicData->load(['dataset:id,name,code,status', 'layer:id,dataset_id,name,geometry_type,feature_count']);
        return new SpatialThematicDataResource($thematicData);
    }

    public function destroy(SpatialThematicData $thematicData)
    {
        $thematicData->delete();
        return response()->json(['success' => true, 'message' => 'Data tematik berhasil dihapus.']);
    }

    private function validatedData(Request $request, ?SpatialThematicData $record = null): array
    {
        return $request->validate([
            'name' => [$record ? 'sometimes' : 'required', 'string', 'max:200'],
            'category' => [$record ? 'sometimes' : 'required', 'string', 'max:100'],
            'source' => ['sometimes', 'nullable', 'string', 'max:255'],
            'year' => ['sometimes', 'nullable', 'integer', 'min:1900', 'max:2200'],
            'geometry_type' => ['sometimes', 'nullable', Rule::in(['Point', 'MultiPoint', 'LineString', 'MultiLineString', 'Polygon', 'MultiPolygon', 'GeometryCollection'])],
            'status' => ['sometimes', Rule::in(['draft', 'review', 'published'])],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'dataset_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_datasets,id'],
            'layer_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_layers,id'],
        ]);
    }

    private function normalizeSpatialReferences(array $data, ?SpatialThematicData $record = null): array
    {
        $layerId = array_key_exists('layer_id', $data) ? $data['layer_id'] : $record?->layer_id;
        $datasetId = array_key_exists('dataset_id', $data) ? $data['dataset_id'] : $record?->dataset_id;
        if (!$layerId) return $data;

        $layer = SpatialLayer::query()->findOrFail($layerId);
        if ($datasetId && $layer->dataset_id !== $datasetId) {
            abort(422, 'Layer yang dipilih tidak termasuk dalam dataset tersebut.');
        }
        $data['dataset_id'] = $datasetId ?: $layer->dataset_id;
        if (!array_key_exists('geometry_type', $data) || !$data['geometry_type']) {
            $data['geometry_type'] = $layer->geometry_type;
        }
        return $data;
    }
}
