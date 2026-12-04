<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = Category::query()->where('is_active', true)->withCount('products')->orderBy('name')->get();

        return ApiResponse::success(CategoryResource::collection($categories)->resolve($request), 'Categories retrieved.');
    }

    public function show(Request $request, Category $category): JsonResponse
    {
        abort_unless($category->is_active, 404);

        $products = $category->products()->active()->with(['brand', 'category'])->latest()->get();

        return ApiResponse::success([
            'category' => new CategoryResource($category),
            'products' => ProductResource::collection($products)->resolve($request),
        ], 'Category retrieved.');
    }
}
