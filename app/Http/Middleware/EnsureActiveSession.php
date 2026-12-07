<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use App\Models\User;
use App\Services\Auth\AuthSessionService;
use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSession
{
    public function __construct(
        protected AuthSessionService $sessionService
    ) {}

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user('api');

        if (!$user instanceof User) {
            return ApiResponse::unauthorized();
        }

        try {
            $payload = JWTAuth::parseToken()->getPayload();
        } catch (JWTException $exception) {
            return ApiResponse::unauthorized(
                'Invalid or expired access token.'
            );
        }

        $jti = $payload->get('jti');

        if (!is_string($jti) || $jti === '') {
            return ApiResponse::unauthorized(
                'Invalid access token.'
            );
        }

        // Check active session in Redis.
        $session = $this->sessionService->findByJti($user, $jti);

        if (!$session) {
            return ApiResponse::unauthorized(
                'Your session is expired or has been revoked.'
            );
        }

        $this->sessionService->touch($session);

        return $next($request);
    }
}
