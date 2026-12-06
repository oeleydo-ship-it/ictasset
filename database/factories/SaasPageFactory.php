<?php

namespace Database\Factories;

use App\Models\SaasPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SaasPage>
 */
class SaasPageFactory extends Factory
{
    protected $model = SaasPage::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->words(3, true);

        return [
            'slug' => Str::slug($title),
            'page_type' => 'policy',
            'title' => ucwords($title),
            'eyebrow' => 'Legal & Compliance',
            'hero_title' => ucwords($title),
            'hero_subtitle' => $this->faker->sentence(),
            'meta_title' => ucwords($title).' — ICT Asset SaaS',
            'meta_description' => $this->faker->sentence(),
            'body' => "## Overview\n\n".$this->faker->paragraph()."\n\n## Details\n\n".$this->faker->paragraph(),
            'sections' => [
                'effective_date' => 'January 1, 2026',
                'summary' => $this->faker->sentence(),
                'contact_note' => 'Contact support with any questions.',
            ],
            'is_published' => true,
            'is_system' => false,
            'sort_order' => 30,
        ];
    }
}
