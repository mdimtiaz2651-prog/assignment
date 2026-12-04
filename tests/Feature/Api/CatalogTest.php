<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_is_public_and_wrapped(): void
    {
        $this->getJson('/api/health-check')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'ok');
    }

    public function test_home_returns_the_storefront_sections(): void
    {
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();
        Product::factory()->count(3)->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'is_active' => true,
            'is_featured' => true,
        ]);

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => ['sliders', 'brands', 'categories', 'latest_products', 'featured_products'],
            ]);
    }

    public function test_products_can_be_filtered_and_are_paginated(): void
    {
        $brand = Brand::factory()->create(['slug' => 'aesop']);
        $otherBrand = Brand::factory()->create(['slug' => 'other']);
        $category = Category::factory()->create(['slug' => 'skincare']);

        Product::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Cedar Hand Wash',
            'slug' => 'cedar-hand-wash',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'brand_id' => $otherBrand->id,
            'category_id' => $category->id,
            'name' => 'Other Soap',
            'slug' => 'other-soap',
            'is_active' => true,
        ]);

        $this->getJson('/api/products?brand=aesop&category=skincare&search=cedar')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'cedar-hand-wash')
            ->assertJsonPath('meta.pagination.total', 1);
    }

    public function test_inactive_product_is_not_public(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $this->getJson('/api/products/'.$product->slug)->assertNotFound();
    }
}
