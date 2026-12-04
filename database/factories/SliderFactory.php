<?php

namespace Database\Factories;

use App\Models\Slider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Slider>
 */
class SliderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->catchPhrase(),
            'subtitle' => fake()->sentence(8),
            'image' => 'https://picsum.photos/seed/slider-'.fake()->unique()->numberBetween(1, 9999).'/1800/900',
            'link' => '/shop',
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }
}
