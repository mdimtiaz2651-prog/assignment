<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);
        $price = fake()->randomFloat(2, 15, 480);
        $onSale = fake()->boolean(35);

        return [
            'brand_id' => Brand::factory(),
            'category_id' => Category::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 99999),
            'sku' => strtoupper(fake()->unique()->bothify('LUM-####-????')),
            'image' => 'https://picsum.photos/seed/product-'.Str::slug($name).'/900/900',
            'price' => $price,
            'sale_price' => $onSale ? round($price * fake()->randomFloat(2, 0.6, 0.9), 2) : null,
            'description' => fake()->paragraphs(2, true),
            'stock' => fake()->numberBetween(0, 60),
            'is_featured' => fake()->boolean(30),
            'is_active' => true,
        ];
    }
}
