<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListProductsRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(ListProductsRequest $request): JsonResponse
    {
        $query = Product::query()->active()->with(['brand', 'category']);

        $query->when($request->string('brand')->toString(), function ($query, string $brand) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $brand));
        });

        $query->when($request->string('category')->toString(), function ($query, string $category) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        });

        $query->when($request->string('search')->toString(), function ($query, string $search) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        });

        if ($request->boolean('featured')) {
            $query->featured();
        }

        match ($request->input('sort', 'latest')) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) desc'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        $products = $query->paginate($request->integer('per_page', 12));

        return ApiResponse::success(
            ProductResource::collection($products->items())->resolve($request),
            'Products retrieved.',
            200,
            [
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
            ]
        );
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->is_active, 404);

        $product->load(['brand', 'category']);

        $related = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->getKey())
            ->with(['brand', 'category'])
            ->limit(4)
            ->get();

        return ApiResponse::success([
            'product' => new ProductResource($product),
            'related' => ProductResource::collection($related)->resolve($request),
        ], 'Product retrieved.');
    }
}
