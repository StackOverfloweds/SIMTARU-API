<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use RuntimeException;
use App\Models\Role;
use App\Services\Logging\ActivityLogService;
class AuthService
{
    public function __construct(
        protected AuthSessionService $sessionService,
        protected ActivityLogService $activityLogService
    ) {}

    
    /**
     * Register a new user and profile.
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'username' => $data['username'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->profile()->create([
                'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            // Semua akun hasil registrasi publik mendapat role Public.
            $publicRole = Role::query()
                ->where('slug', 'public')
                ->firstOrFail();

            $user->roles()->attach($publicRole->id);

            return [
                'user' => $user->load('profile', 'roles'),
            ];
        });
    }


    
    /**
     * Authenticate user and create JWT session.
     */
    public function login(array $credentials): array
    {
        $username = strtolower($credentials['username']);

        $user = User::where('username', $username)->first();

        if (!$user || !Hash::check(
            $credentials['password'],
            $user->password
        )) {
            throw ValidationException::withMessages([
                'username' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$user->is_active) {
            throw ValidationException::withMessages([
                'username' => ['This account is inactive.'],
            ]);
        }

        $token = JWTAuth::fromUser($user);

        if (!$token) {
            throw new RuntimeException('Unable to generate access token.');
        }

        try {
            $session = $this->sessionService->create($user, $token);

            $user->forceFill([
                'last_login_at' => now(),
            ])->save();

            $this->activityLogService->log(
                action: 'login',
                module: 'auth',
                description: 'User berhasil login.',
                properties: [
                    'session_id' => $session['session_id'],
                ],
                actor: $user
            );
        } catch (\Throwable $exception) {
            try {
                JWTAuth::setToken($token)->invalidate();
            } catch (\Throwable) {
                // Preserve original exception.
            }

            throw $exception;
        }

        return [
            'user' => $user->load('profile', 'roles'),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
            'session_id' => $session["session_id"],
        ];
    }


    /**
     * Logout the current authenticated session.
     */
    public function logout(User $user, string $token): bool
    {
        $revoked = $this->sessionService->revoke($user, $token);

        if (!$revoked) {
            return false;
        }

        $this->activityLogService->log(
            action: 'logout',
            module: 'auth',
            description: 'User berhasil logout.',
            actor: $user
        );

        return true;
    }

    /**
     * Get authenticated user information.
     */
    public function me(User $user): User
    {
        return $user->loadMissing('profile', 'roles');
    }
}
