<?php

return [
    'gdal' => [
        'ogrinfo' => env('GDAL_OGRINFO_BINARY', 'ogrinfo'),
        'ogr2ogr' => env('GDAL_OGR2OGR_BINARY', 'ogr2ogr'),
    ],

    'scan' => [
        'timeout' => (int) env('GIS_SCAN_TIMEOUT', 300),
    ],
];
