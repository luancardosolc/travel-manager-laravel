<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Retorna uma resposta JSON de sucesso.
     */
    protected function successResponse($data = null, string $message = 'Success', int $code = 200): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        return response()->json($response, $code);
    }

    /**
     * Retorna uma resposta JSON de erro.
     */
    protected function errorResponse(string $message = 'Error', $error = null, int $code = 400): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($error !== null) {
            $response['error'] = $error;
        }

        return response()->json($response, $code);
    }

    /**
     * Retorna uma resposta JSON de erro de validação.
     */
    protected function validationErrorResponse(array $errors, string $message = 'Validation failed'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error' => 'The provided data is invalid.',
            'errors' => $errors,
        ], 422);
    }

    /**
     * Retorna uma resposta JSON de não encontrado.
     */
    protected function notFoundResponse(string $message = 'Resource not found'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error' => 'The requested resource could not be found.',
        ], 404);
    }

    /**
     * Retorna uma resposta JSON de não autorizado.
     */
    protected function unauthorizedResponse(string $message = 'Unauthorized'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error' => 'You do not have permission to perform this action.',
        ], 403);
    }

    /**
     * Retorna uma resposta JSON de não autenticado.
     */
    protected function unauthenticatedResponse(string $message = 'Authentication required'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error' => 'Please provide a valid authentication token.',
        ], 401);
    }
}
