<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $items = $user->cartItems()->with('product')->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        foreach ($items as $item) {
            if (! $item->product->is_active || $item->product->stock < $item->quantity) {
                throw ValidationException::withMessages([
                    'cart' => "{$item->product->name} does not have enough stock.",
                ]);
            }
        }

        $subtotal = round($items->sum(
            fn ($item) => (float) ($item->product->sale_price ?? $item->product->price) * $item->quantity
        ), 2);

        $order = DB::transaction(function () use ($request, $user, $items, $subtotal) {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'order_number' => $this->nextOrderNumber(),
                'subtotal' => $subtotal,
                'shipping_cost' => 0,
                'total' => $subtotal,
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => 'sslcommerz',
                'shipping_name' => $request->validated('shipping_name'),
                'shipping_phone' => $request->validated('shipping_phone'),
                'shipping_address' => $request->validated('shipping_address'),
                'shipping_city' => $request->validated('shipping_city'),
                'notes' => $request->validated('notes'),
            ]);

            foreach ($items as $item) {
                $unitPrice = (float) ($item->product->sale_price ?? $item->product->price);

                $order->items()->create([
                    'product_id' => $item->product->id,
                    'product_name' => $item->product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                    'line_total' => round($unitPrice * $item->quantity, 2),
                ]);
            }

            return $order;
        });

        $order->load('items.product');

        return ApiResponse::success([
            'order' => new OrderResource($order),
            'payment' => [
                'gateway' => 'sslcommerz-demo',
                'redirect_url' => '/payment/'.$order->order_number,
                'amount' => (float) $order->total,
            ],
        ], 'Order created. Complete the demo payment.', 201);
    }

    private function nextOrderNumber(): string
    {
        do {
            $number = 'LUM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
