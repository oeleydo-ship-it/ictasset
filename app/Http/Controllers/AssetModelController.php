<?php

namespace App\Http\Controllers;

use App\Models\AssetModel;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Support\WorkspaceRules;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class AssetModelController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:models.view', only: ['index', 'show']),
            new Middleware('permission:models.view,assets.create,assets.edit', only: ['getByBrand', 'getDefaults']),
            new Middleware('permission:models.create', only: ['create', 'store']),
            new Middleware('permission:models.edit', only: ['edit', 'update']),
            new Middleware('permission:models.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = AssetModel::with(['brand', 'category'])->withCount('assets');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('model_number', 'like', "%{$s}%")
                    ->orWhere('series', 'like', "%{$s}%")
                    ->orWhere('sku', 'like', "%{$s}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->input('has_assets') === 'yes') {
            $query->has('assets');
        }
        if ($request->input('has_assets') === 'no') {
            $query->doesntHave('assets');
        }
        if ($request->filled('eol')) {
            $query->whereBetween('end_of_life_date', [now(), now()->addDays(90)]);
        }

        $assetModels = $query->orderBy('name')->paginate(15)->withQueryString();

        $summary = [
            'total' => AssetModel::count(),
            'active' => AssetModel::where('status', 'active')->count(),
            'with_assets' => AssetModel::has('assets')->count(),
            'eol_soon' => AssetModel::endOfLifeSoon()->count(),
        ];

        $brands = Brand::active()->orderBy('name')->get(['id', 'name']);
        $categories = Category::forType('asset')->active()->orderBy('name')->get(['id', 'name']);

        return view('asset-models.index', compact('assetModels', 'summary', 'brands', 'categories'));
    }

    public function show(AssetModel $asset_model)
    {
        $asset_model->load(['brand', 'category', 'assets.location', 'assets.employee']);

        $counts = [
            'assets' => $asset_model->assets()->count(),
            'assigned' => $asset_model->assets()->where('status', 'assigned')->count(),
            'available' => $asset_model->assets()->where('status', 'available')->count(),
            'maintenance' => $asset_model->assets()->whereIn('status', ['maintenance', 'in_repair'])->count(),
            'retired' => $asset_model->assets()->where('status', 'retired')->count(),
        ];

        $stats = [
            'total_value' => $asset_model->assets()->sum('purchase_cost'),
            'avg_value' => $asset_model->assets()->avg('purchase_cost'),
        ];

        return view('asset-models.show', compact('asset_model', 'counts', 'stats'));
    }

    public function create()
    {
        $brands = Brand::active()->orderBy('name')->get();
        $categories = Category::forType('asset')->active()->orderBy('name')->get();

        return view('asset-models.create', compact('brands', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateModel($request);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('models/images', 'public');
        }
        if ($request->hasFile('datasheet')) {
            $validated['datasheet'] = $request->file('datasheet')->store('models/datasheets', 'public');
        }
        $validated['created_by'] = auth()->id();

        $model = AssetModel::create($validated);
        AuditLog::log('created', $model, "Model '{$model->name}' was created");

        return redirect()->route('asset-models.show', $model)->with('success', 'Model created successfully.');
    }

    public function edit(AssetModel $asset_model)
    {
        $brands = Brand::active()->orderBy('name')->get();
        $categories = Category::forType('asset')->active()->orderBy('name')->get();

        return view('asset-models.create', compact('asset_model', 'brands', 'categories'));
    }

    public function update(Request $request, AssetModel $asset_model)
    {
        $validated = $this->validateModel($request, $asset_model);

        if ($request->hasFile('image')) {
            if ($asset_model->image) {
                Storage::disk('public')->delete($asset_model->image);
            }
            $validated['image'] = $request->file('image')->store('models/images', 'public');
        }
        if ($request->hasFile('datasheet')) {
            if ($asset_model->datasheet) {
                Storage::disk('public')->delete($asset_model->datasheet);
            }
            $validated['datasheet'] = $request->file('datasheet')->store('models/datasheets', 'public');
        }
        $validated['updated_by'] = auth()->id();

        $asset_model->update($validated);
        AuditLog::log('updated', $asset_model, "Model '{$asset_model->name}' was updated");

        return redirect()->route('asset-models.show', $asset_model)->with('success', 'Model updated successfully.');
    }

    public function destroy(AssetModel $asset_model)
    {
        if ($asset_model->assets()->exists()) {
            return back()->with('error', 'Cannot delete model with linked assets. Archive it instead.');
        }

        AuditLog::log('deleted', $asset_model, "Model '{$asset_model->name}' was deleted");
        $asset_model->delete();

        return redirect()->route('asset-models.index')->with('success', 'Model deleted successfully.');
    }

    // ── API endpoint for dynamic filtering ──

    public function getByBrand(Request $request)
    {
        $brandId = $request->input('brand_id');
        $models = AssetModel::active()
            ->where('brand_id', $brandId)
            ->orderBy('name')
            ->get(['id', 'name', 'model_number', 'brand_id', 'category_id',
                'default_warranty_months', 'useful_life_years', 'default_depreciation_rate',
                'specification_summary']);

        return response()->json($models);
    }

    public function getDefaults(AssetModel $asset_model)
    {
        return response()->json($asset_model->getAssetDefaults());
    }

    private function validateModel(Request $request, ?AssetModel $model = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'brand_id' => ['required', WorkspaceRules::exists(Brand::class)],
            'category_id' => ['required', WorkspaceRules::exists(Category::class)->where('type', 'asset')],
            'model_number' => 'nullable|string|max:255',
            'series' => 'nullable|string|max:255',
            'sku' => 'nullable|string|max:255',
            'part_number' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'release_year' => 'nullable|integer|min:1900|max:'.(date('Y') + 5),
            'end_of_life_date' => 'nullable|date',
            'default_warranty_months' => 'nullable|integer|min:0',
            'useful_life_years' => 'nullable|integer|min:0|max:50',
            'default_depreciation_rate' => 'nullable|numeric|min:0|max:100',
            'specification_summary' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'datasheet' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
            'status' => 'required|in:'.implode(',', AssetModel::STATUSES),
            'notes' => 'nullable|string',
        ]);
    }
}
