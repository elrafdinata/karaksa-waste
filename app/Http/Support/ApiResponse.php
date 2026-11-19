<?php

namespace App\Http\Support;

use Illuminate\Http\JsonResponse;

/**
 * Format jawaban API v1 yang seragam:
 * sukses -> {success:true, message, data}
 * gagal  -> {success:false, message, code, errors}
 */
class ApiResponse
{
    public static function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function error(
        string $message,
        int $status,
        string $code,
        ?array $errors = null,
        array $headers = [],
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => $errors,
        ], $status, $headers);
    }
}
