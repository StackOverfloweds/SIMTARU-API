<?php

namespace App\Services\GIS\DTO;

class GdbLayerData
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $alias,
        public readonly bool $isSpatial,
        public readonly ?string $geometryType,
        public readonly ?string $geometryColumn,
        public readonly ?string $fidColumn,
        public readonly ?int $featureCount,
        public readonly ?int $horizontalSrid,
        public readonly ?int $verticalSrid,
        public readonly ?array $extent,
        public readonly array $fields,
        public readonly array $geometryFields,
        public readonly array $metadata,
    ) {}

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'alias' => $this->alias,
            'is_spatial' => $this->isSpatial,
            'geometry_type' => $this->geometryType,
            'geometry_column' => $this->geometryColumn,
            'fid_column' => $this->fidColumn,
            'feature_count' => $this->featureCount,
            'horizontal_srid' => $this->horizontalSrid,
            'vertical_srid' => $this->verticalSrid,
            'extent' => $this->extent,
            'fields' => $this->fields,
            'geometry_fields' => $this->geometryFields,
            'metadata' => $this->metadata,
        ];
    }
}
