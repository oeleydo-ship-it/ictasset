<?php

use App\Http\Controllers\AccessoryController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\UpdateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkspaceInvitationController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetModelController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SetupAdminController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ComponentController;
use App\Http\Controllers\ConsumableController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\InvitationAcceptController;
use App\Http\Controllers\ItemRequestController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SoftwareLicenseController;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SuperAdmin\ContactMessageController as SuperAdminContactMessageController;
use App\Http\Controllers\SuperAdmin\CouponController as SuperAdminCouponController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\InvoiceController as SuperAdminInvoiceController;
use App\Http\Controllers\SuperAdmin\PaymentGatewayController as SuperAdminPaymentGatewayController;
use App\Http\Controllers\SuperAdmin\PlanController as SuperAdminPlanController;
use App\Http\Controllers\SuperAdmin\SaasPageController as SuperAdminSaasPageController;
use App\Http\Controllers\SuperAdmin\SettingController as SuperAdminSettingController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use App\Http\Controllers\SuperAdmin\WorkspaceController as SuperAdminWorkspaceController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WorkspaceSwitcherController;
use Illuminate\Support\Facades\Route;

// --- Installer Routes (no auth, no middleware) ---
Route::prefix('install')->middleware('installed')->group(function () {
    Route::get('/', [InstallerController::class, 'index'])->name('install.index');
    Route::get('/requirements', [InstallerController::class, 'requirements'])->name('install.requirements');
    Route::get('/database', [InstallerController::class, 'database'])->name('install.database');
    Route::post('/database/test', [InstallerController::class, 'testDatabase'])->name('install.database.test');
    Route::post('/database', [InstallerController::class, 'saveDatabase'])->name('install.database.save');
    Route::get('/migration', [InstallerController::class, 'migration'])->name('install.migration');
    Route::post('/migration', [InstallerController::class, 'runMigration'])->name('install.migration.run');
    Route::get('/admin', [InstallerController::class, 'admin'])->name('install.admin');
    Route::post('/admin', [InstallerController::class, 'createAdmin'])->name('install.admin.create');
    Route::get('/complete', [InstallerController::class, 'complete'])->name('install.complete');
});

// --- Storage Fallback Route ---
// Serves files from storage/app/public through /media URLs so uploads keep
// working even when public/storage cannot be exposed as a symlink.
// Always register this BEFORE the auth middleware group.
Route::get('/media/{path}', [StorageController::class, 'serve'])
    ->where('path', '.*')
    ->name('media.serve');

