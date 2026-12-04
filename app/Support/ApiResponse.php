<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

final class ApiResponse
{
    /**
     * Every successful response uses the same envelope.
     */
    public static function success(
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
        ];

        if ($data instanceof ResourceCollection) {
            $payload['data'] = $data->resolve(request());

            if ($data->resource instanceof Paginator) {
                $meta = array_merge([
                    'current_page' => $data->resource->currentPage(),
                    'per_page' => $data->resource->perPage(),
                    'total' => $data->resource->total(),
                    'last_page' => $data->resource->lastPage(),
                ], $meta);
            }
        } elseif ($data instanceof JsonResource) {
            $payload['data'] = $data->resolve(request());
        } elseif ($data !== null) {
            $payload['data'] = $data;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * Every failure uses the same envelope.
     */
    public static function error(
        string $message,
        int $status,
        array $errors = [],
        ?string $code = null
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        if ($code !== null) {
            $payload['code'] = $code;
        }

        return response()->json($payload, $status);
    }
}
