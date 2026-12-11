<?php

namespace App\Services\GIS;

use App\Models\SpatialDataset;
use App\Models\SpatialDomain;
use App\Models\SpatialCategory;
use App\Models\SpatialLayer;
use App\Models\SpatialLayerField;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use App\Services\GIS\DTO\GdbDatasetData;

class GdbMetadataImportService
{
    public function import(
        GdbDatasetData $scan,
        string $datasetName,
        string $datasetCode,
        ?string $createdBy = null,
    ): array {
        $this->validateScan($scan);

        return DB::transaction(function () use (
            $scan,
            $datasetName,
            $datasetCode,
            $createdBy
        ) {
            $dataset = SpatialDataset::updateOrCreate(
                ['code' => $datasetCode],
                [
                    'name' => $datasetName,
                    'source' => 'FileGDB',
                    'format' => $scan->driver,
                    'source_srid' => 4326,
                    'status' => 'metadata_imported',
                    'created_by' => $createdBy,
                    'original_filename' => basename($scan->path),
                    'file_path' => $scan->path,
                    'imported_at' => now(),
                    'error_message' => null,
                    'metadata' => [
                        'driver_long_name' => $scan->driverLongName,
                        'layer_count' => count($scan->layers),
                        'domain_count' => count($scan->domains),
                        'relationships' => $scan->relationships,
                        'gdal_metadata' => $scan->metadata,
                    ],
                ]
            );

            $categoryMap = $this->ensureSpatialCategories();
            $layerMap = $this->importLayers($dataset, $scan, $categoryMap);
            $domainMap = $this->importDomains($dataset, $scan);
            $fieldCount = $this->importFields(
                $scan,
                $layerMap,
                $domainMap
            );

            return [
                'dataset_id' => $dataset->id,
                'dataset_code' => $dataset->code,
                'layers_imported' => count($layerMap),
                'domains_imported' => count($domainMap),
                'domain_values_imported' => SpatialDomain::query()
                    ->where('dataset_id', $dataset->id)
                    ->withCount('values')
                    ->get()
                    ->sum('values_count'),
                'fields_imported' => $fieldCount,
                'thematic_layers' => collect($scan->layers)
                    ->filter(fn ($layer) => !$this->isTopology($layer->name))
                    ->count(),
                'topology_layers' => collect($scan->layers)
                    ->filter(fn ($layer) => $this->isTopology($layer->name))
                    ->count(),
            ];
        }, 3);
    }

    private function validateScan(GdbDatasetData $scan): void
    {
        if ($scan->driver !== 'OpenFileGDB') {
            throw new InvalidArgumentException(
                'Dataset bukan berasal dari driver OpenFileGDB.'
            );
        }

        if (empty($scan->layers)) {
            throw new InvalidArgumentException(
                'Dataset tidak memiliki layer.'
            );
        }

        $domainNames = array_fill_keys(
            array_keys($scan->domains),
            true
        );

        foreach ($scan->layers as $layer) {
            foreach ($layer->fields as $field) {
                $domainName = $field['domainName'] ?? null;

                if (
                    $domainName !== null
                    && !isset($domainNames[$domainName])
                ) {
                    throw new RuntimeException(
                        "Domain {$domainName} tidak ditemukan "
                        . "pada field {$field['name']} "
                        . "di layer {$layer->name}."
                    );
                }
            }
        }
    }

