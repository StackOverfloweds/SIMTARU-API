<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Register a new account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register(
            $request->validated()
        );

        return ApiResponse::success(
            message: 'Account registered successfully.',
            data: $result['user'],
            statusCode: 201
        );
    }

    /**
     * Authenticate user and generate JWT.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->validated()
        );

        return ApiResponse::success(
            message: 'Login successful.',
            data: $result
        );
    }

    /**
     * Revoke current authenticated session.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user('api');

        if (!$user instanceof User) {
            return ApiResponse::unauthorized();
        }

        $token = JWTAuth::getToken();

        if (!$token) {
            return ApiResponse::unauthorized(
                'Access token is missing.'
            );
        }

        $revoked = $this->authService->logout(
            $user,
            (string) $token
        );

        if (!$revoked) {
            return ApiResponse::unauthorized(
                'Session is already revoked or does not exist.'
            );
        }

        return ApiResponse::success(
            message: 'Logout successful.'
        );
    }

    /**
     * Get current authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user('api');

        if (!$user instanceof User) {
            return ApiResponse::unauthorized();
        }

        $user = $this->authService->me($user);

        return ApiResponse::success(
            message: 'User profile retrieved successfully.',
            data: $user
        );
    }
}
