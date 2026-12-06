<?php

namespace App\Console\Commands;

use App\Models\SpatialDataset;
use App\Services\GIS\GdbFeatureImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportGdbFeatures extends Command
{
    protected $signature = 'gis:import-features
        {dataset : Dataset code}
        {--layer= : Import satu layer berdasarkan slug}
        {--type= : thematic atau topology}';

    protected $description =
        'Import GIS features dari FileGDB ke PostGIS';

    public function handle(
        GdbFeatureImportService $importer
    ): int {
        $dataset = SpatialDataset::query()
            ->where('code', $this->argument('dataset'))
            ->first();

        if (! $dataset) {
            $this->error('Dataset tidak ditemukan.');

            return self::FAILURE;
        }

        $layerType = $this->option('type');

        if (
            $layerType !== null &&
            ! in_array($layerType, ['thematic', 'topology'], true)
        ) {
            $this->error(
                'Jenis layer harus thematic atau topology.'
            );

            return self::FAILURE;
        }

        if ($this->option('layer') && $layerType !== null) {
            $this->error(
                'Gunakan --layer atau --type, bukan keduanya.'
            );

            return self::FAILURE;
        }

        $this->newLine();

        $this->info('Dataset: '.$dataset->name);
        $this->info('Code: '.$dataset->code);

        try {
            if ($this->option('layer')) {
                return $this->importSingleLayer(
                    $importer,
                    $dataset
                );
            }

            return $this->importMultipleLayers(
                $importer,
                $dataset,
                $layerType
            );
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function importSingleLayer(
        GdbFeatureImportService $importer,
        SpatialDataset $dataset
    ): int {
        $layer = $dataset->layers()
            ->where('slug', $this->option('layer'))
            ->first();

        if (! $layer) {
            $this->error('Layer tidak ditemukan.');

            return self::FAILURE;
        }

        $this->info('Import layer: '.$layer->name);

        $result = $importer->importLayer(
            $dataset->file_path,
            $layer
        );

        $this->table(
            ['Layer', 'Status', 'Imported'],
            [[
                $result['layer_name'],
                $result['status'],
                $result['imported_features'],
            ]]
        );

        return self::SUCCESS;
    }

    private function importMultipleLayers(
        GdbFeatureImportService $importer,
        SpatialDataset $dataset,
        ?string $layerType
    ): int {
        $this->warn('Import akan memproses layer secara berurutan.');

        if ($layerType === null) {
            $this->warn(
                'Mode: seluruh thematic dan topology layers.'
            );
        } else {
            $this->warn('Mode: '.$layerType);
        }

        if (! $this->confirm(
            'Lanjutkan proses import? Layer yang sudah pernah diimpor akan di-reimport.'
        )) {
            $this->info('Import dibatalkan.');

            return self::SUCCESS;
        }

        $result = $importer->importDataset(
            $dataset,
            $layerType
        );

        $this->newLine();

        $this->info('Import selesai.');

        $this->table(
            ['Metric', 'Value'],
            [
                ['Total layers', $result['total_layers']],
                ['Successful layers', $result['successful_layers']],
                ['Failed layers', $result['failed_layers']],
                ['Total features', $result['total_features']],
            ]
        );

        $rows = [];

        foreach ($result['layers'] as $item) {
            $rows[] = [
                $item['layer_name'],
                $item['status'],
                $item['imported_features'] ?? 0,
                $item['error'] ?? '-',
            ];
        }

        $this->table(
            ['Layer', 'Status', 'Features', 'Error'],
            $rows
        );

        return $result['failed_layers'] > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
