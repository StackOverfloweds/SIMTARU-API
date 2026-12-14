<?php

namespace App\Console\Commands;

use App\Models\SpatialLayer;
use App\Services\GIS\SpatialStandardStyleService;
use Illuminate\Console\Command;

class RefreshSpatialStandardStyles extends Command
{
    protected $signature = 'gis:refresh-standard-styles';

    protected $description = 'Terapkan ulang style standar RTRW/RDTR pada layer yang sudah diimpor.';

    public function handle(SpatialStandardStyleService $styleService): int
    {
        $updated = 0;

        SpatialLayer::query()
            ->with(['dataset', 'category', 'fields.domain.values'])
            ->chunk(100, function ($layers) use ($styleService, &$updated) {
                foreach ($layers as $layer) {
                    $fields = [];
                    $domains = [];

                    foreach ($layer->fields as $field) {
                        $domainName = $field->domain?->name;
                        $fields[] = [
                            'name' => $field->name,
                            'domainName' => $domainName,
                        ];

                        if ($domainName) {
                            $domains[$domainName] = [
                                'codedValues' => $field->domain->values
                                    ->mapWithKeys(fn ($value) => [(string) $value->code => (string) $value->label])
                                    ->all(),
                            ];
                        }
                    }

                    $layer->update([
                        'style' => $styleService->forLayer(
                            $layer->dataset?->plan_type ?: 'rtrw',
                            $layer->category?->slug ?: 'tematik',
                            $layer->geometry_type ?: '',
                            $fields,
                            $layer->source_layer_name ?: $layer->name,
                            $domains
                        ),
                    ]);
                    $updated++;
                }
            });

        $this->info("Style standar diperbarui pada {$updated} layer.");
        return self::SUCCESS;
    }
}
