<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ItemRequest;
use App\Models\Location;
use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\SoftwareLicense;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceRules;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkspaceRelationshipValidationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        WorkspaceContext::forget();
        PlatformSetting::set('deployment_mode', 'saas');
        $this->seed(RbacSeeder::class);
    }

    protected function tearDown(): void
    {
        WorkspaceContext::forget();
        parent::tearDown();
    }

    #[DataProvider('relationshipFields')]
    public function test_forms_reject_foreign_related_records(string $route, string $permission, string $field, string $modelClass): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->create();
        $record = $modelClass::factory()->create(['workspace_id' => $other->id]);
        $workspace->owner->directPermissions()->attach(Permission::where('slug', $permission)->firstOrFail(), ['type' => 'grant']);
        $payload = [];
        Arr::set($payload, $field, $record->id);
        if (str_starts_with($field, 'items.')) {
            $payload['items'][0]['item_type'] = 'asset';
        }
        $this->actingAs($workspace->owner)->postJson(route($route), $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public static function relationshipFields(): array
    {
        return [
            ['employees.store', 'employees.create', 'department_id', Department::class],
            ['employees.store', 'employees.create', 'manager_id', Employee::class],
            ['admin.users.store', 'employees.create', 'employee_id', Employee::class],
            ['admin.teams.store', 'employees.create', 'location_id', Location::class],
            ['assets.store', 'assets.create', 'category_id', Category::class],
            ['assets.store', 'assets.create', 'asset_model_id', AssetModel::class],
            ['asset-models.store', 'models.create', 'brand_id', Brand::class],
            ['categories.store', 'categories.create', 'parent_id', Category::class],
            ['departments.store', 'departments.create', 'manager_id', Employee::class],
            ['locations.store', 'locations.create', 'parent_id', Location::class],
            ['assignments.store', 'assignments.create', 'asset_id', Asset::class],
            ['assignments.store', 'assignments.create', 'employee_id', Employee::class],
            ['maintenance.store', 'maintenance.create', 'asset_id', Asset::class],
            ['software-licenses.store', 'licenses.create', 'category_id', Category::class],
            ['accessories.store', 'accessories.create', 'brand_id', Brand::class],
            ['consumables.store', 'consumables.create', 'location_id', Location::class],
            ['components.store', 'components.create', 'model_id', AssetModel::class],
            ['item-requests.store', 'requests.create', 'items.0.category_id', Category::class],
            ['item-requests.store', 'requests.create', 'items.0.item_id', Asset::class],
        ];
    }

    public function test_rule_accepts_workspace_records_and_rejects_deleted_records_or_missing_context(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $category = Category::factory()->create(['workspace_id' => $workspace->id]);
        WorkspaceContext::set($workspace->id);
        $this->assertTrue(Validator::make(['id' => $category->id], ['id' => WorkspaceRules::exists(Category::class)])->passes());
        $this->assertTrue(Validator::make(['id' => $workspace->owner_id], ['id' => WorkspaceRules::exists(User::class)])->passes());
        $category->delete();
        $this->assertTrue(Validator::make(['id' => $category->id], ['id' => WorkspaceRules::exists(Category::class)])->fails());
        WorkspaceContext::forget();
        $this->assertTrue(Validator::make(['id' => $workspace->owner_id], ['id' => WorkspaceRules::exists(User::class)])->fails());
    }

    #[DataProvider('requestItemTypes')]
    public function test_request_item_creation_and_updates_accept_only_workspace_inventory(string $itemType, string $modelClass): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $item = $modelClass::factory()->create(['workspace_id' => $workspace->id]);
        $foreignItem = $modelClass::factory()->create(['workspace_id' => Workspace::factory()->create()->id]);
        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'requests.create')->firstOrFail(), ['type' => 'grant']);
        $payload = [
            'request_type' => $itemType,
            'priority' => 'medium',
            'status' => 'draft',
            'items' => [
                ['item_type' => $itemType, 'item_id' => $item->id, 'quantity' => 1],
                ['item_type' => $itemType, 'quantity' => 1],
            ],
        ];

        $this->actingAs($workspace->owner)->post(route('item-requests.store'), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $itemRequest = ItemRequest::where('requested_by', $workspace->owner_id)->firstOrFail();
        $this->assertCount(2, $itemRequest->items);
        $this->assertSame($item->id, $itemRequest->items->first()->item_id);

        foreach ($itemRequest->items as $index => $requestItem) {
            $payload['items'][$index]['id'] = $requestItem->id;
            $payload['items'][$index]['quantity'] = 2;
        }
        $this->put(route('item-requests.update', $itemRequest), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, (int) $itemRequest->items->first()->fresh()->quantity);

        $payload['items'][0]['item_id'] = $foreignItem->id;
        $this->postJson(route('item-requests.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.item_id');
        $this->putJson(route('item-requests.update', $itemRequest), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.item_id');
        $this->assertDatabaseCount('item_requests', 1);
        $this->assertSame($item->id, $itemRequest->items->first()->fresh()->item_id);
    }

    public static function requestItemTypes(): array
    {
        return [
            ['asset', Asset::class],
            ['accessory', Accessory::class],
            ['component', Component::class],
            ['consumable', Consumable::class],
        ];
    }

    public function test_accessory_issue_rejects_foreign_and_missing_targets(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $employee = Employee::factory()->create(['workspace_id' => Workspace::factory()->create()->id]);
        $accessory = Accessory::factory()->create(['workspace_id' => $workspace->id]);
        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'accessories.issue')->firstOrFail(), ['type' => 'grant']);
        foreach ([$employee->id, 999999] as $id) {
            $this->actingAs($workspace->owner)->postJson(route('accessories.issue', $accessory), [
                'issued_to_type' => 'employee', 'issued_to_id' => $id, 'issued_at' => today()->toDateString(), 'quantity' => 1,
            ])->assertUnprocessable()->assertJsonValidationErrors('issued_to_id');
        }
        $this->assertDatabaseCount('accessory_issues', 0);
        $this->assertSame(3, (int) $accessory->fresh()->available_quantity);
    }

    public function test_license_seat_rejects_foreign_target(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->withOwner()->create();
        $license = SoftwareLicense::factory()->create(['workspace_id' => $workspace->id]);
        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'licenses.assign')->firstOrFail(), ['type' => 'grant']);
        $this->actingAs($workspace->owner)->postJson(route('software-licenses.assignments.store', $license), [
            'assignment_target_type' => 'user', 'assignment_target_id' => $other->owner_id, 'seat_count' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('assignment_target_id');
        $this->assertDatabaseCount('software_license_assignments', 0);
    }
}
