<?php

namespace App\Console\Commands;

use App\Models\SpatialDataset;
use App\Models\SpatialPlan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReclassifySpatialPlanTypes extends Command
{
    protected $signature = 'gis:reclassify-plan-types {--apply : Simpan perubahan ke database (default hanya preview)}';

    protected $description = 'Periksa dan perbaiki klasifikasi RTRW/RDTR dataset FileGDB yang sudah terdaftar.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $updated = 0;
        $skipped = 0;

        SpatialDataset::query()->with('layers:id,dataset_id,source_layer_name,name')->chunk(100, function ($datasets) use ($apply, &$updated, &$skipped) {
            foreach ($datasets as $dataset) {
                $type = $this->detect($dataset);
                if (! $type) {
                    $skipped++;
                    $this->line("SKIP {$dataset->name}: kode RTRW/RDTR tidak cukup jelas.");
                    continue;
                }

                $current = strtolower((string) $dataset->plan_type);
                if ($current === $type) {
                    continue;
                }

                $this->line(strtoupper($apply ? 'UPDATE' : 'PREVIEW')." {$dataset->name}: ".($current ?: 'NULL')." -> {$type}");
                if (! $apply) {
                    $updated++;
                    continue;
                }

                DB::transaction(function () use ($dataset, $type) {
                    $dataset->update(['plan_type' => $type]);
                    $layerIds = $dataset->layers()->pluck('id');
                    SpatialPlan::query()
                        ->where(function ($query) use ($dataset, $layerIds) {
                            $query->where('dataset_id', $dataset->id)
                                ->orWhereIn('layer_id', $layerIds);
                        })
                        ->update(['plan_type' => $type]);
                }, 3);
                $updated++;
            }
        });

        $this->newLine();
        $this->info(($apply ? 'Perubahan tersimpan: ' : 'Perkiraan perubahan: ').$updated);
        $this->warn('Dataset dilewati karena klasifikasi ambigu/tidak ditemukan: '.$skipped);
        if (! $apply) {
            $this->comment('Jalankan ulang dengan --apply untuk menyimpan perubahan setelah memeriksa hasil preview.');
        }

        return self::SUCCESS;
    }

    private function detect(SpatialDataset $dataset): ?string
    {
        $source = strtoupper(implode(' ', array_filter([
            $dataset->code,
            $dataset->name,
            $dataset->original_filename,
        ])));

        $rtrw = preg_match('/(?:^|[^A-Z0-9])(?:50KB|25KT|250PR)(?:[^A-Z0-9]|$)/', $source) === 1;
        $rdtr = preg_match('/(?:^|[^A-Z0-9])5RD(?:[^A-Z0-9]|$)/', $source) === 1;
        if ($rtrw && ! $rdtr) return 'rtrw';
        if ($rdtr && ! $rtrw) return 'rdtr';

        $rtrwVotes = 0;
        $rdtrVotes = 0;
        foreach ($dataset->layers as $layer) {
            $name = strtoupper(($layer->source_layer_name ?? '').' '.($layer->name ?? ''));
            if (preg_match('/(?:^|[^A-Z0-9])(?:50KB|25KT|250PR)(?:[^A-Z0-9]|$)/', $name)) $rtrwVotes++;
            if (preg_match('/(?:^|[^A-Z0-9])5RD(?:[^A-Z0-9]|$)/', $name)) $rdtrVotes++;
        }
        if ($rtrwVotes > $rdtrVotes) return 'rtrw';
        if ($rdtrVotes > $rtrwVotes) return 'rdtr';

        if (preg_match('/(?:^|[^A-Z0-9])RTRW(?:[^A-Z0-9]|$)/', $source)) return 'rtrw';
        if (preg_match('/(?:^|[^A-Z0-9])RDTR(?:[^A-Z0-9]|$)/', $source)) return 'rdtr';
        return null;
    }
}