Route::middleware(['installed'])->group(function () {
    Route::get('/', [LandingController::class, 'index'])->name('home');
    Route::get('/about', [LandingController::class, 'about'])->name('saas.about');
    Route::get('/features', [LandingController::class, 'features'])->name('saas.features');
    Route::get('/plans', [LandingController::class, 'plans'])->name('saas.plans');
    Route::get('/contact', [LandingController::class, 'contact'])->name('saas.contact');
    Route::post('/contact', [LandingController::class, 'submitContact'])->middleware('throttle:10,1')->name('saas.contact.submit');
    Route::get('/policies', [LandingController::class, 'policies'])->name('saas.policies');
    Route::get('/policies/{slug}', [LandingController::class, 'policy'])->name('saas.policies.show');
    Route::get('/terms', [LandingController::class, 'terms'])->name('saas.terms');

    // --- Auth Routes ---
    Route::get('/setup', [SetupAdminController::class, 'show'])->name('setup.admin');
    Route::post('/setup', [SetupAdminController::class, 'store'])->middleware('throttle:10,1')->name('setup.admin.store');
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:10,1');

    // --- Password Reset Routes ---
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:10,1')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');

    // --- Workspace Member Invitations (Public token acceptance) ---
    Route::get('invitations/{token}', [InvitationAcceptController::class, 'show'])->name('invitations.show');
    Route::post('invitations/{token}', [InvitationAcceptController::class, 'accept'])->middleware('throttle:10,1')->name('invitations.accept');

    Route::middleware(['auth', 'workspace'])->group(function () {
        Route::middleware(['platform.admin'])->prefix('superadmin')->name('superadmin.')->group(function () {
            Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
            Route::resource('workspaces', SuperAdminWorkspaceController::class);
            Route::patch('workspaces/{workspace}/status', [SuperAdminWorkspaceController::class, 'changeStatus'])->name('workspaces.status');
            Route::post('workspaces/{workspace}/impersonate', [SuperAdminWorkspaceController::class, 'impersonate'])->name('workspaces.impersonate');
            Route::resource('users', SuperAdminUserController::class)->except(['show']);
            Route::resource('plans', SuperAdminPlanController::class)->except(['show']);
            Route::resource('coupons', SuperAdminCouponController::class)->except(['show']);
            Route::get('invoices', [SuperAdminInvoiceController::class, 'index'])->name('invoices.index');
            Route::get('invoices/{invoice}', [SuperAdminInvoiceController::class, 'show'])->name('invoices.show');
            Route::get('invoices/{invoice}/pdf', [SuperAdminInvoiceController::class, 'pdf'])->name('invoices.pdf');
            Route::patch('invoices/{invoice}/mark-paid', [SuperAdminInvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
            Route::patch('invoices/{invoice}/cancel', [SuperAdminInvoiceController::class, 'cancel'])->name('invoices.cancel');
            Route::patch('invoices/{invoice}/refund', [SuperAdminInvoiceController::class, 'refund'])->name('invoices.refund');
            Route::get('settings/general', [SuperAdminSettingController::class, 'general'])->name('settings.general');
            Route::put('settings/general', [SuperAdminSettingController::class, 'updateGeneral'])->name('settings.general.update');
            Route::get('settings/smtp', [SuperAdminSettingController::class, 'smtp'])->name('settings.smtp');
            Route::put('settings/smtp', [SuperAdminSettingController::class, 'updateSmtp'])->name('settings.smtp.update');
            Route::post('settings/smtp/test', [SuperAdminSettingController::class, 'testSmtp'])->name('settings.smtp.test');
            Route::get('settings/payments', [SuperAdminPaymentGatewayController::class, 'index'])->name('settings.payments');
            Route::put('settings/payments/{paymentGateway}', [SuperAdminPaymentGatewayController::class, 'update'])->name('settings.payments.update');
            Route::get('settings/templates', [SuperAdminSettingController::class, 'templates'])->name('settings.templates');
            Route::put('settings/templates/{emailTemplate}', [SuperAdminSettingController::class, 'updateTemplate'])->name('settings.templates.update');

            Route::get('pages', [SuperAdminSaasPageController::class, 'index'])->name('pages.index');
            Route::get('pages/create', [SuperAdminSaasPageController::class, 'create'])->name('pages.create');
            Route::post('pages', [SuperAdminSaasPageController::class, 'store'])->name('pages.store');
            Route::get('pages/{saasPage}/edit', [SuperAdminSaasPageController::class, 'edit'])->name('pages.edit');
            Route::put('pages/{saasPage}', [SuperAdminSaasPageController::class, 'update'])->name('pages.update');
            Route::post('pages/{saasPage}/reset', [SuperAdminSaasPageController::class, 'reset'])->name('pages.reset');
            Route::delete('pages/{saasPage}', [SuperAdminSaasPageController::class, 'destroy'])->name('pages.destroy');

            Route::get('support-messages', [SuperAdminContactMessageController::class, 'index'])->name('support-messages.index');
            Route::get('support-messages/{contactMessage}', [SuperAdminContactMessageController::class, 'show'])->name('support-messages.show');
            Route::patch('support-messages/{contactMessage}', [SuperAdminContactMessageController::class, 'update'])->name('support-messages.update');
            Route::delete('support-messages/{contactMessage}', [SuperAdminContactMessageController::class, 'destroy'])->name('support-messages.destroy');
        });

        Route::post('workspaces/{workspace}/switch', [WorkspaceSwitcherController::class, 'switch'])->name('workspaces.switch');

        Route::middleware(['role:admin'])->group(function () {
            Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
            Route::post('billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
            Route::post('billing/cancel', [BillingController::class, 'cancelSubscription'])->name('billing.cancel');
            Route::post('billing/coupon-preview', [BillingController::class, 'couponPreview'])->name('billing.coupon-preview');
            Route::get('billing/invoices/{invoice}/pdf', [BillingController::class, 'invoicePdf'])->name('billing.invoices.pdf');
            Route::get('billing/stripe/success', [StripeWebhookController::class, 'success'])->name('billing.stripe.success');
            Route::get('billing/stripe/cancel', [StripeWebhookController::class, 'cancel'])->name('billing.stripe.cancel');
        });
        Route::post('impersonation/stop', [ImpersonationController::class, 'stop'])->name('impersonation.stop');
    });

    Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

    // --- Authenticated Routes ---
    Route::middleware(['auth', 'workspace', 'workspace.active'])->group(function () {

        // Dashboard & Global Search
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/search', SearchController::class)->name('global.search');

        // --- Resource Routes (protected by controller-level RBAC permission middleware) ---

        // Assets (static bulk/scan routes before resource)
        Route::middleware('feature:qr_scan')->group(function () {
            Route::get('assets/scan', [AssetController::class, 'scan'])->name('assets.scan');
            Route::get('assets/scan/lookup', [AssetController::class, 'scanLookup'])->name('assets.scan.lookup');
            Route::get('assets/bulk-print-labels', [AssetController::class, 'bulkPrintLabels'])->name('assets.bulk-print-labels');
        });
        Route::post('assets/bulk-action', [AssetController::class, 'bulkAction'])->name('assets.bulk-action');
        Route::resource('assets', AssetController::class);
        Route::post('assets/{asset}/duplicate', [AssetController::class, 'duplicate'])->name('assets.duplicate');
        Route::middleware('feature:qr_scan')->group(function () {
            Route::get('assets/{asset}/qrcode', [AssetController::class, 'qrcode'])->name('assets.qrcode');
            Route::get('assets/{asset}/print-label', [AssetController::class, 'printLabel'])->name('assets.print-label');
        });
        Route::post('assets/{asset}/assign', [AssetController::class, 'assign'])->name('assets.assign');
        Route::post('assets/{asset}/return', [AssetController::class, 'returnAsset'])->name('assets.return');
        Route::post('assets/{asset}/transfer', [AssetController::class, 'transfer'])->name('assets.transfer');
        Route::post('assets/{asset}/maintenance', [AssetController::class, 'startMaintenance'])->name('assets.maintenance');
        Route::patch('assets/{asset}/retire', [AssetController::class, 'retire'])->name('assets.retire');
        Route::patch('assets/{asset}/dispose', [AssetController::class, 'dispose'])->name('assets.dispose');
        Route::post('assets/{asset}/upload-document', [AssetController::class, 'uploadDocument'])->name('assets.upload-document');
        Route::post('assets/{asset}/record-audit', [AssetController::class, 'recordAudit'])->name('assets.record-audit');
        Route::post('assets/{asset}/link-accessory', [AssetController::class, 'linkAccessory'])->name('assets.link-accessory');

        // Categories, Brands, Models, Departments, Locations, Suppliers
        Route::resource('categories', CategoryController::class);
        Route::resource('brands', BrandController::class);
        Route::resource('asset-models', AssetModelController::class);
        Route::get('api/models-by-brand', [AssetModelController::class, 'getByBrand'])->name('api.models-by-brand');
        Route::get('api/model-defaults/{asset_model}', [AssetModelController::class, 'getDefaults'])->name('api.model-defaults');
        Route::get('api/resolve-asset-defaults', [AssetController::class, 'resolveDefaults'])->name('api.resolve-asset-defaults');
        Route::resource('departments', DepartmentController::class);
        Route::resource('locations', LocationController::class);
        Route::post('locations/{location}/transfer', [LocationController::class, 'transfer'])->name('locations.transfer');
        Route::patch('locations/{location}/archive', [LocationController::class, 'archive'])->name('locations.archive');
        Route::resource('suppliers', SupplierController::class);

        // Employees
        Route::resource('employees', EmployeeController::class);

        // Assignments
        Route::resource('assignments', AssignmentController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('assignments/{assignment}/receipt', [AssignmentController::class, 'receipt'])->middleware('feature:handover_pdf')->name('assignments.receipt');
        Route::patch('assignments/{assignment}/return', [AssignmentController::class, 'returnAsset'])->name('assignments.return');
        Route::post('assignments/{assignment}/transfer', [AssignmentController::class, 'transfer'])->name('assignments.transfer');
        Route::post('assignments/bulk-assign', [AssignmentController::class, 'bulkAssign'])->name('assignments.bulk-assign');
        Route::post('assignments/bulk-return', [AssignmentController::class, 'bulkReturn'])->name('assignments.bulk-return');
        Route::get('assignments/lookup/employee/{employee}', [AssignmentController::class, 'lookupEmployee'])->name('assignments.lookup.employee');
        Route::get('assignments/lookup/department/{department}', [AssignmentController::class, 'lookupDepartment'])->name('assignments.lookup.department');

        // Maintenance
        Route::middleware('feature:maintenance')->group(function () {
            Route::resource('maintenance', MaintenanceController::class);
            Route::post('maintenance/{maintenance}/complete', [MaintenanceController::class, 'complete'])->name('maintenance.complete');
        });

        // Software Licenses
        Route::middleware('feature:software_licenses')->group(function () {
            Route::resource('software-licenses', SoftwareLicenseController::class);
            Route::post('software-licenses/{software_license}/keys', [SoftwareLicenseController::class, 'storeKey'])->name('software-licenses.keys.store');
            Route::patch('software-licenses/{software_license}/keys/{key}', [SoftwareLicenseController::class, 'updateKey'])->name('software-licenses.keys.update');
            Route::delete('software-licenses/{software_license}/keys/{key}', [SoftwareLicenseController::class, 'destroyKey'])->name('software-licenses.keys.destroy');
            Route::post('software-licenses/{software_license}/keys/{key}/renew', [SoftwareLicenseController::class, 'renewKey'])->name('software-licenses.keys.renew');
            Route::post('software-licenses/{software_license}/assignments', [SoftwareLicenseController::class, 'assignSeat'])->name('software-licenses.assignments.store');
            Route::patch('software-licenses/{software_license}/assignments/{assignment}/revoke', [SoftwareLicenseController::class, 'revokeSeat'])->name('software-licenses.assignments.revoke');
            Route::post('software-licenses/{software_license}/renewals', [SoftwareLicenseController::class, 'storeRenewal'])->name('software-licenses.renewals.store');
            Route::post('software-licenses/{software_license}/audits', [SoftwareLicenseController::class, 'storeAudit'])->name('software-licenses.audits.store');
        });

        // Accessories
        Route::middleware('feature:accessories')->group(function () {
            Route::resource('accessories', AccessoryController::class);
            Route::post('accessories/{accessory}/stock-in', [AccessoryController::class, 'stockIn'])->name('accessories.stock-in');
            Route::post('accessories/{accessory}/adjust', [AccessoryController::class, 'stockAdjust'])->name('accessories.adjust');
            Route::post('accessories/{accessory}/issue', [AccessoryController::class, 'issue'])->name('accessories.issue');
            Route::post('accessories/{accessory}/issues/{issue}/return', [AccessoryController::class, 'returnIssue'])->name('accessories.return-issue');
            Route::post('accessories/{accessory}/issues/{issue}/void', [AccessoryController::class, 'voidIssue'])->name('accessories.void-issue');
            Route::get('accessories/{accessory}/manage-units', [AccessoryController::class, 'manageUnits'])->name('accessories.manage-units');
            Route::post('accessories/{accessory}/add-unit', [AccessoryController::class, 'addUnit'])->name('accessories.add-unit');
            Route::put('accessories/{accessory}/units/{unit}', [AccessoryController::class, 'updateUnit'])->name('accessories.update-unit');
            Route::delete('accessories/{accessory}/units/{unit}', [AccessoryController::class, 'deleteUnit'])->name('accessories.delete-unit');
            Route::get('accessories/{accessory}/issues', [AccessoryController::class, 'issueHistory'])->name('accessories.issue-history');
            Route::get('accessories/{accessory}/history', [AccessoryController::class, 'history'])->name('accessories.history');
        });

        // Consumables
        Route::middleware('feature:consumables')->group(function () {
            Route::resource('consumables', ConsumableController::class);
            Route::get('consumables/{consumable}/history', [ConsumableController::class, 'history'])->name('consumables.history');
            Route::post('consumables/{consumable}/stock-in', [ConsumableController::class, 'stockIn'])->name('consumables.stock-in');
            Route::post('consumables/{consumable}/stock-out', [ConsumableController::class, 'stockOut'])->name('consumables.stock-out');
            Route::post('consumables/{consumable}/stock-adjust', [ConsumableController::class, 'stockAdjust'])->name('consumables.stock-adjust');
        });

        // Components
        Route::middleware('feature:components')->group(function () {
            Route::resource('components', ComponentController::class);
            Route::post('components/{component}/stock-in', [ComponentController::class, 'stockIn'])->name('components.stock-in');
            Route::post('components/{component}/stock-adjust', [ComponentController::class, 'stockAdjust'])->name('components.stock-adjust');
            Route::post('components/{component}/install', [ComponentController::class, 'install'])->name('components.install');
            Route::post('components/{component}/remove', [ComponentController::class, 'remove'])->name('components.remove');
            Route::post('components/{component}/replace', [ComponentController::class, 'replace'])->name('components.replace');
            Route::post('components/{component}/add-unit', [ComponentController::class, 'addUnit'])->name('components.add-unit');
            Route::get('components/{component}/history', [ComponentController::class, 'history'])->name('components.history');
        });

        Route::get('assets/{asset}/assignments', [AssetController::class, 'assignmentHistory'])->middleware('permission:assets.view')->name('assets.assignment-history');

        // Exports
        Route::middleware('feature:exports')->group(function () {
            Route::get('assets/export/{format}', [AssetController::class, 'export'])->middleware('permission:assets.view')->name('assets.export');
            Route::get('accessories/export/{format}', [AccessoryController::class, 'export'])->middleware(['permission:accessories.view', 'feature:accessories'])->name('accessories.export');
            Route::get('consumables/export/{format}', [ConsumableController::class, 'export'])->middleware(['permission:consumables.view', 'feature:consumables'])->name('consumables.export');
            Route::get('components/export/{format}', [ComponentController::class, 'export'])->middleware(['permission:components.view', 'feature:components'])->name('components.export');
            Route::get('software-licenses/export/{format}', [SoftwareLicenseController::class, 'export'])->middleware(['permission:licenses.view', 'feature:software_licenses'])->name('software-licenses.export');
            Route::get('maintenance/export/{format}', [MaintenanceController::class, 'export'])->middleware(['permission:maintenance.view', 'feature:maintenance'])->name('maintenance.export');
        });

        // Reports
        Route::middleware('feature:reports')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/assets', [ReportController::class, 'assets'])->name('reports.assets');
            Route::get('reports/assignments', [ReportController::class, 'assignments'])->name('reports.assignments');
            Route::get('reports/maintenance', [ReportController::class, 'maintenance'])->name('reports.maintenance');
            Route::get('reports/warranty', [ReportController::class, 'warranty'])->name('reports.warranty');
            Route::get('reports/departments', [ReportController::class, 'departments'])->name('reports.departments');
            Route::get('reports/consumables', [ReportController::class, 'consumables'])->name('reports.consumables');
            Route::get('reports/licenses', [ReportController::class, 'licenses'])->name('reports.licenses');
            Route::get('reports/depreciation', [ReportController::class, 'depreciation'])->name('reports.depreciation');
            Route::get('reports/export/{type}', [ReportController::class, 'export'])->middleware('feature:exports')->name('reports.export');
        });

        // Bulk Import
        Route::middleware('feature:bulk_import')->group(function () {
            Route::get('import/template/{type}', [ImportController::class, 'template'])->name('import.template');
            Route::post('import/{type}', [ImportController::class, 'process'])->name('import.process');
        });

        // --- Admin Only Routes ---
        Route::middleware(['role:admin'])->group(function () {
            Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('feature:audit_logs')->name('audit-logs.index');
            Route::get('audit-logs/export', [AuditLogController::class, 'export'])->middleware(['feature:audit_logs', 'feature:exports'])->name('audit-logs.export');
            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::put('settings/platform', [SettingController::class, 'updatePlatform'])->name('settings.platform');
            Route::middleware('feature:custom_smtp')->group(function () {
                Route::put('settings/mail', [SettingController::class, 'updateMail'])->name('settings.update-mail');
                Route::post('settings/test-mail', [SettingController::class, 'testMail'])->middleware('throttle:10,1')->name('settings.test-mail');
            });
            Route::put('settings/roles', [SettingController::class, 'updateRoles'])->name('settings.update-roles');
            Route::middleware('feature:custom_fields')->group(function () {
                Route::post('settings/custom-fields', [SettingController::class, 'storeCustomField'])->name('settings.store-custom-field');
                Route::put('settings/custom-fields/{customField}', [SettingController::class, 'updateCustomField'])->name('settings.update-custom-field');
                Route::delete('settings/custom-fields/{customField}', [SettingController::class, 'destroyCustomField'])->name('settings.destroy-custom-field');
            });

            // --- Administration Hub ---
            Route::get('admin', function () {
                return view('admin.settings');
            })->name('admin.settings');

            // --- User Management ---
            Route::resource('admin/users', UserController::class)->names('admin.users');
            Route::patch('admin/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('admin.users.reset-password');
            Route::patch('admin/users/{user}/change-status', [UserController::class, 'changeStatus'])->name('admin.users.change-status');
            Route::get('admin/users/{user}/permissions', [RoleController::class, 'userPermissions'])->name('admin.users.permissions');
            Route::put('admin/users/{user}/permissions', [RoleController::class, 'updateUserPermissions'])->name('admin.users.permissions.update');

            // --- Workspace Member Invitations ---
            Route::middleware('feature:member_invitations')->group(function () {
                Route::get('admin/invitations', [WorkspaceInvitationController::class, 'index'])->name('admin.invitations.index');
                Route::post('admin/invitations', [WorkspaceInvitationController::class, 'store'])->name('admin.invitations.store');
                Route::delete('admin/invitations/{invitation}', [WorkspaceInvitationController::class, 'destroy'])->name('admin.invitations.destroy');
            });

            // --- Role & Permission Management ---
            Route::resource('admin/roles', RoleController::class)->names('admin.roles')
                ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'system.admin');

            // --- Team Management ---
            Route::resource('admin/teams', TeamController::class)->names('admin.teams');
            Route::patch('admin/teams/{team}/leader', [TeamController::class, 'updateLeader'])->name('admin.teams.update-leader');
            Route::post('admin/teams/{team}/members', [TeamController::class, 'addMembers'])->name('admin.teams.add-members');

            // --- System Updates ---
            Route::middleware('system.admin')->group(function () {
                Route::get('admin/updates', [UpdateController::class, 'index'])->name('admin.updates.index');
                Route::get('admin/updates/check', [UpdateController::class, 'check'])->name('admin.updates.check');
                Route::post('admin/updates/download', [UpdateController::class, 'download'])->name('admin.updates.download');
                Route::post('admin/updates/download-url', [UpdateController::class, 'downloadFromUrl'])->name('admin.updates.download-url');
                Route::post('admin/updates/upload', [UpdateController::class, 'upload'])->name('admin.updates.upload');
                Route::post('admin/updates/releases', [UpdateController::class, 'storeRelease'])->name('admin.updates.releases.store');
                Route::post('admin/updates/releases/{release}/publish', [UpdateController::class, 'publish'])->name('admin.updates.releases.publish');
                Route::delete('admin/updates/releases/{release}', [UpdateController::class, 'destroyRelease'])->name('admin.updates.releases.destroy');
                Route::post('admin/updates/{updateLog}/rollback', [UpdateController::class, 'rollback'])->name('admin.updates.rollback');
            });
        });

        // --- Profile (All Authenticated Users) ---
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
        Route::patch('profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');

        // --- All Authenticated Users ---
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

        // Employee self-service (view own assets)
        Route::get('my-assets', [AssignmentController::class, 'myAssets'])->name('my-assets');

        // --- Item Requests (All authenticated users can create & view own) ---
        Route::middleware('feature:item_requests')->group(function () {
            Route::get('my-requests', [ItemRequestController::class, 'myRequests'])->name('item-requests.my-requests');
            Route::get('item-requests/create', [ItemRequestController::class, 'create'])->name('item-requests.create');
            Route::post('item-requests', [ItemRequestController::class, 'store'])->name('item-requests.store');
            Route::get('item-requests/{itemRequest}', [ItemRequestController::class, 'show'])->name('item-requests.show');
            Route::get('item-requests/{itemRequest}/edit', [ItemRequestController::class, 'edit'])->name('item-requests.edit');
            Route::put('item-requests/{itemRequest}', [ItemRequestController::class, 'update'])->name('item-requests.update');
            Route::patch('item-requests/{itemRequest}/cancel', [ItemRequestController::class, 'cancel'])->name('item-requests.cancel');
            Route::post('item-requests/{itemRequest}/comment', [ItemRequestController::class, 'comment'])->name('item-requests.comment');
            Route::get('api/request-options-by-type', [ItemRequestController::class, 'getOptionsByType'])->name('api.request-options-by-type');
            Route::get('api/request-items-by-type', [ItemRequestController::class, 'getItemsByType'])->name('api.request-items-by-type');

            // --- Item Requests (Admin/Staff workflows — protected by controller-level RBAC permission middleware) ---
            Route::get('item-requests', [ItemRequestController::class, 'index'])->name('item-requests.index');
            Route::get('requests-pending', [ItemRequestController::class, 'pending'])->name('item-requests.pending');
            Route::get('requests-approved', [ItemRequestController::class, 'approvedList'])->name('item-requests.approved');
            Route::get('requests-fulfillment', [ItemRequestController::class, 'fulfillmentQueue'])->name('item-requests.fulfillment');
            Route::post('item-requests/{itemRequest}/approve', [ItemRequestController::class, 'approve'])->name('item-requests.approve');
            Route::post('item-requests/{itemRequest}/reject', [ItemRequestController::class, 'reject'])->name('item-requests.reject');
            Route::post('item-requests/{itemRequest}/fulfill', [ItemRequestController::class, 'fulfill'])->name('item-requests.fulfill');
        });
    });
});
