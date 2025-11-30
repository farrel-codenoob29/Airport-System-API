<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $exception): Response
    {
        if ($exception instanceof UnauthorizedException) {
            $path = $request->path();
            $method = $request->method();

            $accessMap = [
                'admin/airports' => 'admin_bandara',
                'admin/flights' => 'admin_penerbangan',
                'admin/bookings' => 'admin_booking',
            ];

            $requiredRole = null;

            foreach ($accessMap as $prefix => $role) {
                if (str_starts_with($path, $prefix)) {
                    $requiredRole = $role;
                    break;
                }
            }

            $restrictedMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];

            if (in_array($method, $restrictedMethods)) {
                return response()->json([
                    'error' => true,
                    'message' => $requiredRole
                        ? "Role anda tidak sesuai untuk mengakses fitur ini. Dibutuhkan role: {$requiredRole}."
                        : "Anda tidak memiliki izin untuk mengakses fitur ini.",
                ], 403);
            }

            return parent::render($request, $exception);
        }

        return parent::render($request, $exception);
    }
}
