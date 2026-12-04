<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\BusinessAsset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessAsset>
 */
class BusinessAssetFactory extends Factory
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
            'type' => BusinessAsset::TYPE_PDF,
            'file_path' => 'assets/sample.pdf',
            'original_name' => 'sample.pdf',
            'extracted_text' => null,
        ];
    }
}
