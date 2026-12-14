<?php

namespace App\Services\GIS;

use App\Models\SpatialLayer;

/**
 * Default cartographic rules based on Permen ATR/BPN No. 14 Tahun 2021,
 * Lampiran VII (Tabel VII.7 and VII.17). Admin cannot override these
 * standards through the layer editor; styles are assigned on import.
 */
class SpatialStandardStyleService
{
    private const ZONE_COLORS = [
        'BA' => '#97DBF2', 'HL' => '#325F28', 'LG' => '#696900',
        'PS' => '#05D7D7', 'RTH-1' => '#37550A', 'RTH-2' => '#416900',
        'RTH-3' => '#468700', 'RTH-4' => '#4BA500', 'RTH-5' => '#50C300',
        'RTH-6' => '#55E100', 'RTH-7' => '#5AFF00', 'RTH-8' => '#0F9100',
        'CA' => '#4646A5', 'CAL' => '#5A5AC3', 'SM' => '#6E6EE1',
        'SML' => '#8282FF', 'TN' => '#9B87FF', 'THR' => '#B9A5FF',
        'TWA' => '#D2BEFF', 'TWL' => '#E6D2FF', 'TB' => '#4696FF',
        'SPS' => '#46B4BE', 'SPK' => '#78CDD2', 'TP' => '#A0E6DC',
        'TPK' => '#C8F0E6', 'PAM' => '#1EB97D', 'PBM' => '#37D27D',
        'KPR' => '#50F57D', 'ADT' => '#056941', 'LGE-1' => '#968796',
        'LGE-2' => '#B48796', 'LGE-3' => '#D287B4', 'LGE-4' => '#CD8764',
        'CB' => '#FF37CD', 'EM' => '#2D966E', 'BJ' => '#EB1E1E',
        'HPT' => '#4B9B37', 'HP' => '#7DB437', 'HPK' => '#9BE137',
        'KR' => '#9BC89B', 'P-1' => '#C8F546', 'P-2' => '#E6FF4B',
        'P-3' => '#AFAF37', 'P-4' => '#B9EBB9', 'IK-1' => '#649BD2',
        'IK-2' => '#82B9D2', 'KEG' => '#B49678', 'MRA' => '#192D4B',
        'MLG' => '#2D415F', 'MNL' => '#415573', 'MBT' => '#5F7391',
        'BR' => '#7D91AF', 'MG' => '#9BAFCD', 'PB' => '#CD0000',
        'PTL' => '#00FFCD', 'KPI' => '#690000', 'W' => '#FFA5FF',
        'PK' => '#F59B1E', 'PD' => '#EB9B3C', 'TR' => '#D73700',
        'HK' => '#9B00FF', 'R-1' => '#FFBE00', 'R-2' => '#FFDC00',
        'R-3' => '#FFF005', 'R-4' => '#FFFA4B', 'R-5' => '#FFFF9B',
        'SPU-1' => '#7D197D', 'SPU-2' => '#9B329B', 'SPU-3' => '#B94BB9',
        'SPU-4' => '#D764D7', 'RTNH' => '#005F5F', 'C-1' => '#F05500',
        'C-2' => '#F0731E', 'K-1' => '#FF6464', 'K-2' => '#FF8282',
        'K-3' => '#FFA5A5', 'KT' => '#9B9B9B', 'PL-1' => '#FF699B',
        'PL-2' => '#FF3769', 'PL-3' => '#FFC869', 'PL-4' => '#FFE687',
        'PL-5' => '#87001E', 'PL-6' => '#373737', 'PP' => '#D79B37',
    ];


