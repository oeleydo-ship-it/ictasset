<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceRecord;
use App\Models\Asset;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Traits\ExportHelper;

class MaintenanceController extends Controller implements HasMiddleware
{
    use ExportHelper;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:maintenance.view', only: ['index', 'show']),
            new Middleware('permission:maintenance.create', only: ['create', 'store']),
            new Middleware('permission:maintenance.edit', only: ['edit', 'update', 'destroy']),
            new Middleware('permission:maintenance.complete', only: ['complete']),
        ];
    }

    // ─── Index ─────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = MaintenanceRecord::with(['asset', 'createdByUser']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhereHas('asset', fn($aq) => $aq->where('name', 'like', "%{$s}%")->orWhere('asset_code', 'like', "%{$s}%"));
            });
        }
        if ($request->filled('status'))   $query->where('status', $request->status);
        if ($request->filled('type'))     $query->where('type', $request->type);
        if ($request->filled('priority')) $query->where('priority', $request->priority);
        if ($request->filled('overdue') && $request->overdue === '1') {
            $query->overdue();
        }

        $records = $query->latest('start_date')->paginate(20)->withQueryString();

        $summary = [
            'total'      => MaintenanceRecord::count(),
            'active'     => MaintenanceRecord::active()->count(),
            'completed'  => MaintenanceRecord::where('status', 'completed')->count(),
            'overdue'    => MaintenanceRecord::overdue()->count(),
            'total_cost' => MaintenanceRecord::sum('cost'),
        ];

        return view('maintenance.index', compact('records', 'summary'));
    }

    // ─── Create / Store ────────────────────────────────────────────

    public function create(Request $request)
    {
        $assets = Asset::orderBy('name')->get();
        $selectedAsset = $request->get('asset_id');
        return view('maintenance.create', compact('assets', 'selectedAsset'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateRecord($request);
        $validated['created_by'] = auth()->id();

        // Handle attachment
        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('maintenance/attachments', 'public');
        }

        DB::transaction(function () use ($validated) {
            $asset = Asset::find($validated['asset_id']);

            // Save previous status if starting active maintenance
            if (in_array($validated['status'], ['ongoing', 'pending', 'scheduled'])) {
                $validated['previous_asset_status'] = $asset->status;
            }

            $record = MaintenanceRecord::create($validated);

            // Set asset to maintenance if active
            if (in_array($validated['status'], ['ongoing', 'pending'])) {
                $asset->update([
                    'status'                => 'maintenance',
                    'last_maintenance_date' => $validated['start_date'],
                ]);
            }

            AuditLog::log('created', $record, "Maintenance record created: {$validated['type']}");
        });

        return redirect()->route('maintenance.index')->with('success', 'Maintenance record created successfully.');
    }

    // ─── Show ──────────────────────────────────────────────────────

    public function show(MaintenanceRecord $maintenance)
    {
        $maintenance->load(['asset.category', 'asset.brand', 'asset.location', 'createdByUser']);

        // Get related maintenance history for the same asset
        $assetHistory = MaintenanceRecord::where('asset_id', $maintenance->asset_id)
            ->where('id', '!=', $maintenance->id)
            ->latest('start_date')
            ->take(10)
            ->get();

        // Cost summary for the asset
        $costSummary = [
            'total'   => MaintenanceRecord::where('asset_id', $maintenance->asset_id)->sum('cost'),
            'count'   => MaintenanceRecord::where('asset_id', $maintenance->asset_id)->count(),
            'average' => MaintenanceRecord::where('asset_id', $maintenance->asset_id)->avg('cost'),
        ];

        return view('maintenance.show', compact('maintenance', 'assetHistory', 'costSummary'));
    }

    // ─── Edit / Update ─────────────────────────────────────────────

    public function edit(MaintenanceRecord $maintenance)
    {
        $assets = Asset::orderBy('name')->get();
        return view('maintenance.create', compact('maintenance', 'assets'));
    }

    public function update(Request $request, MaintenanceRecord $maintenance)
    {
        $validated = $this->validateRecord($request, $maintenance);
        $oldStatus = $maintenance->status;

        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('maintenance/attachments', 'public');
        }

        DB::transaction(function () use ($validated, $maintenance, $oldStatus) {
            $maintenance->update($validated);
            $asset = Asset::find($validated['asset_id']);

            // If completing, restore previous asset status
            if ($validated['status'] === 'completed' && $oldStatus !== 'completed') {
                $maintenance->update(['completion_date' => $maintenance->completion_date ?? now()]);

                $activeCount = MaintenanceRecord::where('asset_id', $validated['asset_id'])
                    ->where('id', '!=', $maintenance->id)
                    ->active()
                    ->count();

                if ($activeCount === 0 && $asset->status === 'maintenance') {
                    $restoreStatus = $maintenance->previous_asset_status;
                    if (!$restoreStatus || $restoreStatus === 'maintenance') {
                        $restoreStatus = 'available';
                    }
                    $asset->update(['status' => $restoreStatus]);
                }
            }

            // If moving to active from non-active
            if (in_array($validated['status'], ['ongoing', 'pending']) && !in_array($oldStatus, ['ongoing', 'pending'])) {
                if (!$maintenance->previous_asset_status) {
                    $maintenance->update(['previous_asset_status' => $asset->status]);
                }
                $asset->update(['status' => 'maintenance']);
            }

            // If cancelled, also restore
            if ($validated['status'] === 'cancelled' && $oldStatus !== 'cancelled') {
                $activeCount = MaintenanceRecord::where('asset_id', $validated['asset_id'])
                    ->where('id', '!=', $maintenance->id)
                    ->active()
                    ->count();

                if ($activeCount === 0 && $asset->status === 'maintenance') {
                    $restoreStatus = $maintenance->previous_asset_status ?: 'available';
                    $asset->update(['status' => $restoreStatus]);
                }
            }

            AuditLog::log('updated', $maintenance, "Maintenance record updated");
        });

        return redirect()->route('maintenance.show', $maintenance)->with('success', 'Maintenance record updated successfully.');
    }

    // ─── Complete ──────────────────────────────────────────────────

    public function complete(Request $request, MaintenanceRecord $maintenance)
    {
        $request->validate([
            'completion_date' => 'nullable|date',
            'result'          => 'nullable|string|max:2000',
            'parts_replaced'  => 'nullable|string|max:2000',
            'cost'            => 'nullable|numeric|min:0',
            'downtime_hours'  => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $maintenance) {
            $maintenance->update([
                'status'          => 'completed',
                'completion_date' => $request->completion_date ?? now(),
                'result'          => $request->result,
                'parts_replaced'  => $request->parts_replaced,
                'cost'            => $request->cost ?? $maintenance->cost,
                'downtime_hours'  => $request->downtime_hours,
            ]);

            // Restore previous asset status
            $asset = $maintenance->asset;
            $activeCount = MaintenanceRecord::where('asset_id', $asset->id)
                ->where('id', '!=', $maintenance->id)
                ->active()
                ->count();

            if ($activeCount === 0 && $asset->status === 'maintenance') {
                $restoreStatus = $maintenance->previous_asset_status;
                if (!$restoreStatus || $restoreStatus === 'maintenance') {
                    $restoreStatus = 'available';
                }
                $asset->update(['status' => $restoreStatus]);
            }
        });

        AuditLog::log('completed', $maintenance, "Maintenance completed");
        return redirect()->route('maintenance.show', $maintenance)->with('success', 'Maintenance completed.');
    }

    // ─── Destroy ───────────────────────────────────────────────────

    public function destroy(MaintenanceRecord $maintenance)
    {
        AuditLog::log('deleted', $maintenance, "Maintenance record deleted");
        $maintenance->delete();
        return redirect()->route('maintenance.index')->with('success', 'Maintenance record deleted successfully.');
    }

    // ─── Validation ────────────────────────────────────────────────

    private function validateRecord(Request $request, ?MaintenanceRecord $record = null): array
    {
        return $request->validate([
            'asset_id'         => 'required|exists:assets,id',
            'title'            => 'nullable|string|max:255',
            'type'             => 'required|in:' . implode(',', MaintenanceRecord::TYPES),
            'description'      => 'required|string',
            'issue_reported'   => 'nullable|string',
            'priority'         => 'required|in:' . implode(',', MaintenanceRecord::PRIORITIES),
            'service_provider' => 'nullable|string|max:255',
            'technician'       => 'nullable|string|max:255',
            'cost'             => 'nullable|numeric|min:0',
            'warranty_claim'   => 'nullable|boolean',
            'claim_number'     => 'nullable|string|max:100',
            'start_date'       => 'required|date',
            'due_date'         => 'nullable|date|after_or_equal:start_date',
            'end_date'         => 'nullable|date|after_or_equal:start_date',
            'completion_date'  => 'nullable|date|after_or_equal:start_date',
            'downtime_hours'   => 'nullable|numeric|min:0',
            'status'           => 'required|in:' . implode(',', MaintenanceRecord::STATUSES),
            'result'           => 'nullable|string',
            'parts_replaced'   => 'nullable|string',
            'notes'            => 'nullable|string',
            'attachment'       => 'nullable|file|max:10240',
        ]);
    }

    public function export(Request $request, string $format)
    {
        $query = MaintenanceRecord::with(['asset', 'createdByUser']);
        if ($request->filled('search'))  $query->where(function ($q) use ($request) { $q->where('title', 'like', '%'.$request->search.'%')->orWhereHas('asset', fn($a) => $a->where('name', 'like', '%'.$request->search.'%')); });
        if ($request->filled('status'))  $query->where('status', $request->status);
        if ($request->filled('type'))    $query->where('maintenance_type', $request->type);

        $items   = $query->orderBy('start_date', 'desc')->get();
        $headers = ['Asset', 'Asset Code', 'Title', 'Type', 'Priority', 'Status', 'Start Date', 'Due Date', 'End Date', 'Cost', 'Technician', 'Provider'];
        $rows    = $items->map(fn($m) => [
            $m->asset?->name, $m->asset?->asset_code, $m->title,
            ucfirst(str_replace('_', ' ', $m->maintenance_type ?? '')),
            ucfirst($m->priority), ucfirst($m->status),
            $m->start_date?->format('Y-m-d'), $m->due_date?->format('Y-m-d'), $m->end_date?->format('Y-m-d'),
            $m->cost, $m->technician, $m->service_provider,
        ]);
        return match ($format) {
            'csv'   => $this->downloadCsv($headers, $rows, 'maintenance_export_'.now()->format('Ymd')),
            'excel' => $this->downloadExcel($headers, $rows, 'maintenance_export_'.now()->format('Ymd')),
            'pdf'   => $this->downloadPdf('exports.maintenance_pdf', ['items' => $items, 'generatedAt' => now()], 'maintenance_export_'.now()->format('Ymd')),
            default => abort(404),
        };
    }
}
