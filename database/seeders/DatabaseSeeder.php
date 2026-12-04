<?php

namespace Database\Seeders;

use App\Models\Paper;
use App\Models\ProgressLog;
use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $supervisors = collect([
            ['name' => 'Dr. Alice Rahman', 'email' => 'alice.supervisor@example.com'],
            ['name' => 'Dr. Bob Chowdhury', 'email' => 'bob.supervisor@example.com'],
        ])->map(fn (array $attributes) => User::factory()->supervisor()->create($attributes));

        $researcherData = [
            ['name' => 'Rina Das', 'email' => 'rina.researcher@example.com', 'supervisor' => 0],
            ['name' => 'Mizan Hossain', 'email' => 'mizan.researcher@example.com', 'supervisor' => 0],
            ['name' => 'Farhana Akter', 'email' => 'farhana.researcher@example.com', 'supervisor' => 0],
            ['name' => 'Tanvir Ahmed', 'email' => 'tanvir.researcher@example.com', 'supervisor' => 1],
            ['name' => 'Nusrat Jahan', 'email' => 'nusrat.researcher@example.com', 'supervisor' => 1],
        ];

        $researchers = collect($researcherData)->map(fn (array $attributes) => User::factory()
            ->supervisedBy($supervisors[$attributes['supervisor']])
            ->create([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
            ]));

        $everyone = $supervisors->concat($researchers);

        $items = ResearchItem::factory()
            ->count(30)
            ->state(fn (array $attributes) => [
                'researcher_id' => $researchers->random()->getKey(),
                'created_by' => $everyone->random()->getKey(),
            ])
            ->sequence(function ($sequence) {
                $status = ResearchItem::STATUSES[$sequence->index % count(ResearchItem::STATUSES)];

                return [
                    'status' => $status,
                    'blocked_reason' => $status === 'blocked'
                        ? 'Waiting for supervisor sign-off before continuing.'
                        : null,
                    'due_date' => now()
                        ->addDays(($sequence->index % 18) - 4)
                        ->toDateString(),
                ];
            })
            ->create();

        $papers = Paper::factory()
            ->count(20)
            ->state(fn (array $attributes) => [
                'added_by' => $everyone->random()->getKey(),
            ])
            ->create();

        for ($i = 0; $i < 60; $i++) {
            $item = $items->random();

            ProgressLog::factory()->create([
                'research_item_id' => $item->getKey(),
                'user_id' => $item->researcher_id,
                'log_date' => now()->subDays(fake()->numberBetween(0, 20))->toDateString(),
                'hours' => fake()->randomFloat(2, 0.25, 6),
            ]);
        }

        foreach ($items as $item) {
            $attached = $papers->random(fake()->numberBetween(1, 3))->pluck('id')->all();
            $item->papers()->syncWithoutDetaching($attached);
        }
    }
}
