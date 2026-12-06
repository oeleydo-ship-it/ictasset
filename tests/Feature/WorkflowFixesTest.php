<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\AccessoryIssue;
use App\Models\Asset;
use App\Models\Assignment;
use App\Models\Category;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\ConsumableTransaction;
use App\Models\Employee;
use App\Models\ItemRequest;
use App\Models\MaintenanceRecord;
use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\RequestItem;
use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseKey;
use App\Models\Workspace;
use App\Services\LicenseStatusService;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowFixesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Workspace $workspace;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        WorkspaceContext::forget();
        PlatformSetting::set('deployment_mode', 'saas');
        $this->seed(RbacSeeder::class);
        $this->workspace = Workspace::factory()->withOwner()->create();
        $this->workspace->owner->directPermissions()->attach(
            Permission::query()->pluck('id'),
            ['type' => 'grant']
        );
        $this->employee = Employee::factory()->create([
            'workspace_id' => $this->workspace->id,
            'user_id' => $this->workspace->owner_id,
            'status' => 'active',
        ]);
        $this->actingAs($this->workspace->owner);
    }

    protected function tearDown(): void
    {
        WorkspaceContext::forget();
        parent::tearDown();
    }

    public function test_public_disk_uses_relative_media_url(): void
    {
        $this->assertSame('/media', config('filesystems.disks.public.url'));
        $this->assertSame('/media/logos/test.png', Storage::disk('public')->url('logos/test.png'));
    }

    public function test_requests_pending_renders_type_badge_with_visible_text_bg_light(): void
    {
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $request = ItemRequest::factory()->create([
            'workspace_id' => $this->workspace->id,
            'requested_by' => $this->workspace->owner_id,
            'status' => 'submitted',
        ]);
        RequestItem::factory()->create([
            'request_id' => $request->id,
            'item_type' => 'asset',
            'item_id' => $asset->id,
            'quantity' => 1,
        ]);

        $response = $this->get(route('item-requests.pending'))->assertOk();
        $response->assertSee('text-bg-light border text-secondary', false);
        $response->assertDontSee('bg-outline-secondary', false);
        $response->assertSee('Asset');
    }

    public function test_all_zero_request_approval_sets_rejection_fields_instead_of_approved_by(): void
    {
        $accessory = Accessory::factory()->create(['workspace_id' => $this->workspace->id]);
        $request = ItemRequest::factory()->create([
            'workspace_id' => $this->workspace->id,
            'requested_by' => $this->workspace->owner_id,
            'status' => 'submitted',
        ]);
        $item = RequestItem::factory()->create([
            'request_id' => $request->id,
            'item_type' => 'accessory',
            'item_id' => $accessory->id,
            'quantity' => 2,
        ]);

        $this->post(route('item-requests.approve', $request), [
            'approved_quantities' => [
                $item->id => 0,
            ],
            'approval_notes' => 'Out of budget',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $fresh = $request->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertNull($fresh->approved_by);
        $this->assertNull($fresh->approved_at);
        $this->assertSame($this->workspace->owner_id, $fresh->rejected_by);
        $this->assertNotNull($fresh->rejected_at);
        $this->assertSame('Out of budget', $fresh->rejection_reason);
    }

    public function test_submitted_request_cannot_revert_to_draft_and_cancelled_request_rejects_comments(): void
    {
        $accessory = Accessory::factory()->create(['workspace_id' => $this->workspace->id]);
        $request = ItemRequest::factory()->create([
            'workspace_id' => $this->workspace->id,
            'requested_by' => $this->workspace->owner_id,
            'status' => 'submitted',
        ]);
        $item = RequestItem::factory()->create([
            'request_id' => $request->id,
            'item_type' => 'accessory',
            'item_id' => $accessory->id,
            'quantity' => 1,
        ]);

        $this->put(route('item-requests.update', $request), [
            'request_type' => 'accessory',
            'priority' => 'medium',
            'status' => 'draft',
            'items' => [
                [
                    'id' => $item->id,
                    'item_type' => 'accessory',
                    'item_id' => $accessory->id,
                    'quantity' => 1,
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('submitted', $request->fresh()->status);

        $request->update(['status' => 'cancelled']);

        $this->post(route('item-requests.comment', $request), [
            'comment' => 'Late note after cancel',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseCount('request_comments', 0);
    }

    public function test_soft_deleted_asset_renders_cleanly_on_assignments_and_maintenance_views(): void
    {
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $assignment = Assignment::create([
            'workspace_id' => $this->workspace->id,
            'asset_id' => $asset->id,
            'assignment_type' => 'employee',
            'employee_id' => $this->employee->id,
            'assigned_by' => $this->workspace->owner_id,
            'assigned_date' => today(),
            'status' => 'assigned',
        ]);
        $maintenance = MaintenanceRecord::create([
            'workspace_id' => $this->workspace->id,
            'asset_id' => $asset->id,
            'title' => 'Fan cleaning',
            'description' => 'Internal dust removal and fan check',
            'type' => 'cleaning',
            'priority' => 'low',
            'status' => 'completed',
            'start_date' => today(),
            'completion_date' => today(),
        ]);

        $asset->delete();

        $this->get(route('assignments.index'))->assertOk()->assertSee($asset->name);
        $this->get(route('assignments.show', $assignment))->assertOk()->assertSee($asset->name);
        $this->get(route('maintenance.index'))->assertOk()->assertSee($asset->name);
        $this->get(route('maintenance.show', $maintenance))->assertOk()->assertSee($asset->name);
    }

    public function test_assignment_receipt_pdf_renders_assigned_to_name_without_raw_html_tags(): void
    {
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);
        $assignment = Assignment::create([
            'workspace_id' => $this->workspace->id,
            'asset_id' => $asset->id,
            'assignment_type' => 'employee',
            'employee_id' => $this->employee->id,
            'assigned_by' => $this->workspace->owner_id,
            'assigned_date' => today(),
            'status' => 'assigned',
        ])->load(['asset.category', 'asset.brand', 'asset.assetModel', 'employee.department', 'department', 'location', 'assignedByUser']);

        $companyName = 'Acme Corp';
        $generatedAt = now();
        $html = view('assignments.receipt-pdf', compact('assignment', 'companyName', 'generatedAt'))->render();

        $this->assertStringContainsString(e($this->employee->name), $html);
        $this->assertStringNotContainsString('&lt;i class=', $html);
        $this->assertStringNotContainsString('bi-person', $html);
        $this->get(route('assignments.receipt', $assignment))->assertOk();
    }

    public function test_category_allow_assignment_unchecked_persists_false_and_circular_hierarchy_is_rejected(): void
    {
        $this->post(route('categories.store'), [
            'name' => 'Non-Assignable Hardware',
            'type' => 'asset',
            'status' => 'active',
            'allow_assignment' => '0',
            'allow_depreciation' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $parent = Category::where('name', 'Non-Assignable Hardware')->firstOrFail();
        $this->assertFalse((bool) $parent->allow_assignment);
        $this->assertFalse((bool) $parent->allow_depreciation);

        $child = Category::factory()->create([
            'workspace_id' => $this->workspace->id,
            'type' => 'asset',
            'parent_id' => $parent->id,
        ]);

        $this->put(route('categories.update', $parent), [
            'name' => $parent->name,
            'type' => 'asset',
            'parent_id' => $child->id,
            'status' => 'active',
            'allow_assignment' => '0',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_maintenance_warranty_claim_unchecks_cleanly_and_scheduled_record_does_not_trap_asset(): void
    {
        $asset = Asset::factory()->create([
            'workspace_id' => $this->workspace->id,
            'status' => 'available',
        ]);

        $this->post(route('maintenance.store'), [
            'asset_id' => $asset->id,
            'title' => 'Quarterly Preventive Service',
            'description' => 'Scheduled hardware inspection and cleaning',
            'type' => 'preventive',
            'priority' => 'low',
            'status' => 'scheduled',
            'start_date' => today()->addDays(7)->toDateString(),
            'warranty_claim' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $record = MaintenanceRecord::where('asset_id', $asset->id)->firstOrFail();
        $this->assertSame('available', $asset->fresh()->status);
        $this->assertTrue((bool) $record->warranty_claim);

        $this->put(route('maintenance.update', $record), [
            'asset_id' => $asset->id,
            'title' => 'Quarterly Preventive Service',
            'description' => 'Started hardware inspection and cleaning',
            'type' => 'preventive',
            'priority' => 'low',
            'status' => 'ongoing',
            'start_date' => today()->toDateString(),
            'warranty_claim' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertFalse((bool) $record->fresh()->warranty_claim);
        $this->assertSame('maintenance', $asset->fresh()->status);

        $this->post(route('maintenance.complete', $record), [
            'result' => 'fixed',
            'completion_date' => today()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('completed', $record->fresh()->status);
        $this->assertSame('available', $asset->fresh()->status);
    }

    public function test_license_multi_seat_keyless_assignment_is_blocked_and_primary_key_inherits_expiry_and_suspended_status(): void
    {
        $this->post(route('software-licenses.store'), [
            'name' => 'Design Suite Pro',
            'license_type' => 'volume',
            'assignment_type' => 'per_user',
            'total_seats' => 5,
            'expiry_date' => today()->addDays(60)->toDateString(),
            'license_key' => 'DES-KEY-001',
            'status' => 'active',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $license = SoftwareLicense::where('name', 'Design Suite Pro')->firstOrFail();
        $primaryKey = $license->keys()->firstOrFail();
        $this->assertNotNull($primaryKey->expiry_date);
        $this->assertSame($license->expiry_date->toDateString(), $primaryKey->expiry_date->toDateString());

        $keyOne = SoftwareLicenseKey::create([
            'workspace_id' => $this->workspace->id,
            'software_license_id' => $license->id,
            'license_key' => 'DES-KEY-002',
            'seats' => 1,
            'seats_used' => 0,
            'status' => 'active',
        ]);
        $primaryKey->update(['seats' => 1]);
        $license->update(['total_seats' => 2]);

        $this->postJson(route('software-licenses.assignments.store', $license), [
            'employee_id' => $this->employee->id,
            'seats_allocated' => 2,
            'assigned_date' => today()->toDateString(),
        ])->assertUnprocessable();

        $primaryKey->update(['status' => 'suspended']);
        $keyOne->update(['status' => 'suspended']);

        app(LicenseStatusService::class)->recalculateLicense($license);
        $this->assertSame('suspended', $license->fresh()->status);
    }

    public function test_accessory_damaged_serialized_return_and_inactive_issue_blocking(): void
    {
        $accessory = Accessory::factory()->serialized()->create([
            'workspace_id' => $this->workspace->id,
            'status' => 'active',
            'total_quantity' => 1,
            'available_quantity' => 1,
            'issued_quantity' => 0,
            'damaged_quantity' => 0,
        ]);
        $unit = $accessory->units()->firstOrFail();

        $this->post(route('accessories.issue', $accessory), [
            'issued_to_type' => 'employee',
            'issued_to_id' => $this->employee->id,
            'issued_at' => today()->toDateString(),
            'accessory_unit_id' => $unit->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $issue = AccessoryIssue::where('accessory_id', $accessory->id)->firstOrFail();

        $this->post(route('accessories.return-issue', [$accessory, $issue]), [
            'return_quantity' => 1,
            'condition_on_return' => 'damaged',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $accessory->refresh();
        $unit->refresh();
        $this->assertSame('damaged', $unit->status);
        $this->assertSame(0, (int) $accessory->available_quantity);
        $this->assertSame(1, (int) $accessory->damaged_quantity);
        $this->assertSame(0, (int) $accessory->issued_quantity);

        $inactive = Accessory::factory()->create([
            'workspace_id' => $this->workspace->id,
            'status' => 'inactive',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        $this->post(route('accessories.issue', $inactive), [
            'issued_to_type' => 'employee',
            'issued_to_id' => $this->employee->id,
            'issued_at' => today()->toDateString(),
            'quantity' => 1,
        ])->assertSessionHas('error');

        $this->assertSame(5, (int) $inactive->fresh()->available_quantity);
    }

    public function test_consumable_soft_deleted_employee_renders_cleanly_and_inactive_stock_out_is_blocked(): void
    {
        $consumable = Consumable::factory()->create([
            'workspace_id' => $this->workspace->id,
            'status' => 'active',
            'total_quantity' => 10,
            'available_quantity' => 10,
        ]);
        ConsumableTransaction::create([
            'consumable_id' => $consumable->id,
            'type' => 'in',
            'quantity' => 10,
            'notes' => 'Opening stock',
            'created_by' => $this->workspace->owner_id,
        ]);
        ConsumableTransaction::create([
            'consumable_id' => $consumable->id,
            'type' => 'out',
            'quantity' => 2,
            'employee_id' => $this->employee->id,
            'notes' => 'Issued to staff',
            'created_by' => $this->workspace->owner_id,
        ]);
        $consumable->update(['available_quantity' => 8]);

        $this->employee->delete();

        $this->get(route('consumables.show', $consumable))->assertOk()->assertSee($this->employee->name);
        $this->get(route('consumables.history', $consumable))->assertOk()->assertSee($this->employee->name);

        $inactive = Consumable::factory()->create([
            'workspace_id' => $this->workspace->id,
            'status' => 'inactive',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        $this->post(route('consumables.stock-out', $inactive), [
            'quantity' => 1,
            'department_id' => null,
            'employee_id' => $this->employee->id,
        ])->assertSessionHas('error');

        $this->assertSame(5, (int) $inactive->fresh()->available_quantity);
    }

    public function test_component_csv_export_works_and_inactive_component_install_is_blocked(): void
    {
        $active = Component::factory()->create([
            'workspace_id' => $this->workspace->id,
            'name' => 'NVMe SSD 1TB',
            'status' => 'active',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        $response = $this->get(route('components.index', ['export' => 'csv']))->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $inactive = Component::factory()->create([
            'workspace_id' => $this->workspace->id,
            'status' => 'inactive',
            'total_quantity' => 3,
            'available_quantity' => 3,
        ]);
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id]);

        $this->post(route('components.install', $inactive), [
            'asset_id' => $asset->id,
            'quantity' => 1,
        ])->assertSessionHas('error');

        $this->assertSame(3, (int) $inactive->fresh()->available_quantity);
        $this->assertDatabaseCount('component_installations', 0);
    }
}
