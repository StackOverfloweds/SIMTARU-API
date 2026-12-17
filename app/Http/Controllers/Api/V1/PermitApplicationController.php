<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\PermitApplication;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use ZipArchive;

class PermitApplicationController extends Controller
{
    public function mine(Request $request)
    {
        $items = PermitApplication::query()
            ->where('user_id', $request->user('api')->getKey())
            ->latest()
            ->paginate(min(max((int) $request->query('per_page', 10), 1), 50));

        return ApiResponse::success('Daftar pengajuan berhasil dimuat.', $items);
    }

    public function store(Request $request)
    {
        $locationMethod = $request->input('location_method');

        $data = $request->validate([
            'location_method' => ['required', Rule::in(['shp', 'coordinates'])],
            'business_name' => ['required', 'string', 'max:200'],
            'applicant_name' => ['required', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:40'],
            'contact_email' => ['required', 'email', 'max:255'],
            'business_address' => ['required', 'string', 'max:3000'],
            'answers' => ['required', 'array'],
            'answers.requested_location' => ['required', 'string', 'max:1000'],
            'answers.planned_activity' => ['required', 'string', 'max:1000'],
            'answers.land_area' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'answers.land_area_unit' => ['required', Rule::in(['m2', 'ha'])],
            'answers.land_ownership' => ['required', 'string', 'max:1000'],
            'answers.activity_type' => ['required', 'string', 'max:1000'],
            'answers.building_floor_count' => ['required', 'integer', 'min:0', 'max:200'],
            'answers.building_floor_area' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'answers.street' => ['required', 'string', 'max:500'],
            'answers.rt_rw' => ['required', 'string', 'max:100'],
            'answers.village' => ['required', 'string', 'max:200'],
            'answers.district' => ['required', 'string', 'max:200'],
            'answers.notes' => ['nullable', 'string', 'max:3000'],
            'coordinate_x' => [
                Rule::requiredIf($locationMethod === 'coordinates'),
                'nullable',
                'numeric',
                'between:-180,180',
            ],
            'coordinate_y' => [
                Rule::requiredIf($locationMethod === 'coordinates'),
                'nullable',
                'numeric',
                'between:-90,90',
            ],
            'coordinate_system' => [
                Rule::requiredIf($locationMethod === 'coordinates'),
                'nullable',
                Rule::in(['EPSG:4326']),
            ],
            'shp_archive' => [
                Rule::requiredIf($locationMethod === 'shp'),
                $locationMethod === 'coordinates' ? 'prohibited' : 'nullable',
                'file',
                'mimes:zip',
                'max:51200',
            ],
            'identity_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'supporting_documents' => ['nullable', 'array', 'max:5'],
            'supporting_documents.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                'max:20480',
            ],
        ], [
            'location_method.required' => 'Pilih metode penyampaian data lokasi.',
            'shp_archive.required' => 'Arsip Shapefile wajib diunggah untuk metode SHP.',
            'coordinate_x.required' => 'Koordinat X (Longitude) wajib diisi.',
            'coordinate_y.required' => 'Koordinat Y (Latitude) wajib diisi.',
            'identity_document.required' => 'Fotokopi KTP pemohon wajib dilampirkan.',
            'supporting_documents.max' => 'Dokumen pendukung maksimal 5 file.',
        ]);

        if ($locationMethod === 'coordinates') {
            $this->assertKutaiBaratCoordinate(
                (float) $data['coordinate_x'],
                (float) $data['coordinate_y'],
            );
        }

        if ($locationMethod === 'shp') {
            $this->assertValidShapefileArchive(
                $request->file('shp_archive')->getRealPath(),
            );
        }

        $storedPaths = [];
        $shpFile = $request->file('shp_archive');
        $identityFile = $request->file('identity_document');
        $supportingFiles = $request->file('supporting_documents', []);

        try {
            $identityPath = $identityFile->store(
                'permit-applications/identity',
                'local',
            );
            $storedPaths[] = $identityPath;

            $supportingPaths = [];
            $supportingNames = [];

            foreach ($supportingFiles as $supportingFile) {
                $path = $supportingFile->store(
                    'permit-applications/supporting',
                    'local',
                );

                $storedPaths[] = $path;
                $supportingPaths[] = $path;
                $supportingNames[] = $supportingFile->getClientOriginalName();
            }

            $shpPath = null;

            if ($shpFile) {
                $shpPath = $shpFile->store(
                    'permit-applications/shp',
                    'local',
                );
                $storedPaths[] = $shpPath;
            }

            $application = DB::transaction(function () use (
                $request,
                $data,
                $locationMethod,
                $shpFile,
                $shpPath,
                $identityFile,
                $identityPath,
                $supportingPaths,
                $supportingNames
            ) {
                $referencePrefix = $locationMethod === 'shp' ? 'KB-SHP' : 'KB-KOORD';
                $reference = $referencePrefix
                    . '-'
                    . now()->format('Ymd')
                    . '-'
                    . Str::upper(Str::random(6));

                $application = PermitApplication::create([
                    'reference_code' => $reference,
                    'user_id' => $request->user('api')->getAuthIdentifier(),
                    'application_type' => $locationMethod,
                    'business_name' => $data['business_name'],
                    'applicant_name' => $data['applicant_name'],
                    'phone' => $data['phone'],
                    'contact_email' => $data['contact_email'],
                    'business_address' => $data['business_address'],
                    'answers' => $data['answers'],
                    'coordinate_x' => $locationMethod === 'coordinates'
                        ? $data['coordinate_x']
                        : null,
                    'coordinate_y' => $locationMethod === 'coordinates'
                        ? $data['coordinate_y']
                        : null,
                    'coordinate_system' => $locationMethod === 'coordinates'
                        ? 'EPSG:4326'
                        : null,
                    'shp_archive_path' => $shpPath,
                    'original_filename' => $shpFile?->getClientOriginalName(),
                    'file_size' => $shpFile?->getSize(),
                    'identity_document_path' => $identityPath,
                    'identity_document_name' => $identityFile->getClientOriginalName(),
                    'supporting_document_paths' => $supportingPaths,
                    'supporting_document_names' => $supportingNames,
                    'status' => 'submitted',
                ]);

                if ($locationMethod === 'coordinates') {
                    DB::statement(
                        'UPDATE permit_applications
                        SET location_geom = ST_SetSRID(ST_MakePoint(?, ?), 4326)
                        WHERE id = ?',
                        [
                            $data['coordinate_x'],
                            $data['coordinate_y'],
                            $application->id,
                        ],
                    );
                }

                return $application->fresh();
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }

        return ApiResponse::success(
            'Permohonan Informasi Tata Ruang berhasil dikirim.',
            $application,
            201,
        );
    }

    public function adminIndex(Request $request)
    {
        $query = PermitApplication::query()
            ->with(['user.profile', 'reviewer.profile'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $needle = '%' . $request->query('search') . '%';

            $query->where(fn ($builder) => $builder
                ->where('reference_code', 'ilike', $needle)
                ->orWhere('business_name', 'ilike', $needle)
                ->orWhere('applicant_name', 'ilike', $needle));
        }

        return ApiResponse::success(
            'Data permohonan informasi tata ruang berhasil dimuat.',
            $query->paginate(min(max((int) $request->query('per_page', 20), 1), 100)),
        );
    }

    public function updateStatus(Request $request, PermitApplication $application)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['in_review', 'approved', 'rejected'])],
            'admin_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $application->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_by' => $request->user('api')->getAuthIdentifier(),
            'reviewed_at' => now(),
        ]);

        return ApiResponse::success(
            'Status permohonan berhasil diperbarui.',
            $application->fresh()->load('user.profile'),
        );
    }

    public function download(PermitApplication $application)
    {
        abort_unless(
            $application->shp_archive_path
                && Storage::disk('local')->exists($application->shp_archive_path),
            404,
        );

        return response()->download(
            Storage::disk('local')->path($application->shp_archive_path),
            $application->original_filename,
        );
    }

    public function downloadAttachment(
        PermitApplication $application,
        string $type,
        int $index = 0
    ) {
        if ($type === 'identity') {
            $path = $application->identity_document_path;
            $name = $application->identity_document_name;
        } elseif ($type === 'supporting') {
            $paths = $application->supporting_document_paths ?? [];
            $names = $application->supporting_document_names ?? [];
            $path = $paths[$index] ?? null;
            $name = $names[$index] ?? null;
        } else {
            abort(404);
        }

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->download(
            Storage::disk('local')->path($path),
            $name ?: basename($path),
        );
    }

    private function assertKutaiBaratCoordinate(float $x, float $y): void
    {
        $configuredLayerId = SystemSetting::query()
            ->where('key', 'permit.boundary_layer_id')
            ->first()?->value;

        if (!$configuredLayerId) {
            abort(
                503,
                'Layer batas Kabupaten Kutai Barat belum dikonfigurasi. '
                . 'Administrator harus memilih layer Polygon/MultiPolygon batas wilayah '
                . 'pada Pengaturan Tampilan & Profil Instansi.',
            );
        }

        $query = DB::table('spatial_features as sf')
            ->join('spatial_layers as sl', 'sl.id', '=', 'sf.layer_id')
            ->where('sl.id', $configuredLayerId)
            ->where('sl.is_active', true)
            ->whereNotNull('sf.geom')
            ->whereRaw("lower(coalesce(sl.geometry_type, '')) LIKE '%polygon%'");

        if (!$query->exists()) {
            abort(
                503,
                'Layer batas wilayah yang dikonfigurasi tidak aktif '
                . 'atau tidak memiliki geometri polygon.',
            );
        }

        $inside = (clone $query)
            ->whereRaw(
                "ST_Covers(
                    ST_MakeValid(
                        CASE WHEN ST_SRID(sf.geom) = 0
                            THEN ST_SetSRID(ST_Force2D(sf.geom), 4326)
                            ELSE ST_Transform(ST_Force2D(sf.geom), 4326)
                        END
                    ),
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)
                )",
                [$x, $y],
            )
            ->exists();

        if (!$inside) {
            abort(
                422,
                'Koordinat X/Y berada di luar wilayah Kabupaten Kutai Barat.',
            );
        }
    }

    private function assertValidShapefileArchive(string $path): void
    {
        if (!class_exists(ZipArchive::class)) {
            abort(503, 'Ekstensi PHP ZipArchive diperlukan untuk memeriksa arsip SHP.');
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            abort(422, 'Arsip SHP tidak dapat dibuka. Unggah ZIP yang valid.');
        }

        $extensions = [];
        $baseNames = [];
        $expandedBytes = 0;

        if ($zip->numFiles > 1000) {
            $zip->close();
            abort(422, 'Arsip SHP memuat terlalu banyak berkas.');
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if (!$name || str_ends_with($name, '/')) {
                continue;
            }

            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $extensions[] = $extension;

            if (in_array($extension, ['shp', 'shx', 'dbf', 'prj'], true)) {
                $baseNames[$extension][] = strtolower(
                    pathinfo($name, PATHINFO_FILENAME),
                );
            }

            $stat = $zip->statIndex($index);
            $expandedBytes += (int) ($stat['size'] ?? 0);
        }

        $zip->close();

        if ($expandedBytes > 250 * 1024 * 1024) {
            abort(422, 'Ukuran total hasil ekstraksi arsip melebihi 250 MB.');
        }

        foreach (['shp', 'shx', 'dbf', 'prj'] as $requiredExtension) {
            if (!in_array($requiredExtension, $extensions, true)) {
                abort(
                    422,
                    "Arsip SHP harus memuat berkas .{$requiredExtension}.",
                );
            }
        }

        $requiredBaseNames = [];

        foreach (['shp', 'shx', 'dbf', 'prj'] as $requiredExtension) {
            $requiredBaseNames = array_merge(
                $requiredBaseNames,
                $baseNames[$requiredExtension] ?? [],
            );
        }

        if (count(array_unique($requiredBaseNames)) !== 1) {
            abort(
                422,
                'Berkas .shp, .shx, .dbf, dan .prj harus berasal '
                . 'dari satu dataset dengan nama dasar yang sama.',
            );
        }
    }
}
