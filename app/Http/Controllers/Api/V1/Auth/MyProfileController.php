<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\UpdateMyPasswordRequest;
use App\Http\Requests\Api\V1\Auth\UpdateMyProfileRequest;
use App\Models\User;
use App\Services\Logging\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MyProfileController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLogService,
    ) {}

    public function show(): JsonResponse
    {
        /** @var User $user */
        $user = request()->user('api');

        return ApiResponse::success(
            message: 'Profil akun berhasil diambil.',
            data: $user->loadMissing('profile', 'roles')
        );
    }

    public function update(UpdateMyProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('api');
        $data = $request->validated();

        DB::transaction(function () use ($user, $data): void {
            $user->forceFill([
                'username' => $data['username'],
                'email' => strtolower($data['email']),
            ])->save();

            $user->profile()->updateOrCreate(
                ['user_id' => $user->getKey()],
                [
                    'full_name' => $data['full_name'],
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                ]
            );
        });

        $this->activityLogService->log(
            action: 'profile.updated',
            module: 'account',
            description: 'Pengguna memperbarui data profil sendiri.',
            actor: $user,
        );

        return ApiResponse::success(
            message: 'Profil berhasil diperbarui.',
            data: $user->fresh()->load('profile', 'roles')
        );
    }

    public function updatePassword(UpdateMyPasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('api');
        $data = $request->validated();

        if (!Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Password saat ini tidak sesuai.'],
            ]);
        }

        // User model uses the "hashed" cast, so assigning plaintext here is hashed automatically.
        $user->password = $data['password'];
        $user->save();

        $this->activityLogService->log(
            action: 'password.changed',
            module: 'account',
            description: 'Pengguna mengganti password akun sendiri.',
            actor: $user,
        );

        return ApiResponse::success(
            message: 'Password berhasil diperbarui. Sesi saat ini tetap aktif.'
        );
    }
}
