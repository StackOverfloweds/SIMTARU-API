<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'theme.active', 'group' => 'theme', 'value' => 'samudra', 'is_public' => true],
            ['key' => 'profile.vision_mission', 'group' => 'profile', 'value' => ['vision' => '', 'mission' => []], 'is_public' => true],
            ['key' => 'profile.organization', 'group' => 'profile', 'value' => [], 'is_public' => true],
            ['key' => 'contact.social', 'group' => 'contact', 'value' => ['instagram' => '', 'tiktok' => ''], 'is_public' => true],
            ['key' => 'permit.boundary_layer_id', 'group' => 'permit', 'value' => null, 'is_public' => false],
            ['key' => 'service.guides', 'group' => 'service', 'value' => [
                ['id' => 'webgis-rtrw', 'type' => 'webgis-rtrw', 'title' => 'Panduan WebGIS RTRW', 'description' => 'Panduan mengakses peta Rencana Tata Ruang Wilayah.', 'steps' => ['Buka menu Peta Wilayah.', 'Pilih dokumen RTRW yang tersedia.', 'Aktifkan layer yang ingin ditampilkan.', 'Gunakan pencarian dan identifikasi fitur untuk membaca informasi peta.'], 'enabled' => true],
                ['id' => 'webgis-rdtr', 'type' => 'webgis-rdtr', 'title' => 'Panduan WebGIS RDTR', 'description' => 'Panduan mengakses peta Rencana Detail Tata Ruang.', 'steps' => ['Buka menu Peta Wilayah.', 'Pilih dokumen RDTR yang tersedia.', 'Pilih layer dan zona yang ingin diperiksa.', 'Klik objek peta untuk melihat atributnya.'], 'enabled' => true],
                ['id' => 'shp', 'type' => 'shp', 'title' => 'Pengajuan Izin Usaha dengan SHP', 'description' => 'Ajukan permohonan dengan melampirkan berkas SHP dalam satu arsip ZIP.', 'steps' => ['Masuk ke akun SIMTARU.', 'Siapkan berkas .shp, .shx, dan .dbf dalam satu ZIP (sertakan .prj bila tersedia).', 'Isi identitas pemohon dan informasi usaha.', 'Masukkan koordinat X (longitude) dan Y (latitude) dalam EPSG:4326.', 'Unggah ZIP SHP dan kirim pengajuan.'], 'enabled' => true],
                ['id' => 'non-shp', 'type' => 'non-shp', 'title' => 'Pengajuan Tanpa SHP', 'description' => 'Layanan ini belum dibuka.', 'steps' => [], 'enabled' => false],
            ], 'is_public' => true],
        ];

        foreach ($defaults as $item) {
            SystemSetting::firstOrCreate(['key' => $item['key']], $item);
        }
    }
}
