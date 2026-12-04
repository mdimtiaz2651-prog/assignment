<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\SliderResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Slider;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sliders = Slider::query()->where('is_active', true)->orderBy('sort_order')->get();
        $brands = Brand::query()->where('is_active', true)->withCount('products')->orderBy('name')->get();
        $categories = Category::query()->where('is_active', true)->withCount('products')->orderBy('name')->get();
        $latest = Product::query()->active()->with(['brand', 'category'])->latest()->limit(8)->get();
        $featured = Product::query()->active()->featured()->with(['brand', 'category'])->latest()->limit(8)->get();

        return ApiResponse::success([
            'sliders' => SliderResource::collection($sliders)->resolve($request),
            'brands' => BrandResource::collection($brands)->resolve($request),
            'categories' => CategoryResource::collection($categories)->resolve($request),
            'latest_products' => ProductResource::collection($latest)->resolve($request),
            'featured_products' => ProductResource::collection($featured)->resolve($request),
        ], 'Storefront retrieved.');
    }
}
