<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Standard success JSON response.
     */
    public function successResponse(mixed $data = null, string $message = '', int $statusCode = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message ?: __('messages.general.success'),
            'data' => $data,
        ], $statusCode);
    }

    /**
     * Standard error JSON response.
     */
    public function errorResponse(string $message = '', int $statusCode = 400, mixed $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message ?: __('messages.general.validation_error'),
            'errors' => $errors,
        ], $statusCode);
    }

    /**
     * Standard 401 Unauthorized response.
     */
    public function unauthorizedResponse(string $message = ''): JsonResponse
    {
        return $this->errorResponse(
            $message ?: __('messages.auth.unauthenticated'),
            401
        );
    }

    /**
     * Standard 403 Forbidden response.
     */
    public function forbiddenResponse(string $message = ''): JsonResponse
    {
        return $this->errorResponse(
            $message ?: __('messages.auth.unauthorized'),
            403
        );
    }

    /**
     * Standard 404 Not Found response.
     */
    public function notFoundResponse(string $message = ''): JsonResponse
    {
        return $this->errorResponse(
            $message ?: __('messages.general.not_found'),
            404
        );
    }
}
