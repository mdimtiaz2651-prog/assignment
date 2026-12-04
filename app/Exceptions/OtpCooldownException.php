<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OtpCooldownException extends Exception
{
    public function render(Request $request): JsonResponse
    {
        return ApiResponse::error(
            'Please wait before requesting another code.',
            'OTP_COOLDOWN',
            429
        );
    }
}
