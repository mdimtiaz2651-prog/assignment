<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * @var string|null
     */
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_RESEARCHER,
            'phone' => fake()->numerify('+8801##########'),
            'supervisor_id' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function supervisor(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_SUPERVISOR,
            'supervisor_id' => null,
        ]);
    }

    public function researcher(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_RESEARCHER,
        ]);
    }

    public function supervisedBy(User $supervisor): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_RESEARCHER,
            'supervisor_id' => $supervisor->getKey(),
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
