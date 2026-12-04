<?php

namespace Database\Factories;

use App\Models\ProgressLog;
use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgressLog>
 */
class ProgressLogFactory extends Factory
{
    protected $model = ProgressLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'research_item_id' => ResearchItem::factory(),
            'user_id' => User::factory()->researcher(),
            'log_date' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'hours' => fake()->randomFloat(2, 0.25, 8),
            'note' => fake()->optional()->sentence(10),
        ];
    }
}
