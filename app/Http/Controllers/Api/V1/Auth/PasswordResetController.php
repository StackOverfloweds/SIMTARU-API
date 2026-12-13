<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Mail\PasswordResetLinkMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

class PasswordResetController extends Controller
{
    private const TOKEN_TTL_MINUTES = 60;
    private const GENERIC_MESSAGE = 'Jika username dan email cocok dengan akun terdaftar, tautan pengaturan ulang password akan dikirim ke email tersebut.';

    public function requestLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::query()
            ->whereRaw('LOWER(username) = ?', [mb_strtolower(trim($validated['username']) )])
            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($validated['email']))])
            ->where('is_active', true)
            ->first();

        // Respons selalu sama untuk mencegah enumerasi username/email.
        if (!$user) {
            return ApiResponse::success(self::GENERIC_MESSAGE);
        }

        $plainToken = Str::random(64);
        DB::table('password_reset_links')->updateOrInsert(
            ['user_id' => $user->getKey()],
            [
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addMinutes(self::TOKEN_TTL_MINUTES),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
        $resetUrl = $frontendUrl . '/reset-password?' . http_build_query([
            'token' => $plainToken,
            'email' => $user->email,
        ]);

        try {
            Mail::to($user->email)->send(new PasswordResetLinkMail(
                resetUrl: $resetUrl,
                username: $user->username,
                expiresInMinutes: self::TOKEN_TTL_MINUTES,
            ));
        } catch (Throwable $exception) {
            report($exception);
            // Hapus token yang gagal dikirim agar token tidak aktif tanpa diketahui pengguna.
            DB::table('password_reset_links')->where('user_id', $user->getKey())->where('token_hash', hash('sha256', $plainToken))->delete();
        }

        return ApiResponse::success(self::GENERIC_MESSAGE);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        $result = DB::transaction(function () use ($validated) {
            $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($validated['email']))])->first();
            if (!$user) return false;

            $reset = DB::table('password_reset_links')
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if (!$reset || $reset->expires_at === null || now()->greaterThanOrEqualTo($reset->expires_at) ||
                !hash_equals($reset->token_hash, hash('sha256', $validated['token']))) {
                return false;
            }

            $user->password = $validated['password'];
            $user->setRememberToken(Str::random(60));
            $user->save();

            // Hapus token dalam transaksi: link langsung tidak dapat digunakan ulang.
            DB::table('password_reset_links')->where('user_id', $user->getKey())->delete();
            return true;
        });

        if (!$result) {
            return ApiResponse::error('Tautan pengaturan ulang password tidak valid, sudah digunakan, atau telah kedaluwarsa.', null, 422);
        }

        return ApiResponse::success('Password berhasil diperbarui. Silakan masuk menggunakan password baru.');
    }
}
