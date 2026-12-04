<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidOtpException;
use App\Exceptions\OtpCooldownException;
use App\Http\Controllers\Controller;
use App\Http\Requests\RequestPasswordOtpRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\VerifyPasswordOtpRequest;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PasswordResetController extends Controller
{
    public function requestOtp(RequestPasswordOtpRequest $request, OtpService $otp): JsonResponse
    {
        try {
            $otp->requestPasswordResetCode($request->validated('email'));
        } catch (OtpCooldownException $exception) {
            return ApiResponse::error($exception->getMessage(), 429, [], 'OTP_COOLDOWN')
                ->withHeaders(['Retry-After' => (string) $exception->retryAfter]);
        }

        return ApiResponse::success(
            null,
            'If the address belongs to an account, a password reset code has been sent.'
        );
    }

    public function verifyOtp(VerifyPasswordOtpRequest $request, OtpService $otp): JsonResponse
    {
        try {
            $resetToken = $otp->verifyPasswordResetCode(
                $request->validated('email'),
                $request->validated('code')
            );
        } catch (InvalidOtpException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, [], 'INVALID_OTP');
        }

        return ApiResponse::success([
            'reset_token' => $resetToken,
            'expires_in_minutes' => OtpService::RESET_TOKEN_TTL_MINUTES,
        ], 'Code verified. Use the reset token to set a new password.');
    }

    public function reset(ResetPasswordRequest $request, OtpService $otp): JsonResponse
    {
        try {
            $otp->resetPassword(
                $request->validated('email'),
                $request->validated('token'),
                $request->validated('password')
            );
        } catch (InvalidOtpException $exception) {
            return ApiResponse::error($exception->getMessage(), 422, [], 'INVALID_RESET_TOKEN');
        }

        return ApiResponse::success(
            null,
            'Password updated. All existing API tokens have been revoked.'
        );
    }
}
