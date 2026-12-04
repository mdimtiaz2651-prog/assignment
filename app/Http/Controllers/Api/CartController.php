<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use App\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = $request->user()->cartItems()
            ->with(['product.brand', 'product.category'])
            ->latest()
            ->get();

        $subtotal = $items->sum(fn (CartItem $item) => (float) ($item->product->sale_price ?? $item->product->price) * $item->quantity);

        return ApiResponse::success([
            'items' => CartItemResource::collection($items)->resolve($request),
            'summary' => [
                'item_count' => (int) $items->sum('quantity'),
                'subtotal' => round($subtotal, 2),
                'shipping' => 0,
                'total' => round($subtotal, 2),
            ],
        ], 'Cart retrieved.');
    }

    public function store(StoreCartItemRequest $request): JsonResponse
    {
        $product = Product::query()->active()->findOrFail($request->integer('product_id'));
        $quantity = $request->integer('quantity', 1);

        if ($product->stock < 1) {
            throw ValidationException::withMessages(['product_id' => 'This product is out of stock.']);
        }

        $item = $request->user()->cartItems()->firstOrCreate(
            ['product_id' => $product->id],
            ['quantity' => 0]
        );

        $item->update([
            'quantity' => min($item->quantity + $quantity, $product->stock, 20),
        ]);

        $item->load('product.brand', 'product.category');

        return ApiResponse::success(new CartItemResource($item), 'Added to cart.', 201);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem): JsonResponse
    {
        abort_unless($cartItem->user_id === $request->user()->id, 404);

        $product = $cartItem->product;

        if ($product->stock < 1) {
            throw ValidationException::withMessages(['quantity' => 'This product is out of stock.']);
        }

        $cartItem->update([
            'quantity' => min($request->integer('quantity'), $product->stock, 20),
        ]);

        $cartItem->load('product.brand', 'product.category');

        return ApiResponse::success(new CartItemResource($cartItem), 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $cartItem): JsonResponse
    {
        abort_unless($cartItem->user_id === $request->user()->id, 404);

        $cartItem->delete();

        return ApiResponse::success(null, 'Removed from cart.');
    }
}
