<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWishlistRequest;
use App\Http\Resources\WishlistResource;
use App\Models\Product;
use App\Models\Wishlist;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $wishlists = $request->user()->wishlists()
            ->with(['product.brand', 'product.category'])
            ->latest()
            ->get();

        return ApiResponse::success(WishlistResource::collection($wishlists)->resolve($request), 'Wishlist retrieved.');
    }

    public function store(StoreWishlistRequest $request): JsonResponse
    {
        $product = Product::query()->active()->findOrFail($request->integer('product_id'));

        $wishlist = $request->user()->wishlists()->firstOrCreate([
            'product_id' => $product->id,
        ]);

        $wishlist->load('product.brand', 'product.category');

        return ApiResponse::success(new WishlistResource($wishlist), 'Added to wishlist.', 201);
    }

    public function destroy(Request $request, Wishlist $wishlist): JsonResponse
    {
        abort_unless($wishlist->user_id === $request->user()->id, 404);

        $wishlist->delete();

        return ApiResponse::success(null, 'Removed from wishlist.');
    }
}
