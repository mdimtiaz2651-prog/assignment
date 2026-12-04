<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $brands = Brand::query()->where('is_active', true)->withCount('products')->orderBy('name')->get();

        return ApiResponse::success(BrandResource::collection($brands)->resolve($request), 'Brands retrieved.');
    }

    public function show(Request $request, Brand $brand): JsonResponse
    {
        abort_unless($brand->is_active, 404);

        $products = $brand->products()->active()->with(['brand', 'category'])->latest()->get();

        return ApiResponse::success([
            'brand' => new BrandResource($brand),
            'products' => ProductResource::collection($products)->resolve($request),
        ], 'Brand retrieved.');
    }
}
