<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RequestOtpRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function requestOtp(RequestOtpRequest $request, OtpService $otpService): JsonResponse
    {
        $otpService->request($request->validated('email'));

        return ApiResponse::success(
            null,
            'If that email is registered, a login code has been sent.'
        );
    }

    public function verifyOtp(VerifyOtpRequest $request, OtpService $otpService): JsonResponse
    {
        $user = $otpService->verify($request->validated('email'), $request->validated('code'));
        $token = $user->createToken('storefront')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Signed in.');
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->loadCount(['cartItems', 'wishlists', 'orders']);

        return ApiResponse::success(new UserResource($user), 'Profile retrieved.');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return ApiResponse::success(null, 'Signed out.');
    }
}
