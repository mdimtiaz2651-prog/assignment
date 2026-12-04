<?php

namespace Database\Factories;

use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResearchItem>
 */
class ResearchItemFactory extends Factory
{
    protected $model = ResearchItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(ResearchItem::STATUSES);

        return [
            'researcher_id' => User::factory()->researcher(),
            'created_by' => User::factory()->researcher(),
            'title' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'type' => fake()->randomElement(ResearchItem::TYPES),
            'status' => $status,
            'priority' => fake()->randomElement(ResearchItem::PRIORITIES),
            'due_date' => fake()->dateTimeBetween('-10 days', '+45 days')->format('Y-m-d'),
            'blocked_reason' => $status === 'blocked' ? fake()->sentence() : null,
        ];
    }

    public function forResearcher(User $researcher, ?User $creator = null): static
    {
        return $this->state(fn (array $attributes) => [
            'researcher_id' => $researcher->getKey(),
            'created_by' => ($creator ?? $researcher)->getKey(),
        ]);
    }

    public function status(string $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'blocked_reason' => $status === 'blocked'
                ? ($attributes['blocked_reason'] ?? fake()->sentence())
                : null,
        ]);
    }

    public function blocked(): static
    {
        return $this->status('blocked');
    }
}
