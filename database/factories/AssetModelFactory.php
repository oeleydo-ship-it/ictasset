<?php

namespace Database\Factories;

use App\Models\AssetModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetModel>
 */
class AssetModelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true), 'brand_id' => BrandFactory::new(), 'status' => 'active', 'is_active' => true,
        ];
    }
}
