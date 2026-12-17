<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialDatasetResource;
use App\Models\SpatialDataset;
use App\Models\SpatialPlan;
use App\Models\SpatialThematicData;
use App\Services\GIS\GdbFeatureImportService;
use App\Services\GIS\GdbMetadataImportService;
use App\Services\GIS\GdbScannerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use ZipArchive;

class SpatialDatasetController extends Controller
{
    public function __construct(
        private readonly GdbScannerService $scanner,
        private readonly GdbMetadataImportService $metadataImporter,
        private readonly GdbFeatureImportService $featureImporter,
    ) {}

    /**
     * Display a paginated list of datasets.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:150'],
            'status' => ['sometimes', 'nullable', 'string', 'max:50'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = SpatialDataset::query()
            ->withCount([
                'layers as total_layers',

                'layers as thematic_layers' => function (Builder $query) {
                    $query->where('layer_type', 'thematic');
                },

                'layers as topology_layers' => function (Builder $query) {
                    $query->where('layer_type', 'topology');
                },

                'domains as total_domains',
            ])
            ->withSum('layers as total_features', 'feature_count')
            ->latest();

        if (! empty($validated['q'])) {
            $search = $validated['q'];

            $query->where(function (Builder $query) use ($search) {
                $query->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('code', 'ILIKE', "%{$search}%");
            });
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return SpatialDatasetResource::collection(
            $query->paginate($validated['per_page'] ?? 15)
                ->withQueryString()
        );
    }

    /**
     * Display a dataset.
     */
    public function show(SpatialDataset $dataset)
    {
        $this->loadStatistics($dataset);

        return new SpatialDatasetResource($dataset);
    }

    /**
     * Upload ZIP containing one FileGDB directory and import it.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'code' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9_-]+$/',
                'unique:spatial_datasets,code',
            ],
            'file' => [
                'required',
                'file',
                'mimes:zip',
                'max:524288',
            ],
        ]);

        $zipFile = $validated['file'];

        $datasetCode = $validated['code']
            ?? $this->generateDatasetCode($validated['name']);

        $storageRoot = storage_path('app/private/gis/datasets');
        $datasetDirectory = $storageRoot . '/' . Str::uuid();

        File::ensureDirectoryExists($storageRoot);

        try {
            File::ensureDirectoryExists($datasetDirectory);

            $gdbPath = $this->extractFileGdb(
                $zipFile->getRealPath(),
                $datasetDirectory
            );

            // Scan metadata dari direktori FileGDB.
            $scan = $this->scanner->scan($gdbPath);

            // Import metadata, layers, fields, dan domains.
            $metadataResult = $this->metadataImporter->import(
                $scan,
                $validated['name'],
                $datasetCode,
                $request->user()?->getAuthIdentifier(),
                $zipFile->getClientOriginalName()
            );

            $dataset = SpatialDataset::query()
                ->whereKey($metadataResult['dataset_id'])
                ->firstOrFail();

            $dataset->update([
                'original_filename' => $zipFile->getClientOriginalName(),
                'file_size' => $zipFile->getSize(),
            ]);

            // Import seluruh feature ke PostGIS.
            $featureResult = $this->featureImporter->importDataset(
                $dataset
            );

            $hasFailedLayers = $featureResult['failed_layers'] > 0;

            $dataset->update([
                'status' => $hasFailedLayers
                    ? 'import_failed'
                    : 'imported',
                'error_message' => $hasFailedLayers
                    ? 'Sebagian layer gagal diimpor. Periksa detail hasil import.'
                    : null,
            ]);

            $this->loadStatistics($dataset);

            return response()->json([
                'message' => $hasFailedLayers
                    ? 'Dataset tersimpan, tetapi sebagian layer gagal diimpor.'
                    : 'Dataset berhasil diimpor.',
                'data' => new SpatialDatasetResource($dataset),
                'import' => [
                    'metadata' => $metadataResult,
                    'features' => $featureResult,
                ],
            ], $hasFailedLayers
                ? Response::HTTP_MULTI_STATUS
                : Response::HTTP_CREATED
            );
        } catch (Throwable $exception) {
            report($exception);

            // Jangan menghapus direktori apabila metadata sudah
            // berhasil dibuat. Dataset tersebut perlu dipertahankan
            // untuk pemeriksaan dan proses pemulihan.
            $existingDataset = SpatialDataset::query()
                ->where('code', $datasetCode)
                ->exists();

            if (! $existingDataset) {
                File::deleteDirectory($datasetDirectory);
            }

            return response()->json([
                'message' => 'Import dataset gagal.',
                'error' => app()->hasDebugModeEnabled()
                    ? $exception->getMessage()
                    : 'Terjadi kesalahan saat memproses FileGDB.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Delete dataset and its related database records.
     */
    public function destroy(SpatialDataset $dataset): JsonResponse
    {
        $filePath = $dataset->file_path;

        $storageRoot = realpath(
            storage_path('app/private/gis/datasets')
        );

        $safeDirectory = null;

        if ($filePath && $storageRoot) {
            $realGdbPath = realpath($filePath);

            if (
                $realGdbPath !== false
                && is_dir($realGdbPath)
                && str_starts_with(
                    $realGdbPath,
                    $storageRoot . DIRECTORY_SEPARATOR
                )
            ) {
                $safeDirectory = dirname($realGdbPath);
            }
        }

        DB::transaction(function () use ($dataset) {
            $layerIds = $dataset->layers()->pluck('id');

            // FK lama menggunakan nullOnDelete, sehingga record rencana tidak
            // ikut terhapus otomatis. Hapus relasi tingkat aplikasi secara eksplisit.
            SpatialPlan::query()
                ->where('dataset_id', $dataset->id)
                ->orWhereIn('layer_id', $layerIds)
                ->delete();

            SpatialThematicData::query()
                ->where('dataset_id', $dataset->id)
                ->orWhereIn('layer_id', $layerIds)
                ->delete();

            // Detail layer, feature, style, domain, dan domain values tetap
            // mengikuti foreign key/cascade yang sudah ada.
            $dataset->delete();
        }, 3);

        // Hapus file fisik hanya setelah transaksi database berhasil.
        if ($safeDirectory && File::isDirectory($safeDirectory)) {
            File::deleteDirectory($safeDirectory);
        }

        return response()->json([
            'message' => 'Dataset berhasil dihapus.',
        ]);
    }