    private const ZONE_LABEL_CODES = [
        'RIMBA KOTA' => 'RTH-1',
        'TAMAN KOTA' => 'RTH-2',
        'TAMAN KECAMATAN' => 'RTH-3',
        'TAMAN KELURAHAN' => 'RTH-4',
        'TAMAN RW' => 'RTH-5',
        'TAMAN RT' => 'RTH-6',
        'PEMAKAMAN' => 'RTH-7',
        'JALUR HIJAU' => 'RTH-8',
        'BADAN AIR' => 'BA',
        'HUTAN LINDUNG' => 'HL',
        'LINDUNG GAMBUT' => 'LG',
        'PERLINDUNGAN SETEMPAT' => 'PS',
        'CAGAR ALAM' => 'CA',
        'CAGAR ALAM LAUT' => 'CAL',
        'SUAKA MARGASATWA' => 'SM',
        'SUAKA MARGASATWA LAUT' => 'SML',
        'TAMAN NASIONAL' => 'TN',
        'TAMAN HUTAN RAYA' => 'THR',
        'TAMAN WISATA ALAM' => 'TWA',
        'TAMAN WISATA ALAM LAUT' => 'TWL',
        'TAMAN BURU' => 'TB',
        'HUTAN ADAT' => 'ADT',
        'CAGAR BUDAYA' => 'CB',
        'EKOSISTEM MANGROVE' => 'EM',
        'BADAN JALAN' => 'BJ',
        'HUTAN PRODUKSI TERBATAS' => 'HPT',
        'HUTAN PRODUKSI TETAP' => 'HP',
        'HUTAN PRODUKSI YANG DAPAT DIKONVERSI' => 'HPK',
        'PERKEBUNAN RAKYAT' => 'KR',
        'TANAMAN PANGAN' => 'P-1',
        'HORTIKULTURA' => 'P-2',
        'PERKEBUNAN' => 'P-3',
        'BADAN JALAN' => 'BJ',
        'CAMPURAN INTENSITAS MENENGAH/SEDANG' => 'C-2',
        'INSTALASI PENGOLAHAN AIR MINUM (IPAM)' => 'PL-3',
        'PARIWISATA' => 'W',
        'PERDAGANGAN DAN JASA SKALA SWP' => 'K-3',
        'PERDAGANGAN DAN JASA SKALA WP' => 'K-2',
        'PERGUDANGAN' => 'PL-6',
        'PERIKANAN BUDI DAYA' => 'IK-2',
        'PERKANTORAN' => 'KT',
        'PERTAHANAN DAN KEAMANAN' => 'HK',
        'PERUMAHAN KEPADATAN RENDAH' => 'R-4',
        'PERUMAHAN KEPADATAN SEDANG' => 'R-3',
        'PERUMAHAN KEPADATAN TINGGI' => 'R-2',
        'SPU SKALA KECAMATAN' => 'SPU-2',
        'SPU SKALA KELURAHAN' => 'SPU-3',
        'SPU SKALA RW' => 'SPU-4',
        'CAMPURAN INTENSITAS TINGGI' => 'C-1',
        'PERDAGANGAN DAN JASA SKALA KOTA' => 'K-1',
        'PERUMAHAN KEPADATAN SANGAT TINGGI' => 'R-1',
        'PERUMAHAN KEPADATAN SANGAT RENDAH' => 'R-5',
        'TAMAN RW' => 'RTH-5',
        'TAMAN RT' => 'RTH-6',
        'TANAMAN PANGAN' => 'P-1',
        'HORTIKULTURA' => 'P-2',
        'PETernakan' => 'P-4',
        'PETERNAKAN' => 'P-4',
        'PERIKANAN TANGKAP' => 'IK-1',
        'PENGEMBANGAN NUKLIR' => 'PL-5',
        'INSTALASI PENGOLAHAN AIR LIMBAH (IPAL)' => 'PL-4',
        'TEMPAT EVAKUASI SEMENTARA' => 'PL-1',
        'TEMPAT EVAKUASI AKHIR' => 'PL-2',
        'PENGELOLAAN PERSAMPAHAN' => 'PP',
        'TRANSPORTASI' => 'TR',
        'KAWASAN PERUNTUKAN INDUSTRI' => 'KPI',
    ];

    /**
     * Numeric coded-domain values found in the Muara Lawa RDTR FileGDB.
     * Values map to the official sub-zone symbol codes in Table VII.17.
     */
    private const GDB_SUBZONE_CODES = [
        '31010000' => 'BA',
        '32010000' => 'BJ',
        '32111200' => 'C-2',
        '32042000' => 'P-2',
        '32106201' => 'PL-3',
        '31031800' => 'RTH-8',
        '32090000' => 'W',
        '31031700' => 'RTH-7',
        '32112300' => 'K-3',
        '32112200' => 'K-2',
        '32106400' => 'PL-6',
        '32052000' => 'IK-2',
        '32113000' => 'KT',
        '32043000' => 'P-3',
        '31030000' => 'PS',
        '32130000' => 'HK',
        '32103400' => 'R-4',
        '32103300' => 'R-3',
        '32103200' => 'R-2',
        '31031100' => 'RTH-1',
        '32104200' => 'SPU-2',
        '32104300' => 'SPU-3',
        '32104400' => 'SPU-4',
        '31031300' => 'RTH-3',
        '31031400' => 'RTH-4',
        '31031200' => 'RTH-2',
        '32041000' => 'P-1',
        '32120000' => 'TR',
    ];

