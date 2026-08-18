<?php

namespace App\Services;

use App\Models\ItemRequest;
use App\Models\RequestItem;
use App\Models\RequestComment;
use App\Models\Asset;
use App\Models\Accessory;
use App\Models\AccessoryIssue;
use App\Models\AccessoryStockMovement;
use App\Models\Consumable;
use App\Models\ConsumableTransaction;
use App\Models\Component;
use App\Models\ComponentInstallation;
use App\Models\ComponentStockMovement;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\AuditLog;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RequestService
{
    // ─── Approval ─────────────────────────────────────────────────

    public static function approve(ItemRequest $request, array $approvedQuantities, ?string $notes = null): void
    {
        DB::transaction(function () use ($request, $approvedQuantities, $notes) {
            $allApproved = true;
            $anyApproved = false;
            $anyRejected = false;

            foreach ($request->items as $item) {
                $qty = (int) ($approvedQuantities[$item->id] ?? 0);

                if ($qty > 0) {
                    $item->update([
                        'approved_quantity' => $qty,
                        'status' => $qty >= $item->quantity ? 'approved' : 'approved',
                    ]);
                    $anyApproved = true;
                    if ($qty < $item->quantity) $allApproved = false;
                } else {
                    $item->update(['status' => 'rejected', 'approved_quantity' => 0]);
                    $anyRejected = true;
                    $allApproved = false;
                }
            }

            $status = 'approved';
            if ($anyApproved && $anyRejected) {
                $status = 'partially_approved';
            } elseif (!$anyApproved) {
                $status = 'rejected';
            }

            $request->update([
                'status'      => $status,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'reviewed_by' => $request->reviewed_by ?? Auth::id(),
                'reviewed_at' => $request->reviewed_at ?? now(),
            ]);

            if ($notes) {
                self::addSystemComment($request, "Approval notes: {$notes}");
            }

            self::addSystemComment($request, "Request {$status} by " . Auth::user()->name);

            AuditLog::log($status, $request, "Request {$request->request_number} {$status}");

            // Notify requester
            NotificationService::notify(
                $request->requested_by,
                'request',
                "Request {$status}: {$request->request_number}",
                "Your request has been {$status}." . ($notes ? " Notes: {$notes}" : ''),
                ['url' => route('item-requests.show', $request)]
            );
        });
    }

    // ─── Rejection ────────────────────────────────────────────────

    public static function reject(ItemRequest $request, string $reason): void
    {
        DB::transaction(function () use ($request, $reason) {
            $request->items()->update(['status' => 'rejected', 'approved_quantity' => 0]);

            $request->update([
                'status'           => 'rejected',
                'rejected_by'      => Auth::id(),
                'rejected_at'      => now(),
                'rejection_reason' => $reason,
                'reviewed_by'      => $request->reviewed_by ?? Auth::id(),
                'reviewed_at'      => $request->reviewed_at ?? now(),
            ]);

            self::addSystemComment($request, "Request rejected by " . Auth::user()->name . ". Reason: {$reason}");

            AuditLog::log('rejected', $request, "Request {$request->request_number} rejected");

            NotificationService::notify(
                $request->requested_by,
                'request',
                "Request Rejected: {$request->request_number}",
                "Your request has been rejected. Reason: {$reason}",
                ['url' => route('item-requests.show', $request)]
            );
        });
    }

    // ─── Fulfillment ──────────────────────────────────────────────

    public static function fulfill(ItemRequest $request, array $fulfillData): void
    {
        DB::transaction(function () use ($request, $fulfillData) {
            foreach ($fulfillData as $itemId => $data) {
                $item = RequestItem::findOrFail($itemId);
                if ($item->request_id !== $request->id) continue;
                if (!in_array($item->status, ['approved', 'partially_fulfilled'])) continue;

                $qty = (int) ($data['quantity'] ?? 0);
                if ($qty <= 0) continue;

                $maxFulfillable = $item->approved_quantity - $item->fulfilled_quantity;
                $qty = min($qty, $maxFulfillable);
                if ($qty <= 0) continue;

                $specificItemId = $data['item_id'] ?? $item->item_id ?? null;

                // Perform the actual inventory action
                self::fulfillItem($item, $qty, $specificItemId, $data);

                $newFulfilled = $item->fulfilled_quantity + $qty;
                $item->update([
                    'fulfilled_quantity' => $newFulfilled,
                    'item_id'           => $specificItemId ?? $item->item_id,
                    'status'            => $newFulfilled >= $item->approved_quantity ? 'fulfilled' : 'partially_fulfilled',
                ]);
            }

            // Recalculate parent request status
            $request->refresh();
            $request->load('items');

            $allFulfilled = $request->items->every(fn($i) => in_array($i->status, ['fulfilled', 'rejected', 'cancelled']));
            $anyFulfilled = $request->items->contains(fn($i) => in_array($i->status, ['fulfilled', 'partially_fulfilled']));

            if ($allFulfilled) {
                $request->update([
                    'status'       => 'fulfilled',
                    'fulfilled_by' => Auth::id(),
                    'fulfilled_at' => now(),
                ]);
                self::addSystemComment($request, "Request fully fulfilled by " . Auth::user()->name);
            } elseif ($anyFulfilled) {
                $request->update([
                    'status'       => 'partially_fulfilled',
                    'fulfilled_by' => Auth::id(),
                    'fulfilled_at' => now(),
                ]);
                self::addSystemComment($request, "Request partially fulfilled by " . Auth::user()->name);
            }

            AuditLog::log('fulfilled', $request, "Request {$request->request_number} fulfillment processed");

            NotificationService::notify(
                $request->requested_by,
                'request',
                "Request Fulfilled: {$request->request_number}",
                "Items from your request have been fulfilled.",
                ['url' => route('item-requests.show', $request)]
            );
        });
    }

    // ─── Inventory Integration ────────────────────────────────────

    /**
     * Resolve the Employee record for a User.
     * Tries employee.user_id first (hasOne), then user.employee_id (belongsTo).
     */
    private static function resolveEmployee(?\App\Models\User $user): ?Employee
    {
        if (!$user) return null;

        // Primary: employee linked via employees.user_id
        $employee = Employee::where('user_id', $user->id)->first();
        if ($employee) return $employee;

        // Fallback: user.employee_id foreign key
        if ($user->employee_id) {
            return Employee::find($user->employee_id);
        }

        return null;
    }

    private static function fulfillItem(RequestItem $item, int $qty, $specificItemId, array $data): void
    {
        match ($item->item_type) {
            'asset'      => self::fulfillAsset($item, $specificItemId, $data),
            'accessory'  => self::fulfillAccessory($item, $qty, $specificItemId, $data),
            'consumable' => self::fulfillConsumable($item, $qty, $specificItemId, $data),
            'component'  => self::fulfillComponent($item, $qty, $specificItemId, $data),
        };
    }

    private static function fulfillAsset(RequestItem $item, $assetId, array $data): void
    {
        if (!$assetId) return;

        $asset = Asset::find($assetId);
        if (!$asset) return;

        $request   = $item->request;
        $requester = $request->requester;
        $employee  = self::resolveEmployee($requester);

        if ($employee) {
            // Assign directly to the employee who made the request
            Assignment::create([
                'asset_id'        => $asset->id,
                'assignment_type' => 'employee',
                'employee_id'     => $employee->id,
                'department_id'   => $employee->department_id ?? $request->department_id,
                'location_id'     => $request->location_id ?? $employee->location_id,
                'assigned_by'     => Auth::id(),
                'assigned_date'   => now(),
                'status'          => 'assigned',
                'purpose'         => "Fulfilled from request {$request->request_number}",
                'notes'           => $data['notes'] ?? null,
            ]);

            $asset->update([
                'status'      => 'assigned',
                'employee_id' => $employee->id,
                'department_id' => $employee->department_id ?? $asset->department_id,
                'location_id' => $request->location_id ?? $employee->location_id ?? $asset->location_id,
                'assigned_at' => now(),
            ]);

            AuditLog::log('assigned', $asset, "Asset assigned to {$employee->name} via request {$request->request_number}");
        } elseif ($request->department_id) {
            // Fallback: deploy to the requested department
            Assignment::create([
                'asset_id'        => $asset->id,
                'assignment_type' => 'department',
                'department_id'   => $request->department_id,
                'location_id'     => $request->location_id,
                'assigned_by'     => Auth::id(),
                'assigned_date'   => now(),
                'status'          => 'deployed',
                'purpose'         => "Fulfilled from request {$request->request_number}",
                'notes'           => $data['notes'] ?? null,
            ]);

            $asset->update([
                'status'        => 'deployed',
                'department_id' => $request->department_id,
                'location_id'   => $request->location_id ?? $asset->location_id,
                'assigned_at'   => now(),
            ]);

            AuditLog::log('deployed', $asset, "Asset deployed to department via request {$request->request_number}");
        }
    }

    private static function fulfillAccessory(RequestItem $item, int $qty, $accessoryId, array $data): void
    {
        if (!$accessoryId) return;

        $accessory = Accessory::find($accessoryId);
        if (!$accessory || $accessory->available_quantity < $qty) return;

        $request  = $item->request;
        $employee = self::resolveEmployee($request->requester);

        if ($employee) {
            $issuedToType = 'employee';
            $issuedToId   = $employee->id;
        } elseif ($request->department_id) {
            $issuedToType = 'department';
            $issuedToId   = $request->department_id;
        } else {
            return;
        }

        $issue = AccessoryIssue::create([
            'accessory_id'   => $accessory->id,
            'issue_type'     => $accessory->issue_type,
            'tracking_type'  => $accessory->tracking_type,
            'issued_to_type' => $issuedToType,
            'issued_to_id'   => $issuedToId,
            'quantity'       => $qty,
            'issued_by'      => Auth::id(),
            'issued_at'      => now(),
            'status'         => $accessory->is_returnable ? 'issued' : 'consumed',
            'remarks'        => "Fulfilled from request {$request->request_number}",
        ]);

        $accessory->decrement('available_quantity', $qty);
        $accessory->increment('issued_quantity', $qty);
        if (!$accessory->is_returnable) {
            $accessory->decrement('total_quantity', $qty);
        }

        AccessoryStockMovement::create([
            'accessory_id'   => $accessory->id,
            'movement_type'  => 'issue',
            'quantity'       => $qty,
            'reference_type' => AccessoryIssue::class,
            'reference_id'   => $issue->id,
            'performed_by'   => Auth::id(),
            'notes'          => "Fulfilled from request {$request->request_number}",
        ]);

        AuditLog::log('issued', $accessory, "Accessory issued to {$issuedToType} via request {$request->request_number}");
    }

    private static function fulfillConsumable(RequestItem $item, int $qty, $consumableId, array $data): void
    {
        if (!$consumableId) return;

        $consumable = Consumable::find($consumableId);
        if (!$consumable || $consumable->available_quantity < $qty) return;

        $request  = $item->request;
        $employee = self::resolveEmployee($request->requester);

        $employeeId   = $employee?->id;
        $departmentId = $employee?->department_id ?? $request->department_id;

        // Decrement available stock only — total_quantity represents total received
        $consumable->decrement('available_quantity', $qty);

        // Record the stock-out transaction
        ConsumableTransaction::create([
            'consumable_id' => $consumable->id,
            'type'          => 'out',
            'quantity'      => $qty,
            'department_id' => $departmentId,
            'employee_id'   => $employeeId,
            'notes'         => "Fulfilled from request {$request->request_number}",
            'created_by'    => Auth::id(),
        ]);

        AuditLog::log('stock_out', $consumable, "Consumable issued via request {$request->request_number}");
    }

    private static function fulfillComponent(RequestItem $item, int $qty, $componentId, array $data): void
    {
        if (!$componentId) return;

        $component = Component::find($componentId);
        if (!$component || $component->available_quantity < $qty) return;

        $request = $item->request;
        $assetId = $data['asset_id'] ?? null;
        $before  = (int) $component->available_quantity;

        $component->decrement('available_quantity', $qty);

        if ($assetId) {
            // Install into a specific asset
            $component->increment('installed_quantity', $qty);

            ComponentInstallation::create([
                'component_id' => $component->id,
                'asset_id'     => $assetId,
                'action'       => 'install',
                'quantity'     => $qty,
                'performed_by' => Auth::id(),
                'performed_at' => now(),
                'notes'        => "Fulfilled from request {$request->request_number}",
            ]);

            ComponentStockMovement::create([
                'component_id' => $component->id,
                'type'         => 'install',
                'quantity'     => -$qty,
                'stock_before' => $before,
                'stock_after'  => $before - $qty,
                'asset_id'     => $assetId,
                'performed_by' => Auth::id(),
                'reason'       => "Installed via request {$request->request_number}",
            ]);

            $asset = Asset::find($assetId);
            if ($asset) {
                AuditLog::log('component_installed', $asset, "Component installed via request {$request->request_number}");
            }
        } else {
            // Issue to stock (no specific asset)
            ComponentStockMovement::create([
                'component_id' => $component->id,
                'type'         => 'issue',
                'quantity'     => -$qty,
                'stock_before' => $before,
                'stock_after'  => $before - $qty,
                'performed_by' => Auth::id(),
                'reason'       => "Fulfilled from request {$request->request_number}",
            ]);
        }

        AuditLog::log('fulfilled', $component, "Component fulfilled via request {$request->request_number}");
    }

    // ─── Comments ─────────────────────────────────────────────────

    public static function addComment(ItemRequest $request, string $comment, bool $isInternal = false): RequestComment
    {
        return $request->comments()->create([
            'user_id'     => Auth::id(),
            'comment'     => $comment,
            'is_internal' => $isInternal,
        ]);
    }

    private static function addSystemComment(ItemRequest $request, string $message): void
    {
        $request->comments()->create([
            'user_id'     => Auth::id(),
            'comment'     => $message,
            'is_internal' => true,
        ]);
    }
}
