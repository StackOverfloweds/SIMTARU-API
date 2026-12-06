<?php

namespace App\Services\GIS;

use App\Models\SpatialDataset;
use App\Models\SpatialLayer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class GdbFeatureImportService
{
    private int $batchSize;

    private string $ogr2ogr;

    private int $timeout;

    public function __construct()
    {
        $this->batchSize = 250;
        $this->ogr2ogr = config('gis.gdal.ogr2ogr', 'ogr2ogr');
        $this->timeout = (int) config('gis.scan.timeout', 300);
    }

    /**
     * Import seluruh fitur dari setiap layer dalam dataset.
     */
    public function importDataset(SpatialDataset $dataset): array
    {
        $gdbPath = $dataset->file_path;

        if (! $gdbPath || ! is_dir($gdbPath)) {
            throw new RuntimeException(
                'FileGDB tidak ditemukan: '.($gdbPath ?? 'path kosong')
            );
        }

        $layers = $dataset->layers()
            ->orderBy('sort_order')
            ->get();

        if ($layers->isEmpty()) {
            throw new RuntimeException(
                'Dataset belum memiliki metadata layer.'
            );
        }

        $summary = [
            'dataset_id' => $dataset->id,
            'dataset_code' => $dataset->code,
            'total_layers' => $layers->count(),
            'successful_layers' => 0,
            'failed_layers' => 0,
            'total_features' => 0,
            'layers' => [],
        ];

        foreach ($layers as $layer) {
            try {
                $result = $this->importLayer($gdbPath, $layer);

                $summary['successful_layers']++;
                $summary['total_features'] += $result['imported_features'];
                $summary['layers'][] = $result;
            } catch (Throwable $exception) {
                $summary['failed_layers']++;

                $summary['layers'][] = [
                    'layer_id' => $layer->id,
                    'layer_name' => $layer->name,
                    'source_layer_name' => $layer->source_layer_name,
                    'status' => 'failed',
                    'error' => $exception->getMessage(),
                ];
            }
        }

        return $summary;
    }

    /**
     * Import satu layer menggunakan GeoJSONSeq.
     */
    public function importLayer(
        string $gdbPath,
        SpatialLayer $layer
    ): array {
        $sourceLayer = $layer->source_layer_name;

        if (! $sourceLayer) {
            throw new RuntimeException(
                "Source layer kosong untuk layer {$layer->name}."
            );
        }

        $directory = storage_path('app/private/gis-import');

        File::ensureDirectoryExists($directory);

        $tempFile = $directory.'/'.Str::uuid().'.geojsonl';

        $imported = 0;
        $batch = [];

        $layer->update([
            'import_status' => 'importing',
            'error_message' => null,
        ]);

        try {
            $this->exportLayer(
                $gdbPath,
                $sourceLayer,
                $tempFile,
                $layer->geometry_type
            );

            DB::transaction(function () use (
                $layer,
                $tempFile,
                &$imported,
                &$batch
            ) {
                /*
                 * Hapus data lama hanya untuk layer ini.
                 * Jika proses gagal, transaksi akan rollback.
                 */
                DB::table('spatial_features')
                    ->where('layer_id', $layer->id)
                    ->delete();

                $handle = fopen($tempFile, 'rb');

                if ($handle === false) {
                    throw new RuntimeException(
                        'Tidak dapat membuka file hasil ekspor.'
                    );
                }

                try {
                    while (($line = fgets($handle)) !== false) {
                        $line = trim($line);

                        if ($line === '') {
                            continue;
                        }

                        // Mendukung RFC 8142 Record Separator.
                        $line = ltrim($line, "\x1E");

                        $feature = json_decode(
                            $line,
                            true,
                            512,
                            JSON_THROW_ON_ERROR
                        );

                        if (($feature['type'] ?? null) !== 'Feature') {
                            continue;
                        }

                        $batch[] = $this->mapFeature(
                            $feature,
                            $layer
                        );

                        if (count($batch) >= $this->batchSize) {
                            $this->insertBatch($batch, $layer->srid);

                            $imported += count($batch);
                            $batch = [];
                        }
                    }
                } finally {
                    fclose($handle);
                }

                if ($batch !== []) {
                    $this->insertBatch($batch, $layer->srid);

                    $imported += count($batch);
                    $batch = [];
                }

                $layer->update([
                    'feature_count' => $imported,
                    'import_status' => 'imported',
                    'error_message' => null,
                ]);
            }, 3);

            return [
                'layer_id' => $layer->id,
                'layer_name' => $layer->name,
                'source_layer_name' => $sourceLayer,
                'status' => 'imported',
                'imported_features' => $imported,
            ];
        } catch (Throwable $exception) {
            $layer->update([
                'import_status' => 'failed',
                'error_message' => Str::limit(
                    $exception->getMessage(),
                    5000
                ),
            ]);

            throw $exception;
        } finally {
            if (File::exists($tempFile)) {
                File::delete($tempFile);
            }
        }
    }

    /**
     * Ekspor layer ke GeoJSONSeq menggunakan GDAL.
     */
    
    private function exportLayer(
        string $gdbPath,
        string $sourceLayer,
        string $outputFile,
        string $geometryType
    ): void {
        $dimension = str_ends_with(
            strtoupper($geometryType),
            'Z'
        ) ? 'XYZ' : 'XY';

        $process = new Process([
            $this->ogr2ogr,
            '-f',
            'GeoJSONSeq',
            $outputFile,
            $gdbPath,
            $sourceLayer,
            '-preserve_fid',
            '-dim',
            $dimension,
            '-lco',
            'RS=NO',
        ]);

        $process->setTimeout($this->timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(
                'GDAL gagal mengekspor layer '.$sourceLayer.': '.
                $process->getErrorOutput()
            );
        }

        if (! File::exists($outputFile) || File::size($outputFile) === 0) {
            throw new RuntimeException(
                'File hasil ekspor tidak terbentuk atau kosong.'
            );
        }
    }


    /**
     * Mapping satu GeoJSON Feature ke struktur spatial_features.
     */
    private function mapFeature(
        array $feature,
        SpatialLayer $layer
    ): array {
        $properties = $feature['properties'] ?? [];

        $geometry = $feature['geometry'] ?? null;

        if (! is_array($properties)) {
            $properties = [];
        }

        if ($geometry !== null && ! is_array($geometry)) {
            throw new RuntimeException(
                'Format geometry tidak valid pada layer '.$layer->name
            );
        }

        /*
         * FID diambil dari Feature.id.
         * Tidak membuat FID buatan jika sumber tidak menyediakannya.
         */
        $sourceFid = isset($feature['id'])
            ? (string) $feature['id']
            : null;

        return [
            'id' => (string) Str::uuid(),
            'layer_id' => $layer->id,
            'source_fid' => $sourceFid,
            'feature_code' => null,
            'name' => null,
            'properties' => json_encode(
                $properties,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            ),
            'geometry' => $geometry === null
                ? null
                : json_encode(
                    $geometry,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                ),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Insert batch dengan geometry PostGIS.
     */
    private function insertBatch(
        array $features,
        int $srid
    ): void {
        if ($features === []) {
            return;
        }

        $values = [];
        $bindings = [];

        foreach ($features as $feature) {
            $values[] = <<<'SQL'
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?::jsonb,
                    CASE
                        WHEN ?::text IS NULL THEN NULL
                        ELSE ST_SetSRID(
                            ST_GeomFromGeoJSON(?),
                            ?
                        )
                    END,
                    ?,
                    ?
                )
            SQL;

            array_push(
                $bindings,
                $feature['id'],
                $feature['layer_id'],
                $feature['source_fid'],
                $feature['feature_code'],
                $feature['name'],
                $feature['properties'],
                $feature['geometry'],
                $feature['geometry'],
                $srid,
                $feature['created_at'],
                $feature['updated_at']
            );
        }

        $sql = '
            INSERT INTO spatial_features (
                id,
                layer_id,
                source_fid,
                feature_code,
                name,
                properties,
                geom,
                created_at,
                updated_at
            )
            VALUES '.implode(',', $values);

        DB::insert($sql, $bindings);
    }
}
