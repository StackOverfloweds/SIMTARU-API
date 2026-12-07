<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $user = $request->user('api');

        if (!$user instanceof User) {
            return ApiResponse::unauthorized();
        }

        if (!$user->hasPermission($permission)) {
            return ApiResponse::forbidden(
                'You do not have permission to perform this action.'
            );
        }

        return $next($request);
    }
}
