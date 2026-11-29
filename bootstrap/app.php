<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Support\ApiResponse;
use App\Modules\IdentityAccess\Http\Middleware\EnsureApiAccess;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'api.access' => EnsureApiAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Jawaban error API seragam. Detail teknis (stack trace) tidak pernah
        // dikirim ke klien; semuanya tetap tercatat di log lewat report().
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return ApiResponse::error('Data yang dikirim tidak valid.', 422, 'validation_failed', $e->errors());
            }

            if ($e instanceof AuthenticationException) {
                return ApiResponse::error('Belum masuk atau token tidak valid.', 401, 'unauthenticated');
            }

            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();

                return match (true) {
                    $status === 403 => ApiResponse::error(
                        ($e->getMessage() && $e->getMessage() !== 'This action is unauthorized.')
                            ? $e->getMessage()
                            : 'Kamu tidak memiliki izin untuk aksi ini.',
                        403,
                        'forbidden',
                    ),
                    $status === 404 => ApiResponse::error('Data atau alamat tidak ditemukan.', 404, 'not_found'),
                    $status === 405 => ApiResponse::error('Metode tidak diizinkan.', 405, 'method_not_allowed'),
                    $status === 419 => ApiResponse::error('Permintaan kedaluwarsa.', 419, 'expired'),
                    $status === 429 => ApiResponse::error('Terlalu banyak permintaan. Coba lagi nanti.', 429, 'too_many_requests', null, $e->getHeaders()),
                    default => ApiResponse::error('Permintaan tidak dapat diproses.', $status, 'http_error'),
                };
            }

            return ApiResponse::error('Terjadi kesalahan pada sistem. Kesalahan ini sudah dicatat.', 500, 'server_error');
        });
    })->create();
