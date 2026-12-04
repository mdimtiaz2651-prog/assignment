<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidOtpException;
use App\Exceptions\OtpCooldownException;
use App\Http\Controllers\Controller;
use App\Http\Requests\RequestLoginOtpRequest;
use App\Http\Requests\VerifyLoginOtpRequest;
use App\Http\Resources\UserResource;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function requestOtp(RequestLoginOtpRequest $request, OtpService $otp): JsonResponse
    {
        try {
            $otp->requestLoginCode($request->validated('email'));
        } catch (OtpCooldownException $exception) {
            return ApiResponse::error($exception->getMessage(), 429, [], 'OTP_COOLDOWN')
                ->withHeaders(['Retry-After' => (string) $exception->retryAfter]);
        }

        return ApiResponse::success(
            null,
            'If the address belongs to an account, a login code has been sent.'
        );
    }

    public function verifyOtp(VerifyLoginOtpRequest $request, OtpService $otp): JsonResponse
    {
        try {
            $result = $otp->verifyLoginCode(
                $request->validated('email'),
                $request->validated('code')
            );
        } catch (InvalidOtpException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, [], 'INVALID_OTP');
        }

        return ApiResponse::success([
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => (new UserResource($result['user']))->resolve($request),
        ], 'Login successful.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            new UserResource($request->user()->load('supervisor')),
            'Authenticated user retrieved.'
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logged out.');
    }
}
