<?php

namespace App\Services\Auth;

use App\Helpers\RequestHelper;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use RuntimeException;

class AuthSessionService
{
    private const CACHE_PREFIX = 'simtaru:auth:session:';

    /**
     * Create an active session in Redis.
     */
    public function create(User $user, string $token): array
    {
        $payload = JWTAuth::setToken($token)->getPayload();

        $jti = $payload->get('jti');
        $expiresAt = (int) $payload->get('exp');

        if (!is_string($jti) || $jti === '' || $expiresAt <= 0) {
            throw new RuntimeException('Invalid JWT session payload.');
        }

        $ttl = $expiresAt - now()->timestamp;

        if ($ttl <= 0) {
            throw new RuntimeException('Cannot create an expired session.');
        }

        $metadata = RequestHelper::metadata();

        $session = [
            'session_id' => (string) Str::uuid(),
            'user_id' => (string) $user->getKey(),
            'jti' => $jti,
            'device_name' => $metadata['device_name'],
            'ip_address' => $metadata['ip_address'],
            'user_agent' => $metadata['user_agent'],
            'created_at' => now()->toIso8601String(),
            'last_used_at' => now()->toIso8601String(),
            'expires_at' => Carbon::createFromTimestamp($expiresAt)->toIso8601String(),
        ];

        Cache::store('redis')->put(
            $this->key($jti),
            $session,
            $ttl
        );

        return $session;
    }

    /**
     * Find an active session by JWT ID.
     */
    public function findByJti(User $user, string $jti): ?array
    {
        $session = Cache::store('redis')->get($this->key($jti));

        if (!is_array($session)) {
            return null;
        }

        if (($session['user_id'] ?? null) !== (string) $user->getKey()) {
            return null;
        }

        return $session;
    }

    /**
     * Update last activity while preserving the original expiration.
     */
    public function touch(array $session): void
    {
        $jti = $session['jti'] ?? null;
        $expiresAt = $session['expires_at'] ?? null;

        if (!$jti || !$expiresAt) {
            return;
        }

        $ttl = Carbon::parse($expiresAt)->timestamp - now()->timestamp;

        if ($ttl <= 0) {
            Cache::store('redis')->forget($this->key($jti));
            return;
        }

        $session['last_used_at'] = now()->toIso8601String();

        Cache::store('redis')->put(
            $this->key($jti),
            $session,
            $ttl
        );
    }

    /**
     * Revoke an active session.
     */
    public function revoke(User $user, string $token): bool
    {
        $payload = JWTAuth::setToken($token)->getPayload();

        $jti = $payload->get('jti');

        if (!is_string($jti) || $jti === '') {
            throw new RuntimeException('Invalid JWT session identifier.');
        }

        $session = $this->findByJti($user, $jti);

        if (!$session) {
            return false;
        }

        // Invalidate JWT before removing the active session.
        JWTAuth::setToken($token)->invalidate();

        Cache::store('redis')->forget($this->key($jti));

        return true;
    }

    /**
     * Build the Redis key for a session.
     */
    private function key(string $jti): string
    {
        return self::CACHE_PREFIX . $jti;
    }
}
