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
        $items = PermitApplication::query()->where('user_id', $request->user('api')->getKey())
            ->latest()->paginate(min(max((int) $request->query('per_page', 10), 1), 50));
        return ApiResponse::success('Daftar pengajuan berhasil dimuat.', $items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'application_type' => ['required', Rule::in(['shp'])],
            'has_shp' => ['required', 'accepted'],
            'business_name' => ['required', 'string', 'max:200'],
            'applicant_name' => ['required', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:40'],
            'business_address' => ['required', 'string', 'max:3000'],
            'answers' => ['required', 'array'],
            'answers.business_activity' => ['required', 'string', 'max:300'],
            'answers.business_scale' => ['required', Rule::in(['Mikro','Kecil','Menengah','Besar'])],
            'answers.land_area' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'answers.land_use' => ['required', 'string', 'max:1000'],
            'answers.notes' => ['nullable', 'string', 'max:3000'],
            'coordinate_x' => ['required', 'numeric', 'between:-180,180'],
            'coordinate_y' => ['required', 'numeric', 'between:-90,90'],
            'coordinate_system' => ['required', Rule::in(['EPSG:4326'])],
            'shp_archive' => ['required', 'file', 'mimes:zip', 'max:51200'],
        ], [
            'has_shp.accepted' => 'Pengajuan ini hanya menerima pemohon yang sudah memiliki SHP.',
            'shp_archive.required' => 'Arsip SHP wajib diunggah.',
        ]);

        $this->assertKutaiBaratCoordinate((float) $data['coordinate_x'], (float) $data['coordinate_y']);
        $this->assertValidShapefileArchive($request->file('shp_archive')->getRealPath());

        $file = $request->file('shp_archive');
        $path = $file->store('permit-applications/shp', 'local');
        try {
            $application = DB::transaction(function () use ($request, $data, $file, $path) {
                $reference = 'KB-SHP-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
                $application = PermitApplication::create([
                    'reference_code' => $reference,
                    'user_id' => $request->user('api')->getAuthIdentifier(),
                    'application_type' => 'shp',
                    'business_name' => $data['business_name'],
                    'applicant_name' => $data['applicant_name'],
                    'phone' => $data['phone'],
                    'business_address' => $data['business_address'],
                    'answers' => $data['answers'] ?? [],
                    'coordinate_x' => $data['coordinate_x'],
                    'coordinate_y' => $data['coordinate_y'],
                    'coordinate_system' => 'EPSG:4326',
                    'shp_archive_path' => $path,
                    'original_filename' => $file->getClientOriginalName(),
                    'file_size' => $file->getSize(),
                    'status' => 'submitted',
                ]);

                DB::statement(
                    'UPDATE permit_applications SET location_geom = ST_SetSRID(ST_MakePoint(?, ?), 4326) WHERE id = ?',
                    [$data['coordinate_x'], $data['coordinate_y'], $application->id]
                );

                return $application->fresh();
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return ApiResponse::success('Pengajuan SHP berhasil dikirim.', $application, 201);
    }

    public function adminIndex(Request $request)
    {
        $query = PermitApplication::query()->with(['user.profile', 'reviewer.profile'])->latest();
        if ($request->filled('status')) $query->where('status', $request->query('status'));
        if ($request->filled('search')) {
            $needle = '%' . $request->query('search') . '%';
            $query->where(fn ($q) => $q->where('reference_code', 'ilike', $needle)
                ->orWhere('business_name', 'ilike', $needle)
                ->orWhere('applicant_name', 'ilike', $needle));
        }
        return ApiResponse::success('Data pengajuan izin usaha berhasil dimuat.',
            $query->paginate(min(max((int) $request->query('per_page', 20), 1), 100)));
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
        return ApiResponse::success('Status pengajuan berhasil diperbarui.', $application->fresh()->load('user.profile'));
    }

    public function download(PermitApplication $application)
    {
        abort_unless(Storage::disk('local')->exists($application->shp_archive_path), 404);
        return response()->download(
            Storage::disk('local')->path($application->shp_archive_path),
            $application->original_filename
        );
    }

    private function assertKutaiBaratCoordinate(float $x, float $y): void
    {
        $configuredLayerId = SystemSetting::query()
            ->where('key', 'permit.boundary_layer_id')
            ->first()?->value;

        if (!$configuredLayerId) {
            abort(503, 'Layer batas Kabupaten Kutai Barat belum dikonfigurasi. Administrator harus memilih layer Polygon/MultiPolygon batas wilayah pada Pengaturan Tampilan & Profil Instansi.');
        }

        $query = DB::table('spatial_features as sf')
            ->join('spatial_layers as sl', 'sl.id', '=', 'sf.layer_id')
            ->where('sl.id', $configuredLayerId)
            ->where('sl.is_active', true)
            ->whereNotNull('sf.geom')
            ->whereRaw("lower(coalesce(sl.geometry_type, '')) LIKE '%polygon%'");

        if (!$query->exists()) {
            abort(503, 'Layer batas wilayah yang dikonfigurasi tidak aktif atau tidak memiliki geometri polygon.');
        }

        $inside = (clone $query)->whereRaw(
            "ST_Covers(
                ST_MakeValid(
                    CASE WHEN ST_SRID(sf.geom) = 0
                        THEN ST_SetSRID(ST_Force2D(sf.geom), 4326)
                        ELSE ST_Transform(ST_Force2D(sf.geom), 4326)
                    END
                ),
                ST_SetSRID(ST_MakePoint(?, ?), 4326)
            )",
            [$x, $y]
        )->exists();

        if (!$inside) {
            abort(422, 'Koordinat X/Y berada di luar wilayah Kabupaten Kutai Barat atau tepat pada garis batas wilayah.');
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
        if ($zip->numFiles > 1000) { $zip->close(); abort(422, 'Arsip SHP memuat terlalu banyak berkas.'); }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name && !str_ends_with($name, '/')) {
                $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $extensions[] = $extension;
                if (in_array($extension, ['shp','shx','dbf','prj'], true)) $baseNames[$extension][] = strtolower(pathinfo($name, PATHINFO_FILENAME));
                $stat = $zip->statIndex($i);
                $expandedBytes += (int) ($stat['size'] ?? 0);
            }
        }
        $zip->close();
        if ($expandedBytes > 250 * 1024 * 1024) abort(422, 'Ukuran total hasil ekstraksi arsip melebihi 250 MB.');

        foreach (['shp', 'shx', 'dbf', 'prj'] as $required) {
            if (!in_array($required, $extensions, true)) {
                abort(422, "Arsip SHP harus memuat berkas .{$required}.");
            }
        }
        if (count(array_unique(array_merge(...array_values($baseNames)))) > 1) {
            abort(422, 'Berkas .shp, .shx, .dbf, dan .prj harus berasal dari satu dataset dengan nama dasar yang sama.');
        }
    }
}
