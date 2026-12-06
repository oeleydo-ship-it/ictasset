<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Component;
use App\Models\Consumable;
use App\Support\WorkspaceRules;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class BrandController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:brands.view', only: ['index', 'show']),
            new Middleware('permission:brands.create', only: ['create', 'store']),
            new Middleware('permission:brands.edit', only: ['edit', 'update']),
            new Middleware('permission:brands.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = Brand::withCount(['assets', 'assetModels']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%")
                    ->orWhere('website', 'like', "%{$s}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('country')) {
            $query->where('country', $request->country);
        }
        if ($request->input('has_assets') === 'yes') {
            $query->has('assets');
        }
        if ($request->input('has_assets') === 'no') {
            $query->doesntHave('assets');
        }

        $brands = $query->orderBy('name')->paginate(15)->withQueryString();

        $summary = [
            'total' => Brand::count(),
            'active' => Brand::where('status', 'active')->count(),
            'total_models' => AssetModel::count(),
            'total_assets' => Asset::whereNotNull('brand_id')->count(),
        ];

        $countries = Brand::whereNotNull('country')->distinct()->orderBy('country')->pluck('country');

        return view('brands.index', compact('brands', 'summary', 'countries'));
    }

    public function show(Brand $brand)
    {
        $brand->load(['assetModels.category', 'assets.category', 'accessories']);

        $counts = [
            'models' => $brand->assetModels()->count(),
            'assets' => $brand->assets()->count(),
            'accessories' => $brand->accessories()->count(),
        ];

        $stats = [
            'total_asset_value' => $brand->assets()->sum('purchase_cost'),
            'assigned_assets' => $brand->assets()->where('status', 'assigned')->count(),
            'maintenance_assets' => $brand->assets()->whereIn('status', ['maintenance', 'in_repair'])->count(),
            'retired_assets' => $brand->assets()->where('status', 'retired')->count(),
        ];

        return view('brands.show', compact('brand', 'counts', 'stats'));
    }

    public function create()
    {
        return view('brands.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateBrand($request);

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('brands/logos', 'public');
        }
        $validated['created_by'] = auth()->id();

        $brand = Brand::create($validated);
        AuditLog::log('created', $brand, "Brand '{$brand->name}' was created");

        return redirect()->route('brands.show', $brand)->with('success', 'Brand created successfully.');
    }

    public function edit(Brand $brand)
    {
        return view('brands.create', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $this->validateBrand($request, $brand);

        if ($request->hasFile('logo')) {
            if ($brand->logo) {
                Storage::disk('public')->delete($brand->logo);
            }
            $validated['logo'] = $request->file('logo')->store('brands/logos', 'public');
        }
        $validated['updated_by'] = auth()->id();

        $brand->update($validated);
        AuditLog::log('updated', $brand, "Brand '{$brand->name}' was updated");

        return redirect()->route('brands.show', $brand)->with('success', 'Brand updated successfully.');
    }

    public function destroy(Brand $brand)
    {
        if ($brand->assets()->exists()) {
            return back()->with('error', 'Cannot delete brand with linked assets. Archive it instead.');
        }
        if ($brand->assetModels()->exists()) {
            return back()->with('error', 'Cannot delete brand with linked models. Remove models first or archive.');
        }
        if ($brand->accessories()->exists()
            || Consumable::where('brand_id', $brand->id)->exists()
            || Component::where('brand_id', $brand->id)->exists()) {
            return back()->with('error', 'Cannot delete brand with linked inventory items. Archive it instead.');
        }

        AuditLog::log('deleted', $brand, "Brand '{$brand->name}' was deleted");
        $brand->delete();

        return redirect()->route('brands.index')->with('success', 'Brand deleted successfully.');
    }

    private function validateBrand(Request $request, ?Brand $brand = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:50', WorkspaceRules::unique(Brand::class, 'code', $brand?->id)],
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'website' => 'nullable|url|max:255',
            'support_website' => 'nullable|url|max:255',
            'support_email' => 'nullable|email|max:255',
            'support_phone' => 'nullable|string|max:50',
            'country' => 'nullable|string|max:100',
            'default_warranty_months' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'status' => 'required|in:'.implode(',', Brand::STATUSES),
            'notes' => 'nullable|string',
        ]);
    }
}