    private function ensureSpatialCategories(): array
    {
        $definitions = [
            'pola-ruang' => [
                'name' => 'Pola Ruang',
                'description' => 'Layer rencana pola ruang dari dataset RTRW/RDTR.',
            ],
            'struktur-ruang' => [
                'name' => 'Struktur Ruang',
                'description' => 'Layer rencana struktur ruang dari dataset RTRW/RDTR.',
            ],
            'tematik' => [
                'name' => 'Tematik',
                'description' => 'Layer data tematik pendukung tata ruang.',
            ],
            'topologi' => [
                'name' => 'Topologi',
                'description' => 'Layer hasil pemeriksaan dan validasi topologi geometri.',
            ],
        ];

        $categories = [];

        foreach ($definitions as $slug => $definition) {
            $categories[$slug] = SpatialCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'parent_id' => null,
                    'is_active' => true,
                ]
            );
        }

        return $categories;
    }

    /**
     * Classify source layers using the standard PR/SR tokens in FileGDB names.
     * Unknown non-topology layers remain in Tematik instead of being guessed.
     */
    private function classifySourceLayer(string $sourceName, array $categories): array
    {
        $normalized = strtoupper(trim($sourceName));

        if ($this->isTopology($sourceName)) {
            return ['layer_type' => 'topology', 'category_id' => $categories['topologi']->id];
        }

        if (preg_match('/(?:^|[_\-])PR(?:[_\-]|$)/', $normalized)) {
            return ['layer_type' => 'thematic', 'category_id' => $categories['pola-ruang']->id];
        }

        if (preg_match('/(?:^|[_\-])SR(?:[_\-]|$)/', $normalized)) {
            return ['layer_type' => 'thematic', 'category_id' => $categories['struktur-ruang']->id];
        }

        return ['layer_type' => 'thematic', 'category_id' => $categories['tematik']->id];
    }

    private function importLayers(
        SpatialDataset $dataset,
        GdbDatasetData $scan,
        array $categories
    ): array {
        $layerMap = [];

        foreach ($scan->layers as $index => $sourceLayer) {
            $sourceName = $sourceLayer->name;
            $slug = Str::slug($sourceName);

            if ($slug === '') {
                $slug = Str::lower($sourceName);
            }

            $classification = $this->classifySourceLayer($sourceName, $categories);
            $isTopology = $classification['layer_type'] === 'topology';

            $layer = SpatialLayer::updateOrCreate(
                [
                    'dataset_id' => $dataset->id,
                    'slug' => $slug,
                ],
                [
                    'name' => $sourceLayer->alias ?: $sourceName,
                    'description' => $sourceLayer->alias,
                    'category_id' => $classification['category_id'],
                    'layer_type' => $classification['layer_type'],
                    'geometry_type' => $sourceLayer->geometryType,
                    'srid' => $sourceLayer->horizontalSrid ?? 4326,
                    'source_layer_name' => $sourceName,
                    'source_srid' => $sourceLayer->horizontalSrid,
                    'feature_count' => $sourceLayer->featureCount ?? 0,
                    'import_status' => 'metadata_imported',
                    'error_message' => null,
                    'is_visible' => !$isTopology,
                    'is_active' => true,
                    'sort_order' => $index,
                    'style' => null,
                    'metadata' => [
                        'source_alias' => $sourceLayer->alias,
                        'geometry_column' => $sourceLayer->geometryColumn,
                        'fid_column' => $sourceLayer->fidColumn,
                        'vertical_srid' => $sourceLayer->verticalSrid,
                        'extent' => $sourceLayer->extent,
                        'geometry_fields' => $sourceLayer->geometryFields,
                        'source_metadata' => $sourceLayer->metadata,
                    ],
                ]
            );

            $layerMap[$sourceName] = $layer;
        }

        return $layerMap;
    }

    private function importDomains(
        SpatialDataset $dataset,
        GdbDatasetData $scan
    ): array {
        $domainMap = [];

        foreach ($scan->domains as $domainName => $sourceDomain) {
            if (!is_array($sourceDomain)) {
                throw new InvalidArgumentException(
                    "Struktur domain {$domainName} tidak valid."
                );
            }

            $domain = SpatialDomain::updateOrCreate(
                [
                    'dataset_id' => $dataset->id,
                    'name' => $domainName,
                ],
                [
                    'description' => $sourceDomain['description'] ?? null,
                    'domain_type' => $sourceDomain['type'] ?? 'unknown',
                    'field_type' => $sourceDomain['fieldType'] ?? null,
                    'split_policy' => $sourceDomain['splitPolicy'] ?? null,
                    'merge_policy' => $sourceDomain['mergePolicy'] ?? null,
                    'metadata' => $sourceDomain,
                ]
            );

            $domainMap[$domainName] = $domain;

            $codedValues = $sourceDomain['codedValues'] ?? [];

            // Hapus nilai lama agar proses import ulang
            // tidak menyisakan coded values yang sudah tidak ada.
            $domain->values()->delete();

            $sortOrder = 0;

            foreach ($codedValues as $code => $label) {
                $domain->values()->create([
                    'code' => $code,
                    'label' => (string) $label,
                    'sort_order' => $sortOrder++,
                ]);
            }
        }

        return $domainMap;
    }

    private function importFields(
        GdbDatasetData $scan,
        array $layerMap,
        array $domainMap
    ): int {
        $total = 0;

        foreach ($scan->layers as $sourceLayer) {
            $layer = $layerMap[$sourceLayer->name];

            $sourceFieldNames = [];

            foreach ($sourceLayer->fields as $index => $sourceField) {
                $fieldName = $sourceField['name'];
                $sourceFieldNames[] = $fieldName;

                $domainName = $sourceField['domainName'] ?? null;

                $domainId = $domainName !== null
                    ? $domainMap[$domainName]->id
                    : null;

                $defaultValue = $sourceField['defaultValue'] ?? null;

                if (is_array($defaultValue) || is_object($defaultValue)) {
                    $defaultValue = json_encode(
                        $defaultValue,
                        JSON_THROW_ON_ERROR
                    );
                } elseif ($defaultValue !== null) {
                    $defaultValue = (string) $defaultValue;
                }

                SpatialLayerField::updateOrCreate(
                    [
                        'layer_id' => $layer->id,
                        'name' => $fieldName,
                    ],
                    [
                        'domain_id' => $domainId,
                        'alias' => $sourceField['alias'] ?? null,
                        'data_type' => $sourceField['type'] ?? 'Unknown',
                        'width' => $sourceField['width'] ?? null,
                        'precision' => $sourceField['precision'] ?? null,
                        'is_nullable' => $sourceField['nullable'] ?? true,
                        'is_unique' => $sourceField['uniqueConstraint'] ?? false,
                        'default_value' => $defaultValue,
                        'sort_order' => $index,
                        'metadata' => $sourceField,
                    ]
                );

                $total++;
            }

            // Hapus definisi field yang sudah tidak ada
            // di sumber, tanpa menyentuh data fitur.
            $staleFields = SpatialLayerField::query()
                ->where('layer_id', $layer->id);

            if (!empty($sourceFieldNames)) {
                $staleFields->whereNotIn('name', $sourceFieldNames);
            }

            $staleFields->delete();
        }

        return $total;
    }

    private function isTopology(string $layerName): bool
    {
        return preg_match('/^T_\d+_/i', $layerName) === 1;
    }
}
