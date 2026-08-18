<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Brand;
use App\Models\AssetModel;

class AssetDefaultResolverService
{
    /**
     * Resolve layered defaults from Category → Brand → Model.
     * Returns ['defaults' => [...], 'sources' => [...], 'rules' => [...], 'brands' => [...], 'models' => [...]]
     */
    public function resolve(?int $categoryId, ?int $brandId, ?int $modelId): array
    {
        $defaults = [];
        $sources  = [];
        $rules    = $this->defaultRules();

        // ── Layer 1: Category (base priority) ──
        $category = $categoryId ? Category::find($categoryId) : null;
        if ($category) {
            $catDefaults = $category->inheritedDefaults();
            $this->mergeDefaults($defaults, $sources, [
                'default_warranty_months'          => $catDefaults['default_warranty_months'] ?? null,
                'useful_life_years'                => $catDefaults['default_useful_life_years'] ?? null,
                'depreciation_rate'                => $catDefaults['default_depreciation_rate'] ?? null,
                'maintenance_interval_days'        => $catDefaults['default_maintenance_interval_days'] ?? null,
            ], 'category');

            $rules = [
                'requires_serial'        => (bool) ($catDefaults['requires_serial'] ?? false),
                'requires_asset_code'    => (bool) ($catDefaults['requires_asset_code'] ?? true),
                'requires_purchase_date' => (bool) ($catDefaults['requires_purchase_date'] ?? false),
                'requires_warranty'      => (bool) ($catDefaults['requires_warranty'] ?? false),
                'allow_assignment'       => (bool) ($catDefaults['allow_assignment'] ?? true),
                'allow_depreciation'     => (bool) ($catDefaults['allow_depreciation'] ?? true),
            ];

            if (!empty($catDefaults['allow_depreciation']) && empty($defaults['depreciation_method'])) {
                $defaults['depreciation_method'] = 'straight_line';
                $sources['depreciation_method']  = 'category';
            }
        }

        // ── Layer 2: Brand (second priority) ──
        $brand = $brandId ? Brand::find($brandId) : null;
        if ($brand) {
            $this->mergeDefaults($defaults, $sources, [
                'default_warranty_months' => $brand->default_warranty_months,
            ], 'brand');
        }

        // ── Layer 3: Model (highest priority) ──
        $model = $modelId ? AssetModel::with(['brand', 'category'])->find($modelId) : null;
        if ($model) {
            $modelDefaults = [
                'brand_id'                  => $model->brand_id,
                'category_id'               => $model->category_id,
                'default_warranty_months'    => $model->default_warranty_months,
                'useful_life_years'          => $model->useful_life_years,
                'depreciation_rate'          => $model->default_depreciation_rate,
                'specification_summary'      => $model->specification_summary,
                'model_number'               => $model->model_number,
                'series'                     => $model->series,
                'sku'                        => $model->sku,
                'part_number'                => $model->part_number,
            ];
            $this->mergeDefaults($defaults, $sources, $modelDefaults, 'model');

            // Auto-fill name suggestion from model
            $defaults['_name_suggestion'] = $model->brand?->name . ' ' . $model->name;
            $sources['_name_suggestion']  = 'model';

            // Auto-fill description from specs
            if ($model->specification_summary) {
                $defaults['_description_suggestion'] = $model->specification_summary;
                $sources['_description_suggestion']  = 'model';
            }

            // Image from model
            if ($model->image) {
                $defaults['_model_image'] = $model->image;
                $sources['_model_image']  = 'model';
            }
        }

        // ── Build available brands/models for dependent dropdowns ──
        $availableBrands = Brand::active()->orderBy('name')->get(['id', 'name']);
        $availableModels = collect();

        if ($brandId) {
            $availableModels = AssetModel::active()
                ->where('brand_id', $brandId)
                ->orderBy('name')
                ->get(['id', 'name', 'model_number', 'brand_id', 'category_id']);
        }

        return [
            'defaults' => $defaults,
            'sources'  => $sources,
            'rules'    => $rules,
            'brands'   => $availableBrands,
            'models'   => $availableModels,
        ];
    }

    /**
     * Merge new defaults into the existing set. Later layers override earlier ones.
     */
    private function mergeDefaults(array &$defaults, array &$sources, array $newValues, string $source): void
    {
        foreach ($newValues as $key => $value) {
            if ($value !== null && $value !== '') {
                $defaults[$key] = $value;
                $sources[$key]  = $source;
            }
        }
    }

    /**
     * Default validation rules when no category is selected.
     */
    private function defaultRules(): array
    {
        return [
            'requires_serial'        => false,
            'requires_asset_code'    => true,
            'requires_purchase_date' => false,
            'requires_warranty'      => false,
            'allow_assignment'       => true,
            'allow_depreciation'     => true,
        ];
    }

    /**
     * Validate that model-brand-category combination is consistent.
     * Returns an array of warning messages (empty if valid).
     */
    public function validateCombination(?int $categoryId, ?int $brandId, ?int $modelId): array
    {
        $warnings = [];
        if (!$modelId) return $warnings;

        $model = AssetModel::find($modelId);
        if (!$model) return $warnings;

        if ($brandId && $model->brand_id != $brandId) {
            $warnings[] = 'Selected model does not belong to the selected brand.';
        }

        if ($categoryId && $model->category_id && $model->category_id != $categoryId) {
            $warnings[] = 'Selected model belongs to a different category than the one selected.';
        }

        return $warnings;
    }
}
