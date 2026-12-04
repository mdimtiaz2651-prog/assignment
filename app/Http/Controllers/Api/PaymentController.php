<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompletePaymentRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function complete(CompletePaymentRequest $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->payment_status === 'paid') {
            $order->load('items.product');

            return ApiResponse::success(new OrderResource($order), 'This order is already paid.');
        }

        $result = $request->validated('result');

        if ($result === 'success') {
            DB::transaction(function () use ($request, $order) {
                $order->load('items');

                foreach ($order->items as $item) {
                    if ($item->product_id === null) {
                        continue;
                    }

                    $product = Product::query()->lockForUpdate()->find($item->product_id);

                    if ($product) {
                        $product->decrement('stock', min($product->stock, $item->quantity));
                    }
                }

                $order->update([
                    'status' => 'paid',
                    'payment_status' => 'paid',
                    'transaction_id' => $request->validated('transaction_id') ?: 'SSL-'.strtoupper(Str::random(12)),
                    'payment_payload' => [
                        'gateway' => 'sslcommerz-demo',
                        'result' => 'success',
                        'paid_at' => now()->toIso8601String(),
                    ],
                    'placed_at' => now(),
                ]);

                $order->user->cartItems()->delete();
            });

            $order->load('items.product');

            return ApiResponse::success(new OrderResource($order), 'Demo payment completed.');
        }

        if ($order->payment_status === 'cancelled') {
            throw ValidationException::withMessages(['order' => 'This order is no longer payable.']);
        }

        $order->update([
            'status' => 'cancelled',
            'payment_status' => $result === 'cancel' ? 'cancelled' : 'failed',
            'payment_payload' => [
                'gateway' => 'sslcommerz-demo',
                'result' => $result,
            ],
        ]);

        $order->load('items.product');

        return ApiResponse::success(new OrderResource($order), 'Payment was not completed.');
    }
}