    /**
     * Load aggregate statistics for the resource.
     */
    private function loadStatistics(SpatialDataset $dataset): void
    {
        $dataset->loadCount([
            'layers as total_layers',

            'layers as thematic_layers' => function (Builder $query) {
                $query->where('layer_type', 'thematic');
            },

            'layers as topology_layers' => function (Builder $query) {
                $query->where('layer_type', 'topology');
            },

            'domains as total_domains',
        ]);

        $dataset->loadSum(
            'layers as total_features',
            'feature_count'
        );
    }

    /**
     * Generate unique dataset code from its name.
     */
    private function generateDatasetCode(string $name): string
    {
        $baseCode = Str::upper(Str::slug($name, '-'));

        if ($baseCode === '') {
            $baseCode = 'GIS-DATASET';
        }

        $code = $baseCode;
        $counter = 1;

        while (
            SpatialDataset::query()
                ->where('code', $code)
                ->exists()
        ) {
            $suffix = '-' . $counter++;
            $code = Str::limit(
                $baseCode,
                100 - strlen($suffix),
                ''
            ) . $suffix;
        }

        return $code;
    }

    
    /**
     * Safely extract a ZIP containing exactly one .gdb directory.
     */
    private function extractFileGdb(
        string $zipPath,
        string $destination
    ): string {
        $zip = new ZipArchive();

        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('File ZIP tidak dapat dibuka.');
        }

        try {
            $gdbRoots = [];
            $totalUncompressedSize = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);

                if (! $entry) {
                    throw new RuntimeException(
                        'Struktur ZIP tidak dapat dibaca.'
                    );
                }

                $entryName = str_replace('\\', '/', $entry['name']);
                $segments = explode('/', trim($entryName, '/'));

                if (
                    str_starts_with($entryName, '/')
                    || preg_match('/^[A-Za-z]:/', $entryName)
                    || in_array('..', $segments, true)
                ) {
                    throw new RuntimeException(
                        'ZIP mengandung path yang tidak aman.'
                    );
                }

                $totalUncompressedSize += $entry['size'];

                if ($totalUncompressedSize > 2147483648) {
                    throw new RuntimeException(
                        'Ukuran hasil ekstraksi ZIP melebihi batas 2 GB.'
                    );
                }

                foreach ($segments as $index => $segment) {
                    if (str_ends_with(strtolower($segment), '.gdb')) {
                        if ($index !== count($segments) - 1) {
                            $root = implode(
                                '/',
                                array_slice($segments, 0, $index + 1)
                            );

                            $gdbRoots[$root] = true;
                        }
                    }
                }
            }

            if (count($gdbRoots) !== 1) {
                throw new RuntimeException(
                    'ZIP harus berisi tepat satu direktori .gdb beserta isinya.'
                );
            }

            if (! $zip->extractTo($destination)) {
                throw new RuntimeException(
                    'Gagal mengekstrak FileGDB.'
                );
            }

            $relativePath = array_key_first($gdbRoots);

            $gdbPath = realpath(
                $destination . DIRECTORY_SEPARATOR .
                str_replace('/', DIRECTORY_SEPARATOR, $relativePath)
            );

            $realDestination = realpath($destination);

            if (
                $gdbPath === false
                || $realDestination === false
                || ! is_dir($gdbPath)
                || ! str_starts_with(
                    $gdbPath,
                    $realDestination . DIRECTORY_SEPARATOR
                )
            ) {
                throw new RuntimeException(
                    'Direktori FileGDB hasil ekstraksi tidak valid.'
                );
            }

            return $gdbPath;
        } finally {
            $zip->close();
        }
    }
}
