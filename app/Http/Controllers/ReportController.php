<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Assignment;
use App\Models\MaintenanceRecord;
use App\Models\Department;
use App\Models\Consumable;
use App\Models\Accessory;
use App\Models\Component;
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
            new Middleware('permission:reports.view', only: ['index', 'assets', 'assignments', 'maintenance', 'warranty', 'departments', 'consumables']),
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
        if ($request->filled('status'))
            $query->where('status', $request->status);
        if ($request->filled('category_id'))
            $query->where('category_id', $request->category_id);
        if ($request->filled('department_id'))
            $query->where('department_id', $request->department_id);
        $assets = $query->orderBy('asset_code')->get();
        return view('reports.assets', compact('assets'));
    }

    public function assignments(Request $request)
    {
        $query = Assignment::with(['asset', 'employee', 'assignedByUser']);
        if ($request->filled('status'))
            $query->where('status', $request->status);
        $assignments = $query->latest()->get();
        return view('reports.assignments', compact('assignments'));
    }

    public function maintenance(Request $request)
    {
        $query = MaintenanceRecord::with(['asset', 'createdByUser']);
        if ($request->filled('status'))
            $query->where('status', $request->status);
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
                }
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

    public function export($type, Request $request)
    {
        $format = $request->query('format', 'csv');
        $filename = $type . '_report_' . date('Y-m-d');

        $reportData = $this->getReportData($type);
        if (!$reportData) {
            abort(404, 'Unknown report type.');
        }

        $headers = $reportData['headers'];
        $rows    = $reportData['rows'];
        $title   = $reportData['title'];

        if ($format === 'excel') {
            return $this->downloadExcel($headers, $rows, $filename);
        }

        if ($format === 'pdf') {
            return $this->downloadPdf('reports.pdf-template', [
                'title'   => $title,
                'headers' => $headers,
                'rows'    => $rows,
                'date'    => now()->format('M d, Y H:i'),
            ], $filename);
        }

        return $this->downloadCsv($headers, $rows, $filename);
    }

    private function getReportData(string $type): ?array
    {
        return match ($type) {
            'assets'       => $this->buildAssetReport(),
            'assignments'  => $this->buildAssignmentReport(),
            'maintenance'  => $this->buildMaintenanceReport(),
            'warranty'     => $this->buildWarrantyReport(),
            'departments'  => $this->buildDepartmentReport(),
            'consumables'  => $this->buildConsumableReport(),
            'accessories'  => $this->buildAccessoryReport(),
            'components'   => $this->buildComponentReport(),
            default        => null,
        };
    }

    private function buildAssetReport(): array
    {
        $headers = ['Asset Code', 'Name', 'Category', 'Brand', 'Status', 'Condition', 'Purchase Cost', 'Purchase Date', 'Location', 'Department'];
        $assets = Asset::with(['category', 'brand', 'location', 'department'])->orderBy('asset_code')->get();
        $rows = $assets->map(fn($a) => [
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

    private function buildAssignmentReport(): array
    {
        $headers = ['Asset', 'Asset Code', 'Employee', 'Assigned By', 'Assigned Date', 'Returned Date', 'Status', 'Notes'];
        $assignments = Assignment::with(['asset', 'employee', 'assignedByUser'])->latest()->get();
        $rows = $assignments->map(fn($a) => [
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

    private function buildMaintenanceReport(): array
    {
        $headers = ['Asset', 'Type', 'Provider', 'Cost', 'Start Date', 'End Date', 'Status'];
        $records = MaintenanceRecord::with(['asset'])->latest()->get();
        $rows = $records->map(fn($r) => [
            $r->asset?->name ?? '',
            ucfirst($r->type ?? ''),
            $r->service_provider ?? '',
            number_format($r->cost ?? 0, 2),
            $r->start_date?->format('Y-m-d') ?? '',
            $r->end_date?->format('Y-m-d') ?? '',
            ucfirst($r->status),
        ])->toArray();

        return ['title' => 'Maintenance Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildWarrantyReport(): array
    {
        $headers = ['Asset Code', 'Asset Name', 'Warranty Start', 'Warranty End', 'Status', 'Days Left'];
        $assets = Asset::whereNotNull('warranty_end')->orderBy('warranty_end')->get();
        $rows = $assets->map(function ($a) {
            $daysLeft = now()->diffInDays($a->warranty_end, false);
            return [
                $a->asset_code,
                $a->name,
                $a->warranty_start?->format('Y-m-d') ?? '',
                $a->warranty_end->format('Y-m-d'),
                $daysLeft <= 0 ? 'Expired' : ($daysLeft <= 90 ? 'Expiring Soon' : 'Active'),
                $daysLeft > 0 ? $daysLeft . ' days' : 'Expired',
            ];
        })->toArray();

        return ['title' => 'Warranty Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildDepartmentReport(): array
    {
        $headers = ['Department', 'Total Assets'];
        $departments = Department::withCount('assets')->get();
        $rows = $departments->map(fn($d) => [
            $d->name,
            $d->assets_count,
        ])->toArray();

        return ['title' => 'Department Report', 'headers' => $headers, 'rows' => $rows];
    }

    private function buildConsumableReport(): array
    {
        $headers = ['Name', 'Category', 'Location', 'Available Qty', 'Total Qty', 'Min Stock', 'Unit Price', 'Stock Status'];
        $consumables = Consumable::with(['category', 'location'])->orderBy('name')->get();
        $rows = $consumables->map(fn($c) => [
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
        $rows = $accessories->map(fn($a) => [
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
        $rows = $components->map(fn($c) => [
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
}
