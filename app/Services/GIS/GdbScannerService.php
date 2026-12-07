<?php

namespace App\Services\GIS;

use App\Services\GIS\DTO\GdbDatasetData;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;
use JsonException;

class GdbScannerService
{
    public function __construct(
        private readonly GdbMetadataService $metadataService,
    ) {}

    public function scan(string $path): GdbDatasetData
    {
        $realPath = realpath($path);

        if ($realPath === false || ! is_dir($realPath)) {
            throw new RuntimeException(
                'Direktori FileGDB tidak ditemukan.'
            );
        }

        if (strtolower(pathinfo($realPath, PATHINFO_EXTENSION)) !== 'gdb') {
            throw new RuntimeException(
                'Format direktori tidak valid. FileGDB harus memiliki ekstensi .gdb.'
            );
        }

        $process = new Process([
            config('gis.gdal.ogrinfo', 'ogrinfo'),
            '-ro',
            '-json',
            '-so',
            $realPath,
        ]);

        $process->setTimeout((float) config('gis.scan.timeout',300));

        $process->run();

        if (! $process->isSuccessful()) {
            Log::error('GDAL GDB scan failed', [
                'path' => $realPath,
                'exit_code' => $process->getExitCode(),
                'error' => $process->getErrorOutput(),
            ]);

            throw new RuntimeException(
                'Gagal membaca FileGDB menggunakan GDAL: ' .
                trim($process->getErrorOutput())
            );
        }

        try {
            $data = json_decode(
                $process->getOutput(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'Output JSON GDAL tidak valid.',
                previous: $exception
            );
        }

        if (($data['driverShortName'] ?? null) !== 'OpenFileGDB') {
            throw new RuntimeException(
                'File tidak dikenali sebagai dataset OpenFileGDB.'
            );
        }

        return $this->metadataService->parse(
            $data,
            $realPath
        );
    }
}
