<?php

namespace App\Console\Commands;

use App\Models\SpatialDataset;
use App\Models\SpatialLayer;
use App\Services\GIS\GdbFeatureImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportGdbFeatures extends Command
{
    protected $signature = 'gis:import-features
        {dataset : Dataset code}
        {--layer= : Layer slug untuk import satu layer}';

    protected $description = 'Import GIS features dari FileGDB ke PostGIS';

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

        $this->info('Dataset: '.$dataset->name);
        $this->info('Code: '.$dataset->code);

        try {
            if ($this->option('layer')) {
                return $this->importSingleLayer(
                    $importer,
                    $dataset
                );
            }

            return $this->importAllLayers(
                $importer,
                $dataset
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

    private function importAllLayers(
        GdbFeatureImportService $importer,
        SpatialDataset $dataset
    ): int {
        $this->warn(
            'Mode import semua layer. Setiap layer diproses dalam transaksi terpisah.'
        );

        $result = $importer->importDataset($dataset);

        $this->table(
            ['Metric', 'Value'],
            [
                ['Total layers', $result['total_layers']],
                ['Successful layers', $result['successful_layers']],
                ['Failed layers', $result['failed_layers']],
                ['Total features', $result['total_features']],
            ]
        );

        $this->table(
            ['Layer', 'Status', 'Imported', 'Error'],
            collect($result['layers'])->map(fn ($item) => [
                $item['layer_name'],
                $item['status'],
                $item['imported_features'] ?? 0,
                $item['error'] ?? '-',
            ])->toArray()
        );

        return $result['failed_layers'] > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
