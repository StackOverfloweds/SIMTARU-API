<?php

namespace App\Services\GIS;

use App\Models\SpatialDataset;
use App\Models\SpatialDomain;
use App\Models\SpatialCategory;
use App\Models\SpatialLayer;
use App\Models\SpatialLayerField;
use App\Models\SpatialPlan;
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
        ?string $sourceFilename = null,
    ): array {
        $this->validateScan($scan);

        return DB::transaction(function () use (
            $scan,
            $datasetName,
            $datasetCode,
            $createdBy,
            $sourceFilename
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
                    'original_filename' => $sourceFilename ?: basename($scan->path),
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

            $planType = $this->detectPlanType($scan, $datasetCode, $datasetName, $sourceFilename);
            $dataset->update(['plan_type' => $planType]);

            $categoryMap = $this->ensureSpatialCategories();
            $layerMap = $this->importLayers($dataset, $scan, $categoryMap, $planType);
            $plansCreated = $this->createPlansForImportedLayers($dataset, $layerMap, $categoryMap, $planType);
            $domainMap = $this->importDomains($dataset, $scan);
            $fieldCount = $this->importFields(
                $scan,
                $layerMap,
                $domainMap
            );

            return [
                'dataset_id' => $dataset->id,
                'dataset_code' => $dataset->code,
                'plan_type' => $planType,
                'classification_warning' => $planType ? null : 'Kode standar 5RD/50KB/25KT/250PR atau nama RDTR/RTRW tidak ditemukan; layer disimpan sebagai kategori umum dan tidak dibuatkan rencana otomatis.',
                'plans_created' => $plansCreated,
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

    /**
     * Ensure every category from the shared taxonomy (SpatialCategoryDefinitions,
     * also used by SpatialCategorySeeder) exists, and return the full slug map.
     * Unlike the seeder, this only creates missing categories — it never
     * overwrites administrator-edited name/description/plan_types on existing
     * rows, so running an import never undoes manual taxonomy edits.
     */
    private function ensureSpatialCategories(): array
    {
        $definitions = SpatialCategoryDefinitions::definitions();
        $categories = [];

        foreach ($definitions as $slug => $definition) {
            $parentId = null;
            if (isset($definition['parent'])) {
                $parentId = $categories[$definition['parent']]->id
                    ?? throw new RuntimeException(
                        "Parent kategori [{$definition['parent']}] harus didefinisikan sebelum [{$slug}]."
                    );
            }

            $categories[$slug] = SpatialCategory::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'plan_types' => $definition['plan_types'],
                    'parent_id' => $parentId,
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
            $subSlug = $this->classifyStrukturRuangSubdomain($normalized);
            $categoryId = ($subSlug && isset($categories[$subSlug]))
                ? $categories[$subSlug]->id
                : $categories['struktur-ruang']->id;

            return ['layer_type' => 'thematic', 'category_id' => $categoryId];
        }

        if (preg_match('/(?:^|[_\-])KS(?:[_\-]|$)/', $normalized) && isset($categories['kawasan-strategis'])) {
            return ['layer_type' => 'thematic', 'category_id' => $categories['kawasan-strategis']->id];
        }

        return ['layer_type' => 'thematic', 'category_id' => $categories['tematik']->id];
    }

    /**
     * Map the standard FileGDB "SR_<DOMAIN>" infrastructure group token to the
     * matching Struktur Ruang child category (see SpatialCategoryDefinitions).
     * Falls back to the generic 'struktur-ruang' category when the domain
     * token is not recognised, so unrecognised layers are never dropped.
     */
    private function classifyStrukturRuangSubdomain(string $normalized): ?string
    {
        $map = [
            'PUSATPELAYANAN' => 'sistem-pusat-permukiman',
            'TRANSPORTASI' => 'sistem-jaringan-transportasi',
            'ENERGI' => 'sistem-jaringan-energi',
            'TELEKOMUNIKASI' => 'sistem-jaringan-telekomunikasi',
            'SDA' => 'sistem-jaringan-sumber-daya-air',
            'AIR' => 'jaringan-air-minum',
            'AIRLIMBAHDANB3' => 'jaringan-prasarana-limbah-b3',
            'AIRLIMBAH' => 'jaringan-air-limbah',
            'DRAINASE' => 'jaringan-drainase',
            'PERSAMPAHAN' => 'jaringan-persampahan',
            'EVAKUASI' => 'jaringan-evakuasi',
            'PRASARANALAIN' => 'sistem-jaringan-prasarana-lainnya',
        ];

        // Longest token first so e.g. AIRLIMBAHDANB3 is matched before the
        // more generic AIR / AIRLIMBAH tokens that it also contains.
        uksort($map, fn ($a, $b) => strlen($b) <=> strlen($a));

        foreach ($map as $token => $slug) {
            if (preg_match('/(?:^|[_\-])SR[_\-]'.preg_quote($token, '/').'(?:[_\-]|$)/', $normalized)) {
                return $slug;
            }
        }

        return null;
    }

    /**
     * Detect plan scope from the standard FileGDB naming convention.
     * 5RD = RDTR; 50KB/25KT/250PR = RTRW (Permen ATR/BPN 14/2021, Lampiran II).
     */
    private function detectPlanType(
        GdbDatasetData $scan,
        string $datasetCode,
        string $datasetName,
        ?string $sourceFilename = null
    ): ?string {
        // Use only the uploaded archive/GDB basename and explicit dataset
        // identifiers. Do not inspect the random storage parent directory.
        $datasetSources = [
            $datasetCode,
            $datasetName,
            $sourceFilename ? pathinfo($sourceFilename, PATHINFO_FILENAME) : '',
            basename(rtrim($scan->path, DIRECTORY_SEPARATOR)),
        ];
        $datasetText = strtoupper(implode(' ', array_filter($datasetSources)));

        $hasRtrwScale = preg_match('/(?:^|[^A-Z0-9])(?:50KB|25KT|250PR)(?:[^A-Z0-9]|$)/', $datasetText) === 1;
        $hasRdtrScale = preg_match('/(?:^|[^A-Z0-9])5RD(?:[^A-Z0-9]|$)/', $datasetText) === 1;

        // Standard scale tokens take precedence over free-text labels.
        if ($hasRtrwScale && ! $hasRdtrScale) return 'rtrw';
        if ($hasRdtrScale && ! $hasRtrwScale) return 'rdtr';

        $rtrwVotes = 0;
        $rdtrVotes = 0;
        foreach ($scan->layers as $layer) {
            $name = strtoupper($layer->name);
            if (preg_match('/(?:^|[^A-Z0-9])(?:50KB|25KT|250PR)(?:[^A-Z0-9]|$)/', $name)) $rtrwVotes++;
            if (preg_match('/(?:^|[^A-Z0-9])5RD(?:[^A-Z0-9]|$)/', $name)) $rdtrVotes++;
        }
        if ($rtrwVotes > $rdtrVotes) return 'rtrw';
        if ($rdtrVotes > $rtrwVotes) return 'rdtr';

        // Text fallback only when no standard scale token is present.
        if (preg_match('/(?:^|[^A-Z0-9])RTRW(?:[^A-Z0-9]|$)/', $datasetText)) return 'rtrw';
        if (preg_match('/(?:^|[^A-Z0-9])RDTR(?:[^A-Z0-9]|$)/', $datasetText)) return 'rdtr';

        return null;
    }

    private function categorySlugForId(string $categoryId, array $categories): string
    {
        foreach ($categories as $slug => $category) {
            if ($category->id === $categoryId) return $slug;
        }
        return 'tematik';
    }

    /**
     * Create draft plan records automatically; publication remains an explicit
     * Admin action. One record is linked to each recognised planning layer.
     */
    private function createPlansForImportedLayers(
        SpatialDataset $dataset,
        array $layerMap,
        array $categories,
        ?string $planType
    ): int {
        if (! in_array($planType, ['rtrw', 'rdtr'], true)) return 0;

        $created = 0;
        foreach ($layerMap as $sourceName => $layer) {
            $slug = $this->categorySlugForId((string) $layer->category_id, $categories);
            // 'tematik' and 'topologi' are supporting data, never a planning
            // layer themselves — everything else (pola-ruang, struktur-ruang,
            // kawasan-strategis, and their granular children) is eligible.
            if (in_array($slug, ['tematik', 'topologi'], true)) continue;

            $category = $categories[$slug];
            if (! in_array($planType, $category->plan_types ?? [], true)) continue;
            $code = Str::limit('AUTO-'.$dataset->id.'-'.Str::upper(Str::slug($sourceName)), 100, '');
            SpatialPlan::updateOrCreate(
                ['plan_type' => $planType, 'code' => $code],
                [
                    'name' => $layer->name,
                    'category' => $category->name,
                    'category_id' => $category->id,
                    'area' => null,
                    'status' => 'draft',
                    'period' => null,
                    'description' => 'Dibuat otomatis dari import FileGDB. Layer: '.$layer->name,
                    'source' => $dataset->original_filename ?: 'FileGDB',
                    'dataset_id' => $dataset->id,
                    'layer_id' => $layer->id,
                    'created_by' => $dataset->created_by,
                ]
            );
            $created++;
        }
        return $created;
    }

    private function importLayers(
        SpatialDataset $dataset,
        GdbDatasetData $scan,
        array $categories,
        ?string $planType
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
            $style = app(SpatialStandardStyleService::class)->forLayer(
                $planType ?: 'rtrw',
                $this->categorySlugForId($classification['category_id'], $categories),
                $sourceLayer->geometryType ?: '',
                $sourceLayer->fields,
                $sourceName,
                $scan->domains
            );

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
                    'style' => $style,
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
