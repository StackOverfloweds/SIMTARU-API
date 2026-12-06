<?php

namespace App\Console\Commands;

use App\Services\GIS\GdbMetadataImportService;
use App\Services\GIS\GdbScannerService;
use Illuminate\Console\Command;
use Throwable;

class ImportGdbMetadata extends Command
{
    protected $signature = 'gis:import-metadata
        {path : Lokasi direktori FileGDB}
        {--name= : Nama dataset}
        {--code= : Kode unik dataset}
        {--created-by= : UUID user pengimpor}';

    protected $description = 'Import metadata FileGDB ke database GIS';

    public function handle(
        GdbScannerService $scanner,
        GdbMetadataImportService $importer
    ): int {
        $path = $this->argument('path');
        $name = $this->option('name');
        $code = $this->option('code');
        $createdBy = $this->option('created-by');

        if (!$name || !$code) {
            $this->error('Opsi --name dan --code wajib diisi.');

            return self::FAILURE;
        }

        try {
            $this->info('Memindai FileGDB...');

            $scan = $scanner->scan($path);

            $this->info('Scan berhasil.');
            $this->line('Layers: '.count($scan->layers));
            $this->line('Domains: '.count($scan->domains));

            if (!$this->confirm('Lanjutkan import metadata ke database?', true)) {
                $this->warn('Import dibatalkan.');

                return self::SUCCESS;
            }

            $this->info('Mengimpor metadata...');

            $result = $importer->import(
                scan: $scan,
                datasetName: $name,
                datasetCode: $code,
                createdBy: $createdBy,
            );

            $this->newLine();
            $this->info('Import metadata berhasil.');

            $this->table(
                ['Informasi', 'Jumlah'],
                [
                    ['Dataset ID', $result['dataset_id']],
                    ['Dataset Code', $result['dataset_code']],
                    ['Layers', $result['layers_imported']],
                    ['Thematic Layers', $result['thematic_layers']],
                    ['Topology Layers', $result['topology_layers']],
                    ['Domains', $result['domains_imported']],
                    ['Domain Values', $result['domain_values_imported']],
                    ['Fields', $result['fields_imported']],
                ]
            );

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);

            $this->newLine();
            $this->error('Import metadata gagal.');
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
