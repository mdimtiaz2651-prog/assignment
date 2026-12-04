<?php

namespace Database\Factories;

use App\Models\Paper;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Paper>
 */
class PaperFactory extends Factory
{
    protected $model = Paper::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(8),
            'authors' => implode(', ', fake()->words(3)),
            'year' => fake()->numberBetween(2012, (int) now()->format('Y')),
            'venue' => fake()->randomElement([
                'NeurIPS', 'ICML', 'ACL', 'CVPR', 'Nature', 'Science',
                'IEEE Transactions on Software Engineering', 'CHI',
            ]),
            'doi' => '10.'.fake()->numberBetween(1000, 9999).'/'.fake()->unique()->bothify('????.####'),
            'url' => fake()->url(),
            'reading_status' => fake()->randomElement(Paper::READING_STATUSES),
            'added_by' => User::factory(),
        ];
    }

    public function readingStatus(string $status): static
    {
        return $this->state(fn (array $attributes) => [
            'reading_status' => $status,
        ]);
    }

    public function addedBy(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'added_by' => $user->getKey(),
        ]);
    }
}
