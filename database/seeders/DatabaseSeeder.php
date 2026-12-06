<?php

namespace Database\Seeders;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\MaintenanceRecord;
use App\Models\Role;
use App\Models\SoftwareLicense;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $workspace = Workspace::query()->firstOrCreate(
            ['slug' => 'default'],
            [
                'name' => 'Default Workspace',
                'company_name' => 'ICT Asset',
                'status' => 'active',
                'timezone' => 'UTC',
                'currency' => 'USD',
            ]
        );

        WorkspaceContext::set($workspace->id);

        $admin = User::query()->firstOrNew(['email' => 'admin@ictasset.com']);
        if (! $admin->exists) {
            $admin->fill([
                'name' => 'Admin User',
                'password' => 'password',
                'role' => 'admin',
                'phone' => '+1 555-0100',
                'status' => 'active',
                'is_active' => true,
                'current_workspace_id' => $workspace->id,
            ])->forceFill(['is_platform_admin' => true])->save();
        }

        $itStaff = User::query()->firstOrCreate(
            ['email' => 'itstaff@ictasset.com'],
            [
                'name' => 'IT Staff User',
                'password' => 'password',
                'role' => 'it_staff',
                'phone' => '+1 555-0101',
                'status' => 'active',
                'is_active' => true,
                'current_workspace_id' => $workspace->id,
            ]
        );

        $empUser1 = User::query()->firstOrCreate(
            ['email' => 'john@ictasset.com'],
            [
                'name' => 'John Employee',
                'password' => 'password',
                'role' => 'employee',
                'phone' => '+1 555-0102',
                'status' => 'active',
                'is_active' => true,
                'current_workspace_id' => $workspace->id,
            ]
        );

        $empUser2 = User::query()->firstOrCreate(
            ['email' => 'sarah@ictasset.com'],
            [
                'name' => 'Sarah Employee',
                'password' => 'password',
                'role' => 'employee',
                'phone' => '+1 555-0103',
                'status' => 'active',
                'is_active' => true,
                'current_workspace_id' => $workspace->id,
            ]
        );

        foreach ([$admin, $itStaff, $empUser1, $empUser2] as $user) {
            $user->forceFill(['current_workspace_id' => $user->current_workspace_id ?: $workspace->id])->save();
            $user->workspaces()->syncWithoutDetaching([
                $workspace->id => ['role' => $user->role === 'admin' ? 'owner' : 'member'],
            ]);
        }

        $workspace->update(['owner_id' => $workspace->owner_id ?: $admin->id]);

        $deptIT = Department::query()->firstOrCreate(['name' => 'IT Department'], ['description' => 'Information Technology', 'status' => 'active']);
        $deptHR = Department::query()->firstOrCreate(['name' => 'Human Resources'], ['description' => 'HR Department', 'status' => 'active']);
        $deptFinance = Department::query()->firstOrCreate(['name' => 'Finance'], ['description' => 'Finance & Accounting', 'status' => 'active']);
        $deptMarketing = Department::query()->firstOrCreate(['name' => 'Marketing'], ['description' => 'Marketing & Sales', 'status' => 'active']);
        $deptOps = Department::query()->firstOrCreate(['name' => 'Operations'], ['description' => 'Operations & Logistics', 'status' => 'active']);

        $loc1 = Location::query()->firstOrCreate(['name' => 'Headquarters'], ['address' => '123 Main Street', 'building' => 'Building A', 'floor' => '1st Floor']);
        $loc2 = Location::query()->firstOrCreate(['name' => 'Branch Office'], ['address' => '456 Oak Avenue', 'building' => 'Building B', 'floor' => '2nd Floor']);
        $loc3 = Location::query()->firstOrCreate(['name' => 'Server Room'], ['address' => '123 Main Street', 'building' => 'Building A', 'floor' => 'Basement']);
        $loc4 = Location::query()->firstOrCreate(['name' => 'Warehouse'], ['address' => '789 Industrial Blvd', 'building' => 'Warehouse 1', 'floor' => 'Ground']);

        $catLaptop = Category::query()->firstOrCreate(['name' => 'Laptops'], ['description' => 'Portable computers', 'type' => 'asset']);
        $catDesktop = Category::query()->firstOrCreate(['name' => 'Desktops'], ['description' => 'Desktop computers', 'type' => 'asset']);
        $catMonitor = Category::query()->firstOrCreate(['name' => 'Monitors'], ['description' => 'Display monitors', 'type' => 'asset']);
        $catPrinter = Category::query()->firstOrCreate(['name' => 'Printers'], ['description' => 'Printers and scanners', 'type' => 'asset']);
        $catServer = Category::query()->firstOrCreate(['name' => 'Servers'], ['description' => 'Server hardware', 'type' => 'asset']);
        $catNetwork = Category::query()->firstOrCreate(['name' => 'Networking'], ['description' => 'Networking devices', 'type' => 'asset']);
        $catPhone = Category::query()->firstOrCreate(['name' => 'Phones'], ['description' => 'Mobile phones and tablets', 'type' => 'asset']);
        $catAccessory = Category::query()->firstOrCreate(['name' => 'Accessories'], ['description' => 'Computer accessories', 'type' => 'accessory']);
        $catSoftware = Category::query()->firstOrCreate(['name' => 'Software'], ['description' => 'Software licenses', 'type' => 'software']);

        $brandDell = Brand::query()->firstOrCreate(['name' => 'Dell'], ['website' => 'https://www.dell.com']);
        $brandHP = Brand::query()->firstOrCreate(['name' => 'HP'], ['website' => 'https://www.hp.com']);
        $brandLenovo = Brand::query()->firstOrCreate(['name' => 'Lenovo'], ['website' => 'https://www.lenovo.com']);
        $brandApple = Brand::query()->firstOrCreate(['name' => 'Apple'], ['website' => 'https://www.apple.com']);
        $brandCisco = Brand::query()->firstOrCreate(['name' => 'Cisco'], ['website' => 'https://www.cisco.com']);
        $brandSamsung = Brand::query()->firstOrCreate(['name' => 'Samsung'], ['website' => 'https://www.samsung.com']);
        Brand::query()->firstOrCreate(['name' => 'Logitech'], ['website' => 'https://www.logitech.com']);

        $modelLatitude = AssetModel::query()->firstOrCreate(['model_number' => 'LAT-5540'], ['name' => 'Latitude 5540', 'brand_id' => $brandDell->id, 'category_id' => $catLaptop->id]);
        $modelThinkPad = AssetModel::query()->firstOrCreate(['model_number' => 'TP-X1C'], ['name' => 'ThinkPad X1 Carbon', 'brand_id' => $brandLenovo->id, 'category_id' => $catLaptop->id]);
        $modelMacBook = AssetModel::query()->firstOrCreate(['model_number' => 'MBP-14'], ['name' => 'MacBook Pro 14"', 'brand_id' => $brandApple->id, 'category_id' => $catLaptop->id]);
        $modelOptiPlex = AssetModel::query()->firstOrCreate(['model_number' => 'OPT-7090'], ['name' => 'OptiPlex 7090', 'brand_id' => $brandDell->id, 'category_id' => $catDesktop->id]);
        $modelUltraSharp = AssetModel::query()->firstOrCreate(['model_number' => 'U2722D'], ['name' => 'UltraSharp U2722D', 'brand_id' => $brandDell->id, 'category_id' => $catMonitor->id]);
        $modelEliteBook = AssetModel::query()->firstOrCreate(['model_number' => 'EB-840'], ['name' => 'EliteBook 840', 'brand_id' => $brandHP->id, 'category_id' => $catLaptop->id]);

        $supplier1 = Supplier::query()->firstOrCreate(['name' => 'TechPro Supplies'], ['contact_person' => 'Mike Johnson', 'email' => 'mike@techpro.com', 'phone' => '+1 555-1000', 'address' => '100 Tech Park Drive']);
        $supplier2 = Supplier::query()->firstOrCreate(['name' => 'Office Solutions Inc'], ['contact_person' => 'Lisa Chen', 'email' => 'lisa@officesolutions.com', 'phone' => '+1 555-2000', 'address' => '200 Business Center']);
        $supplier3 = Supplier::query()->firstOrCreate(['name' => 'Digital World'], ['contact_person' => 'Robert Smith', 'email' => 'robert@digitalworld.com', 'phone' => '+1 555-3000', 'address' => '300 Digital Avenue']);

        $emp1 = Employee::query()->firstOrCreate(['employee_code' => 'EMP-001'], [
            'user_id' => $empUser1->id,
            'name' => 'John Employee',
            'email' => 'john@ictasset.com',
            'phone' => '+1 555-0102',
            'department_id' => $deptIT->id,
            'designation' => 'Software Developer',
            'location_id' => $loc1->id,
            'joining_date' => '2023-01-15',
            'status' => 'active',
        ]);
        $emp2 = Employee::query()->firstOrCreate(['employee_code' => 'EMP-002'], [
            'user_id' => $empUser2->id,
            'name' => 'Sarah Employee',
            'email' => 'sarah@ictasset.com',
            'phone' => '+1 555-0103',
            'department_id' => $deptHR->id,
            'designation' => 'HR Manager',
            'location_id' => $loc1->id,
            'joining_date' => '2023-03-01',
            'status' => 'active',
        ]);
        Employee::query()->firstOrCreate(['employee_code' => 'EMP-003'], [
            'name' => 'David Williams',
            'email' => 'david@company.com',
            'phone' => '+1 555-0104',
            'department_id' => $deptFinance->id,
            'designation' => 'Financial Analyst',
            'location_id' => $loc2->id,
            'joining_date' => '2023-06-10',
            'status' => 'active',
        ]);
        $emp4 = Employee::query()->firstOrCreate(['employee_code' => 'EMP-004'], [
            'name' => 'Emily Davis',
            'email' => 'emily@company.com',
            'phone' => '+1 555-0105',
            'department_id' => $deptMarketing->id,
            'designation' => 'Marketing Specialist',
            'location_id' => $loc1->id,
            'joining_date' => '2023-09-20',
            'status' => 'active',
        ]);

        $assets = [
            ['asset_code' => 'AST-000001', 'name' => 'Dell Latitude 5540 Laptop', 'category_id' => $catLaptop->id, 'brand_id' => $brandDell->id, 'asset_model_id' => $modelLatitude->id, 'serial_number' => 'DL5540-001', 'purchase_date' => '2024-01-15', 'purchase_cost' => 1299.99, 'supplier_id' => $supplier1->id, 'warranty_start' => '2024-01-15', 'warranty_end' => '2027-01-15', 'status' => 'assigned', 'condition' => 'good', 'location_id' => $loc1->id, 'department_id' => $deptIT->id, 'depreciation_rate' => 20],
            ['asset_code' => 'AST-000002', 'name' => 'ThinkPad X1 Carbon Laptop', 'category_id' => $catLaptop->id, 'brand_id' => $brandLenovo->id, 'asset_model_id' => $modelThinkPad->id, 'serial_number' => 'LNV-X1C-002', 'purchase_date' => '2024-02-01', 'purchase_cost' => 1599.99, 'supplier_id' => $supplier1->id, 'warranty_start' => '2024-02-01', 'warranty_end' => '2027-02-01', 'status' => 'available', 'condition' => 'new', 'location_id' => $loc1->id, 'department_id' => $deptIT->id, 'depreciation_rate' => 20],
            ['asset_code' => 'AST-000003', 'name' => 'MacBook Pro 14"', 'category_id' => $catLaptop->id, 'brand_id' => $brandApple->id, 'asset_model_id' => $modelMacBook->id, 'serial_number' => 'APL-MBP-003', 'purchase_date' => '2024-03-10', 'purchase_cost' => 2499.99, 'supplier_id' => $supplier2->id, 'warranty_start' => '2024-03-10', 'warranty_end' => '2025-03-10', 'status' => 'assigned', 'condition' => 'good', 'location_id' => $loc1->id, 'department_id' => $deptMarketing->id, 'depreciation_rate' => 25],
            ['asset_code' => 'AST-000004', 'name' => 'Dell OptiPlex 7090 Desktop', 'category_id' => $catDesktop->id, 'brand_id' => $brandDell->id, 'asset_model_id' => $modelOptiPlex->id, 'serial_number' => 'DL-OPT-004', 'purchase_date' => '2023-11-20', 'purchase_cost' => 899.99, 'supplier_id' => $supplier1->id, 'warranty_start' => '2023-11-20', 'warranty_end' => '2026-11-20', 'status' => 'available', 'condition' => 'good', 'location_id' => $loc2->id, 'department_id' => $deptFinance->id, 'depreciation_rate' => 20],
            ['asset_code' => 'AST-000005', 'name' => 'Dell UltraSharp Monitor 27"', 'category_id' => $catMonitor->id, 'brand_id' => $brandDell->id, 'asset_model_id' => $modelUltraSharp->id, 'serial_number' => 'DL-MON-005', 'purchase_date' => '2024-01-15', 'purchase_cost' => 449.99, 'supplier_id' => $supplier1->id, 'warranty_start' => '2024-01-15', 'warranty_end' => '2027-01-15', 'status' => 'assigned', 'condition' => 'new', 'location_id' => $loc1->id, 'department_id' => $deptIT->id, 'depreciation_rate' => 15],
            ['asset_code' => 'AST-000006', 'name' => 'HP EliteBook 840 Laptop', 'category_id' => $catLaptop->id, 'brand_id' => $brandHP->id, 'asset_model_id' => $modelEliteBook->id, 'serial_number' => 'HP-EB-006', 'purchase_date' => '2023-06-01', 'purchase_cost' => 1199.99, 'supplier_id' => $supplier2->id, 'warranty_start' => '2023-06-01', 'warranty_end' => '2026-06-01', 'status' => 'maintenance', 'condition' => 'fair', 'location_id' => $loc1->id, 'department_id' => $deptHR->id, 'depreciation_rate' => 20],
            ['asset_code' => 'AST-000007', 'name' => 'Cisco Catalyst Switch', 'category_id' => $catNetwork->id, 'brand_id' => $brandCisco->id, 'serial_number' => 'CSC-SW-007', 'purchase_date' => '2023-08-15', 'purchase_cost' => 2899.99, 'supplier_id' => $supplier3->id, 'warranty_start' => '2023-08-15', 'warranty_end' => '2026-08-15', 'status' => 'available', 'condition' => 'good', 'location_id' => $loc3->id, 'department_id' => $deptIT->id, 'depreciation_rate' => 15],
            ['asset_code' => 'AST-000008', 'name' => 'HP LaserJet Pro Printer', 'category_id' => $catPrinter->id, 'brand_id' => $brandHP->id, 'serial_number' => 'HP-PRN-008', 'purchase_date' => '2024-04-01', 'purchase_cost' => 549.99, 'supplier_id' => $supplier2->id, 'warranty_start' => '2024-04-01', 'warranty_end' => '2026-04-01', 'status' => 'available', 'condition' => 'new', 'location_id' => $loc1->id, 'department_id' => $deptOps->id, 'depreciation_rate' => 20],
            ['asset_code' => 'AST-000009', 'name' => 'Samsung Galaxy S24', 'category_id' => $catPhone->id, 'brand_id' => $brandSamsung->id, 'serial_number' => 'SAM-S24-009', 'purchase_date' => '2024-05-15', 'purchase_cost' => 799.99, 'supplier_id' => $supplier3->id, 'warranty_start' => '2024-05-15', 'warranty_end' => '2026-05-15', 'status' => 'disposed', 'condition' => 'damaged', 'location_id' => $loc1->id, 'department_id' => $deptMarketing->id, 'depreciation_rate' => 30],
            ['asset_code' => 'AST-000010', 'name' => 'Dell PowerEdge R750 Server', 'category_id' => $catServer->id, 'brand_id' => $brandDell->id, 'serial_number' => 'DL-SVR-010', 'purchase_date' => '2023-03-01', 'purchase_cost' => 8999.99, 'supplier_id' => $supplier1->id, 'warranty_start' => '2023-03-01', 'warranty_end' => '2026-03-01', 'status' => 'available', 'condition' => 'good', 'location_id' => $loc3->id, 'department_id' => $deptIT->id, 'depreciation_rate' => 15],
        ];

        foreach ($assets as $assetData) {
            Asset::query()->firstOrCreate(['asset_code' => $assetData['asset_code']], $assetData);
        }

        $asset1 = Asset::query()->where('asset_code', 'AST-000001')->first();
        $asset3 = Asset::query()->where('asset_code', 'AST-000003')->first();
        $asset5 = Asset::query()->where('asset_code', 'AST-000005')->first();
        $asset6 = Asset::query()->where('asset_code', 'AST-000006')->first();

        if ($asset1) {
            Assignment::query()->firstOrCreate(
                ['asset_id' => $asset1->id, 'employee_id' => $emp1->id, 'status' => 'assigned'],
                ['assigned_by' => $admin->id, 'assigned_date' => '2024-01-20', 'notes' => 'Primary work laptop']
            );
        }
        if ($asset3) {
            Assignment::query()->firstOrCreate(
                ['asset_id' => $asset3->id, 'employee_id' => $emp4->id, 'status' => 'assigned'],
                ['assigned_by' => $admin->id, 'assigned_date' => '2024-03-15', 'notes' => 'Marketing team laptop']
            );
        }
        if ($asset5) {
            Assignment::query()->firstOrCreate(
                ['asset_id' => $asset5->id, 'employee_id' => $emp1->id, 'status' => 'assigned'],
                ['assigned_by' => $admin->id, 'assigned_date' => '2024-01-20', 'notes' => 'External monitor for developer']
            );
        }

        if ($asset6 && ! MaintenanceRecord::query()->where('asset_id', $asset6->id)->exists()) {
            MaintenanceRecord::query()->create([
                'asset_id' => $asset6->id,
                'type' => 'corrective',
                'description' => 'Screen flickering issue - needs display replacement',
                'service_provider' => 'HP Service Center',
                'cost' => 350.00,
                'start_date' => '2024-06-01',
                'status' => 'ongoing',
                'created_by' => $itStaff->id,
            ]);
        }

        SoftwareLicense::query()->firstOrCreate(['name' => 'Microsoft Office 365'], [
            'category_id' => $catSoftware->id,
            'publisher' => 'Microsoft',
            'license_key' => 'XXXXX-XXXXX-XXXXX-XXXXX-MS365',
            'total_seats' => 50,
            'used_seats' => 0,
            'reserved_seats' => 0,
            'revoked_seats' => 0,
            'status' => 'active',
            'compliance_status' => 'compliant',
            'purchase_date' => '2024-01-01',
            'activation_date' => '2024-01-01',
            'expiry_date' => '2025-01-01',
            'renewal_due_date' => '2025-01-01',
            'license_type' => 'subscription',
            'assignment_type' => 'per_user',
            'billing_cycle' => 'yearly',
            'cost' => 5000.00,
            'currency' => 'USD',
            'version' => '365 Business',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        SoftwareLicense::query()->firstOrCreate(['name' => 'Adobe Creative Cloud'], [
            'category_id' => $catSoftware->id,
            'publisher' => 'Adobe',
            'license_key' => 'XXXXX-XXXXX-XXXXX-XXXXX-ADOBE',
            'total_seats' => 10,
            'used_seats' => 0,
            'reserved_seats' => 0,
            'revoked_seats' => 0,
            'status' => 'active',
            'compliance_status' => 'compliant',
            'purchase_date' => '2024-03-01',
            'activation_date' => '2024-03-01',
            'expiry_date' => '2025-03-01',
            'renewal_due_date' => '2025-03-01',
            'license_type' => 'subscription',
            'assignment_type' => 'per_user',
            'billing_cycle' => 'yearly',
            'cost' => 3600.00,
            'currency' => 'USD',
            'version' => 'CC 2024',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        SoftwareLicense::query()->firstOrCreate(['name' => 'Windows 11 Pro'], [
            'category_id' => $catSoftware->id,
            'publisher' => 'Microsoft',
            'license_key' => 'XXXXX-XXXXX-XXXXX-XXXXX-WIN11',
            'total_seats' => 100,
            'used_seats' => 0,
            'reserved_seats' => 0,
            'revoked_seats' => 0,
            'status' => 'active',
            'compliance_status' => 'compliant',
            'purchase_date' => '2023-06-01',
            'activation_date' => '2023-06-01',
            'expiry_date' => '2026-06-01',
            'renewal_due_date' => '2026-06-01',
            'license_type' => 'volume',
            'assignment_type' => 'per_device',
            'billing_cycle' => 'one_time',
            'cost' => 15000.00,
            'currency' => 'USD',
            'version' => '11 Pro',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        foreach ([
            ['name' => 'Wireless Mouse', 'total_quantity' => 50, 'available_quantity' => 35, 'min_stock_level' => 10, 'unit_price' => 29.99],
            ['name' => 'USB Keyboard', 'total_quantity' => 40, 'available_quantity' => 28, 'min_stock_level' => 10, 'unit_price' => 24.99],
            ['name' => 'HDMI Cable', 'total_quantity' => 30, 'available_quantity' => 5, 'min_stock_level' => 10, 'unit_price' => 12.99],
            ['name' => 'USB-C Adapter', 'total_quantity' => 25, 'available_quantity' => 3, 'min_stock_level' => 5, 'unit_price' => 34.99],
            ['name' => 'Laptop Bag', 'total_quantity' => 20, 'available_quantity' => 12, 'min_stock_level' => 5, 'unit_price' => 49.99],
            ['name' => 'Webcam HD', 'total_quantity' => 15, 'available_quantity' => 8, 'min_stock_level' => 5, 'unit_price' => 59.99],
        ] as $accessory) {
            Accessory::query()->firstOrCreate(
                ['name' => $accessory['name']],
                $accessory + ['category_id' => $catAccessory->id, 'location_id' => $loc4->id, 'status' => 'active']
            );
        }

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'seeded',
            'model_type' => 'System',
            'description' => 'Database seeded with sample data',
            'ip_address' => '127.0.0.1',
        ]);

        $this->call(RbacSeeder::class);
        $this->call(SaasSeeder::class);

        foreach ([$admin, $itStaff, $empUser1, $empUser2] as $user) {
            $slug = match ($user->role) {
                'admin' => $user->is_platform_admin ? 'super-admin' : 'admin',
                'it_staff' => 'technician',
                default => 'employee',
            };

            $role = Role::query()->where('slug', $slug)->first();

            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
        }

        WorkspaceContext::forget();
    }
}
