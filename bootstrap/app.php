<?php

use App\Exceptions\OtpCooldownException;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('The given data was invalid.', 'VALIDATION_ERROR', 422, $e->errors());
        });

        $exceptions->render(function (AuthenticationException $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('Unauthenticated.', 'UNAUTHENTICATED', 401);
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('This action is forbidden.', 'FORBIDDEN', 403);
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('Resource not found.', 'NOT_FOUND', 404);
        });

        $exceptions->render(function (ThrottleRequestsException $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('Too many requests. Please slow down.', 'TOO_MANY_REQUESTS', 429);
        });

        $exceptions->render(function (OtpCooldownException $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('Please wait before requesting another code.', 'OTP_COOLDOWN', 429);
        });

        $exceptions->render(function (HttpExceptionInterface $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::error($e->getMessage() ?: 'Request failed.', 'HTTP_ERROR', $e->getStatusCode());
        });

        $exceptions->render(function (Throwable $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            report($e);

            return ApiResponse::error('Server error.', 'SERVER_ERROR', 500);
        });
    })->create();
