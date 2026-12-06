<?php

namespace App\Services\GIS\DTO;

class GdbDatasetData
{
    public function __construct(
        public readonly string $path,
        public readonly string $driver,
        public readonly string $driverLongName,
        public readonly array $layers,
        public readonly array $domains = [],
        public readonly array $relationships = [],
        public readonly array $metadata = [],
    ) {}

    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'format' => $this->driver,
            'driver_long_name' => $this->driverLongName,
            'layer_count' => count($this->layers),
            'layers' => array_map(
                fn (GdbLayerData $layer) => $layer->toArray(),
                $this->layers
            ),
            'domains' => $this->domains,
            'relationships' => $this->relationships,
            'metadata' => $this->metadata,
        ];
    }
}
