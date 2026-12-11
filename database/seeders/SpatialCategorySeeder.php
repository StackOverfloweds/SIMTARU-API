<?php

namespace Database\Seeders;

use App\Models\SpatialCategory;
use App\Models\SpatialLayer;
use App\Models\SpatialPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpatialCategorySeeder extends Seeder
{
    /**
     * Seed the default spatial taxonomy used by RTRW and RDTR.
     *
     * Categories are created only when their slug does not exist. This keeps
     * administrator-managed names, descriptions, scopes, parent assignments,
     * and active flags intact when this seeder is executed again.
     *
     * The seeded names are application-level classification groups. They are
     * not a replacement for the official zoning codes, map legends, or legal
     * nomenclature contained in an approved RTRW/RDTR document.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $definitions = [
                // Shared top-level classifications.
                'pola-ruang' => [
                    'name' => 'Pola Ruang',
                    'description' => 'Kelompok peruntukan ruang yang membedakan kawasan lindung dan kawasan budi daya pada RTRW maupun RDTR.',
                    'plan_types' => ['rtrw', 'rdtr'],
                ],
                'struktur-ruang' => [
                    'name' => 'Struktur Ruang',
                    'description' => 'Kelompok sistem pusat permukiman dan sistem jaringan prasarana pada RTRW maupun RDTR.',
                    'plan_types' => ['rtrw', 'rdtr'],
                ],
                'kawasan-strategis' => [
                    'name' => 'Kawasan Strategis',
                    'description' => 'Kawasan strategis berdasarkan sudut kepentingan dan skala kewenangannya dalam RTRW.',
                    'plan_types' => ['rtrw'],
                ],
                'arahan-pemanfaatan-ruang' => [
                    'name' => 'Arahan Pemanfaatan Ruang',
                    'description' => 'Indikasi program utama, tahapan, lokasi, sumber pendanaan, dan pelaksana pemanfaatan ruang dalam RTRW.',
                    'plan_types' => ['rtrw'],
                ],
                'pengendalian-pemanfaatan-ruang' => [
                    'name' => 'Pengendalian Pemanfaatan Ruang',
                    'description' => 'Kelompok arahan pengendalian pemanfaatan ruang dalam RTRW.',
                    'plan_types' => ['rtrw'],
                ],
                'peraturan-zonasi' => [
                    'name' => 'Peraturan Zonasi',
                    'description' => 'Ketentuan pemanfaatan ruang dan pengaturan zonasi pada RDTR.',
                    'plan_types' => ['rdtr'],
                ],
                'wilayah-perencanaan' => [
                    'name' => 'Wilayah Perencanaan',
                    'description' => 'Batas dan struktur wilayah perencanaan RDTR, termasuk subwilayah perencanaan dan blok.',
                    'plan_types' => ['rdtr'],
                ],
                'zona' => [
                    'name' => 'Zona',
                    'description' => 'Kelompok zona dalam rencana pola ruang RDTR. Kode zona resmi mengikuti dokumen RDTR yang berlaku.',
                    'plan_types' => ['rdtr'],
                ],
                'subzona' => [
                    'name' => 'Subzona',
                    'description' => 'Kelompok subzona sebagai rincian zona dalam RDTR. Kode subzona resmi mengikuti dokumen RDTR yang berlaku.',
                    'plan_types' => ['rdtr'],
                ],
                'blok' => [
                    'name' => 'Blok',
                    'description' => 'Unit blok perencanaan dalam wilayah perencanaan RDTR.',
                    'plan_types' => ['rdtr'],
                ],
                'ketentuan' => [
                    'name' => 'Ketentuan',
                    'description' => 'Kelompok ketentuan pemanfaatan ruang dan pengendalian pada RDTR.',
                    'plan_types' => ['rdtr'],
                ],
                'tematik' => [
                    'name' => 'Tematik',
                    'description' => 'Data tematik pendukung analisis dan penyajian informasi tata ruang.',
                    'plan_types' => ['rtrw', 'rdtr'],
                ],
                'topologi' => [
                    'name' => 'Topologi',
                    'description' => 'Layer hasil pemeriksaan atau validasi topologi geometri; bukan klasifikasi muatan rencana.',
                    'plan_types' => [],
                ],

                // RTRW: Struktur Ruang.
                'sistem-pusat-permukiman' => [
                    'name' => 'Sistem Pusat Permukiman',
                    'description' => 'Pusat kegiatan dan hierarki pusat permukiman dalam struktur ruang.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'struktur-ruang',
                ],
                'sistem-jaringan-transportasi' => [
                    'name' => 'Sistem Jaringan Transportasi',
                    'description' => 'Jaringan jalan, terminal, angkutan, perkeretaapian, pelabuhan, bandar udara, dan simpul transportasi sesuai lingkup rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'struktur-ruang',
                ],
                'sistem-jaringan-energi' => [
                    'name' => 'Sistem Jaringan Energi',
                    'description' => 'Infrastruktur pembangkitan, transmisi, distribusi, dan penyaluran energi.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'struktur-ruang',
                ],
                'sistem-jaringan-telekomunikasi' => [
                    'name' => 'Sistem Jaringan Telekomunikasi',
                    'description' => 'Jaringan telekomunikasi tetap, bergerak, menara, dan infrastruktur pendukung.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'struktur-ruang',
                ],
                'sistem-jaringan-sumber-daya-air' => [
                    'name' => 'Sistem Jaringan Sumber Daya Air',
                    'description' => 'Prasarana sumber daya air, irigasi, pengendalian daya rusak air, dan jaringan terkait.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'struktur-ruang',
                ],
                'sistem-jaringan-prasarana-lainnya' => [
                    'name' => 'Sistem Jaringan Prasarana Lainnya',
                    'description' => 'Prasarana lingkungan dan jaringan lain yang ditetapkan dalam dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'struktur-ruang',
                ],
                'jaringan-air-minum' => [
                    'name' => 'Jaringan Air Minum',
                    'description' => 'Jaringan dan infrastruktur penyediaan air minum.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'sistem-jaringan-prasarana-lainnya',
                ],
                'jaringan-air-limbah' => [
                    'name' => 'Jaringan Air Limbah',
                    'description' => 'Jaringan pengelolaan air limbah domestik maupun non-domestik sesuai dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'sistem-jaringan-prasarana-lainnya',
                ],
                'jaringan-drainase' => [
                    'name' => 'Jaringan Drainase',
                    'description' => 'Jaringan drainase lingkungan dan pengendalian limpasan air hujan.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'sistem-jaringan-prasarana-lainnya',
                ],
                'jaringan-persampahan' => [
                    'name' => 'Jaringan Persampahan',
                    'description' => 'Tempat pengolahan, pemrosesan akhir, transfer, dan jaringan pelayanan persampahan.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'sistem-jaringan-prasarana-lainnya',
                ],
                'jaringan-evakuasi' => [
                    'name' => 'Jalur dan Tempat Evakuasi',
                    'description' => 'Jalur evakuasi dan tempat evakuasi bencana yang ditetapkan dalam rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'sistem-jaringan-prasarana-lainnya',
                ],
                'jaringan-prasarana-limbah-b3' => [
                    'name' => 'Prasarana Pengelolaan Limbah B3',
                    'description' => 'Prasarana pengelolaan limbah bahan berbahaya dan beracun apabila dimuat dalam rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'sistem-jaringan-prasarana-lainnya',
                ],

                // RTRW: Pola Ruang and its broad groups.
                'kawasan-lindung' => [
                    'name' => 'Kawasan Lindung',
                    'description' => 'Kelompok kawasan yang ditetapkan untuk perlindungan fungsi lingkungan hidup dan/atau perlindungan kawasan.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'pola-ruang',
                ],
                'kawasan-budi-daya' => [
                    'name' => 'Kawasan Budi Daya',
                    'description' => 'Kelompok kawasan yang ditetapkan untuk kegiatan budi daya sesuai rencana tata ruang.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'pola-ruang',
                ],
                'hutan-lindung' => [
                    'name' => 'Hutan Lindung',
                    'description' => 'Kawasan hutan dengan fungsi perlindungan sistem penyangga kehidupan.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-lindung',
                ],
                'kawasan-konservasi' => [
                    'name' => 'Kawasan Konservasi',
                    'description' => 'Kawasan konservasi sesuai penetapan dan nomenklatur pada dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-lindung',
                ],
                'perlindungan-setempat' => [
                    'name' => 'Perlindungan Setempat',
                    'description' => 'Kawasan perlindungan setempat seperti sempadan sesuai ketentuan dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-lindung',
                ],
                'lindung-geologi' => [
                    'name' => 'Kawasan Lindung Geologi',
                    'description' => 'Kawasan yang memiliki fungsi perlindungan geologi sesuai penetapan rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-lindung',
                ],
                'rawan-bencana' => [
                    'name' => 'Kawasan Rawan Bencana',
                    'description' => 'Kawasan dengan potensi ancaman bencana yang memerlukan pengaturan pemanfaatan ruang.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-lindung',
                ],
                'cagar-budaya' => [
                    'name' => 'Kawasan Cagar Budaya',
                    'description' => 'Kawasan yang ditetapkan untuk pelestarian cagar budaya sesuai dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-lindung',
                ],
                'hutan-produksi' => [
                    'name' => 'Kawasan Hutan Produksi',
                    'description' => 'Kawasan hutan dengan fungsi produksi sesuai penetapan dan nomenklatur rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'pertanian' => [
                    'name' => 'Kawasan Pertanian',
                    'description' => 'Kawasan tanaman pangan, hortikultura, perkebunan, peternakan, atau pertanian lain sesuai rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'perikanan' => [
                    'name' => 'Kawasan Perikanan',
                    'description' => 'Kawasan peruntukan kegiatan perikanan sesuai dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'pertambangan' => [
                    'name' => 'Kawasan Pertambangan dan Energi',
                    'description' => 'Kawasan peruntukan pertambangan dan/atau energi sesuai kewenangan dan dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'industri' => [
                    'name' => 'Kawasan Peruntukan Industri',
                    'description' => 'Kawasan peruntukan industri dan kegiatan terkait sesuai dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'pariwisata' => [
                    'name' => 'Kawasan Pariwisata',
                    'description' => 'Kawasan peruntukan pariwisata sesuai dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'permukiman' => [
                    'name' => 'Kawasan Permukiman',
                    'description' => 'Kawasan peruntukan permukiman sesuai rencana tata ruang.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'perdagangan-jasa' => [
                    'name' => 'Kawasan Perdagangan dan Jasa',
                    'description' => 'Kawasan kegiatan perdagangan dan jasa sesuai dokumen rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'perkantoran' => [
                    'name' => 'Kawasan Perkantoran',
                    'description' => 'Kawasan peruntukan perkantoran pemerintahan maupun swasta sesuai rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],
                'sarana-pelayanan-umum' => [
                    'name' => 'Sarana Pelayanan Umum',
                    'description' => 'Kawasan atau zona sarana pelayanan umum sesuai nomenklatur rencana.',
                    'plan_types' => ['rtrw', 'rdtr'], 'parent' => 'kawasan-budi-daya',
                ],

                // RTRW: Strategic areas, programs, and control.
                'strategis-pertumbuhan-ekonomi' => [
                    'name' => 'Kepentingan Pertumbuhan Ekonomi',
                    'description' => 'Kawasan strategis dari sudut kepentingan pertumbuhan ekonomi.',
                    'plan_types' => ['rtrw'], 'parent' => 'kawasan-strategis',
                ],
                'strategis-sosial-budaya' => [
                    'name' => 'Kepentingan Sosial dan Budaya',
                    'description' => 'Kawasan strategis dari sudut kepentingan sosial dan budaya.',
                    'plan_types' => ['rtrw'], 'parent' => 'kawasan-strategis',
                ],
                'strategis-sda-teknologi' => [
                    'name' => 'Pendayagunaan Sumber Daya Alam dan Teknologi',
                    'description' => 'Kawasan strategis dari sudut kepentingan pendayagunaan sumber daya alam dan/atau teknologi tinggi.',
                    'plan_types' => ['rtrw'], 'parent' => 'kawasan-strategis',
                ],
                'strategis-fungsi-lingkungan' => [
                    'name' => 'Fungsi dan Daya Dukung Lingkungan',
                    'description' => 'Kawasan strategis dari sudut kepentingan fungsi dan daya dukung lingkungan hidup.',
                    'plan_types' => ['rtrw'], 'parent' => 'kawasan-strategis',
                ],
                'strategis-pertahanan-keamanan' => [
                    'name' => 'Pertahanan dan Keamanan',
                    'description' => 'Kawasan strategis dari sudut kepentingan pertahanan dan keamanan.',
                    'plan_types' => ['rtrw'], 'parent' => 'kawasan-strategis',
                ],
                'indikasi-program-utama' => [
                    'name' => 'Indikasi Program Utama',
                    'description' => 'Program utama, lokasi, tahapan pelaksanaan, indikasi sumber pendanaan, dan instansi pelaksana.',
                    'plan_types' => ['rtrw'], 'parent' => 'arahan-pemanfaatan-ruang',
                ],
                'ketentuan-zonasi-rtrw' => [
                    'name' => 'Arahan Peraturan Zonasi',
                    'description' => 'Arahan umum peraturan zonasi sebagai bagian pengendalian pemanfaatan ruang RTRW.',
                    'plan_types' => ['rtrw'], 'parent' => 'pengendalian-pemanfaatan-ruang',
                ],
                'perizinan-pemanfaatan-ruang' => [
                    'name' => 'Arahan Kesesuaian dan Perizinan Pemanfaatan Ruang',
                    'description' => 'Arahan kesesuaian kegiatan pemanfaatan ruang dan proses perizinan sesuai ketentuan yang berlaku.',
                    'plan_types' => ['rtrw'], 'parent' => 'pengendalian-pemanfaatan-ruang',
                ],
                'insentif-disinsentif' => [
                    'name' => 'Insentif dan Disinsentif',
                    'description' => 'Arahan penerapan instrumen insentif dan disinsentif pemanfaatan ruang.',
                    'plan_types' => ['rtrw'], 'parent' => 'pengendalian-pemanfaatan-ruang',
                ],
                'sanksi-pemanfaatan-ruang' => [
                    'name' => 'Arahan Sanksi',
                    'description' => 'Arahan pengenaan sanksi terhadap pelanggaran pemanfaatan ruang.',
                    'plan_types' => ['rtrw'], 'parent' => 'pengendalian-pemanfaatan-ruang',
                ],

                // RDTR: planning units and zoning.
                'sub-wilayah-perencanaan' => [
                    'name' => 'Sub Wilayah Perencanaan',
                    'description' => 'Pembagian wilayah perencanaan menjadi subwilayah perencanaan RDTR.',
                    'plan_types' => ['rdtr'], 'parent' => 'wilayah-perencanaan',
                ],
                'blok-perencanaan' => [
                    'name' => 'Blok Perencanaan',
                    'description' => 'Unit blok sebagai bagian dari subwilayah perencanaan RDTR.',
                    'plan_types' => ['rdtr'], 'parent' => 'wilayah-perencanaan',
                ],
                'zona-lindung' => [
                    'name' => 'Zona Lindung',
                    'description' => 'Kelompok zona lindung dalam pola ruang RDTR.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona',
                ],
                'zona-budi-daya' => [
                    'name' => 'Zona Budi Daya',
                    'description' => 'Kelompok zona budi daya dalam pola ruang RDTR.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona',
                ],
                'subzona-badan-air' => [
                    'name' => 'Badan Air',
                    'description' => 'Subzona badan air sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-lindung',
                ],
                'subzona-hutan-lindung' => [
                    'name' => 'Hutan Lindung',
                    'description' => 'Subzona hutan lindung sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-lindung',
                ],
                'subzona-ruang-terbuka-hijau' => [
                    'name' => 'Ruang Terbuka Hijau',
                    'description' => 'Subzona ruang terbuka hijau sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-lindung',
                ],
                'subzona-perlindungan-setempat' => [
                    'name' => 'Perlindungan Setempat',
                    'description' => 'Subzona perlindungan setempat sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-lindung',
                ],
                'subzona-konservasi' => [
                    'name' => 'Konservasi',
                    'description' => 'Subzona konservasi sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-lindung',
                ],
                'subzona-perumahan' => [
                    'name' => 'Perumahan',
                    'description' => 'Subzona perumahan dengan kode dan intensitas mengikuti dokumen RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-budi-daya',
                ],
                'subzona-perdagangan-jasa' => [
                    'name' => 'Perdagangan dan Jasa',
                    'description' => 'Subzona perdagangan dan jasa sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-budi-daya',
                ],
                'subzona-perkantoran' => [
                    'name' => 'Perkantoran',
                    'description' => 'Subzona perkantoran sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-budi-daya',
                ],
                'subzona-sarana-pelayanan-umum' => [
                    'name' => 'Sarana Pelayanan Umum',
                    'description' => 'Subzona sarana pelayanan umum sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-budi-daya',
                ],
                'subzona-industri' => [
                    'name' => 'Peruntukan Industri',
                    'description' => 'Subzona peruntukan industri sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-budi-daya',
                ],
                'subzona-pariwisata' => [
                    'name' => 'Pariwisata',
                    'description' => 'Subzona pariwisata sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-budi-daya',
                ],
                'subzona-pertanian' => [
                    'name' => 'Pertanian',
                    'description' => 'Subzona pertanian sesuai kode dan nomenklatur RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-budi-daya',
                ],
                'subzona-peruntukan-lainnya' => [
                    'name' => 'Peruntukan Lainnya',
                    'description' => 'Subzona budi daya lainnya apabila tercantum dalam dokumen RDTR yang berlaku.',
                    'plan_types' => ['rdtr'], 'parent' => 'zona-budi-daya',
                ],

                // RDTR: zoning regulation components.
                'ketentuan-kegiatan-pemanfaatan-ruang' => [
                    'name' => 'Ketentuan Kegiatan Pemanfaatan Ruang',
                    'description' => 'Ketentuan kegiatan yang diizinkan, diizinkan terbatas, diizinkan bersyarat, atau tidak diizinkan sesuai dokumen RDTR.',
                    'plan_types' => ['rdtr'], 'parent' => 'peraturan-zonasi',
                ],
                'intensitas-pemanfaatan-ruang' => [
                    'name' => 'Intensitas Pemanfaatan Ruang',
                    'description' => 'Ketentuan intensitas pemanfaatan ruang seperti KDB, KLB, KDH, dan ketentuan intensitas lain sesuai dokumen.',
                    'plan_types' => ['rdtr'], 'parent' => 'peraturan-zonasi',
                ],
                'tata-bangunan' => [
                    'name' => 'Tata Bangunan',
                    'description' => 'Ketentuan tata bangunan, ketinggian, garis sempadan, dan pengaturan bangunan sesuai dokumen RDTR.',
                    'plan_types' => ['rdtr'], 'parent' => 'peraturan-zonasi',
                ],
                'prasarana-sarana-minimum' => [
                    'name' => 'Prasarana dan Sarana Minimum',
                    'description' => 'Ketentuan penyediaan prasarana dan sarana minimum pada zona atau subzona.',
                    'plan_types' => ['rdtr'], 'parent' => 'peraturan-zonasi',
                ],
                'ketentuan-khusus-zonasi' => [
                    'name' => 'Ketentuan Khusus',
                    'description' => 'Ketentuan khusus yang berlaku pada zona tertentu sesuai dokumen RDTR.',
                    'plan_types' => ['rdtr'], 'parent' => 'peraturan-zonasi',
                ],
                'teknik-pengaturan-zonasi' => [
                    'name' => 'Teknik Pengaturan Zonasi',
                    'description' => 'Teknik pengaturan zonasi yang ditetapkan dalam dokumen RDTR.',
                    'plan_types' => ['rdtr'], 'parent' => 'peraturan-zonasi',
                ],
            ];

            $categories = [];

            foreach ($definitions as $slug => $definition) {
                $parentId = null;
                if (isset($definition['parent'])) {
                    $parentSlug = $definition['parent'];
                    if (!isset($categories[$parentSlug])) {
                        throw new \LogicException("Parent category [{$parentSlug}] must be defined before [{$slug}].");
                    }
                    $parentId = $categories[$parentSlug]->id;
                }

                $categories[$slug] = SpatialCategory::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $definition['name'],
                        'description' => $definition['description'],
                        'plan_types' => $definition['plan_types'],
                        'parent_id' => $parentId,
                        'is_active' => true,
                    ]
                );
            }

            // Assign imported FileGDB layers to their broad classification.
            // Detailed child categories remain available for administrator use
            // and are not guessed from source names unless the mapping is certain.
            if (isset($categories['topologi'])) {
                SpatialLayer::query()
                    ->where('layer_type', 'topology')
                    ->whereNull('category_id')
                    ->update(['category_id' => $categories['topologi']->id]);
            }

            SpatialLayer::query()
                ->where('layer_type', 'thematic')
                ->whereNull('category_id')
                ->orderBy('id')
                ->chunkById(200, function ($layers) use ($categories): void {
                    foreach ($layers as $layer) {
                        $source = strtoupper((string) ($layer->source_layer_name ?: $layer->slug));
                        $category = preg_match('/(?:^|[_-])PR(?:[_-]|$)/', $source)
                            ? $categories['pola-ruang']
                            : (preg_match('/(?:^|[_-])SR(?:[_-]|$)/', $source)
                                ? $categories['struktur-ruang']
                                : $categories['tematik']);

                        $layer->update(['category_id' => $category->id]);
                    }
                });

            // Backfill legacy plans by matching their existing category label.
            // Existing category text and all other plan metadata are preserved.
            SpatialCategory::query()->orderBy('id')->chunkById(200, function ($items): void {
                foreach ($items as $category) {
                    SpatialPlan::query()
                        ->whereNull('category_id')
                        ->where('category', $category->name)
                        ->update(['category_id' => $category->id]);
                }
            });
        });
    }
}
