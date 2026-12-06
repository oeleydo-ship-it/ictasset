<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Employee;
use App\Models\ItemRequest;
use App\Models\MaintenanceRecord;
use App\Models\SoftwareLicense;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // If employee, redirect to my-assets
        if ($user->isEmployee()) {
            return redirect()->route('my-assets');
        }

        // Assets by status for chart & stats (single grouped query)
        $assetsByStatus = Asset::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $stats = [
            'total_assets' => (int) $assetsByStatus->sum(),
            'assigned_assets' => (int) ($assetsByStatus['assigned'] ?? 0),
            'available_assets' => (int) ($assetsByStatus['available'] ?? 0),
            'maintenance_assets' => (int) (($assetsByStatus['maintenance'] ?? 0) + ($assetsByStatus['in_repair'] ?? 0)),
            'disposed_assets' => (int) ($assetsByStatus['disposed'] ?? 0),
            'total_employees' => Employee::where('status', 'active')->count(),
            'total_asset_value' => (float) Asset::sum('purchase_cost'),
        ];

        // Low stock accessories
        $lowStockItems = Accessory::query()
            ->whereColumn('available_quantity', '<=', 'min_stock_level')
            ->get();

        // Low stock consumables
        $lowStockConsumables = Consumable::with('category')
            ->whereColumn('available_quantity', '<=', 'min_stock_level')
            ->get();

        // Low stock components
        $lowStockComponents = Component::with('category')
            ->whereColumn('available_quantity', '<=', 'min_stock_level')
            ->get();

        // Overdue maintenance
        $overdueMaintenance = MaintenanceRecord::with('asset')
            ->overdue()
            ->orderBy('due_date')
            ->take(5)
            ->get();

        // Recent activity (gated by admin or audit-logs.view permission)
        $recentActivity = ($user->isAdmin() || $user->hasPermission('audit-logs.view'))
            ? AuditLog::with('user')->latest()->take(10)->get()
            : collect();

        // Upcoming warranty expirations (next 60 days)
        $warrantyExpiring = Asset::whereNotNull('warranty_end')
            ->where('warranty_end', '>=', now())
            ->where('warranty_end', '<=', now()->addDays(60))
            ->orderBy('warranty_end')
            ->take(5)
            ->get();

        // License expiring soon
        $licenseExpiring = SoftwareLicense::whereNotNull('expiry_date')
            ->where('expiry_date', '>=', now())
            ->where('expiry_date', '<=', now()->addDays(60))
            ->orderBy('expiry_date')
            ->take(5)
            ->get();

        // Assets by category for chart
        $assetsByCategory = Asset::join('categories', 'assets.category_id', '=', 'categories.id')
            ->selectRaw('categories.name, count(*) as count')
            ->groupBy('categories.name')
            ->pluck('count', 'name');

        // Request stats
        $requestStats = [
            'pending' => ItemRequest::pending()->count(),
            'approved' => ItemRequest::whereIn('status', ['approved', 'partially_approved'])->count(),
            'fulfilled' => ItemRequest::where('status', 'fulfilled')
                ->whereYear('fulfilled_at', now()->year)
                ->whereMonth('fulfilled_at', now()->month)
                ->count(),
            'urgent' => ItemRequest::where('priority', 'urgent')->open()->count(),
        ];

        return view('dashboard', compact(
            'stats',
            'lowStockItems',
            'lowStockConsumables',
            'lowStockComponents',
            'overdueMaintenance',
            'recentActivity',
            'warrantyExpiring',
            'licenseExpiring',
            'assetsByStatus',
            'assetsByCategory',
            'requestStats'
        ));
    }
}