    public function forLayer(
        string $planType,
        string $categorySlug,
        string $geometryType,
        array $fields = [],
        string $sourceName = '',
        array $domains = []
    ): array {
        $geometry = strtolower($geometryType);
        $fieldNames = collect($fields)
            ->map(fn ($field) => strtoupper($field['name'] ?? ''))
            ->filter()
            ->values()
            ->all();

        // GDB stores zone codes as numeric domain values (e.g. 31031100),
        // while the regulation's symbol table uses labels such as RTH-1.
        // Build rules using both the raw domain code and its readable label.
        $priority = $planType === 'rdtr'
            ? ['KODSZN', 'NAMSZN', 'KODZON', 'NAMZON', 'KODKWS', 'KODRPR', 'NAMOBJ', 'KODE', 'JNSRPR']
            : ['KODKWS', 'KODRPR', 'KODSZN', 'NAMSZN', 'KODZON', 'NAMZON', 'NAMOBJ', 'KODE'];

        $attributeCandidates = array_values(array_filter(
            $priority,
            fn ($field) => in_array($field, $fieldNames, true)
        ));

        $rules = [];
        foreach ($fields as $field) {
            $fieldName = strtoupper($field['name'] ?? '');
            if (! in_array($fieldName, $attributeCandidates, true)) {
                continue;
            }

            // Explicit GDB numeric code mapping is authoritative for the supplied
            // Muara Lawa dataset; it does not depend on optional coded-domain metadata.
            foreach (self::GDB_SUBZONE_CODES as $rawCode => $standardCode) {
                $color = self::ZONE_COLORS[$standardCode] ?? null;
                if ($color) {
                    $rules[$fieldName][$rawCode] = $color;
                    $rules[$fieldName][$standardCode] = $color;
                }
            }

            $domainName = $field['domainName'] ?? null;
            $codedValues = $domainName && isset($domains[$domainName]['codedValues'])
                ? $domains[$domainName]['codedValues']
                : [];

            foreach ($codedValues as $rawCode => $label) {
                $normalizedLabel = strtoupper(trim((string) $label));
                $standardCode = self::ZONE_LABEL_CODES[$normalizedLabel] ?? $normalizedLabel;
                $color = self::ZONE_COLORS[$standardCode] ?? null;
                if ($color) {
                    $rules[$fieldName][strtoupper(trim((string) $rawCode))] = $color;
                    $rules[$fieldName][$normalizedLabel] = $color;
                    $rules[$fieldName][$standardCode] = $color;
                }
            }

            // Some imported GeoJSON retains only the readable object name.
            foreach (self::ZONE_LABEL_CODES as $label => $standardCode) {
                $color = self::ZONE_COLORS[$standardCode] ?? null;
                if ($color) {
                    $rules[$fieldName][$label] = $color;
                }
            }
        }


        // Full standards catalog generated from the user's workbook (826 entries).
        // It covers Pola Ruang, Struktur Ruang, Kawasan Strategis,
        // Ketentuan Tambahan, and Ketentuan Khusus for every map scale.
        $catalog = self::standardsCatalog();
        $targetGroup = self::categoryGroup($categorySlug, $sourceName);
        $targetLevels = $planType === 'rdtr'
            ? ['RDTR Kab/Kota']
            : ['RTRW Provinsi', 'RTRW Kabupaten', 'RTRW Kota'];
        $sourceCode = strtoupper($sourceName);
        if ($planType !== 'rdtr') {
            if (str_contains($sourceCode, '50KB')) {
                $targetLevels = ['RTRW Kabupaten'];
            } elseif (str_contains($sourceCode, '25KT')) {
                $targetLevels = ['RTRW Kota'];
            } elseif (str_contains($sourceCode, '250PR')) {
                $targetLevels = ['RTRW Provinsi'];
            }
        }

        $catalogFallback = null;
        foreach ($catalog as $standard) {
            if ($targetGroup && ($standard['group'] ?? null) !== $targetGroup) {
                continue;
            }
            if (! in_array($standard['map_level'] ?? '', $targetLevels, true)) {
                continue;
            }

            $standardColor = $standard['hex'] ?? null;
            if (! $standardColor) {
                // "Kawasan Rawan Bencana" is deliberately variable in the
                // source workbook; its color/pattern depends on hazard data.
                continue;
            }

            $normalizedName = self::normalizeValue((string) ($standard['name'] ?? ''));
            $normalizedCode = self::normalizeValue((string) ($standard['code'] ?? ''));

            // Feature object labels are matched only against object-name fields.
            // This avoids collisions from broad parent labels such as "Kawasan Lindung".
            if ($normalizedName !== '') {
                foreach (['NAMOBJ', 'NAMSZN', 'NAMZON'] as $fieldName) {
                    if (in_array($fieldName, $attributeCandidates, true)) {
                        $rules[$fieldName][$normalizedName] = $standardColor;
                    }
                }
            }

            // Symbol codes belong to code fields, not arbitrary name attributes.
            if ($normalizedCode !== '') {
                foreach (['KODSZN', 'KODKWS', 'KODRPR', 'KODZON', 'KODE'] as $fieldName) {
                    if (in_array($fieldName, $attributeCandidates, true)) {
                        $rules[$fieldName][$normalizedCode] = $standardColor;
                    }
                }
            }

            // A source layer whose own name exactly identifies a standard
            // can use that standard as its layer-level fallback.
            $normalizedSource = self::normalizeValue($sourceName);
            if ($normalizedSource !== '' && $normalizedName !== ''
                && ($normalizedSource === $normalizedName
                    || str_contains($normalizedSource, $normalizedName))) {
                $catalogFallback = $standardColor;
            }
        }

        // Resolve readable coded-domain labels to the complete workbook catalog.
        // This is independent of the small sample GDB numeric-code map above.
        $labelColorMap = [];
        foreach ($catalog as $standard) {
            if (($standard['group'] ?? null) !== $targetGroup
                || ! in_array($standard['map_level'] ?? '', $targetLevels, true)
                || empty($standard['hex'])) {
                continue;
            }
            $label = $standard['name'] ?? null;
            if ($label) {
                $labelColorMap[self::normalizeValue((string) $label)] = $standard['hex'];
            }
        }

        foreach ($fields as $field) {
            $fieldName = strtoupper($field['name'] ?? '');
            if (! in_array($fieldName, $attributeCandidates, true)) {
                continue;
            }
            $domainName = $field['domainName'] ?? null;
            $codedValues = $domainName && isset($domains[$domainName]['codedValues'])
                ? $domains[$domainName]['codedValues']
                : [];
            foreach ($codedValues as $rawCode => $label) {
                $normalizedLabel = self::normalizeValue((string) $label);
                if (isset($labelColorMap[$normalizedLabel])) {
                    $rules[$fieldName][strtoupper(trim((string) $rawCode))] = $labelColorMap[$normalizedLabel];
                    $rules[$fieldName][$normalizedLabel] = $labelColorMap[$normalizedLabel];
                }
            }
        }

        // If no feature attribute can classify a feature, use the matched
        // layer standard only when the source name is unambiguous.
        // Also accept source files whose properties already contain the
        // short regulatory code rather than a coded-domain integer.
        foreach ($attributeCandidates as $fieldName) {
            foreach (self::ZONE_COLORS as $code => $color) {
                $rules[$fieldName][$code] = $color;
            }
        }

        // Re-apply the workbook's full catalog last so its per-map-level
        // colors take precedence over legacy/sample mappings above.
        foreach ($catalog as $standard) {
            if (($standard['group'] ?? null) !== $targetGroup
                || ! in_array($standard['map_level'] ?? '', $targetLevels, true)
                || empty($standard['hex'])) {
                continue;
            }
            $name = self::normalizeValue((string) ($standard['name'] ?? ''));
            $code = self::normalizeValue((string) ($standard['code'] ?? ''));
            if ($name !== '') {
                foreach (['NAMOBJ', 'NAMSZN', 'NAMZON'] as $fieldName) {
                    if (in_array($fieldName, $attributeCandidates, true)) {
                        $rules[$fieldName][$name] = $standard['hex'];
                    }
                }
            }
            if ($code !== '') {
                foreach (['KODSZN', 'KODKWS', 'KODRPR', 'KODZON', 'KODE'] as $fieldName) {
                    if (in_array($fieldName, $attributeCandidates, true)) {
                        $rules[$fieldName][$code] = $standard['hex'];
                    }
                }
            }
        }

        $source = strtoupper($sourceName);
        $fallback = match (true) {
            $categorySlug === 'kawasan-strategis' => '#FF00C5',
            $categorySlug === 'struktur-ruang' && str_contains($source, 'JALAN TOL') => '#F50000',
            $categorySlug === 'struktur-ruang' && str_contains($source, 'ARTERI') => '#FF5100',
            $categorySlug === 'struktur-ruang' && str_contains($source, 'KOLEKTOR') => '#FF8C00',
            $categorySlug === 'struktur-ruang' && str_contains($source, 'LOKAL') => '#9B5AFF',
            $categorySlug === 'struktur-ruang' && str_contains($source, 'KERETA') => '#000000',
            $categorySlug === 'struktur-ruang' && str_contains($source, 'TRANSPORTASI') => '#FF8C00',
            $categorySlug === 'struktur-ruang' && str_contains($source, 'ENERGI') => '#F50000',
            $categorySlug === 'struktur-ruang' && str_contains($source, 'TELEKOMUNIKASI') => '#000000',
            $categorySlug === 'pola-ruang' => '#FF00FF',
            str_contains($geometry, 'point') => '#E68A2E',
            str_contains($geometry, 'line') => '#D73700',
            default => $catalogFallback ?? '#9B9B9B',
        };

        $firstAttribute = $attributeCandidates[0] ?? null;
        return [
            'standard' => 'Permen ATR/BPN No. 14 Tahun 2021 - Lampiran VII',
            'plan_type' => $planType,
            'category' => $categorySlug,
            'attribute' => $firstAttribute,
            'attributeCandidates' => $attributeCandidates,
            'rules' => $firstAttribute ? ($rules[$firstAttribute] ?? []) : [],
            'rulesByAttribute' => $rules,
            'standardsCatalogVersion' => 'Permen ATR/BPN 14/2021 - workbook user recap 2026-12-14',
            'legend' => array_values(array_map(
                fn ($item) => [
                    'name' => $item['name'] ?? '',
                    'code' => $item['code'] ?? null,
                    'color' => $item['hex'] ?? null,
                    'geometry' => $item['geometry'] ?? null,
                    'specification' => $item['specification'] ?? null,
                ],
                array_filter($catalog, fn ($item) =>
                    ($item['group'] ?? null) === $targetGroup
                    && in_array($item['map_level'] ?? '', $targetLevels, true)
                    && ! empty($item['hex'])
                )
            )),
            'color' => $fallback,
            'fillColor' => $fallback,
            'unmappedColor' => $categorySlug === 'pola-ruang' ? '#FF00FF' : null,
            'weight' => str_contains($geometry, 'line') ? 1.7 : 0.65,
            'opacity' => 0.82,
            'fillOpacity' => $categorySlug === 'pola-ruang' ? 0.68 : 0.32,
            'radius' => 4,
            'locked' => true,
        ];
    }

