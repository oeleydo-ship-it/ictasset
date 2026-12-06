<?php

namespace App\Services;

use App\Models\Accessory;
use App\Models\AccessoryIssue;
use App\Models\AccessoryStockMovement;
use App\Models\Asset;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Component;
use App\Models\ComponentInstallation;
use App\Models\ComponentStockMovement;
use App\Models\Consumable;
use App\Models\ConsumableTransaction;
use App\Models\Employee;
use App\Models\ItemRequest;
use App\Models\RequestComment;
use App\Models\RequestItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestService
{
    /** @param array<int, int> $approvedQuantities */
    public static function approve(ItemRequest $request, array $approvedQuantities, ?string $notes = null): void
    {
        DB::transaction(function () use ($request, $approvedQuantities, $notes): void {
            $request = ItemRequest::query()->lockForUpdate()->findOrFail($request->id);
            self::assertState($request->canBeApproved());
            $items = $request->items()->orderBy('id')->lockForUpdate()->get();
            if (array_diff(array_keys($approvedQuantities), $items->modelKeys())) {
                throw ValidationException::withMessages(['approved_quantities' => 'Choose items from this request.']);
            }
            $allApproved = true;
            $anyApproved = false;
            foreach ($items as $item) {
                $quantity = (int) ($approvedQuantities[$item->id] ?? 0);
                if ($quantity < 0 || $quantity > $item->quantity) {
                    throw ValidationException::withMessages(["approved_quantities.{$item->id}" => 'Approved quantity must be between zero and the requested quantity.']);
                }
                $item->update(['approved_quantity' => $quantity, 'status' => $quantity > 0 ? 'approved' : 'rejected']);
                $anyApproved = $anyApproved || $quantity > 0;
                $allApproved = $allApproved && $quantity === (int) $item->quantity;
            }
            $status = ! $anyApproved ? 'rejected' : ($allApproved ? 'approved' : 'partially_approved');
            $updateData = [
                'status' => $status,
                'reviewed_by' => $request->reviewed_by ?? Auth::id(),
                'reviewed_at' => $request->reviewed_at ?? now(),
            ];
            if ($status === 'rejected') {
                $updateData['rejected_by'] = Auth::id();
                $updateData['rejected_at'] = now();
                $updateData['rejection_reason'] = $notes ?: 'All requested items were rejected (0 approved).';
            } else {
                $updateData['approved_by'] = Auth::id();
                $updateData['approved_at'] = now();
            }
            $request->update($updateData);
            if ($notes) {
                self::addSystemComment($request, "Approval notes: {$notes}");
            }
            self::addSystemComment($request, "Request {$status} by ".Auth::user()->name);
            AuditLog::log($status, $request, "Request {$request->request_number} {$status}");
            NotificationService::notify($request->requested_by, 'request', "Request {$status}: {$request->request_number}",
                "Your request has been {$status}.".($notes ? " Notes: {$notes}" : ''), ['url' => route('item-requests.show', $request)]);
        });
    }

    public static function reject(ItemRequest $request, string $reason): void
    {
        DB::transaction(function () use ($request, $reason): void {
            $request = ItemRequest::query()->lockForUpdate()->findOrFail($request->id);
            self::assertState($request->canBeApproved());
            $request->items()->update(['status' => 'rejected', 'approved_quantity' => 0]);
            $request->update([
                'status' => 'rejected', 'rejected_by' => Auth::id(), 'rejected_at' => now(), 'rejection_reason' => $reason,
                'reviewed_by' => $request->reviewed_by ?? Auth::id(), 'reviewed_at' => $request->reviewed_at ?? now(),
            ]);
            self::addSystemComment($request, 'Request rejected by '.Auth::user()->name.". Reason: {$reason}");
            AuditLog::log('rejected', $request, "Request {$request->request_number} rejected");
            NotificationService::notify($request->requested_by, 'request', "Request Rejected: {$request->request_number}",
                "Your request has been rejected. Reason: {$reason}", ['url' => route('item-requests.show', $request)]);
        });
    }

    /** @param array<int, array{quantity: int, item_id?: ?int, asset_id?: ?int, unit_ids?: list<int>, notes?: ?string}> $fulfillData */
    public static function fulfill(ItemRequest $request, array $fulfillData): void
    {
        DB::transaction(function () use ($request, $fulfillData): void {
            $request = ItemRequest::query()->lockForUpdate()->findOrFail($request->id);
            self::assertState($request->canBeFulfilled());
            $items = $request->items()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if (array_diff(array_keys($fulfillData), $items->modelKeys())) {
                throw ValidationException::withMessages(['fulfill' => 'Choose items from this request.']);
            }
            $processed = false;
            ksort($fulfillData);
            foreach ($fulfillData as $itemId => $data) {
                $item = $items->get($itemId);
                $quantity = (int) ($data['quantity'] ?? 0);
                if ($quantity === 0) {
                    continue;
                }
                if (! in_array($item->status, ['approved', 'partially_fulfilled'], true)
                    || $quantity < 0 || $quantity > $item->remaining_to_fulfill) {
                    self::invalidFulfillment($item, 'quantity', 'Quantity exceeds the remaining approved quantity.');
                }
                $item->setRelation('request', $request);
                $inventory = self::inventory($item, $data['item_id'] ?? $item->item_id);
                match ($item->item_type) {
                    'asset' => self::fulfillAsset($item, $inventory, $quantity, $data),
                    'accessory' => self::fulfillAccessory($item, $inventory, $quantity, $data),
                    'consumable' => self::fulfillConsumable($item, $inventory, $quantity, $data),
                    'component' => self::fulfillComponent($item, $inventory, $quantity, $data),
                };
                $fulfilled = (int) $item->fulfilled_quantity + $quantity;
                $item->update(['fulfilled_quantity' => $fulfilled, 'status' => $fulfilled >= $item->approved_quantity ? 'fulfilled' : 'partially_fulfilled']);
                $processed = true;
            }
            if (! $processed) {
                throw ValidationException::withMessages(['fulfill' => 'Select at least one item and a quantity to fulfill.']);
            }
            $allFulfilled = $items->every(fn (RequestItem $item): bool => in_array($item->status, ['fulfilled', 'rejected', 'cancelled'], true));
            $request->update(['status' => $allFulfilled ? 'fulfilled' : 'partially_fulfilled', 'fulfilled_by' => Auth::id(), 'fulfilled_at' => now()]);
            self::addSystemComment($request, 'Request '.($allFulfilled ? 'fully' : 'partially').' fulfilled by '.Auth::user()->name);
            AuditLog::log('fulfilled', $request, "Request {$request->request_number} fulfillment processed");
            NotificationService::notify($request->requested_by, 'request', "Request Fulfilled: {$request->request_number}",
                'Items from your request have been fulfilled.', ['url' => route('item-requests.show', $request)]);
        }, attempts: 3);
    }

    private static function inventory(RequestItem $item, ?int $inventoryId): Model
    {
        $modelClass = match ($item->item_type) {
            'asset' => Asset::class, 'accessory' => Accessory::class, 'consumable' => Consumable::class, 'component' => Component::class,
        };
        $inventory = $modelClass::query()->where('workspace_id', $item->request->workspace_id)->lockForUpdate()->find($inventoryId);
        if (! $inventory) {
            self::invalidFulfillment($item, 'item_id', 'Select available inventory from this workspace.');
        }
        if ($item->item_id && (int) $item->item_id !== (int) $inventory->id) {
            self::invalidFulfillment($item, 'item_id', 'Select the inventory specified in the request.');
        }
        foreach (['category_id', 'brand_id', 'model_id'] as $field) {
            $inventoryField = $field === 'model_id' && $item->item_type === 'asset' ? 'asset_model_id' : $field;
            if ($item->$field && (int) $item->$field !== (int) $inventory->$inventoryField) {
                self::invalidFulfillment($item, 'item_id', 'Selected inventory does not match the requested specifications.');
            }
        }
        if (! $inventory instanceof Asset && $inventory->status !== 'active') {
            self::invalidFulfillment($item, 'item_id', 'Selected inventory is inactive.');
        }

        return $inventory;
    }

    /** @return array{type: string, id: int, employee: ?Employee} */
    private static function target(RequestItem $item): array
    {
        $request = $item->request;
        $employee = self::employee($request);
        if ($employee) {
            return ['type' => 'employee', 'id' => $employee->id, 'employee' => $employee];
        }
        if ($request->department_id && $request->department) {
            return ['type' => 'department', 'id' => $request->department_id, 'employee' => null];
        }
        if ($request->location_id && $request->location) {
            return ['type' => 'location', 'id' => $request->location_id, 'employee' => null];
        }
        self::invalidFulfillment($item, 'item_id', 'Link the requester to an employee or specify a department or location before fulfillment.');
    }

    private static function employee(ItemRequest $request): ?Employee
    {
        $user = $request->requester;

        return $user ? Employee::where('workspace_id', $request->workspace_id)->where(function ($query) use ($user): void {
            $query->where('user_id', $user->id);
            if ($user->employee_id) {
                $query->orWhere('id', $user->employee_id);
            }
        })->first() : null;
    }

    /** @param array{notes?: ?string} $data */
    private static function fulfillAsset(RequestItem $item, Asset $asset, int $quantity, array $data): void
    {
        if ($quantity !== 1) {
            self::invalidFulfillment($item, 'quantity', 'Select and fulfill one asset at a time.');
        }
        if (! in_array($asset->status, ['available', 'in_stock'], true)
            || $asset->assignments()->whereIn('status', ['assigned', 'deployed'])->exists()) {
            self::invalidFulfillment($item, 'item_id', 'This asset is already assigned or unavailable.');
        }
        $request = $item->request;
        $target = self::target($item);
        $employee = $target['employee'];
        $status = $employee ? 'assigned' : 'deployed';
        $departmentId = $employee?->department_id ?? $request->department_id;
        $locationId = $request->location_id ?? $employee?->location_id ?? $asset->location_id;
        Assignment::create([
            'workspace_id' => $request->workspace_id, 'asset_id' => $asset->id, 'assignment_type' => $target['type'],
            'employee_id' => $employee?->id, 'department_id' => $departmentId, 'location_id' => $locationId,
            'assigned_by' => Auth::id(), 'assigned_date' => now(), 'status' => $status,
            'purpose' => "Fulfilled from request {$request->request_number}", 'notes' => $data['notes'] ?? null,
        ]);
        $asset->update([
            'status' => $status, 'employee_id' => $employee?->id, 'department_id' => $departmentId ?? $asset->department_id,
            'location_id' => $locationId, 'assigned_at' => now(), 'expected_return_date' => null,
        ]);
        AuditLog::log($status, $asset, "Asset fulfilled via request {$request->request_number}");
    }

    /** @param array{unit_ids?: list<int>} $data */
    private static function serializedUnits(RequestItem $item, Accessory|Component $inventory, int $quantity, array $data): Collection
    {
        $ids = array_map('intval', $data['unit_ids'] ?? []);
        if (count($ids) !== $quantity || count(array_unique($ids)) !== $quantity) {
            self::invalidFulfillment($item, 'unit_ids', 'Select one available unit for each unit being fulfilled.');
        }
        $units = $inventory->units()->whereKey($ids)->whereIn('status', $inventory instanceof Accessory ? ['available', 'returned'] : ['available'])
            ->when($inventory instanceof Component, fn ($query) => $query->whereNull('installed_in_asset_id'))->orderBy('id')->lockForUpdate()->get();
        if ($units->count() !== $quantity) {
            self::invalidFulfillment($item, 'unit_ids', 'Selected units must belong to the selected inventory and be available.');
        }

        return $units;
    }

    private static function assertStock(RequestItem $item, Model $inventory, int $quantity): void
    {
        if ($quantity > $inventory->available_quantity) {
            self::invalidFulfillment($item, 'quantity', 'Quantity exceeds available stock.');
        }
    }

    /** @param array{unit_ids?: list<int>, notes?: ?string} $data */
    private static function fulfillAccessory(RequestItem $item, Accessory $accessory, int $quantity, array $data): void
    {
        self::assertStock($item, $accessory, $quantity);
        $target = self::target($item);
        $noteSuffix = ! empty($data['notes']) ? ' — '.$data['notes'] : '';
        $units = $accessory->is_serialized ? self::serializedUnits($item, $accessory, $quantity, $data) : collect([null]);
        foreach ($units as $unit) {
            $issuedQuantity = $unit ? 1 : $quantity;
            $issue = AccessoryIssue::create([
                'accessory_id' => $accessory->id, 'accessory_unit_id' => $unit?->id, 'issue_type' => $accessory->issue_type,
                'tracking_type' => $accessory->tracking_type, 'issued_to_type' => $target['type'], 'issued_to_id' => $target['id'],
                'quantity' => $issuedQuantity, 'issued_by' => Auth::id(), 'issued_at' => now(),
                'status' => $accessory->is_returnable ? 'issued' : 'consumed', 'remarks' => "Fulfilled from request {$item->request->request_number}{$noteSuffix}",
            ]);
            $unit?->update([
                'status' => 'assigned', 'assigned_to_employee_id' => $target['employee']?->id,
                'assigned_to_department_id' => $target['type'] === 'department' ? $target['id'] : null,
            ]);
            AccessoryStockMovement::create([
                'accessory_id' => $accessory->id, 'accessory_unit_id' => $unit?->id, 'movement_type' => 'issue', 'quantity' => $issuedQuantity,
                'reference_type' => AccessoryIssue::class, 'reference_id' => $issue->id, 'performed_by' => Auth::id(),
                'notes' => "Fulfilled from request {$item->request->request_number}{$noteSuffix}",
            ]);
        }
        $accessory->decrement('available_quantity', $quantity);
        $accessory->increment('issued_quantity', $quantity);
        AuditLog::log('issued', $accessory, "Accessory fulfilled via request {$item->request->request_number}");
    }

    /** @param array{notes?: ?string} $data */
    private static function fulfillConsumable(RequestItem $item, Consumable $consumable, int $quantity, array $data = []): void
    {
        self::assertStock($item, $consumable, $quantity);
        $employee = self::employee($item->request);
        $department = $item->request->department;
        if (! $employee && ! $department) {
            self::invalidFulfillment($item, 'item_id', 'Link the requester to an employee or specify a department before issuing consumables.');
        }
        $noteSuffix = ! empty($data['notes']) ? ' — '.$data['notes'] : '';
        $consumable->decrement('available_quantity', $quantity);
        ConsumableTransaction::create([
            'consumable_id' => $consumable->id, 'type' => 'out', 'quantity' => $quantity,
            'employee_id' => $employee?->id, 'department_id' => $employee?->department_id ?? $department?->id,
            'location_id' => $department?->location_id ?: ($item->request->location_id ?? $employee?->location_id),
            'notes' => "Fulfilled from request {$item->request->request_number}{$noteSuffix}", 'created_by' => Auth::id(),
        ]);
        AuditLog::log('stock_out', $consumable, "Consumable fulfilled via request {$item->request->request_number}");
    }

    /** @param array{asset_id?: ?int, unit_ids?: list<int>, notes?: ?string} $data */
    private static function fulfillComponent(RequestItem $item, Component $component, int $quantity, array $data): void
    {
        self::assertStock($item, $component, $quantity);
        $assetId = $data['asset_id'] ?? null;
        $asset = $assetId ? Asset::where('workspace_id', $item->request->workspace_id)->find($assetId) : null;
        if (($assetId && ! $asset) || ($component->is_serialized && ! $asset)) {
            self::invalidFulfillment($item, 'asset_id', 'Select an asset from this workspace. Serialized components require an installation asset.');
        }
        $noteSuffix = ! empty($data['notes']) ? ' — '.$data['notes'] : '';
        $units = $component->is_serialized ? self::serializedUnits($item, $component, $quantity, $data) : collect([null]);
        $before = (int) $component->available_quantity;
        foreach ($units as $unit) {
            $unitQuantity = $unit ? 1 : $quantity;
            if ($asset) {
                $unit?->update(['status' => 'installed', 'installed_in_asset_id' => $asset->id]);
                ComponentInstallation::create([
                    'component_id' => $component->id, 'component_unit_id' => $unit?->id, 'asset_id' => $asset->id,
                    'action' => 'install', 'quantity' => $unitQuantity, 'performed_by' => Auth::id(), 'performed_at' => now(),
                    'notes' => "Fulfilled from request {$item->request->request_number}{$noteSuffix}",
                ]);
            }
            ComponentStockMovement::create([
                'component_id' => $component->id, 'component_unit_id' => $unit?->id, 'type' => $asset ? 'install' : 'stock_out',
                'quantity' => -$unitQuantity, 'stock_before' => $before, 'stock_after' => $before - $unitQuantity,
                'asset_id' => $asset?->id, 'performed_by' => Auth::id(), 'reason' => "Fulfilled from request {$item->request->request_number}{$noteSuffix}",
            ]);
            $before -= $unitQuantity;
        }
        $component->decrement('available_quantity', $quantity);
        if ($asset) {
            $component->increment('installed_quantity', $quantity);
        }
        AuditLog::log('fulfilled', $component, "Component fulfilled via request {$item->request->request_number}");
    }

    private static function assertState(bool $allowed): void
    {
        if (! $allowed) {
            throw ValidationException::withMessages(['request' => 'The request has changed and this action is no longer available.']);
        }
    }

    private static function invalidFulfillment(RequestItem $item, string $field, string $message): never
    {
        throw ValidationException::withMessages(["fulfill.{$item->id}.{$field}" => $message]);
    }

    public static function addComment(ItemRequest $request, string $comment, bool $isInternal = false): RequestComment
    {
        return $request->comments()->create(['user_id' => Auth::id(), 'comment' => $comment, 'is_internal' => $isInternal]);
    }

    private static function addSystemComment(ItemRequest $request, string $message): void
    {
        self::addComment($request, $message, true);
    }
}
