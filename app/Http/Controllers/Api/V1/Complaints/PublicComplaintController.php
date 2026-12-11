<?php

namespace App\Http\Controllers\Api\V1\Complaints;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Complaints\StorePublicComplaintRequest;
use App\Models\Complaint;
use App\Http\Requests\Api\V1\Complaints\StorePublicSpatialReportRequest;
use Illuminate\Support\Facades\Hash;
use App\Services\ComplaintProfanityFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Services\Logging\ActivityLogService;
class PublicComplaintController extends Controller
{
    private function formatPublicComplaint(Complaint $item): array
    {
        return [
            'id'           => $item->id,
            'display_name' => $item->display_name,
            'message'      => $item->message,
            'created_at'   => $item->created_at,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $comments = Complaint::query()
            ->where('type', 'comment')
            ->where('status', 'published')
            ->where('is_hidden', false)
            ->latest()
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Complaint $item) => $this->formatPublicComplaint($item));

        return ApiResponse::success('Daftar komentar publik.', $comments);
    }

    public function store(
        StorePublicComplaintRequest $request,
        ComplaintProfanityFilter $profanityFilter
    ): JsonResponse {
        $message = trim($request->validated('message'));

        // Periksa kata terlarang sebelum menyimpan komentar.
        $matchedWords = $profanityFilter->matches($message);

        if (!empty($matchedWords)) {
            return response()->json([
                'message' => 'Komentar mengandung kata yang tidak diperbolehkan.',
                'errors' => [
                    'message' => [
                        'Komentar mengandung kata yang tidak diperbolehkan.'
                    ],
                ],
            ], 422);
        }

        // Simpan hanya jika lolos pemeriksaan.
        $complaint = Complaint::create([
            'display_name' => 'Warga-' . Str::upper(Str::random(4)),
            'type'         => 'comment',
            'message'      => $message,
            'status'       => 'published',
            'is_hidden'    => false,
        ]);

        app(ActivityLogService::class)->log(
            action: 'submitted',
            module: 'complaints',
            description: 'Komentar pengaduan publik berhasil dikirim.',
            subject: $complaint,
            properties: [
                'display_name' => $complaint->display_name,
                'status' => $complaint->status,
            ]
        );

        return ApiResponse::success(
            'Komentar berhasil dikirim.',
            $this->formatPublicComplaint($complaint),
            201
        );
    }


    public function storeSpatialReport(StorePublicSpatialReportRequest $request): JsonResponse
    {
        $data = $request->validated();
        $trackingCode = Str::upper(Str::random(10));
        $reference = 'ADU-' . now()->format('ym') . '-' . Str::upper(Str::random(6));

        $complaint = Complaint::create([
            'display_name' => 'Warga-' . Str::upper(Str::random(4)),
            'type' => 'spatial_report',
            'reference_number' => $reference,
            'category' => $data['category'],
            'location_label' => $data['location_label'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'message' => trim($data['message']),
            'status' => 'published',
            'handling_status' => 'submitted',
            'tracking_code_hash' => Hash::make($trackingCode),
            'is_hidden' => false,
        ]);

        foreach ($request->file('attachments', []) as $file) {
            $path = $file->store('complaints/' . $complaint->id, 'local');
            $complaint->attachments()->create([
                'file_name' => $file->getClientOriginalName(),
                'storage_disk' => 'local',
                'storage_path' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }

        $complaint->histories()->create([
            'previous_status' => null,
            'current_status' => 'submitted',
            'notes' => 'Aduan diterima oleh sistem.',
            'is_public' => true,
        ]);

        app(ActivityLogService::class)->log(
            action: 'submitted',
            module: 'complaints',
            description: 'Aduan tata ruang anonim berhasil dikirim.',
            subject: $complaint,
            properties: ['reference_number' => $reference, 'category' => $complaint->category]
        );

        return ApiResponse::success('Aduan berhasil dikirim. Simpan nomor referensi dan kode pelacakan Anda.', [
            'reference_number' => $reference,
            'tracking_code' => $trackingCode,
            'handling_status' => $complaint->handling_status,
        ], 201);
    }

    public function track(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reference_number' => ['required', 'string', 'max:40'],
            'tracking_code' => ['required', 'string', 'size:10'],
        ]);

        $complaint = Complaint::query()
            ->where('type', 'spatial_report')
            ->where('reference_number', $data['reference_number'])
            ->first();

        if (!$complaint || !$complaint->tracking_code_hash || !Hash::check($data['tracking_code'], $complaint->tracking_code_hash)) {
            return ApiResponse::error('Nomor referensi atau kode pelacakan tidak valid.', null, 404);
        }

        return ApiResponse::success('Status aduan berhasil dimuat.', [
            'reference_number' => $complaint->reference_number,
            'category' => $complaint->category,
            'location_label' => $complaint->location_label,
            'handling_status' => $complaint->handling_status,
            'submitted_at' => $complaint->created_at,
            'history' => $complaint->histories()
                ->where('is_public', true)
                ->orderBy('created_at')
                ->get(['current_status', 'notes', 'created_at']),
        ]);
    }
}
