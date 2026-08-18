<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\Assignment;
use App\Models\MaintenanceRecord;
use App\Models\SoftwareLicense;
use App\Models\Accessory;
use App\Models\Consumable;
use App\Models\AuditLog;
use App\Models\ItemRequest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // If employee, redirect to my-assets
        if ($user->isEmployee()) {
            return redirect()->route('my-assets');
        }

        $stats = [
            'total_assets' => Asset::count(),
            'assigned_assets' => Asset::where('status', 'assigned')->count(),
            'available_assets' => Asset::where('status', 'available')->count(),
            'maintenance_assets' => Asset::where('status', 'maintenance')->count(),
            'disposed_assets' => Asset::where('status', 'disposed')->count(),
            'total_employees' => Employee::where('status', 'active')->count(),
        ];

        // Low stock accessories
        $lowStockItems = Accessory::query()
            ->whereColumn('available_quantity', '<=', 'min_stock_level')
            ->get();

        // Low stock consumables
        $lowStockConsumables = Consumable::with('category')
            ->whereColumn('available_quantity', '<=', 'min_stock_level')
            ->get();

        // Recent activity
        $recentActivity = AuditLog::with('user')->latest()->take(10)->get();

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

        // Assets by status for chart
        $assetsByStatus = Asset::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        // Assets by category for chart
        $assetsByCategory = Asset::join('categories', 'assets.category_id', '=', 'categories.id')
            ->selectRaw('categories.name, count(*) as count')
            ->groupBy('categories.name')
            ->pluck('count', 'name');

        // Request stats
        $requestStats = [
            'pending'   => ItemRequest::pending()->count(),
            'approved'  => ItemRequest::whereIn('status', ['approved', 'partially_approved'])->count(),
            'fulfilled' => ItemRequest::where('status', 'fulfilled')->whereMonth('fulfilled_at', now()->month)->count(),
            'urgent'    => ItemRequest::where('priority', 'urgent')->open()->count(),
        ];

        return view('dashboard', compact(
            'stats',
            'lowStockItems',
            'lowStockConsumables',
            'recentActivity',
            'warrantyExpiring',
            'licenseExpiring',
            'assetsByStatus',
            'assetsByCategory',
            'requestStats'
        ));
    }
}
