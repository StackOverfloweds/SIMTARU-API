<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    /**
     * Return successful API response.
     */
    public static function success(
        string $message = 'Request successful',
        mixed $data = null,
        int $statusCode = 200,
        array $meta = []
    ): JsonResponse {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if (!empty($meta)) {
            $response['meta'] = $meta;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Return failed API response.
     */
    public static function error(
        string $message = 'Request failed',
        mixed $errors = null,
        int $statusCode = 400
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Return validation error response.
     */
    public static function validationError(
        mixed $errors,
        string $message = 'Validation failed'
    ): JsonResponse {
        return self::error(
            message: $message,
            errors: $errors,
            statusCode: 422
        );
    }

    /**
     * Return unauthorized response.
     */
    public static function unauthorized(
        string $message = 'Unauthenticated'
    ): JsonResponse {
        return self::error(
            message: $message,
            statusCode: 401
        );
    }

    /**
     * Return forbidden response.
     */
    public static function forbidden(
        string $message = 'You do not have permission to perform this action'
    ): JsonResponse {
        return self::error(
            message: $message,
            statusCode: 403
        );
    }

    /**
     * Return not found response.
     */
    public static function notFound(
        string $message = 'Resource not found'
    ): JsonResponse {
        return self::error(
            message: $message,
            statusCode: 404
        );
    }

    /**
     * Return internal server error response.
     */
    public static function serverError(
        string $message = 'Internal server error'
    ): JsonResponse {
        return self::error(
            message: $message,
            statusCode: 500
        );
    }
}
