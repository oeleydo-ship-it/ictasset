<?php

namespace Database\Factories;

use App\Models\PlatformSetting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PlatformSetting>
 */
class PlatformSettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'key' => 'setting_'.Str::lower(Str::random(8)),
            'value' => fake()->word(),
        ];
    }
}
