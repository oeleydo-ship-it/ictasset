<?php

namespace App\Http\Controllers;

use App\Models\AssetModel;
use App\Models\AuditLog;
use App\Models\Category;
use App\Support\WorkspaceRules;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:categories.view', only: ['index', 'show']),
            new Middleware('permission:categories.create', only: ['create', 'store']),
            new Middleware('permission:categories.edit', only: ['edit', 'update']),
            new Middleware('permission:categories.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = Category::with('parent')->withCount('children');
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('parent_id')) {
            if ($request->parent_id === 'root') {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $request->parent_id);
            }
        }
        $categories = $query->orderBy('sort_order')->orderBy('name')->paginate(15)->withQueryString();
        $parents = Category::orderBy('name')->get();

        return view('categories.index', compact('categories', 'parents'));
    }

    public function create()
    {
        $parentOptions = Category::active()->orderBy('name')->get();

        return view('categories.create', compact('parentOptions'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCategory($request);
        $category = Category::create($validated);
        AuditLog::log('created', $category, "Category '{$category->name}' was created");

        return redirect()->route('categories.index')->with('success', 'Category created successfully.');
    }

    public function show(Category $category)
    {
        $category->load([
            'parent',
            'children',
            'assets',
            'accessories',
            'consumables',
            'components',
            'softwareLicenses',
        ]);

        $counts = [
            'children' => $category->children()->count(),
            'assets' => $category->assets()->count(),
            'accessories' => $category->accessories()->count(),
            'consumables' => $category->consumables()->count(),
            'components' => $category->components()->count(),
            'software' => $category->softwareLicenses()->count(),
        ];

        return view('categories.show', compact('category', 'counts'));
    }

    public function edit(Category $category)
    {
        $parentOptions = Category::active()
            ->where('id', '!=', $category->id)
            ->where(function ($query) use ($category) {
                $query->whereNull('parent_id')
                    ->orWhere('type', $category->type);
            })
            ->orderBy('name')
            ->get();

        return view('categories.edit', compact('category', 'parentOptions'));
    }

    public function update(Request $request, Category $category)
    {
        $validated = $this->validateCategory($request, $category);
        $category->update($validated);
        AuditLog::log('updated', $category, "Category '{$category->name}' was updated");

        return redirect()->route('categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        if (
            $category->children()->exists() ||
            $category->assets()->exists() ||
            $category->accessories()->exists() ||
            $category->consumables()->exists() ||
            $category->components()->exists() ||
            $category->softwareLicenses()->exists() ||
            AssetModel::where('category_id', $category->id)->exists()
        ) {
            return redirect()->route('categories.index')->with('error', 'This category cannot be deleted because it has child categories or linked records.');
        }

        AuditLog::log('deleted', $category, "Category '{$category->name}' was deleted");
        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Category deleted successfully.');
    }

    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:100', WorkspaceRules::unique(Category::class, 'code', $category?->id)->where('type', $request->input('type', $category?->type ?? 'asset'))],
            'type' => 'required|in:'.implode(',', Category::TYPES),
            'parent_id' => ['nullable', WorkspaceRules::exists(Category::class)],
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:20',
            'default_warranty_months' => 'nullable|integer|min:0|max:600',
            'default_useful_life_years' => 'nullable|integer|min:0|max:100',
            'default_depreciation_rate' => 'nullable|numeric|min:0|max:100',
            'default_maintenance_interval_days' => 'nullable|integer|min:0|max:3650',
            'requires_serial' => 'nullable|boolean',
            'requires_asset_code' => 'nullable|boolean',
            'requires_purchase_date' => 'nullable|boolean',
            'requires_warranty' => 'nullable|boolean',
            'allow_assignment' => 'nullable|boolean',
            'allow_depreciation' => 'nullable|boolean',
            'status' => 'required|in:'.implode(',', Category::STATUSES),
            'sort_order' => 'nullable|integer|min:0|max:999999',
            'notes' => 'nullable|string',
        ]);

        $validated['requires_serial'] = $request->boolean('requires_serial');
        $validated['requires_asset_code'] = $request->boolean('requires_asset_code');
        $validated['requires_purchase_date'] = $request->boolean('requires_purchase_date');
        $validated['requires_warranty'] = $request->boolean('requires_warranty');
        $validated['allow_assignment'] = $request->boolean('allow_assignment', $category?->allow_assignment ?? true);
        $validated['allow_depreciation'] = $request->boolean('allow_depreciation', $category?->allow_depreciation ?? true);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        if ($category && $category->type !== $validated['type'] && (
            $category->children()->exists() ||
            $category->assets()->exists() ||
            $category->accessories()->exists() ||
            $category->consumables()->exists() ||
            $category->components()->exists() ||
            $category->softwareLicenses()->exists() ||
            AssetModel::where('category_id', $category->id)->exists()
        )) {
            return back()->withErrors(['type' => 'Cannot change category type while it has child categories or linked records.'])->withInput()->throwResponse();
        }

        if (! empty($validated['parent_id'])) {
            $parent = Category::find($validated['parent_id']);

            if ($category && (int) $validated['parent_id'] === (int) $category->id) {
                return back()->withErrors(['parent_id' => 'A category cannot be its own parent.'])->withInput()->throwResponse();
            }

            if ($category && $parent) {
                $ancestor = $parent;
                $seen = [(int) $category->id];
                while ($ancestor) {
                    if (in_array((int) $ancestor->id, $seen, true)) {
                        return back()->withErrors(['parent_id' => 'Cannot select a descendant category as parent (circular hierarchy).'])->withInput()->throwResponse();
                    }
                    $seen[] = (int) $ancestor->id;
                    $ancestor = $ancestor->parent;
                }
            }

            if ($parent && $parent->type !== $validated['type']) {
                return back()->withErrors(['parent_id' => 'Parent category must use the same type.'])->withInput()->throwResponse();
            }
        }

        return $validated;
    }
}
