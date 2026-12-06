<?php

namespace App\Services\GIS;

use App\Services\GIS\DTO\GdbDatasetData;
use App\Services\GIS\DTO\GdbLayerData;
use InvalidArgumentException;

class GdbMetadataService
{
    public function parse(array $data, string $path): GdbDatasetData
    {
        if (! isset($data['layers']) || ! is_array($data['layers'])) {
            throw new InvalidArgumentException(
                'GDAL JSON tidak memiliki daftar layers yang valid.'
            );
        }

        $layers = array_map(
            fn (array $layer) => $this->parseLayer($layer),
            $data['layers']
        );

        return new GdbDatasetData(
            path: $path,
            driver: $data['driverShortName'] ?? 'Unknown',
            driverLongName: $data['driverLongName'] ?? 'Unknown',
            layers: $layers,
            domains: $data['domains'] ?? [],
            relationships: $data['relationships'] ?? [],
            metadata: $data['metadata'] ?? [],
        );
    }

    private function parseLayer(array $layer): GdbLayerData
    {
        $geometryFields = $layer['geometryFields'] ?? [];
        $primaryGeometry = $geometryFields[0] ?? null;

        $coordinateSystem = $primaryGeometry['coordinateSystem'] ?? [];

        $projJson = $coordinateSystem['projjson'] ?? [];

        $srids = $this->extractSrids($projJson);

        $layerMetadata = $layer['metadata'][''] ?? [];

        return new GdbLayerData(
            name: $layer['name'] ?? 'Unknown',
            alias: $layerMetadata['ALIAS_NAME'] ?? null,
            isSpatial: count($geometryFields) > 0,
            geometryType: $primaryGeometry['type'] ?? null,
            geometryColumn: $primaryGeometry['name'] ?? null,
            fidColumn: $layer['fidColumnName'] ?? null,
            featureCount: isset($layer['featureCount'])
                ? (int) $layer['featureCount']
                : null,
            horizontalSrid: $srids['horizontal'],
            verticalSrid: $srids['vertical'],
            extent: $primaryGeometry['extent'] ?? null,
            fields: $layer['fields'] ?? [],
            geometryFields: $geometryFields,
            metadata: $layer['metadata'] ?? [],
        );
    }

    private function extractSrids(array $projJson): array
    {
        $result = [
            'horizontal' => null,
            'vertical' => null,
        ];

        $components = $projJson['components'] ?? [];

        foreach ($components as $component) {
            $type = $component['type'] ?? null;
            $authority = $component['id']['authority'] ?? null;
            $code = $component['id']['code'] ?? null;

            if ($authority !== 'EPSG' || ! is_numeric($code)) {
                continue;
            }

            if ($type === 'GeographicCRS') {
                $result['horizontal'] = (int) $code;
            }

            if ($type === 'ProjectedCRS') {
                $result['horizontal'] = (int) $code;
            }

            if ($type === 'VerticalCRS') {
                $result['vertical'] = (int) $code;
            }
        }

        return $result;
    }
}
