<?php

namespace Tests\Feature;

use App\Http\Controllers\ItemRequestController;
use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ItemRequest;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\RequestItem;
use App\Models\User;
use App\Models\Workspace;
use App\Services\RequestService;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RequestWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        WorkspaceContext::forget();
        PlatformSetting::set('deployment_mode', 'saas');
        $this->seed(RbacSeeder::class);
        $this->workspace = Workspace::factory()->withOwner()->create();
        $this->workspace->owner->directPermissions()->attach(Permission::whereIn('slug', [
            'requests.create', 'requests.view_all', 'requests.approve', 'requests.fulfill', 'accessories.view',
        ])->pluck('id'), ['type' => 'grant']);
        Employee::factory()->create(['workspace_id' => $this->workspace->id, 'user_id' => $this->workspace->owner_id]);
        $this->actingAs($this->workspace->owner);
    }

    protected function tearDown(): void
    {
        WorkspaceContext::forget();
        parent::tearDown();
    }

    #[DataProvider('inventoryTypes')]
    public function test_missing_or_foreign_inventory_cannot_be_marked_fulfilled(string $type, string $modelClass): void
    {
        $item = $this->approvedItem($type);
        $foreign = $modelClass::factory()->create(['workspace_id' => Workspace::factory()->create()->id]);
        foreach ([null, 999999, $foreign->id] as $id) {
            $this->postJson(route('item-requests.fulfill', $item->request), ['fulfill' => [$item->id => ['item_id' => $id, 'quantity' => 1]]])
                ->assertUnprocessable()->assertJsonValidationErrors("fulfill.{$item->id}.item_id");
        }
        $this->assertSame(0, (int) $item->fresh()->fulfilled_quantity);
        $this->assertSame('approved', $item->request->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public static function inventoryTypes(): array
    {
        return [['asset', Asset::class], ['accessory', Accessory::class], ['consumable', Consumable::class], ['component', Component::class]];
    }

    #[DataProvider('stockTypes')]
    public function test_insufficient_stock_does_not_change_inventory_or_fulfillment(string $type, string $modelClass): void
    {
        $inventory = $modelClass::factory()->create(['workspace_id' => $this->workspace->id, 'available_quantity' => 1]);
        $item = $this->approvedItem($type, 2, $inventory);
        $this->fulfill($item, ['quantity' => 2])->assertUnprocessable()->assertJsonValidationErrors("fulfill.{$item->id}.quantity");
        $this->assertSame(1, (int) $inventory->fresh()->available_quantity);
        $this->assertSame(0, (int) $item->fresh()->fulfilled_quantity);
    }

    public static function stockTypes(): array
    {
        return [['accessory', Accessory::class], ['consumable', Consumable::class], ['component', Component::class]];
    }

    public function test_fulfillment_batch_rolls_back_all_inventory_when_one_line_fails(): void
    {
        $inventory = Consumable::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('consumable', 1, $inventory);
        $invalid = RequestItem::factory()->approved()->for($item->request, 'request')->create();
        $this->postJson(route('item-requests.fulfill', $item->request), ['fulfill' => [
            $item->id => ['item_id' => $inventory->id, 'quantity' => 1],
            $invalid->id => ['item_id' => 999999, 'quantity' => 1],
        ]])->assertUnprocessable();
        $this->assertSame(3, (int) $inventory->fresh()->available_quantity);
        $this->assertSame(0, (int) $item->fresh()->fulfilled_quantity);
        $this->assertDatabaseCount('consumable_transactions', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_asset_fulfillment_requires_one_available_asset_and_records_each_partial_delivery(): void
    {
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $other = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('asset', 2);
        $this->fulfill($item, ['item_id' => $asset->id, 'quantity' => 2])->assertUnprocessable();
        $asset->update(['status' => 'maintenance']);
        $this->fulfill($item, ['item_id' => $asset->id])->assertUnprocessable();
        $asset->update(['status' => 'available']);
        $this->fulfill($item, ['item_id' => $asset->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('partially_fulfilled', $item->request->fresh()->status);
        $this->assertNull($item->fresh()->item_id);
        $this->fulfill($item, ['item_id' => $asset->id])->assertUnprocessable();
        $this->fulfill($item, ['item_id' => $other->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('fulfilled', $item->request->fresh()->status);
        $this->assertSame(2, (int) $item->fresh()->fulfilled_quantity);
        $this->assertDatabaseCount('assignments', 2);
    }

    public function test_active_assignment_blocks_fulfillment_even_if_asset_status_is_available(): void
    {
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $employee = Employee::where('user_id', $this->workspace->owner_id)->firstOrFail();
        $asset->assignments()->create(['workspace_id' => $this->workspace->id, 'assignment_type' => 'employee', 'employee_id' => $employee->id, 'assigned_by' => $this->workspace->owner_id, 'assigned_date' => today(), 'status' => 'assigned']);
        $item = $this->approvedItem('asset', 1, $asset);
        $this->fulfill($item)->assertUnprocessable();
        $this->assertDatabaseCount('assignments', 1);
    }

    public function test_unselected_asset_lines_can_be_skipped_during_partial_fulfillment(): void
    {
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('asset');
        $skipped = RequestItem::factory()->approved()->for($item->request, 'request')->create(['item_type' => 'asset']);
        $response = $this->get(route('item-requests.show', $item->request))->assertOk();
        $this->assertMatchesRegularExpression('/id="fulfillQty_'.$skipped->id.'"[^>]*value="0"/', $response->getContent());
        $this->postJson(route('item-requests.fulfill', $item->request), ['fulfill' => [
            $item->id => ['item_id' => $asset->id, 'quantity' => 1],
            $skipped->id => ['item_id' => null, 'quantity' => 0],
        ]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('partially_fulfilled', $item->request->fresh()->status);
        $this->assertSame(0, (int) $skipped->fresh()->fulfilled_quantity);
        $this->assertDatabaseCount('assignments', 1);
    }

    public function test_serialized_accessory_fulfillment_tracks_units_and_preserves_stock_after_show(): void
    {
        $accessory = Accessory::factory()->serialized()->create(['workspace_id' => $this->workspace->id, 'issue_type' => 'non_returnable']);
        $item = $this->approvedItem('accessory', 2, $accessory);
        $ids = $accessory->units()->limit(2)->pluck('id')->all();
        $this->fulfill($item, ['quantity' => 2, 'unit_ids' => $ids])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, $accessory->units()->where('status', 'assigned')->count());
        $this->assertSame($ids, $accessory->issues()->orderBy('accessory_unit_id')->pluck('accessory_unit_id')->all());
        $this->assertSame(3, (int) $accessory->fresh()->total_quantity);
        $this->get(route('accessories.show', $accessory))->assertOk();
        $this->assertSame(1, (int) $accessory->fresh()->available_quantity);
        $this->assertSame(2, (int) $accessory->fresh()->issued_quantity);
    }

    public function test_serialized_component_fulfillment_records_units_and_installation_history(): void
    {
        $component = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('component', 2, $component);
        $ids = $component->units()->limit(2)->pluck('id')->all();
        $this->get(route('item-requests.show', $item->request))->assertOk()->assertSee('Select serialized units')->assertSee('unit_ids');
        $this->fulfill($item, ['quantity' => 2, 'asset_id' => $asset->id, 'unit_ids' => $ids])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, $component->units()->where('status', 'installed')->where('installed_in_asset_id', $asset->id)->count());
        $this->assertSame($ids, $component->installations()->orderBy('component_unit_id')->pluck('component_unit_id')->all());
        $this->assertSame(2, (int) $component->fresh()->installed_quantity);
        $this->assertSame(1, (int) $component->fresh()->available_quantity);
    }

    #[DataProvider('serializedTypes')]
    public function test_serialized_fulfillment_rejects_missing_duplicate_foreign_and_unavailable_units(string $type, string $modelClass): void
    {
        $inventory = $modelClass::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $other = $modelClass::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem($type, 2, $inventory);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $unit = $inventory->units()->firstOrFail();
        $foreign = $other->units()->firstOrFail();
        foreach ([[], [$unit->id, $unit->id], [$unit->id, $foreign->id]] as $ids) {
            $this->fulfill($item, ['quantity' => 2, 'asset_id' => $asset->id, 'unit_ids' => $ids])
                ->assertUnprocessable()->assertJsonValidationErrors("fulfill.{$item->id}.unit_ids");
        }
        $unit->update(['status' => 'damaged']);
        $this->fulfill($item, ['asset_id' => $asset->id, 'unit_ids' => [$unit->id]])->assertUnprocessable();
        $this->assertSame(3, (int) $inventory->fresh()->available_quantity);
        $this->assertSame(0, (int) $item->fresh()->fulfilled_quantity);
    }

    public static function serializedTypes(): array
    {
        return [['accessory', Accessory::class], ['component', Component::class]];
    }

    public function test_components_require_a_workspace_asset_for_serialized_installation(): void
    {
        $component = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('component', 1, $component);
        $foreignAsset = Asset::factory()->create(['workspace_id' => Workspace::factory()->create()->id]);
        $ids = [$component->units()->firstOrFail()->id];
        foreach ([null, $foreignAsset->id] as $assetId) {
            $this->fulfill($item, ['unit_ids' => $ids, 'asset_id' => $assetId])->assertUnprocessable();
        }
        $this->assertDatabaseCount('component_installations', 0);
        $this->assertSame(3, (int) $component->fresh()->available_quantity);
    }

    public function test_quantity_only_components_support_stock_only_fulfillment_with_valid_movement_type(): void
    {
        $component = Component::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('component', 1, $component);
        $this->fulfill($item)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('stock_out', $component->stockMovements()->firstOrFail()->type);
        $this->assertSame(2, (int) $component->fresh()->available_quantity);
        $this->assertSame(0, (int) $component->fresh()->installed_quantity);
    }

    public function test_fulfillment_enforces_requested_specifications_and_item_ownership(): void
    {
        $category = Category::factory()->create(['workspace_id' => $this->workspace->id]);
        $inventory = Consumable::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('consumable');
        $item->update(['category_id' => $category->id]);
        $this->fulfill($item, ['item_id' => $inventory->id])->assertUnprocessable();
        $foreignItem = $this->approvedItem('consumable', 1, $inventory);
        $this->postJson(route('item-requests.fulfill', $item->request), ['fulfill' => [$foreignItem->id => ['quantity' => 1, 'item_id' => $inventory->id]]])
            ->assertUnprocessable()->assertJsonValidationErrors('fulfill');
        $this->assertSame(3, (int) $inventory->fresh()->available_quantity);
    }

    public function test_consumable_partial_fulfillment_rejects_overdelivery_and_empty_actions(): void
    {
        $consumable = Consumable::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('consumable', 2, $consumable);
        $this->fulfill($item, ['quantity' => 0])->assertUnprocessable();
        $this->fulfill($item)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('partially_fulfilled', $item->fresh()->status);
        $this->fulfill($item, ['quantity' => 2])->assertUnprocessable();
        $this->fulfill($item)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('fulfilled', $item->request->fresh()->status);
        $this->assertSame(1, (int) $consumable->fresh()->available_quantity);
        $this->assertSame(Employee::where('user_id', $this->workspace->owner_id)->firstOrFail()->id, $consumable->transactions()->firstOrFail()->employee_id);
    }

    public function test_consumable_fulfillment_requires_an_employee_or_department_and_uses_department_location(): void
    {
        Employee::where('user_id', $this->workspace->owner_id)->delete();
        $consumable = Consumable::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('consumable', 1, $consumable);
        $this->fulfill($item)->assertUnprocessable();
        $location = Location::factory()->create(['workspace_id' => $this->workspace->id]);
        $item->request->update(['location_id' => $location->id]);
        $this->fulfill($item)->assertUnprocessable();
        $this->assertSame(3, (int) $consumable->fresh()->available_quantity);
        $this->assertDatabaseCount('consumable_transactions', 0);
        $department = Department::factory()->create(['workspace_id' => $this->workspace->id, 'location_id' => $location->id]);
        $item->request->update(['department_id' => $department->id]);
        $this->fulfill($item)->assertRedirect()->assertSessionHasNoErrors();
        $transaction = $consumable->transactions()->firstOrFail();
        $this->assertSame($department->id, $transaction->department_id);
        $this->assertSame($location->id, $transaction->location_id);
        $this->assertNull($transaction->employee_id);
    }

    public function test_approval_enforces_requested_bounds_and_reports_partial_quantity_approval(): void
    {
        $item = $this->approvedItem('consumable', 3);
        $item->update(['status' => 'pending', 'approved_quantity' => 0]);
        $item->request->update(['status' => 'submitted']);
        foreach ([[$item->id => 4], [999999 => 1]] as $quantities) {
            $this->postJson(route('item-requests.approve', $item->request), ['approved_quantities' => $quantities])->assertUnprocessable();
        }
        $this->assertSame(0, (int) $item->fresh()->approved_quantity);
        $this->post(route('item-requests.approve', $item->request), ['approved_quantities' => [$item->id => 1]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('partially_approved', $item->request->fresh()->status);
        $this->assertSame(1, (int) $item->fresh()->approved_quantity);
    }

    #[DataProvider('staleActions')]
    public function test_stale_actions_cannot_overwrite_later_request_state(string $action): void
    {
        $inventory = Consumable::factory()->create(['workspace_id' => $this->workspace->id]);
        $item = $this->approvedItem('consumable', 1, $inventory);
        $stale = $item->request;
        if ($action !== 'fulfill') {
            $stale->update(['status' => 'submitted']);
        }
        ItemRequest::whereKey($stale->id)->update(['status' => 'fulfilled']);
        WorkspaceContext::set($this->workspace->id);
        try {
            match ($action) {
                'approve' => RequestService::approve($stale, [$item->id => 1]),
                'reject' => RequestService::reject($stale, 'No longer needed'),
                'fulfill' => RequestService::fulfill($stale, [$item->id => ['quantity' => 1, 'item_id' => $inventory->id]]),
                'cancel' => app(ItemRequestController::class)->cancel($stale),
                'update' => app(ItemRequestController::class)->update(Request::create('/', 'PUT', $this->editPayload($item)), $stale),
            };
            $this->fail('Stale actions must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('request', $exception->errors());
        }
        $this->assertSame('fulfilled', $stale->fresh()->status);
        $this->assertSame(3, (int) $inventory->fresh()->available_quantity);
        $this->assertSame(0, (int) $item->fresh()->fulfilled_quantity);
    }

    public static function staleActions(): array
    {
        return [['approve'], ['reject'], ['fulfill'], ['cancel'], ['update']];
    }

    public function test_internal_notes_are_hidden_from_requesters_in_both_comments_and_timeline(): void
    {
        $item = $this->approvedItem('consumable');
        $reader = User::factory()->create(['current_workspace_id' => $this->workspace->id]);
        $this->workspace->users()->attach($reader, ['role' => 'member']);
        $item->request->update(['requested_by' => $reader->id]);
        RequestService::addComment($item->request, 'Private staff-only note', true);
        RequestService::addComment($item->request, 'Public progress update');
        $this->get(route('item-requests.show', $item->request))->assertOk()->assertSee('Private staff-only note');
        $this->actingAs($reader)->get(route('item-requests.show', $item->request))->assertOk()
            ->assertDontSee('Private staff-only note')->assertSee('Public progress update')
            ->assertViewHas('timeline', fn (array $timeline): bool => ! in_array('Private staff-only note', array_column($timeline, 'note'), true));
        $this->post(route('item-requests.comment', $item->request), ['comment' => 'Requester reply', 'is_internal' => true])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse((bool) $item->request->comments()->where('comment', 'Requester reply')->firstOrFail()->is_internal);
    }

    public function test_users_cannot_comment_on_another_members_request(): void
    {
        $item = $this->approvedItem('consumable');
        $reader = User::factory()->create(['current_workspace_id' => $this->workspace->id]);
        $this->workspace->users()->attach($reader, ['role' => 'member']);
        $this->actingAs($reader)->postJson(route('item-requests.comment', $item->request), ['comment' => 'Unauthorized reply'])->assertForbidden();
        $this->assertDatabaseCount('request_comments', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_edit_rejects_foreign_missing_or_duplicate_line_ids_without_deleting_existing_items(): void
    {
        $item = $this->approvedItem('consumable');
        $item->request->update(['status' => 'draft']);
        $foreign = $this->approvedItem('consumable');
        foreach ([$foreign->id, 999999] as $invalidId) {
            $payload = $this->editPayload($item);
            $payload['items'][0]['id'] = $invalidId;
            $this->putJson(route('item-requests.update', $item->request), $payload)->assertUnprocessable()->assertJsonValidationErrors('items.0.id');
        }
        $payload = $this->editPayload($item);
        $payload['items'][] = $payload['items'][0];
        $this->putJson(route('item-requests.update', $item->request), $payload)->assertUnprocessable();
        $this->assertModelExists($item);
        $this->assertSame(1, $item->request->items()->count());
    }

    public function test_submitting_a_draft_notifies_workspace_staff_once(): void
    {
        $item = $this->approvedItem('consumable');
        $item->request->update(['status' => 'draft']);
        $this->workspace->owner->update(['role' => 'it_staff']);
        $payload = $this->editPayload($item);
        $payload['status'] = 'submitted';
        $this->put(route('item-requests.update', $item->request), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, Notification::where('title', 'New Request: '.$item->request->request_number)->count());
        $this->put(route('item-requests.update', $item->request), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_request_numbers_are_unique_across_workspaces_and_sequence_digit_boundaries(): void
    {
        $existing = ItemRequest::factory()->create(['workspace_id' => $this->workspace->id, 'request_number' => 'REQ-'.now()->format('Ym').'-9999']);
        $other = Workspace::factory()->withOwner()->create();
        $other->owner->directPermissions()->attach(Permission::where('slug', 'requests.create')->firstOrFail(), ['type' => 'grant']);
        foreach ([$other->owner, $this->workspace->owner] as $user) {
            $this->actingAs($user)->post(route('item-requests.store'), ['request_type' => 'consumable', 'priority' => 'medium', 'status' => 'draft', 'items' => [['item_type' => 'consumable', 'quantity' => 1]]])
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        $numbers = ItemRequest::withoutGlobalScope('workspace')->orderBy('id')->pluck('request_number')->all();
        $this->assertSame([$existing->request_number, 'REQ-'.now()->format('Ym').'-10000', 'REQ-'.now()->format('Ym').'-10001'], $numbers);
    }

    #[DataProvider('requestForms')]
    public function test_request_forms_restore_sparse_old_line_items_after_validation_errors(string $form): void
    {
        $item = $this->approvedItem('consumable');
        $item->request->update(['status' => 'draft']);
        $url = $form === 'create' ? route('item-requests.create') : route('item-requests.edit', $item->request);
        $this->withSession(['_old_input' => ['items' => [2 => ['item_type' => 'consumable', 'quantity' => 7, 'specification_notes' => 'Preserved line entry']]]])
            ->get($url)->assertOk()->assertSee('Preserved line entry')->assertSee('const existingItems = [{', false);
    }

    public static function requestForms(): array
    {
        return [['create'], ['edit']];
    }

    #[DataProvider('recipientTypes')]
    public function test_asset_and_accessory_fulfillment_require_and_record_a_workspace_recipient(string $recipientType): void
    {
        Employee::where('user_id', $this->workspace->owner_id)->delete();
        $department = $recipientType === 'department' ? Department::factory()->create(['workspace_id' => $this->workspace->id]) : null;
        $location = $recipientType === 'location' ? Location::factory()->create(['workspace_id' => $this->workspace->id]) : null;
        foreach (['asset' => Asset::class, 'accessory' => Accessory::class] as $type => $modelClass) {
            $inventory = $modelClass::factory()->create(['workspace_id' => $this->workspace->id]);
            $item = $this->approvedItem($type, 1, $inventory);
            $item->request->update(['department_id' => $department?->id, 'location_id' => $location?->id]);
            if ($recipientType === 'missing') {
                $this->fulfill($item)->assertUnprocessable();
                $this->assertSame(0, (int) $item->fresh()->fulfilled_quantity);

                continue;
            }
            $this->fulfill($item)->assertRedirect()->assertSessionHasNoErrors();
            if ($inventory instanceof Asset) {
                $assignment = $inventory->assignments()->firstOrFail();
                $this->assertSame($recipientType, $assignment->assignment_type);
                $this->assertSame($department?->id, $assignment->department_id);
                $this->assertSame($location?->id, $assignment->location_id);
                $this->assertNull($inventory->fresh()->employee_id);
            } else {
                $this->assertSame($recipientType, $inventory->issues()->firstOrFail()->issued_to_type);
                $this->assertSame(3, (int) $inventory->fresh()->total_quantity);
            }
        }
    }

    public static function recipientTypes(): array
    {
        return [['department'], ['location'], ['missing']];
    }

    #[DataProvider('approvalOutcomes')]
    public function test_full_approval_and_all_line_rejection_set_the_correct_parent_state(int $quantity, string $status): void
    {
        $item = $this->approvedItem('consumable', 3);
        $item->request->update(['status' => 'submitted']);
        $this->post(route('item-requests.approve', $item->request), ['approved_quantities' => [$item->id => $quantity]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($status, $item->request->fresh()->status);
        $this->assertSame($quantity, (int) $item->fresh()->approved_quantity);
    }

    public static function approvalOutcomes(): array
    {
        return [[3, 'approved'], [0, 'rejected']];
    }

    #[DataProvider('terminalActions')]
    public function test_valid_cancellation_and_rejection_update_request_and_lines(string $action, string $status): void
    {
        $item = $this->approvedItem('consumable');
        $item->request->update(['status' => 'submitted']);
        if ($action === 'cancel') {
            $this->patch(route('item-requests.cancel', $item->request))->assertRedirect()->assertSessionHasNoErrors();
        } else {
            $this->post(route('item-requests.reject', $item->request), ['rejection_reason' => 'Request no longer needed'])
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame($status, $item->request->fresh()->status);
        $this->assertSame($status, $item->fresh()->status);
    }

    public static function terminalActions(): array
    {
        return [['cancel', 'cancelled'], ['reject', 'rejected']];
    }

    private function approvedItem(string $type, int $quantity = 1, ?Model $inventory = null): RequestItem
    {
        $request = ItemRequest::factory()->approved()->create(['workspace_id' => $this->workspace->id, 'requested_by' => $this->workspace->owner_id, 'request_type' => $type]);

        return RequestItem::factory()->approved($quantity)->for($request, 'request')->create(['item_type' => $type, 'item_id' => $inventory?->id]);
    }

    /** @param array<string, mixed> $data */
    private function fulfill(RequestItem $item, array $data = []): TestResponse
    {
        return $this->postJson(route('item-requests.fulfill', $item->request), ['fulfill' => [$item->id => array_replace(['quantity' => 1, 'item_id' => $item->item_id], $data)]]);
    }

    /** @return array{request_type: string, priority: string, status: string, items: list<array{id: int, item_type: string, quantity: int}>} */
    private function editPayload(RequestItem $item): array
    {
        return ['request_type' => $item->item_type, 'priority' => 'medium', 'status' => 'draft', 'items' => [['id' => $item->id, 'item_type' => $item->item_type, 'quantity' => 1]]];
    }
}
