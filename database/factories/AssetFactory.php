<?php

namespace Database\Factories;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_code' => fake()->unique()->bothify('ASSET-########'), 'name' => fake()->words(3, true), 'status' => 'available', 'condition' => 'good',
        ];
    }
}
