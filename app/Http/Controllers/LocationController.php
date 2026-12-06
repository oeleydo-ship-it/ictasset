<?php

namespace App\Http\Controllers;

use App\Exceptions\QuotaExceededException;
use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Consumable;
use App\Models\Location;
use App\Models\LocationTransfer;
use App\Models\User;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceRules;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LocationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:locations.view', only: ['index', 'show']),
            new Middleware('permission:locations.create', only: ['create', 'store']),
            new Middleware('permission:locations.edit', only: ['edit', 'update', 'transfer', 'archive']),
            new Middleware('permission:locations.delete', only: ['destroy']),
        ];
    }

    private const LOCATION_TYPES = [
        'headquarters', 'branch', 'warehouse', 'office',
        'server_room', 'store', 'remote_site',
    ];

    public function index(Request $request)
    {
        $query = Location::withCount(['assets', 'accessories', 'consumables', 'employees'])
            ->with('parent');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('code', 'like', '%'.$request->search.'%')
                    ->orWhere('city', 'like', '%'.$request->search.'%')
                    ->orWhere('building', 'like', '%'.$request->search.'%');
            });
        }
        if ($request->filled('type')) {
            $query->where('location_type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('building')) {
            $query->where('building', 'like', '%'.$request->building.'%');
        }

        $locations = $query->orderBy('name')->paginate(20)->withQueryString();

        $summary = [
            'total' => Location::count(),
            'active' => Location::where('status', 'active')->count(),
            'empty' => Location::withCount('assets')->having('assets_count', 0)->count(),
            'total_assets' => Asset::whereNotNull('location_id')->count(),
        ];

        $buildings = Location::whereNotNull('building')->distinct()->orderBy('building')->pluck('building');

        return view('locations.index', compact('locations', 'summary', 'buildings'));
    }

    public function create()
    {
        $parents = Location::where('status', 'active')->orderBy('name')->get();
        $types = self::LOCATION_TYPES;

        return view('locations.create', compact('parents', 'types'));
    }

    public function store(Request $request)
    {
        $quota = app(WorkspaceQuotaService::class);
        $workspace = WorkspaceContext::current();
        if ($workspace && ! $quota->canCreate($workspace, 'locations')) {
            return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'locations'));
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:50', WorkspaceRules::unique(Location::class, 'code')],
            'location_type' => 'required|in:'.implode(',', self::LOCATION_TYPES),
            'parent_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'building' => 'nullable|string|max:100',
            'floor' => 'nullable|string|max:50',
            'room' => 'nullable|string|max:50',
            'section' => 'nullable|string|max:50',
            'rack' => 'nullable|string|max:50',
            'shelf' => 'nullable|string|max:50',
            'bin' => 'nullable|string|max:50',
            'contact_person' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'capacity' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive,maintenance',
            'notes' => 'nullable|string',
        ]);

        $validated['is_active'] = $validated['status'] === 'active';

        try {
            $location = $workspace
                ? $quota->withLock($workspace, 'locations', 1, fn () => Location::create($validated))
                : Location::create($validated);
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AuditLog::log('created', $location, "Location '{$location->name}' was created");

        return redirect()->route('locations.show', $location)->with('success', 'Location created successfully.');
    }

    public function show(Location $location)
    {
        $location->load(['parent', 'children']);

        $assets = $location->assets()->with(['category', 'assetModel'])->orderBy('name')->paginate(10, ['*'], 'assets_page');
        $accessories = $location->accessories()->with('category')->orderBy('name')->paginate(10, ['*'], 'acc_page');
        $consumables = $location->consumables()->with('category')->orderBy('name')->paginate(10, ['*'], 'con_page');
        $employees = $location->employees()->with('department')->orderBy('name')->paginate(10, ['*'], 'emp_page');

        $transfers = LocationTransfer::where(function ($q) use ($location) {
            $q->where('from_location_id', $location->id)
                ->orWhere('to_location_id', $location->id);
        })
            ->with(['fromLocation', 'toLocation', 'transferredBy', 'receivedBy'])
            ->latest()
            ->paginate(15, ['*'], 'tr_page');

        $auditLogs = AuditLog::where('model_type', Location::class)
            ->where('model_id', $location->id)
            ->with('user')
            ->latest()
            ->paginate(15, ['*'], 'audit_page');

        $counts = [
            'assets' => $location->assets()->count(),
            'accessories' => $location->accessories()->count(),
            'consumables' => $location->consumables()->count(),
            'employees' => $location->employees()->count(),
            'transfers' => $transfers->total(),
        ];

        return view('locations.show', compact(
            'location', 'assets', 'accessories', 'consumables',
            'employees', 'transfers', 'auditLogs', 'counts'
        ));
    }

    public function edit(Location $location)
    {
        $parents = Location::where('status', 'active')
            ->where('id', '!=', $location->id)
            ->orderBy('name')->get();
        $types = self::LOCATION_TYPES;

        return view('locations.create', compact('location', 'parents', 'types'));
    }

    public function update(Request $request, Location $location)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:50', WorkspaceRules::unique(Location::class, 'code', $location->id)],
            'location_type' => 'required|in:'.implode(',', self::LOCATION_TYPES),
            'parent_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'building' => 'nullable|string|max:100',
            'floor' => 'nullable|string|max:50',
            'room' => 'nullable|string|max:50',
            'section' => 'nullable|string|max:50',
            'rack' => 'nullable|string|max:50',
            'shelf' => 'nullable|string|max:50',
            'bin' => 'nullable|string|max:50',
            'contact_person' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'capacity' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive,maintenance',
            'notes' => 'nullable|string',
        ]);

        $validated['is_active'] = $validated['status'] === 'active';

        if (! empty($validated['parent_id'])) {
            $parentId = (int) $validated['parent_id'];
            if ($parentId === (int) $location->id || $this->isDescendantLocation($location, $parentId)) {
                return back()->withInput()->withErrors([
                    'parent_id' => 'A location cannot have itself or one of its child locations as its parent.',
                ]);
            }
        }

        $location->update($validated);
        AuditLog::log('updated', $location, "Location '{$location->name}' was updated");

        return redirect()->route('locations.show', $location)->with('success', 'Location updated successfully.');
    }

    public function destroy(Location $location)
    {
        $total = $location->assets()->count()
               + $location->accessories()->count()
               + $location->consumables()->count()
               + $location->employees()->count();

        if ($total > 0) {
            return back()->with('error', 'Cannot delete a location that still has assets, accessories, consumables, or employees assigned.');
        }

        AuditLog::log('deleted', $location, "Location '{$location->name}' was deleted");
        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Location deleted.');
    }

    public function transfer(Request $request, Location $location)
    {
        $request->validate([
            'transferable_type' => 'required|in:asset,accessory,consumable',
            'transferable_id' => 'required|integer',
            'to_location_id' => ['required', WorkspaceRules::exists(Location::class), Rule::notIn([$location->id])],
            'quantity' => 'required|integer|min:1',
            'transfer_date' => 'required|date',
            'received_by' => ['nullable', WorkspaceRules::exists(User::class)],
            'remarks' => 'nullable|string|max:1000',
        ]);

        $morphMap = [
            'asset' => Asset::class,
            'accessory' => Accessory::class,
            'consumable' => Consumable::class,
        ];

        DB::transaction(function () use ($request, $location, $morphMap) {
            $modelClass = $morphMap[$request->transferable_type];
            $model = $modelClass::query()->lockForUpdate()->findOrFail($request->transferable_id);
            abort_unless((int) $model->location_id === (int) $location->id, 404);

            LocationTransfer::create([
                'transferable_type' => $modelClass,
                'transferable_id' => $model->id,
                'from_location_id' => $location->id,
                'to_location_id' => $request->to_location_id,
                'quantity' => $request->quantity,
                'transfer_date' => $request->transfer_date,
                'transferred_by' => auth()->id(),
                'received_by' => $request->received_by,
                'remarks' => $request->remarks,
            ]);

            $model->update(['location_id' => $request->to_location_id]);
        });

        return redirect()->route('locations.show', $location)->with('success', 'Transfer recorded successfully.');
    }

    public function archive(Location $location)
    {
        $location->update(['status' => 'inactive', 'is_active' => false]);
        AuditLog::log('archived', $location, "Location '{$location->name}' was archived");

        return back()->with('success', "Location '{$location->name}' archived.");
    }

    private function isDescendantLocation(Location $location, int $candidateParentId): bool
    {
        $visited = [$location->id];
        $cursorId = $candidateParentId;

        while ($cursorId) {
            if (in_array($cursorId, $visited, true)) {
                return true;
            }
            $visited[] = $cursorId;
            $cursorId = Location::query()->whereKey($cursorId)->value('parent_id');
        }

        return false;
    }
}