    private static function normalizeValue(string $value): string
    {
        $value = mb_strtoupper(trim($value), 'UTF-8');
        $value = preg_replace('/[\s_\-\/]+/u', ' ', $value);
        return trim($value);
    }

    private static function categoryGroup(string $categorySlug, string $sourceName = ''): ?string
    {
        $source = self::normalizeValue($sourceName);
        if (str_contains($categorySlug, 'ketentuan-khusus') || str_contains($source, 'KETENTUAN KHUSUS')) {
            return 'Ketentuan Khusus';
        }
        if (str_contains($categorySlug, 'ketentuan') || str_contains($source, 'KETENTUAN TAMBAHAN')) {
            return 'Ketentuan Tambahan';
        }
        return match ($categorySlug) {
            'pola-ruang' => 'Pola Ruang',
            'struktur-ruang' => 'Struktur Ruang',
            'kawasan-strategis' => 'Kawasan Strategis',
            'ketentuan-tambahan' => 'Ketentuan Tambahan',
            'ketentuan-khusus' => 'Ketentuan Khusus',
            default => null,
        };
    }

    private static function standardsCatalog(): array
    {
        static $catalog = null;
        if ($catalog !== null) {
            return $catalog;
        }

        $path = config_path('gis/symbolization_standards.json');
        if (! is_file($path)) {
            return $catalog = [];
        }

        $decoded = json_decode(file_get_contents($path), true);
        return $catalog = is_array($decoded['records'] ?? null) ? $decoded['records'] : [];
    }
}
