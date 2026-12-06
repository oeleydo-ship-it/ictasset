<?php

namespace Tests\Feature;

use App\Http\Controllers\AccessoryController;
use App\Http\Controllers\ConsumableController;
use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Assignment;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InventoryIntegrityTest extends TestCase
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
            'components.install', 'components.edit', 'assets.view', 'assignments.create', 'assignments.return',
            'assignments.transfer', 'accessories.create', 'accessories.edit', 'accessories.issue', 'accessories.return', 'accessories.delete',
        ])->pluck('id'), ['type' => 'grant']);
        $this->actingAs($this->workspace->owner);
    }

    protected function tearDown(): void
    {
        WorkspaceContext::forget();
        parent::tearDown();
    }

    public function test_component_install_rejects_foreign_unit(): void
    {
        $component = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $foreign = Component::factory()->serialized()->create(['workspace_id' => Workspace::factory()->create()->id]);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $unit = $foreign->units()->firstOrFail();
        $this->postJson(route('components.install', $component), ['asset_id' => $asset->id, 'component_unit_id' => $unit->id])
            ->assertUnprocessable()->assertJsonValidationErrors('component_unit_id');
        $this->assertSame('available', $unit->fresh()->status);
        $this->assertSame(3, (int) $component->fresh()->available_quantity);
    }

    public function test_serialized_units_only_install_and_remove_once_on_correct_asset(): void
    {
        $component = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $other = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $unit = $component->units()->firstOrFail();
        $payload = ['asset_id' => $asset->id, 'component_unit_id' => $unit->id];
        $this->post(route('components.install', $component), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson(route('components.install', $component), $payload)->assertUnprocessable();
        $this->postJson(route('components.remove', $component), array_replace($payload, ['asset_id' => $other->id]))->assertUnprocessable();
        $this->post(route('components.remove', $component), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson(route('components.remove', $component), $payload)->assertUnprocessable();
        $this->assertSame(3, (int) $component->fresh()->available_quantity);
        $this->assertSame(0, (int) $component->fresh()->installed_quantity);
    }

    public function test_component_removal_cannot_create_stock_or_overdraw_installations(): void
    {
        $component = Component::factory()->create(['workspace_id' => $this->workspace->id]);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->postJson(route('components.remove', $component), ['asset_id' => $asset->id, 'quantity' => 100])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->post(route('components.install', $component), ['asset_id' => $asset->id, 'quantity' => 1])->assertRedirect();
        $this->postJson(route('components.remove', $component), ['asset_id' => $asset->id, 'quantity' => 2])->assertUnprocessable();
        $this->post(route('components.remove', $component), ['asset_id' => $asset->id, 'quantity' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(3, (int) $component->fresh()->available_quantity);
    }

    public function test_replacement_updates_stock_and_active_asset_history(): void
    {
        $old = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $new = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $oldUnit = $old->units()->firstOrFail();
        $newUnit = $new->units()->firstOrFail();
        $this->post(route('components.install', $old), ['asset_id' => $asset->id, 'component_unit_id' => $oldUnit->id])->assertRedirect();
        $this->post(route('components.replace', $old), [
            'asset_id' => $asset->id, 'new_component_id' => $new->id,
            'old_component_unit_id' => $oldUnit->id, 'new_component_unit_id' => $newUnit->id, 'old_condition' => 'good',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('available', $oldUnit->fresh()->status);
        $this->assertSame('installed', $newUnit->fresh()->status);
        $this->get(route('assets.show', $asset))->assertOk()
            ->assertViewHas('activeComponentInstallations', fn ($items): bool => $items->pluck('component_id')->all() === [$new->id]);
        $this->post(route('components.remove', $new), ['asset_id' => $asset->id, 'component_unit_id' => $newUnit->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(3, (int) $new->fresh()->available_quantity);
    }

    #[DataProvider('deductionTypes')]
    public function test_component_adjustment_cannot_exceed_stock(string $type): void
    {
        $component = Component::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->postJson(route('components.stock-adjust', $component), ['adjustment_type' => $type, 'quantity' => 4])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertSame(3, (int) $component->fresh()->available_quantity);
        $this->assertDatabaseCount('component_stock_movements', 0);
    }

    public static function deductionTypes(): array
    {
        return [['correction_remove'], ['damaged'], ['lost']];
    }

    public function test_accessory_child_actions_reject_foreign_records(): void
    {
        $own = Accessory::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $other = Workspace::factory()->withOwner()->create();
        $foreign = Accessory::factory()->serialized()->create(['workspace_id' => $other->id]);
        $employee = Employee::factory()->create(['workspace_id' => $other->id]);
        $unit = $foreign->units()->firstOrFail();
        $other->owner->directPermissions()->attach(Permission::where('slug', 'accessories.issue')->firstOrFail(), ['type' => 'grant']);
        $this->actingAs($other->owner)->post(route('accessories.issue', $foreign), [
            'accessory_unit_id' => $unit->id, 'issued_to_type' => 'employee', 'issued_to_id' => $employee->id, 'issued_at' => today()->toDateString(),
        ])->assertRedirect();
        $issue = $foreign->issues()->firstOrFail();
        $this->actingAs($this->workspace->owner)->putJson(route('accessories.update-unit', [$own, $unit]), ['condition' => 'good', 'status' => 'available'])->assertNotFound();
        $this->postJson(route('accessories.return-issue', [$own, $issue]))->assertNotFound();
        $this->assertSame('issued', $issue->fresh()->status);
        $this->assertSame('assigned', $unit->fresh()->status);
        $this->assertSame(3, (int) $own->fresh()->available_quantity);
    }

    public function test_serialized_adjustment_changes_exactly_one_unit(): void
    {
        $accessory = Accessory::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $unit = $accessory->units()->firstOrFail();
        $payload = ['adjustment_type' => 'damaged', 'accessory_unit_id' => $unit->id, 'quantity' => 2];
        $this->postJson(route('accessories.adjust', $accessory), $payload)->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->post(route('accessories.adjust', $accessory), array_replace($payload, ['quantity' => 1]))->assertRedirect();
        $this->assertSame('damaged', $unit->fresh()->status);
        $this->delete(route('accessories.delete-unit', [$accessory, $unit]))->assertRedirect();
        $this->assertSame(2, (int) $accessory->fresh()->available_quantity);
        $this->assertSame(2, (int) $accessory->fresh()->total_quantity);
    }

    public function test_returned_unit_status_counts_as_available(): void
    {
        $accessory = Accessory::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $unit = $accessory->units()->firstOrFail();
        $this->put(route('accessories.update-unit', [$accessory, $unit]), ['condition' => 'good', 'status' => 'returned'])->assertRedirect();
        $employee = Employee::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->post(route('accessories.issue', $accessory), [
            'accessory_unit_id' => $unit->id, 'issued_to_type' => 'employee', 'issued_to_id' => $employee->id, 'issued_at' => today()->toDateString(),
        ])->assertRedirect();
        $this->assertSame(2, (int) $accessory->fresh()->available_quantity);
        $this->assertSame(1, (int) $accessory->fresh()->issued_quantity);
    }

    public function test_duplicate_and_historical_assignments_cannot_change_current_asset(): void
    {
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $first = Employee::factory()->create(['workspace_id' => $this->workspace->id]);
        $second = Employee::factory()->create(['workspace_id' => $this->workspace->id]);
        $payload = ['asset_id' => $asset->id, 'assignment_type' => 'employee', 'employee_id' => $first->id, 'assigned_date' => today()->toDateString()];
        $this->post(route('assignments.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $assignment = Assignment::where('asset_id', $asset->id)->firstOrFail();
        $this->postJson(route('assignments.store'), $payload)->assertUnprocessable();
        $this->post(route('assignments.transfer', $assignment), ['assignment_type' => 'employee', 'employee_id' => $second->id])->assertRedirect();
        $this->patchJson(route('assignments.return', $assignment))->assertUnprocessable();
        $this->postJson(route('assignments.transfer', $assignment), ['assignment_type' => 'employee', 'employee_id' => $first->id])->assertUnprocessable();
        $this->assertSame($second->id, $asset->fresh()->employee_id);
        $this->assertSame('assigned', $asset->fresh()->status);
        $this->assertSame(1, Assignment::where('asset_id', $asset->id)->where('status', 'assigned')->count());
        $current = Assignment::where('asset_id', $asset->id)->where('status', 'assigned')->firstOrFail();
        $this->patch(route('assignments.return', $current))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('available', $asset->fresh()->status);
        $this->assertNull($asset->fresh()->employee_id);
    }

    public function test_serialized_component_adjustment_form_and_stock_state(): void
    {
        $component = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $unit = $component->units()->firstOrFail();
        $this->workspace->owner->directPermissions()->attach(Permission::where('slug', 'components.view')->firstOrFail(), ['type' => 'grant']);
        $this->get(route('components.show', $component))->assertOk()->assertSee('name="component_unit_id"', false);
        $payload = ['adjustment_type' => 'damaged', 'component_unit_id' => $unit->id, 'quantity' => 2];
        $this->postJson(route('components.stock-adjust', $component), $payload)->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->post(route('components.stock-adjust', $component), array_replace($payload, ['quantity' => 1]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('damaged', $unit->fresh()->status);
        $this->assertSame(2, (int) $component->fresh()->available_quantity);
        $this->assertSame(1, (int) $component->fresh()->damaged_quantity);
    }

    public function test_replacement_rejects_foreign_or_missing_units_without_changing_stock(): void
    {
        $old = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $new = Component::factory()->serialized()->create(['workspace_id' => $this->workspace->id]);
        $foreign = Component::factory()->serialized()->create(['workspace_id' => Workspace::factory()->create()->id]);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $oldUnit = $old->units()->firstOrFail();
        $foreignUnit = $foreign->units()->firstOrFail();
        $this->post(route('components.install', $old), ['asset_id' => $asset->id, 'component_unit_id' => $oldUnit->id])->assertRedirect();
        $payload = ['asset_id' => $asset->id, 'new_component_id' => $new->id, 'old_component_unit_id' => $oldUnit->id];
        $this->postJson(route('components.replace', $old), $payload + ['new_component_unit_id' => $foreignUnit->id])
            ->assertUnprocessable()->assertJsonValidationErrors('new_component_unit_id');
        $this->postJson(route('components.replace', $old), $payload)->assertUnprocessable()->assertJsonValidationErrors('new_component_unit_id');
        $this->assertSame('installed', $oldUnit->fresh()->status);
        $this->assertSame('available', $foreignUnit->fresh()->status);
        $this->assertSame(2, (int) $old->fresh()->available_quantity);
        $this->assertSame(3, (int) $new->fresh()->available_quantity);
        $this->assertDatabaseCount('component_installations', 1);
    }

    #[DataProvider('trackedInventoryModels')]
    public function test_tracking_type_cannot_change_after_stock_is_recorded(string $modelClass, string $route): void
    {
        $item = $modelClass::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->putJson(route($route, $item), [
            'name' => $item->name, 'tracking_type' => 'serialized', 'issue_type' => 'returnable', 'min_stock_level' => 0, 'status' => 'active',
        ])->assertUnprocessable()->assertJsonValidationErrors('tracking_type');
        $this->assertSame('quantity_only', $item->fresh()->tracking_type);
        $this->assertSame(3, (int) $item->fresh()->available_quantity);
    }

    public static function trackedInventoryModels(): array
    {
        return [[Accessory::class, 'accessories.update'], [Component::class, 'components.update']];
    }

    public function test_quantity_only_accessories_cannot_use_unit_workflows(): void
    {
        $accessory = Accessory::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->postJson(route('accessories.add-unit', $accessory), ['condition' => 'good'])->assertUnprocessable();
        $this->assertSame(3, (int) $accessory->fresh()->available_quantity);
        $this->assertDatabaseCount('accessory_units', 0);
    }

    public function test_stale_consumable_stock_cannot_be_issued_twice(): void
    {
        $consumable = Consumable::factory()->create(['workspace_id' => $this->workspace->id, 'available_quantity' => 1]);
        $employee = Employee::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->workspace->owner->directPermissions()->attach(Permission::where('slug', 'consumables.stock')->firstOrFail(), ['type' => 'grant']);
        $payload = ['quantity' => 1, 'employee_id' => $employee->id];
        $this->post(route('consumables.stock-out', $consumable), $payload)->assertRedirect()->assertSessionHasNoErrors();
        WorkspaceContext::set($this->workspace->id);
        try {
            app(ConsumableController::class)->stockOut(Request::create('/', 'POST', $payload), $consumable);
            $this->fail('A stale stock value must not allow another issue.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }
        $this->assertSame(0, (int) $consumable->fresh()->available_quantity);
        $this->assertSame(1, $consumable->transactions()->count());
    }

    #[DataProvider('accessoryReversals')]
    public function test_stale_accessory_issue_cannot_restore_stock_twice(string $issueType, string $route, string $action): void
    {
        $accessory = Accessory::factory()->create(['workspace_id' => $this->workspace->id, 'issue_type' => $issueType]);
        $employee = Employee::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->post(route('accessories.issue', $accessory), [
            'issued_to_type' => 'employee', 'issued_to_id' => $employee->id, 'issued_at' => today()->toDateString(), 'quantity' => 1,
        ])->assertRedirect();
        $issue = $accessory->issues()->firstOrFail();
        $this->post(route($route, [$accessory, $issue]))->assertRedirect()->assertSessionHasNoErrors();
        WorkspaceContext::set($this->workspace->id);
        try {
            app(AccessoryController::class)->{$action}(Request::create('/', 'POST'), $accessory, $issue);
            $this->fail('A stale issue must not restore stock again.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }
        $this->assertSame(3, (int) $accessory->fresh()->available_quantity);
        $this->assertSame(0, (int) $accessory->fresh()->issued_quantity);
    }

    public static function accessoryReversals(): array
    {
        return [
            ['returnable', 'accessories.return-issue', 'returnIssue'],
            ['non_returnable', 'accessories.void-issue', 'voidIssue'],
        ];
    }

    public function test_inventory_history_and_approved_requests_require_permissions(): void
    {
        $accessory = Accessory::factory()->create(['workspace_id' => $this->workspace->id]);
        $consumable = Consumable::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->get(route('accessories.issue-history', $accessory))->assertForbidden();
        $this->get(route('consumables.history', $consumable))->assertForbidden();
        $this->get(route('item-requests.approved'))->assertForbidden();
        $this->workspace->owner->directPermissions()->attach(Permission::whereIn('slug', ['accessories.view', 'consumables.view', 'requests.view_all'])->pluck('id'), ['type' => 'grant']);
        $this->get(route('accessories.issue-history', $accessory))->assertOk();
        $this->get(route('consumables.history', $consumable))->assertOk();
        $this->get(route('item-requests.approved'))->assertOk();
    }

    public function test_maintenance_export_filters_and_displays_the_record_type(): void
    {
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->workspace->owner->directPermissions()->attach(Permission::whereIn('slug', ['maintenance.create', 'maintenance.view'])->pluck('id'), ['type' => 'grant']);
        $this->post(route('maintenance.store'), [
            'asset_id' => $asset->id, 'title' => 'Export repair', 'description' => 'Repair test',
            'type' => 'repair', 'priority' => 'low', 'start_date' => today()->toDateString(), 'status' => 'scheduled',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $response = $this->get(route('maintenance.export', ['format' => 'csv', 'type' => 'repair']))->assertOk()->assertDownload();
        $this->assertStringContainsString('Export repair', $response->streamedContent());
        $this->assertStringContainsString('Repair', $response->streamedContent());
    }

    public function test_location_transfer_requires_the_current_source_and_a_different_workspace_destination(): void
    {
        $this->workspace->owner->directPermissions()->attach(Permission::where('slug', 'locations.edit')->firstOrFail(), ['type' => 'grant']);
        $source = Location::factory()->create(['workspace_id' => $this->workspace->id]);
        $destination = Location::factory()->create(['workspace_id' => $this->workspace->id]);
        $foreign = Location::factory()->create(['workspace_id' => Workspace::factory()->create()->id]);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id, 'location_id' => $source->id]);
        $payload = [
            'transferable_type' => 'asset', 'transferable_id' => $asset->id, 'to_location_id' => $destination->id,
            'quantity' => 1, 'transfer_date' => today()->toDateString(),
        ];
        foreach ([$source->id, $foreign->id] as $invalidDestination) {
            $this->postJson(route('locations.transfer', $source), array_replace($payload, ['to_location_id' => $invalidDestination]))
                ->assertUnprocessable()->assertJsonValidationErrors('to_location_id');
        }
        $this->postJson(route('locations.transfer', $destination), array_replace($payload, ['to_location_id' => $source->id]))
            ->assertNotFound();
        $this->assertDatabaseCount('location_transfers', 0);
        $this->assertSame($source->id, $asset->fresh()->location_id);
        $this->post(route('locations.transfer', $source), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($destination->id, $asset->fresh()->location_id);
        $this->assertDatabaseCount('location_transfers', 1);
        $this->postJson(route('locations.transfer', $source), $payload)->assertNotFound();
        $this->assertDatabaseCount('location_transfers', 1);
    }
}
