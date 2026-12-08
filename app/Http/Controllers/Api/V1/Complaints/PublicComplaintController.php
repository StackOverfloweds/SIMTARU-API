<?php

namespace App\Http\Controllers\Api\V1\Complaints;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Complaints\StorePublicComplaintRequest;
use App\Models\Complaint;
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
}
