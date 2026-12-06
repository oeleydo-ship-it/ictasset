<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Assignment;
use App\Models\Category;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\MaintenanceRecord;
use App\Models\SoftwareLicense;
use App\Traits\ExportHelper;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ReportController extends Controller implements HasMiddleware
{
    use ExportHelper;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:reports.view', only: ['index', 'assets', 'assignments', 'maintenance', 'warranty', 'departments', 'consumables', 'licenses', 'depreciation']),
            new Middleware('permission:reports.export', only: ['export']),
        ];
    }

    public function index()
    {
        return view('reports.index');
    }

    public function assets(Request $request)
    {
        $query = Asset::with(['category', 'brand', 'department', 'location']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        $assets = $query->orderBy('asset_code')->get();

        return view('reports.assets', compact('assets'));
    }

    public function assignments(Request $request)
    {
        $query = Assignment::with(['asset', 'employee', 'assignedByUser']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $assignments = $query->latest()->get();

        return view('reports.assignments', compact('assignments'));
    }

    public function maintenance(Request $request)
    {
        $query = MaintenanceRecord::with(['asset', 'createdByUser']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $records = $query->latest()->get();

        return view('reports.maintenance', compact('records'));
    }

    public function warranty()
    {
        $assets = Asset::whereNotNull('warranty_end')
            ->orderBy('warranty_end')
            ->get();

        return view('reports.warranty', compact('assets'));
    }

    public function departments()
    {
        $departments = Department::withCount('assets')
            ->with([
                'assets' => function ($q) {
                    $q->selectRaw('department_id, status, count(*) as count')
                        ->groupBy('department_id', 'status');
                },
            ])
            ->get();

        return view('reports.departments', compact('departments'));
    }

    public function consumables(Request $request)
    {
        $query = Consumable::with(['category', 'location']);
        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'low') {
                $query->whereColumn('available_quantity', '<=', 'min_stock_level')
                    ->where('available_quantity', '>', 0);
            } elseif ($request->stock_status === 'out') {
                $query->where('available_quantity', 0);
            }
        }
        $consumables = $query->orderBy('name')->get();

        return view('reports.consumables', compact('consumables'));
    }

    public function licenses(Request $request)
    {
        $query = SoftwareLicense::with(['category', 'supplier']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $licenses = $query->orderBy('name')->get();

        return view('reports.licenses', compact('licenses'));
    }

    public function export($type, Request $request)
    {
        $format = $request->query('format', 'csv');
        $filename = $type.'_report_'.date('Y-m-d');

        $reportData = $this->getReportData($type, $request);
        if (! $reportData) {
            abort(404, 'Unknown report type.');
        }

        $headers = $reportData['headers'];
        $rows = $reportData['rows'];
        $title = $reportData['title'];

        if ($format === 'excel') {
            return $this->downloadExcel($headers, $rows, $filename);
        }

        if ($format === 'pdf') {
            return $this->downloadPdf('reports.pdf-template', [
                'title' => $title,
                'headers' => $headers,
                'rows' => $rows,
                'date' => now()->format('M d, Y H:i'),
            ], $filename);
        }

        return $this->downloadCsv($headers, $rows, $filename);
    }

    private function getReportData(string $type, Request $request): ?array
    {
        return match ($type) {
            'assets' => $this->buildAssetReport($request),
            'assignments' => $this->buildAssignmentReport($request),
            'maintenance' => $this->buildMaintenanceReport($request),
            'warranty' => $this->buildWarrantyReport(),
            'departments' => $this->buildDepartmentReport(),
            'consumables' => $this->buildConsumableReport($request),
            'accessories' => $this->buildAccessoryReport(),
            'components' => $this->buildComponentReport(),
            'licenses' => $this->buildLicenseReport($request),
            'depreciation' => $this->buildDepreciationReport($request),
            default => null,
        };
    }

    /**
     * Render asset depreciation & financial valuation report.
     */
    public function depreciation(Request $request)
    {
        $assets = $this->filteredDepreciationAssets($request);

        $rows = $assets->map(function (Asset $asset): array {
            $purchaseCost = round((float) $asset->purchase_cost, 2);
            $bookValue = round((float) $asset->book_value, 2);
            $accumulated = max(0, round($purchaseCost - $bookValue, 2));
            $pct = $purchaseCost > 0 ? round(($accumulated / $purchaseCost) * 100, 1) : 0.0;

            return [
                'asset' => $asset,
                'purchase_cost' => $purchaseCost,
                'book_value' => $bookValue,
                'accumulated_depreciation' => $accumulated,
                'depreciation_percent' => $pct,
            ];
        });

        $totalPurchaseCost = round((float) $rows->sum('purchase_cost'), 2);
        $totalBookValue = round((float) $rows->sum('book_value'), 2);
        $totalDepreciation = max(0, round($totalPurchaseCost - $totalBookValue, 2));
        $summary = [
            'asset_count' => $rows->count(),
            'total_purchase_cost' => $totalPurchaseCost,
            'total_book_value' => $totalBookValue,
            'total_depreciation' => $totalDepreciation,
            'overall_depreciation_pct' => $totalPurchaseCost > 0 ? round(($totalDepreciation / $totalPurchaseCost) * 100, 1) : 0.0,
        ];

        $byCategory = $rows->groupBy(fn (array $row) => $row['asset']->category?->name ?? 'Uncategorized')
            ->map(function ($group, string $categoryName): array {
                $cost = round((float) $group->sum('purchase_cost'), 2);
                $book = round((float) $group->sum('book_value'), 2);

                return [
                    'category' => $categoryName,
                    'count' => $group->count(),
                    'purchase_cost' => $cost,
                    'book_value' => $book,
                    'depreciation' => max(0, round($cost - $book, 2)),
                ];
            })->sortByDesc('purchase_cost')->values();

        $categories = Category::forType('asset')->orderBy('name')->get(['id', 'name']);
        $departments = Department::orderBy('name')->get(['id', 'name']);

        return view('reports.depreciation', compact('rows', 'summary', 'byCategory', 'categories', 'departments'));
    }

    private function filteredDepreciationAssets(Request $request)
    {
        $query = Asset::with(['category', 'brand', 'department'])
            ->whereNotNull('purchase_cost')
            ->where('purchase_cost', '>', 0);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return $query->orderBy('asset_code')->get();
    }

    private function buildAssetReport(Request $request): array
    {
        $headers = ['Asset Code', 'Name', 'Category', 'Brand', 'Status', 'Condition', 'Purchase Cost', 'Purchase Date', 'Location', 'Department'];
        $query = Asset::with(['category', 'brand', 'location', 'department']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        $assets = $query->orderBy('asset_code')->get();
        $rows = $assets->map(fn ($a) => [
            $a->asset_code,
            $a->name,
            $a->category?->name ?? '',
            $a->brand?->name ?? '',
            ucfirst($a->status),
            ucfirst($a->condition ?? ''),
            number_format($a->purchase_cost ?? 0, 2),
            $a->purchase_date?->format('Y-m-d') ?? '',
            $a->location?->full_location ?? $a->location?->name ?? '',
            $a->department?->name ?? '',
        ])->toArray();

        return ['title' => 'Asset Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildAssignmentReport(Request $request): array
    {
        $headers = ['Asset', 'Asset Code', 'Employee', 'Assigned By', 'Assigned Date', 'Returned Date', 'Status', 'Notes'];
        $query = Assignment::with(['asset', 'employee', 'assignedByUser']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $assignments = $query->latest()->get();
        $rows = $assignments->map(fn ($a) => [
            $a->asset?->name ?? '',
            $a->asset?->asset_code ?? '',
            $a->employee?->name ?? '',
            $a->assignedByUser?->name ?? '',
            $a->assigned_date?->format('Y-m-d') ?? '',
            $a->returned_date?->format('Y-m-d') ?? '',
            ucfirst($a->status),
            $a->notes ?? '',
        ])->toArray();

        return ['title' => 'Assignment Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildMaintenanceReport(Request $request): array
    {
        $headers = ['Asset', 'Type', 'Provider', 'Cost', 'Start Date', 'End Date', 'Status'];
        $query = MaintenanceRecord::with(['asset']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $records = $query->latest()->get();
        $rows = $records->map(fn ($r) => [
            $r->asset?->name ?? '',
            ucfirst($r->type ?? ''),
            $r->service_provider ?? '',
            number_format($r->cost ?? 0, 2),
            $r->start_date?->format('Y-m-d') ?? '',
            ($r->completion_date ?? $r->end_date)?->format('Y-m-d') ?? '',
            ucfirst($r->status),
        ])->toArray();

        return ['title' => 'Maintenance Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildWarrantyReport(): array
    {
        $headers = ['Asset Code', 'Asset Name', 'Warranty Start', 'Warranty End', 'Status', 'Days Left'];
        $assets = Asset::whereNotNull('warranty_end')->orderBy('warranty_end')->get();
        $rows = $assets->map(function ($a) {
            $daysLeft = (int) now()->startOfDay()->diffInDays($a->warranty_end->startOfDay(), false);

            return [
                $a->asset_code,
                $a->name,
                $a->warranty_start?->format('Y-m-d') ?? '',
                $a->warranty_end->format('Y-m-d'),
                $daysLeft <= 0 ? 'Expired' : ($daysLeft <= 90 ? 'Expiring Soon' : 'Active'),
                $daysLeft > 0 ? $daysLeft.' days' : 'Expired',
            ];
        })->toArray();

        return ['title' => 'Warranty Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildDepartmentReport(): array
    {
        $headers = ['Department', 'Total Assets'];
        $departments = Department::withCount('assets')->get();
        $rows = $departments->map(fn ($d) => [
            $d->name,
            $d->assets_count,
        ])->toArray();

        return ['title' => 'Department Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildConsumableReport(Request $request): array
    {
        $headers = ['Name', 'Category', 'Location', 'Available Qty', 'Total Qty', 'Min Stock', 'Unit Price', 'Stock Status'];
        $query = Consumable::with(['category', 'location']);
        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'low') {
                $query->whereColumn('available_quantity', '<=', 'min_stock_level')
                    ->where('available_quantity', '>', 0);
            } elseif ($request->stock_status === 'out') {
                $query->where('available_quantity', 0);
            }
        }
        $consumables = $query->orderBy('name')->get();
        $rows = $consumables->map(fn ($c) => [
            $c->name,
            $c->category?->name ?? '',
            $c->location?->full_location ?? $c->location?->name ?? '',
            $c->available_quantity,
            $c->total_quantity,
            $c->min_stock_level,
            number_format($c->unit_price ?? 0, 2),
            $c->stock_status_label,
        ])->toArray();

        return ['title' => 'Consumables Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildAccessoryReport(): array
    {
        $headers = ['Name', 'SKU', 'Category', 'Brand', 'Location', 'Available Qty', 'Total Qty', 'Unit Price', 'Stock Status'];
        $accessories = Accessory::with(['category', 'brand', 'location'])->orderBy('name')->get();
        $rows = $accessories->map(fn ($a) => [
            $a->name,
            $a->sku ?? '',
            $a->category?->name ?? '',
            $a->brand?->name ?? '',
            $a->location?->name ?? '',
            $a->available_quantity,
            $a->total_quantity,
            number_format($a->unit_price ?? 0, 2),
            $a->stock_status_label,
        ])->toArray();

        return ['title' => 'Accessories Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildComponentReport(): array
    {
        $headers = ['Name', 'SKU', 'Category', 'Brand', 'Location', 'Available Qty', 'Total Qty', 'Installed Qty', 'Unit Price', 'Stock Status'];
        $components = Component::with(['category', 'brand', 'location'])->orderBy('name')->get();
        $rows = $components->map(fn ($c) => [
            $c->name,
            $c->sku ?? '',
            $c->category?->name ?? '',
            $c->brand?->name ?? '',
            $c->location?->name ?? '',
            $c->available_quantity,
            $c->total_quantity,
            $c->installed_quantity ?? 0,
            number_format($c->unit_price ?? 0, 2),
            $c->stock_status_label,
        ])->toArray();

        return ['title' => 'Components Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildLicenseReport(Request $request): array
    {
        $headers = ['Name', 'Publisher', 'Category', 'Type', 'Total Seats', 'Used Seats', 'Available Seats', 'Status', 'Expiry Date', 'Cost'];
        $query = SoftwareLicense::with(['category']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $licenses = $query->orderBy('name')->get();
        $rows = $licenses->map(fn ($l) => [
            $l->name,
            $l->publisher ?? '',
            $l->category?->name ?? '',
            ucfirst(str_replace('_', ' ', (string) ($l->license_type ?? ''))),
            $l->total_seats,
            $l->used_seats,
            $l->available_seats,
            ucwords(str_replace('_', ' ', (string) $l->status)),
            $l->expiry_date?->format('Y-m-d') ?? 'Perpetual',
            number_format($l->cost ?? 0, 2),
        ])->toArray();

        return ['title' => 'Software Licenses Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildDepreciationReport(Request $request): array
    {
        $headers = [
            'Asset Code',
            'Name',
            'Category',
            'Department',
            'Purchase Date',
            'Method',
            'Purchase Cost',
            'Salvage Value',
            'Book Value',
            'Accumulated Depreciation',
            'Depreciation %',
        ];

        $rows = $this->filteredDepreciationAssets($request)->map(function (Asset $asset): array {
            $cost = round((float) $asset->purchase_cost, 2);
            $book = round((float) $asset->book_value, 2);
            $depreciation = max(0, round($cost - $book, 2));
            $pct = $cost > 0 ? round(($depreciation / $cost) * 100, 1) : 0.0;

            return [
                $asset->asset_code,
                $asset->name,
                $asset->category?->name ?? '',
                $asset->department?->name ?? '',
                $asset->purchase_date?->format('Y-m-d') ?? '',
                ucwords(str_replace('_', ' ', (string) ($asset->depreciation_method ?? 'declining_balance'))),
                number_format($cost, 2),
                number_format((float) ($asset->salvage_value ?? 0), 2),
                number_format($book, 2),
                number_format($depreciation, 2),
                $pct.'%',
            ];
        })->toArray();

        return ['title' => 'Asset Depreciation & Valuation Report', 'headers' => $headers, 'rows' => $rows];
    }
}
