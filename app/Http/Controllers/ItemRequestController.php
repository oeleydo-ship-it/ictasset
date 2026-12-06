<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\ItemRequest;
use App\Models\Location;
use App\Models\RequestItem;
use App\Services\NotificationService;
use App\Services\RequestService;
use App\Support\WorkspaceRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemRequestController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:requests.view_own', only: ['myRequests']),
            new Middleware('permission:requests.create', only: ['create', 'store']),
            new Middleware('permission:requests.create,requests.edit_own,requests.fulfill,requests.view_all', only: ['getOptionsByType', 'getItemsByType']),
            new Middleware('permission:requests.view_all', only: ['index']),
            new Middleware('permission:requests.view_all,requests.approve', only: ['pending']),
            new Middleware('permission:requests.view_all,requests.fulfill', only: ['approvedList', 'fulfillmentQueue']),
            new Middleware('permission:requests.approve', only: ['approve', 'reject']),
            new Middleware('permission:requests.fulfill', only: ['fulfill']),
        ];
    }

    // ─── All Requests (Admin/Staff) ───────────────────────────────

    public function index(Request $request)
    {
        $query = ItemRequest::with(['requester', 'department', 'location', 'items']);

        $this->applyFilters($query, $request);

        $requests = $query->latest()->paginate(20)->withQueryString();

        $summary = $this->getSummary();
        $filters = $this->getFilterData();

        return view('requests.index', compact('requests', 'summary', 'filters'));
    }

    // ─── My Requests (Employee/Any User) ──────────────────────────

    public function myRequests(Request $request)
    {
        $query = ItemRequest::with(['department', 'location', 'items'])
            ->forUser(auth()->id());

        $this->applyFilters($query, $request);

        $requests = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'total' => ItemRequest::forUser(auth()->id())->count(),
            'open' => ItemRequest::forUser(auth()->id())->open()->count(),
            'approved' => ItemRequest::forUser(auth()->id())->whereIn('status', ['approved', 'partially_approved'])->count(),
            'fulfilled' => ItemRequest::forUser(auth()->id())->where('status', 'fulfilled')->count(),
        ];
        $filters = $this->getFilterData();

        return view('requests.my-requests', compact('requests', 'summary', 'filters'));
    }

    // ─── Pending Requests ─────────────────────────────────────────

    public function pending(Request $request)
    {
        $query = ItemRequest::with(['requester', 'department', 'location', 'items'])
            ->pending();

        $this->applyFilters($query, $request);

        $requests = $query->latest()->paginate(20)->withQueryString();
        $summary = $this->getSummary();
        $filters = $this->getFilterData();

        return view('requests.pending', compact('requests', 'summary', 'filters'));
    }

    // ─── Approved Requests ────────────────────────────────────────

    public function approvedList(Request $request)
    {
        $query = ItemRequest::with(['requester', 'department', 'location', 'items'])
            ->approved();

        $this->applyFilters($query, $request);

        $requests = $query->latest()->paginate(20)->withQueryString();
        $summary = $this->getSummary();
        $filters = $this->getFilterData();

        return view('requests.approved', compact('requests', 'summary', 'filters'));
    }

    // ─── Fulfillment Queue ────────────────────────────────────────

    public function fulfillmentQueue(Request $request)
    {
        $query = ItemRequest::with(['requester', 'department', 'location', 'items'])
            ->whereIn('status', ['approved', 'partially_approved', 'partially_fulfilled']);

        $this->applyFilters($query, $request);

        $requests = $query->latest()->paginate(20)->withQueryString();
        $summary = $this->getSummary();
        $filters = $this->getFilterData();

        return view('requests.fulfillment', compact('requests', 'summary', 'filters'));
    }

    // ─── Show ─────────────────────────────────────────────────────

    public function show(ItemRequest $itemRequest)
    {
        $user = auth()->user();

        // Employees can only see their own requests
        if (! $user->hasAnyPermission(['requests.view_all', 'requests.approve', 'requests.fulfill'])) {
            if ($itemRequest->requested_by !== $user->id) {
                abort(403);
            }
        }

        $isStaff = $user->hasAnyPermission(['requests.approve', 'requests.fulfill', 'requests.view_all']);
        $itemRequest->load([
            'requester', 'department', 'location', 'reviewer', 'approver',
            'rejector', 'fulfiller', 'items.category', 'items.brand', 'items.model',
            'comments' => fn ($query) => $query->when(! $isStaff, fn ($query) => $query->where('is_internal', false))->with('user'),
        ]);

        // For fulfillment, load available inventory filtered by the request item's category/brand/model
        $inventory = [];
        if ($itemRequest->canBeFulfilled() && $user->hasPermission('requests.fulfill')) {
            foreach ($itemRequest->items as $item) {
                if (! in_array($item->status, ['approved', 'partially_fulfilled'])) {
                    continue;
                }

                $inventory[$item->id] = match ($item->item_type) {
                    'asset' => Asset::with(['category', 'location'])->whereIn('status', ['available', 'in_stock'])
                        ->whereDoesntHave('assignments', fn ($query) => $query->whereIn('status', ['assigned', 'deployed']))
                        ->when($item->item_id, fn ($query) => $query->whereKey($item->item_id))
                        ->when($item->category_id, fn ($query) => $query->where('category_id', $item->category_id))
                        ->when($item->brand_id, fn ($query) => $query->where('brand_id', $item->brand_id))
                        ->when($item->model_id, fn ($query) => $query->where('asset_model_id', $item->model_id))
                        ->orderBy('name')->get(),
                    'accessory' => Accessory::with(['category', 'location', 'availableUnits'])->where('status', 'active')->where('available_quantity', '>', 0)
                        ->when($item->item_id, fn ($query) => $query->whereKey($item->item_id))
                        ->when($item->category_id, fn ($query) => $query->where('category_id', $item->category_id))
                        ->when($item->brand_id, fn ($query) => $query->where('brand_id', $item->brand_id))
                        ->when($item->model_id, fn ($query) => $query->where('model_id', $item->model_id))
                        ->orderBy('name')->get(),
                    'consumable' => Consumable::with(['category', 'location'])->where('status', 'active')->where('available_quantity', '>', 0)
                        ->when($item->item_id, fn ($query) => $query->whereKey($item->item_id))
                        ->when($item->category_id, fn ($query) => $query->where('category_id', $item->category_id))
                        ->when($item->brand_id, fn ($query) => $query->where('brand_id', $item->brand_id))
                        ->orderBy('name')->get(),
                    'component' => Component::with(['category', 'location', 'availableUnits'])->where('status', 'active')->where('available_quantity', '>', 0)
                        ->when($item->item_id, fn ($query) => $query->whereKey($item->item_id))
                        ->when($item->category_id, fn ($query) => $query->where('category_id', $item->category_id))
                        ->when($item->brand_id, fn ($query) => $query->where('brand_id', $item->brand_id))
                        ->when($item->model_id, fn ($query) => $query->where('model_id', $item->model_id))
                        ->orderBy('name')->get(),
                    default => collect(),
                };
            }
        }

        $installationAssets = $itemRequest->canBeFulfilled() && $user->hasPermission('requests.fulfill')
            ? Asset::whereIn('status', ['assigned', 'deployed', 'available', 'in_stock'])->orderBy('name')->get()
            : collect();
        $timeline = $this->buildTimeline($itemRequest);

        return view('requests.show', compact('itemRequest', 'isStaff', 'inventory', 'timeline', 'installationAssets'));
    }

    // ─── Create ───────────────────────────────────────────────────

    public function create()
    {
        $categories = Category::where('status', 'active')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $models = AssetModel::orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return view('requests.create', compact('categories', 'brands', 'models', 'departments', 'locations'));
    }

    // ─── Store ────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $validated = $request->validate([
            'request_type' => 'required|in:asset,accessory,consumable,component',
            'priority' => 'required|in:low,medium,high,urgent',
            'department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'needed_by_date' => 'nullable|date|after_or_equal:today',
            'purpose' => 'nullable|string|max:1000',
            'justification' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,csv,png,jpg,jpeg,webp,txt,zip|max:5120',
            'status' => 'nullable|in:draft,submitted',

            'items' => 'required|array|min:1',
            'items.*.item_type' => 'required|in:asset,accessory,consumable,component',
            'items.*.item_id' => Rule::forEach(function (mixed $value, string $attribute) use ($request): array {
                return ['nullable', 'integer', WorkspaceRules::exists(match ($request->input(str_replace('.item_id', '.item_type', $attribute))) {
                    'accessory' => Accessory::class,
                    'consumable' => Consumable::class,
                    'component' => Component::class,
                    default => Asset::class,
                })];
            }),
            'items.*.category_id' => ['nullable', WorkspaceRules::exists(Category::class)],
            'items.*.brand_id' => ['nullable', WorkspaceRules::exists(Brand::class)],
            'items.*.model_id' => ['nullable', WorkspaceRules::exists(AssetModel::class)],
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.specification_notes' => 'nullable|string|max:1000',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('request-attachments', 'public');
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                $itemRequest = DB::transaction(function () use ($validated, $attachmentPath): ItemRequest {
                    $status = $validated['status'] ?? 'submitted';

                    $itemRequest = ItemRequest::create([
                        'request_number' => ItemRequest::generateRequestNumber(),
                        'requested_by' => auth()->id(),
                        'request_type' => $validated['request_type'],
                        'department_id' => $validated['department_id'] ?? null,
                        'location_id' => $validated['location_id'] ?? null,
                        'priority' => $validated['priority'],
                        'status' => $status,
                        'purpose' => $validated['purpose'] ?? null,
                        'justification' => $validated['justification'] ?? null,
                        'needed_by_date' => $validated['needed_by_date'] ?? null,
                        'notes' => $validated['notes'] ?? null,
                        'attachment' => $attachmentPath,
                    ]);

                    foreach ($validated['items'] as $itemData) {
                        $itemRequest->items()->create([
                            'item_type' => $itemData['item_type'],
                            'item_id' => $itemData['item_id'] ?? null,
                            'category_id' => $itemData['category_id'] ?? null,
                            'brand_id' => $itemData['brand_id'] ?? null,
                            'model_id' => $itemData['model_id'] ?? null,
                            'quantity' => $itemData['quantity'],
                            'specification_notes' => $itemData['specification_notes'] ?? null,
                        ]);
                    }

                    AuditLog::log('created', $itemRequest, "Request {$itemRequest->request_number} created");

                    if ($status === 'submitted') {
                        NotificationService::notifyStaff(
                            'request',
                            "New Request: {$itemRequest->request_number}",
                            auth()->user()->name." submitted a new {$itemRequest->request_type} request.",
                            ['url' => route('item-requests.show', $itemRequest)]
                        );
                    }

                    return $itemRequest;
                });
                break;
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 4 || ! str_contains($exception->getMessage(), 'request_number')) {
                    throw $exception;
                }
            }
        }

        $redirectRoute = auth()->user()->hasPermission('requests.view_all')
            ? 'item-requests.show'
            : 'item-requests.my-requests';

        if ($redirectRoute === 'item-requests.my-requests') {
            return redirect()->route($redirectRoute)->with('success', 'Request created successfully.');
        }

        return redirect()->route('item-requests.show', $itemRequest)->with('success', 'Request created successfully.');
    }

    // ─── Edit ─────────────────────────────────────────────────────

    public function edit(ItemRequest $itemRequest)
    {
        if (! $itemRequest->canBeEdited()) {
            return back()->with('error', 'This request can no longer be edited.');
        }

        if ($itemRequest->requested_by !== auth()->id() && ! auth()->user()->hasPermission('requests.view_all')) {
            abort(403);
        }

        $itemRequest->load('items');
        $categories = Category::where('status', 'active')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $models = AssetModel::orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return view('requests.edit', compact('itemRequest', 'categories', 'brands', 'models', 'departments', 'locations'));
    }

    // ─── Update ───────────────────────────────────────────────────

    public function update(Request $request, ItemRequest $itemRequest)
    {
        if (! $itemRequest->canBeEdited()) {
            return back()->with('error', 'This request can no longer be edited.');
        }

        if ($itemRequest->requested_by !== auth()->id() && ! auth()->user()->hasPermission('requests.view_all')) {
            abort(403);
        }

        $existingNeededBy = $itemRequest->needed_by_date?->format('Y-m-d');
        $neededByRules = ['nullable', 'date'];
        if ($request->filled('needed_by_date') && $request->input('needed_by_date') !== $existingNeededBy) {
            $neededByRules[] = 'after_or_equal:today';
        }

        $validated = $request->validate([
            'request_type' => 'required|in:asset,accessory,consumable,component',
            'priority' => 'required|in:low,medium,high,urgent',
            'department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'needed_by_date' => $neededByRules,
            'purpose' => 'nullable|string|max:1000',
            'justification' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,csv,png,jpg,jpeg,webp,txt,zip|max:5120',
            'status' => 'nullable|in:draft,submitted',

            'items' => 'required|array|min:1',
            'items.*.id' => ['nullable', 'integer', 'distinct', Rule::exists(RequestItem::class, 'id')->where('request_id', $itemRequest->id)],
            'items.*.item_type' => 'required|in:asset,accessory,consumable,component',
            'items.*.item_id' => Rule::forEach(function (mixed $value, string $attribute) use ($request): array {
                return ['nullable', 'integer', WorkspaceRules::exists(match ($request->input(str_replace('.item_id', '.item_type', $attribute))) {
                    'accessory' => Accessory::class,
                    'consumable' => Consumable::class,
                    'component' => Component::class,
                    default => Asset::class,
                })];
            }),
            'items.*.category_id' => ['nullable', WorkspaceRules::exists(Category::class)],
            'items.*.brand_id' => ['nullable', WorkspaceRules::exists(Brand::class)],
            'items.*.model_id' => ['nullable', WorkspaceRules::exists(AssetModel::class)],
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.specification_notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $itemRequest, $validated): void {
            $itemRequest = ItemRequest::query()->lockForUpdate()->findOrFail($itemRequest->id);
            if (! $itemRequest->canBeEdited()) {
                throw ValidationException::withMessages(['request' => 'The request has changed and can no longer be edited.']);
            }
            $itemIds = collect($validated['items'])->pluck('id')->filter()->all();
            if ($itemRequest->items()->whereKey($itemIds)->count() !== count($itemIds)) {
                throw ValidationException::withMessages(['items' => 'Choose line items belonging to this request.']);
            }
            $attachmentPath = $itemRequest->attachment;
            if ($request->hasFile('attachment')) {
                if ($itemRequest->attachment) {
                    Storage::disk('public')->delete($itemRequest->attachment);
                }
                $attachmentPath = $request->file('attachment')->store('request-attachments', 'public');
            }

            $previousStatus = $itemRequest->status;
            $status = $previousStatus === 'submitted'
                ? 'submitted'
                : ($validated['status'] ?? $previousStatus);

            $itemRequest->update([
                'request_type' => $validated['request_type'],
                'priority' => $validated['priority'],
                'department_id' => $validated['department_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'needed_by_date' => $validated['needed_by_date'] ?? null,
                'purpose' => $validated['purpose'] ?? null,
                'justification' => $validated['justification'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'attachment' => $attachmentPath,
                'status' => $status,
            ]);

            // Sync items: delete removed, update existing, add new
            $existingIds = collect($validated['items'])->pluck('id')->filter()->toArray();
            $itemRequest->items()->whereNotIn('id', $existingIds)->delete();

            foreach ($validated['items'] as $itemData) {
                if (! empty($itemData['id'])) {
                    $itemRequest->items()->where('id', $itemData['id'])->update([
                        'item_type' => $itemData['item_type'],
                        'item_id' => $itemData['item_id'] ?? null,
                        'category_id' => $itemData['category_id'] ?? null,
                        'brand_id' => $itemData['brand_id'] ?? null,
                        'model_id' => $itemData['model_id'] ?? null,
                        'quantity' => $itemData['quantity'],
                        'specification_notes' => $itemData['specification_notes'] ?? null,
                    ]);
                } else {
                    $itemRequest->items()->create([
                        'item_type' => $itemData['item_type'],
                        'item_id' => $itemData['item_id'] ?? null,
                        'category_id' => $itemData['category_id'] ?? null,
                        'brand_id' => $itemData['brand_id'] ?? null,
                        'model_id' => $itemData['model_id'] ?? null,
                        'quantity' => $itemData['quantity'],
                        'specification_notes' => $itemData['specification_notes'] ?? null,
                    ]);
                }
            }

            AuditLog::log('updated', $itemRequest, "Request {$itemRequest->request_number} updated");

            if ($status === 'submitted' && $previousStatus === 'draft') {
                NotificationService::notifyStaff(
                    'request',
                    "New Request: {$itemRequest->request_number}",
                    auth()->user()->name." submitted a new {$itemRequest->request_type} request.",
                    ['url' => route('item-requests.show', $itemRequest)]
                );
            }

        });

        return redirect()->route('item-requests.show', $itemRequest)->with('success', 'Request updated successfully.');
    }

    // ─── Cancel ───────────────────────────────────────────────────

    public function cancel(ItemRequest $itemRequest)
    {
        if (! $itemRequest->canBeCancelled()) {
            return back()->with('error', 'This request cannot be cancelled.');
        }

        if ($itemRequest->requested_by !== auth()->id() && ! auth()->user()->hasPermission('requests.view_all')) {
            abort(403);
        }

        DB::transaction(function () use ($itemRequest): void {
            $itemRequest = ItemRequest::query()->lockForUpdate()->findOrFail($itemRequest->id);
            if (! $itemRequest->canBeCancelled()) {
                throw ValidationException::withMessages(['request' => 'The request has changed and can no longer be cancelled.']);
            }
            $itemRequest->update(['status' => 'cancelled']);
            $itemRequest->items()->update(['status' => 'cancelled']);
            AuditLog::log('cancelled', $itemRequest, "Request {$itemRequest->request_number} cancelled");
        });

        return back()->with('success', 'Request cancelled successfully.');
    }

    // ─── Approve ──────────────────────────────────────────────────

    public function approve(Request $request, ItemRequest $itemRequest)
    {
        if (! $itemRequest->canBeApproved()) {
            return back()->with('error', 'This request cannot be approved in its current state.');
        }

        $request->validate([
            'approved_quantities' => 'required|array',
            'approved_quantities.*' => 'required|integer|min:0',
            'approval_notes' => 'nullable|string|max:2000',
        ]);

        RequestService::approve($itemRequest, $request->approved_quantities, $request->approval_notes);

        return back()->with('success', 'Request has been processed.');
    }

    // ─── Reject ───────────────────────────────────────────────────

    public function reject(Request $request, ItemRequest $itemRequest)
    {
        if (! $itemRequest->canBeApproved()) {
            return back()->with('error', 'This request cannot be rejected in its current state.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:2000',
        ]);

        RequestService::reject($itemRequest, $request->rejection_reason);

        return back()->with('success', 'Request has been rejected.');
    }

    // ─── Fulfill ──────────────────────────────────────────────────

    public function fulfill(Request $request, ItemRequest $itemRequest)
    {
        if (! $itemRequest->canBeFulfilled()) {
            return back()->with('error', 'This request cannot be fulfilled in its current state.');
        }

        $validated = $request->validate([
            'fulfill' => 'required|array|min:1',
            'fulfill.*' => 'required|array:quantity,item_id,asset_id,unit_ids,notes',
            'fulfill.*.quantity' => 'required|integer|min:0',
            'fulfill.*.item_id' => 'nullable|integer',
            'fulfill.*.asset_id' => ['nullable', 'integer', WorkspaceRules::exists(Asset::class)],
            'fulfill.*.unit_ids' => 'nullable|array',
            'fulfill.*.unit_ids.*' => 'required|integer',
            'fulfill.*.notes' => 'nullable|string|max:500',
        ]);

        RequestService::fulfill($itemRequest, $validated['fulfill']);

        return back()->with('success', 'Fulfillment processed successfully.');
    }

    // ─── Comment ──────────────────────────────────────────────────

    public function comment(Request $request, ItemRequest $itemRequest)
    {
        abort_unless((int) $itemRequest->requested_by === (int) auth()->id()
            || auth()->user()->hasAnyPermission(['requests.approve', 'requests.fulfill', 'requests.view_all']), 403);

        if ($itemRequest->status === 'cancelled') {
            return back()->with('error', 'Cannot add comments to a cancelled request.');
        }
        $request->validate([
            'comment' => 'required|string|max:2000',
            'is_internal' => 'nullable|boolean',
        ]);

        $isStaff = auth()->user()->hasAnyPermission(['requests.approve', 'requests.fulfill', 'requests.view_all']);
        $isInternal = $isStaff ? $request->boolean('is_internal') : false;

        RequestService::addComment($itemRequest, $request->comment, $isInternal);

        // Notify relevant parties
        if (auth()->id() !== $itemRequest->requested_by && ! $isInternal) {
            NotificationService::notify(
                $itemRequest->requested_by,
                'request',
                "Comment on Request: {$itemRequest->request_number}",
                auth()->user()->name.' added a comment to your request.',
                ['url' => route('item-requests.show', $itemRequest)]
            );
        }

        return back()->with('success', 'Comment added.');
    }

    // ─── API: Get dropdown options (categories, brands, models) by item type ──

    public function getOptionsByType(Request $request)
    {
        $type = $request->get('type');
        if (! $type) {
            return response()->json(['categories' => [], 'brands' => [], 'models' => []]);
        }

        // Categories filtered by type
        $categories = Category::where('status', 'active')
            ->where('type', $type)
            ->orderBy('name')
            ->get(['id', 'name']);

        // Brands: get distinct brands that have items of the selected type
        $brandIds = match ($type) {
            'asset' => Asset::whereNotNull('brand_id')->distinct()->pluck('brand_id'),
            'accessory' => Accessory::whereNotNull('brand_id')->distinct()->pluck('brand_id'),
            'consumable' => Consumable::whereNotNull('brand_id')->distinct()->pluck('brand_id'),
            'component' => Component::whereNotNull('brand_id')->distinct()->pluck('brand_id'),
            default => collect(),
        };
        $brands = Brand::whereIn('id', $brandIds)->orderBy('name')->get(['id', 'name']);

        // Models: only applicable for assets (AssetModel)
        $models = [];
        if ($type === 'asset') {
            $categoryId = $request->get('category_id');
            $brandId = $request->get('brand_id');
            $models = AssetModel::query()
                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        return response()->json([
            'categories' => $categories,
            'brands' => $brands,
            'models' => $models,
        ]);
    }

    // ─── API: Get specific items by type for dynamic form ──────────

    public function getItemsByType(Request $request)
    {
        $type = $request->get('type');
        $categoryId = $request->get('category_id');
        $brandId = $request->get('brand_id');

        $items = match ($type) {
            'asset' => Asset::whereIn('status', ['available', 'in_stock'])
                ->whereDoesntHave('assignments', fn ($q) => $q->whereIn('status', ['assigned', 'deployed']))
                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
                ->orderBy('name')->get(['id', 'name', 'asset_code']),
            'accessory' => Accessory::where('status', 'active')->where('available_quantity', '>', 0)
                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
                ->orderBy('name')->get(['id', 'name', 'available_quantity']),
            'consumable' => Consumable::where('status', 'active')->where('available_quantity', '>', 0)
                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
                ->orderBy('name')->get(['id', 'name', 'available_quantity']),
            'component' => Component::where('status', 'active')->where('available_quantity', '>', 0)
                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
                ->orderBy('name')->get(['id', 'name', 'available_quantity']),
            default => collect(),
        };

        return response()->json($items);
    }

    // ─── Private Helpers ──────────────────────────────────────────

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('request_number', 'like', "%{$s}%")
                    ->orWhere('purpose', 'like', "%{$s}%")
                    ->orWhereHas('requester', fn ($uq) => $uq->where('name', 'like', "%{$s}%"));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('request_type')) {
            $query->where('request_type', $request->request_type);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('requested_by')) {
            $query->where('requested_by', $request->requested_by);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
    }

    private function getSummary(): array
    {
        return [
            'total_open' => ItemRequest::open()->count(),
            'pending_approvals' => ItemRequest::pending()->count(),
            'approved' => ItemRequest::whereIn('status', ['approved', 'partially_approved'])->count(),
            'fulfilled_month' => ItemRequest::where('status', 'fulfilled')->whereMonth('fulfilled_at', now()->month)->whereYear('fulfilled_at', now()->year)->count(),
            'rejected' => ItemRequest::where('status', 'rejected')->count(),
            'urgent' => ItemRequest::where('priority', 'urgent')->open()->count(),
        ];
    }

    private function getFilterData(): array
    {
        return [
            'departments' => Department::where('status', 'active')->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function buildTimeline(ItemRequest $itemRequest): array
    {
        $timeline = [];

        $timeline[] = [
            'icon' => 'bi-plus-circle',
            'color' => 'primary',
            'title' => 'Request Created',
            'user' => $itemRequest->requester?->name ?? 'Unknown',
            'time' => $itemRequest->created_at,
            'note' => "Request {$itemRequest->request_number} created as {$itemRequest->request_type}.",
        ];

        if ($itemRequest->status !== 'draft' && $itemRequest->created_at) {
            $timeline[] = [
                'icon' => 'bi-send',
                'color' => 'info',
                'title' => 'Request Submitted',
                'user' => $itemRequest->requester?->name ?? 'Unknown',
                'time' => $itemRequest->created_at,
                'note' => null,
            ];
        }

        if ($itemRequest->reviewed_at) {
            $timeline[] = [
                'icon' => 'bi-eye',
                'color' => 'info',
                'title' => 'Reviewed',
                'user' => $itemRequest->reviewer?->name ?? 'Unknown',
                'time' => $itemRequest->reviewed_at,
                'note' => null,
            ];
        }

        if ($itemRequest->approved_at) {
            $timeline[] = [
                'icon' => 'bi-check-circle',
                'color' => 'success',
                'title' => in_array($itemRequest->status, ['partially_approved']) ? 'Partially Approved' : 'Approved',
                'user' => $itemRequest->approver?->name ?? 'Unknown',
                'time' => $itemRequest->approved_at,
                'note' => null,
            ];
        }

        if ($itemRequest->rejected_at) {
            $timeline[] = [
                'icon' => 'bi-x-circle',
                'color' => 'danger',
                'title' => 'Rejected',
                'user' => $itemRequest->rejector?->name ?? 'Unknown',
                'time' => $itemRequest->rejected_at,
                'note' => $itemRequest->rejection_reason,
            ];
        }

        if ($itemRequest->fulfilled_at) {
            $timeline[] = [
                'icon' => 'bi-box-seam',
                'color' => 'success',
                'title' => $itemRequest->status === 'partially_fulfilled' ? 'Partially Fulfilled' : 'Fulfilled',
                'user' => $itemRequest->fulfiller?->name ?? 'Unknown',
                'time' => $itemRequest->fulfilled_at,
                'note' => null,
            ];
        }

        if ($itemRequest->status === 'cancelled') {
            $timeline[] = [
                'icon' => 'bi-slash-circle',
                'color' => 'secondary',
                'title' => 'Cancelled',
                'user' => $itemRequest->requester?->name ?? 'Unknown',
                'time' => $itemRequest->updated_at,
                'note' => null,
            ];
        }

        // Add comments to timeline
        foreach ($itemRequest->comments as $comment) {
            $timeline[] = [
                'icon' => $comment->is_internal ? 'bi-lock' : 'bi-chat-dots',
                'color' => $comment->is_internal ? 'secondary' : 'primary',
                'title' => $comment->is_internal ? 'Internal Note' : 'Comment',
                'user' => $comment->user?->name ?? 'Unknown',
                'time' => $comment->created_at,
                'note' => $comment->comment,
            ];
        }

        // Sort by time
        usort($timeline, fn ($a, $b) => $a['time'] <=> $b['time']);

        return $timeline;
    }
}
