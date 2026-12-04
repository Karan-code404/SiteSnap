<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'city' => fake()->city(),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 9999),
            'status' => Business::STATUS_DRAFT,
            'raw_inputs' => [
                'social_links' => [],
                'google_link' => null,
                'notes' => fake()->sentence(),
            ],
            'verified_data' => [],
            'conflicts' => null,
            'is_published' => false,
        ];
    }
}
