<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\WebsiteSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebsiteSection>
 */
class WebsiteSectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => fake()->sentence(3),
            'content' => [
                'headline' => fake()->sentence(5),
                'body' => fake()->paragraph(),
            ],
            'sort_order' => 0,
        ];
    }
}
