<?php

namespace Database\Factories;

use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'system_name' => fake()->unique()->words(3, true),
            'host' => fake()->unique()->domainName(),
            'port' => 443,
            'first_seen_on' => now()->toDateString(),
        ];
    }
}
