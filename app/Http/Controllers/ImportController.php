<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\AccessoryStockMovement;
use App\Models\AccessoryUnit;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Component;
use App\Models\ComponentStockMovement;
use App\Models\ComponentUnit;
use App\Models\Consumable;
use App\Models\Department;
use App\Models\Location;
use App\Models\Supplier;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImportController extends Controller
{
    private const PERMISSIONS = [
        'assets' => 'assets.create',
        'accessories' => 'accessories.create',
        'consumables' => 'consumables.create',
        'components' => 'components.create',
    ];

    // ── CSV Template Downloads ───────────────────────────────────────

    public function template(string $type)
    {
        $templates = $this->getTemplateHeaders();

        if (! isset($templates[$type])) {
            abort(404, 'Unknown import type.');
        }

        abort_unless(auth()->user()->hasPermission(self::PERMISSIONS[$type]), 403);

        $headers = $templates[$type]['headers'];
        $example = $templates[$type]['example'];
        $filename = $type.'_import_template.csv';

        return response()->streamDownload(function () use ($headers, $example) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
            fputcsv($out, $headers);
            fputcsv($out, $example);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── Process Import ───────────────────────────────────────────────

    public function process(string $type, Request $request)
    {
        $redirect = redirect()->route('reports.index');

        $processors = [
            'assets' => 'importAssets',
            'accessories' => 'importAccessories',
            'consumables' => 'importConsumables',
            'components' => 'importComponents',
        ];

        if (! isset($processors[$type])) {
            abort(404, 'Unknown import type.');
        }

        abort_unless(auth()->user()->hasPermission(self::PERMISSIONS[$type]), 403);

        $request->validate([
            'csv_file' => 'required|file|max:10240',
        ]);

        $ext = strtolower($request->file('csv_file')->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'txt'], true)) {
            return $redirect->with('error', 'Invalid file type. Please upload a .csv or .txt file.');
        }

        $skipDuplicates = $request->boolean('skip_duplicates', true);
        $file = $request->file('csv_file');

        try {
            $rows = $this->parseCsv($file->getRealPath());
        } catch (\Throwable $e) {
            Log::warning('CSV parse failed during import', ['type' => $type, 'error' => $e->getMessage()]);

            return $redirect->with('error', 'Failed to parse CSV file. Ensure it is a valid UTF-8 CSV.');
        }

        if (empty($rows)) {
            return $redirect->with('error', 'The CSV file is empty or could not be parsed. Ensure it has a header row and at least one data row.');
        }

        try {
            $result = $this->{$processors[$type]}($rows, $skipDuplicates);
        } catch (\Throwable $e) {
            Log::error('Bulk import failed', ['type' => $type, 'error' => $e->getMessage()]);

            return $redirect->with('error', 'Import failed due to an unexpected error.');
        }

        $message = sprintf(
            'Import complete: %d created, %d skipped, %d errors.',
            $result['created'],
            $result['skipped'],
            count($result['errors'])
        );

        if (! empty($result['errors'])) {
            $errorDetails = implode(' | ', array_slice($result['errors'], 0, 10));
            $message .= ' First errors: '.$errorDetails;
        }

        try {
            AuditLog::log('bulk_import', null, "Bulk {$type} import: {$result['created']} created, {$result['skipped']} skipped");
        } catch (\Throwable $e) {
            // Do not fail the import response if audit logging fails
        }

        return $redirect->with($result['created'] > 0 ? 'success' : 'warning', $message);
    }

    // ── Asset Import ─────────────────────────────────────────────────

    private function importAssets(array $rows, bool $skipDuplicates): array
    {
        $created = 0;
        $skipped = 0;
        $errors = [];
        $lookups = $this->preloadLookups([
            'category' => Category::class,
            'brand' => Brand::class,
            'location' => Location::class,
            'department' => Department::class,
            'supplier' => Supplier::class,
        ]);

        $workspace = WorkspaceContext::current();
        $quotaService = app(WorkspaceQuotaService::class);

        foreach ($rows as $i => $row) {
            try {
                if ($workspace && ! $quotaService->canCreateAsset($workspace)) {
                    $errors[] = 'Row '.($i + 2).': Workspace plan asset quota reached.';
                    break;
                }

                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    $errors[] = 'Row '.($i + 2).': Name is required.';

                    continue;
                }

                $code = trim((string) ($row['asset_code'] ?? ''));

                if ($code === '') {
                    $code = Asset::generateAssetCode();
                }

                if ($skipDuplicates && Asset::where('asset_code', $code)->exists()) {
                    $skipped++;

                    continue;
                }

                $serial = trim((string) ($row['serial_number'] ?? ''));

                Asset::create([
                    'asset_code' => $code,
                    'name' => $name,
                    'description' => trim((string) ($row['description'] ?? '')) ?: null,
                    'serial_number' => $serial !== '' ? $serial : null,
                    'category_id' => $this->matchLookup($lookups['category'], $row, 'category'),
                    'brand_id' => $this->matchLookup($lookups['brand'], $row, 'brand'),
                    'location_id' => $this->matchLookup($lookups['location'], $row, 'location'),
                    'department_id' => $this->matchLookup($lookups['department'], $row, 'department'),
                    'supplier_id' => $this->matchLookup($lookups['supplier'], $row, 'supplier'),
                    'status' => $this->normalizeEnum(trim((string) ($row['status'] ?? '')), Asset::STATUSES, 'available'),
                    'condition' => $this->normalizeEnum(trim((string) ($row['condition'] ?? '')), ['new', 'excellent', 'good', 'fair', 'poor', 'damaged'], 'good'),
                    'purchase_cost' => $this->parseDecimal((string) ($row['purchase_cost'] ?? '')),
                    'purchase_date' => $this->parseDate((string) ($row['purchase_date'] ?? '')),
                    'warranty_start' => $this->parseDate((string) ($row['warranty_start'] ?? '')),
                    'warranty_end' => $this->parseDate((string) ($row['warranty_end'] ?? '')),
                    'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                    'created_by' => auth()->id(),
                ]);
                $created++;
            } catch (\Throwable $e) {
                Log::warning('Asset import row failed', ['row' => $i + 2, 'error' => $e->getMessage()]);
                $errors[] = 'Row '.($i + 2).': Failed to import asset record.';
            }
        }

        return compact('created', 'skipped', 'errors');
    }

    // ── Accessory Import ─────────────────────────────────────────────

    private function importAccessories(array $rows, bool $skipDuplicates): array
    {
        $created = 0;
        $skipped = 0;
        $errors = [];
        $workspace = WorkspaceContext::current();
        $quotaService = app(WorkspaceQuotaService::class);
        $lookups = $this->preloadLookups([
            'category' => Category::class,
            'brand' => Brand::class,
            'location' => Location::class,
            'supplier' => Supplier::class,
        ]);

        foreach ($rows as $i => $row) {
            try {
                if ($workspace && ! $quotaService->canCreate($workspace, 'accessories')) {
                    $errors[] = 'Row '.($i + 2).': '.$quotaService->quotaExceededMessage($workspace, 'accessories');
                    break;
                }

                $name = trim((string) ($row['name'] ?? ''));
                $sku = trim((string) ($row['sku'] ?? ''));

                if ($name === '') {
                    $errors[] = 'Row '.($i + 2).': Name is required.';

                    continue;
                }

                if ($skipDuplicates && $sku !== '' && Accessory::where('sku', $sku)->exists()) {
                    $skipped++;

                    continue;
                }
                if ($skipDuplicates && $sku === '' && Accessory::where('name', $name)->exists()) {
                    $skipped++;

                    continue;
                }

                $rawTracking = strtolower(str_replace(' ', '_', trim((string) ($row['tracking_type'] ?? ''))));
                $trackingType = match ($rawTracking) {
                    'serialized' => 'serialized',
                    default => 'quantity_only',
                };

                $rawIssueType = strtolower(str_replace(' ', '_', trim((string) ($row['issue_type'] ?? ''))));
                $issueType = match ($rawIssueType) {
                    'returnable' => 'returnable',
                    default => 'non_returnable',
                };

                $totalQty = max(0, (int) ($row['total_quantity'] ?? 0));
                $locationId = $this->matchLookup($lookups['location'], $row, 'location');

                DB::transaction(function () use ($row, $name, $sku, $lookups, $locationId, $trackingType, $issueType, $totalQty): void {
                    $accessory = Accessory::create([
                        'name' => $name,
                        'sku' => $sku !== '' ? $sku : null,
                        'description' => trim((string) ($row['description'] ?? '')) ?: null,
                        'category_id' => $this->matchLookup($lookups['category'], $row, 'category'),
                        'brand_id' => $this->matchLookup($lookups['brand'], $row, 'brand'),
                        'location_id' => $locationId,
                        'supplier_id' => $this->matchLookup($lookups['supplier'], $row, 'supplier'),
                        'unit_price' => $this->parseDecimal((string) ($row['unit_price'] ?? '')) ?? 0,
                        'total_quantity' => $totalQty,
                        'available_quantity' => $totalQty,
                        'issued_quantity' => 0,
                        'damaged_quantity' => 0,
                        'lost_quantity' => 0,
                        'min_stock_level' => max(0, (int) ($row['min_stock_level'] ?? 0)),
                        'tracking_type' => $trackingType,
                        'issue_type' => $issueType,
                        'status' => $this->normalizeEnum(trim((string) ($row['status'] ?? '')), ['active', 'inactive', 'discontinued'], 'active'),
                        'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                    ]);

                    if ($trackingType === 'serialized' && $totalQty > 0) {
                        for ($unitIndex = 0; $unitIndex < $totalQty; $unitIndex++) {
                            AccessoryUnit::create([
                                'accessory_id' => $accessory->id,
                                'status' => 'available',
                                'condition' => 'new',
                                'location_id' => $locationId,
                                'notes' => 'Imported opening stock',
                            ]);
                        }
                    }

                    if ($totalQty > 0) {
                        AccessoryStockMovement::create([
                            'accessory_id' => $accessory->id,
                            'movement_type' => 'stock_in',
                            'quantity' => $totalQty,
                            'notes' => 'Imported opening stock',
                            'performed_by' => auth()->id(),
                        ]);
                    }
                });

                $created++;
            } catch (\Throwable $e) {
                Log::warning('Accessory import row failed', ['row' => $i + 2, 'error' => $e->getMessage()]);
                $errors[] = 'Row '.($i + 2).': Failed to import accessory record.';
            }
        }

        return compact('created', 'skipped', 'errors');
    }

    // ── Consumable Import ────────────────────────────────────────────

    private function importConsumables(array $rows, bool $skipDuplicates): array
    {
        $created = 0;
        $skipped = 0;
        $errors = [];
        $workspace = WorkspaceContext::current();
        $quotaService = app(WorkspaceQuotaService::class);
        $lookups = $this->preloadLookups([
            'category' => Category::class,
            'brand' => Brand::class,
            'location' => Location::class,
            'supplier' => Supplier::class,
        ]);

        foreach ($rows as $i => $row) {
            try {
                if ($workspace && ! $quotaService->canCreate($workspace, 'consumables')) {
                    $errors[] = 'Row '.($i + 2).': '.$quotaService->quotaExceededMessage($workspace, 'consumables');
                    break;
                }

                $name = trim((string) ($row['name'] ?? ''));
                $sku = trim((string) ($row['sku'] ?? ''));

                if ($name === '') {
                    $errors[] = 'Row '.($i + 2).': Name is required.';

                    continue;
                }

                if ($skipDuplicates && $sku !== '' && Consumable::where('sku', $sku)->exists()) {
                    $skipped++;

                    continue;
                }
                if ($skipDuplicates && $sku === '' && Consumable::where('name', $name)->exists()) {
                    $skipped++;

                    continue;
                }

                $totalQty = max(0, (int) ($row['total_quantity'] ?? 0));

                DB::transaction(function () use ($row, $name, $sku, $lookups, $totalQty): void {
                    $consumable = Consumable::create([
                        'name' => $name,
                        'sku' => $sku !== '' ? $sku : null,
                        'category_id' => $this->matchLookup($lookups['category'], $row, 'category'),
                        'brand_id' => $this->matchLookup($lookups['brand'], $row, 'brand'),
                        'location_id' => $this->matchLookup($lookups['location'], $row, 'location'),
                        'supplier_id' => $this->matchLookup($lookups['supplier'], $row, 'supplier'),
                        'unit_price' => $this->parseDecimal((string) ($row['unit_price'] ?? '')) ?? 0,
                        'total_quantity' => $totalQty,
                        'available_quantity' => $totalQty,
                        'opening_stock' => $totalQty,
                        'min_stock_level' => max(0, (int) ($row['min_stock_level'] ?? 0)),
                        'unit_of_measure' => trim((string) ($row['unit_of_measure'] ?? 'pcs')) ?: 'pcs',
                        'purchase_date' => $this->parseDate((string) ($row['purchase_date'] ?? '')),
                        'expiry_date' => $this->parseDate((string) ($row['expiry_date'] ?? '')),
                        'status' => $this->normalizeEnum(trim((string) ($row['status'] ?? '')), ['active', 'inactive', 'discontinued'], 'active'),
                        'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                    ]);

                    if ($totalQty > 0) {
                        $consumable->transactions()->create([
                            'type' => 'in',
                            'quantity' => $totalQty,
                            'notes' => 'Imported opening stock',
                            'created_by' => auth()->id(),
                        ]);
                    }
                });

                $created++;
            } catch (\Throwable $e) {
                Log::warning('Consumable import row failed', ['row' => $i + 2, 'error' => $e->getMessage()]);
                $errors[] = 'Row '.($i + 2).': Failed to import consumable record.';
            }
        }

        return compact('created', 'skipped', 'errors');
    }

    // ── Component Import ─────────────────────────────────────────────

    private function importComponents(array $rows, bool $skipDuplicates): array
    {
        $created = 0;
        $skipped = 0;
        $errors = [];
        $workspace = WorkspaceContext::current();
        $quotaService = app(WorkspaceQuotaService::class);
        $lookups = $this->preloadLookups([
            'category' => Category::class,
            'brand' => Brand::class,
            'location' => Location::class,
            'supplier' => Supplier::class,
        ]);

        foreach ($rows as $i => $row) {
            try {
                if ($workspace && ! $quotaService->canCreate($workspace, 'components')) {
                    $errors[] = 'Row '.($i + 2).': '.$quotaService->quotaExceededMessage($workspace, 'components');
                    break;
                }

                $name = trim((string) ($row['name'] ?? ''));
                $sku = trim((string) ($row['sku'] ?? ''));

                if ($name === '') {
                    $errors[] = 'Row '.($i + 2).': Name is required.';

                    continue;
                }

                if ($skipDuplicates && $sku !== '' && Component::where('sku', $sku)->exists()) {
                    $skipped++;

                    continue;
                }
                if ($skipDuplicates && $sku === '' && Component::where('name', $name)->exists()) {
                    $skipped++;

                    continue;
                }

                $rawTracking = strtolower(str_replace(' ', '_', trim((string) ($row['tracking_type'] ?? ''))));
                $trackingType = $rawTracking === 'serialized' ? 'serialized' : 'quantity_only';
                $totalQty = max(0, (int) ($row['total_quantity'] ?? 0));

                DB::transaction(function () use ($row, $name, $sku, $lookups, $trackingType, $totalQty): void {
                    $component = Component::create([
                        'name' => $name,
                        'sku' => $sku !== '' ? $sku : null,
                        'serial_number' => trim((string) ($row['serial_number'] ?? '')) ?: null,
                        'part_number' => trim((string) ($row['part_number'] ?? '')) ?: null,
                        'category_id' => $this->matchLookup($lookups['category'], $row, 'category'),
                        'brand_id' => $this->matchLookup($lookups['brand'], $row, 'brand'),
                        'location_id' => $this->matchLookup($lookups['location'], $row, 'location'),
                        'supplier_id' => $this->matchLookup($lookups['supplier'], $row, 'supplier'),
                        'unit_price' => $this->parseDecimal((string) ($row['unit_price'] ?? '')) ?? 0,
                        'total_quantity' => $totalQty,
                        'available_quantity' => $totalQty,
                        'installed_quantity' => 0,
                        'damaged_quantity' => 0,
                        'lost_quantity' => 0,
                        'min_stock_level' => max(0, (int) ($row['min_stock_level'] ?? 0)),
                        'tracking_type' => $trackingType,
                        'compatible_with' => trim((string) ($row['compatible_with'] ?? '')) ?: null,
                        'purchase_date' => $this->parseDate((string) ($row['purchase_date'] ?? '')),
                        'warranty_expiry' => $this->parseDate((string) ($row['warranty_expiry'] ?? '')),
                        'status' => $this->normalizeEnum(trim((string) ($row['status'] ?? '')), ['active', 'inactive', 'discontinued'], 'active'),
                        'notes' => trim((string) ($row['notes'] ?? '')) ?: null,
                    ]);

                    if ($trackingType === 'serialized' && $totalQty > 0) {
                        for ($unitIndex = 0; $unitIndex < $totalQty; $unitIndex++) {
                            ComponentUnit::create([
                                'component_id' => $component->id,
                                'status' => 'available',
                            ]);
                        }
                    }

                    if ($totalQty > 0) {
                        ComponentStockMovement::create([
                            'component_id' => $component->id,
                            'type' => 'stock_in',
                            'quantity' => $totalQty,
                            'stock_before' => 0,
                            'stock_after' => $totalQty,
                            'performed_by' => auth()->id(),
                            'reason' => 'Imported opening stock',
                        ]);
                    }
                });

                $created++;
            } catch (\Throwable $e) {
                Log::warning('Component import row failed', ['row' => $i + 2, 'error' => $e->getMessage()]);
                $errors[] = 'Row '.($i + 2).': Failed to import component record.';
            }
        }

        return compact('created', 'skipped', 'errors');
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function parseCsv(string $path): array
    {
        $rows = [];
        if (($handle = fopen($path, 'r')) === false) {
            return $rows;
        }

        // Strip BOM if present
        $bom = fread($handle, 3);
        if ($bom !== chr(0xEF).chr(0xBB).chr(0xBF)) {
            rewind($handle);
        }

        $headers = fgetcsv($handle);
        if (! $headers) {
            fclose($handle);

            return $rows;
        }

        // Normalize header names to lowercase with underscores
        $headers = array_map(function ($h) {
            return preg_replace('/\s+/', '_', strtolower(trim((string) $h)));
        }, $headers);

        $headerCount = count($headers);
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) === 1 && trim((string) $data[0]) === '') {
                continue;
            }
            if (count($data) < $headerCount) {
                $data = array_pad($data, $headerCount, '');
            } elseif (count($data) > $headerCount) {
                $data = array_slice($data, 0, $headerCount);
            }
            $rows[] = array_combine($headers, $data);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param  array<string, class-string<Model>>  $models
     * @return array<string, array<string, int>>
     */
    private function preloadLookups(array $models): array
    {
        $maps = [];
        foreach ($models as $key => $modelClass) {
            $maps[$key] = $modelClass::query()
                ->pluck('id', 'name')
                ->mapWithKeys(fn ($id, $name) => [strtolower(trim((string) $name)) => (int) $id])
                ->all();
        }

        return $maps;
    }

    /**
     * @param  array<string, int>  $lookupMap
     */
    private function matchLookup(array $lookupMap, array $row, string $field): ?int
    {
        $name = strtolower(trim((string) ($row[$field] ?? $row[$field.'_name'] ?? '')));
        if ($name === '') {
            return null;
        }

        return $lookupMap[$name] ?? null;
    }

    private function normalizeEnum(string $value, array $allowed, string $default): string
    {
        $normalized = strtolower(str_replace(' ', '_', $value));

        return in_array($normalized, $allowed, true) ? $normalized : $default;
    }

    private function parseDecimal(string $value): ?float
    {
        $cleaned = preg_replace('/[^0-9.\-]/', '', $value);

        return $cleaned !== '' ? round((float) $cleaned, 2) : null;
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    // ── Template Definitions ─────────────────────────────────────────

    private function getTemplateHeaders(): array
    {
        return [
            'assets' => [
                'headers' => ['asset_code', 'name', 'description', 'serial_number', 'category', 'brand', 'location', 'department', 'supplier', 'status', 'condition', 'purchase_cost', 'purchase_date', 'warranty_start', 'warranty_end', 'notes'],
                'example' => ['AST-000001', 'Dell Latitude 5520', 'Laptop for office use', 'SN123456', 'Laptops', 'Dell', 'Head Office', 'IT Department', 'Dell Inc', 'available', 'new', '1200.00', '2025-01-15', '2025-01-15', '2028-01-15', 'Standard config'],
            ],
            'accessories' => [
                'headers' => ['name', 'sku', 'description', 'category', 'brand', 'location', 'supplier', 'unit_price', 'total_quantity', 'min_stock_level', 'tracking_type', 'issue_type', 'status', 'notes'],
                'example' => ['Wireless Mouse', 'ACC-MOUSE-001', 'Logitech wireless mouse', 'Peripherals', 'Logitech', 'Head Office', 'Amazon', '29.99', '50', '10', 'quantity_only', 'non_returnable', 'active', ''],
            ],
            'consumables' => [
                'headers' => ['name', 'sku', 'category', 'brand', 'location', 'supplier', 'unit_price', 'total_quantity', 'min_stock_level', 'unit_of_measure', 'purchase_date', 'expiry_date', 'status', 'notes'],
                'example' => ['A4 Paper Ream', 'CON-PAPER-001', 'Office Supplies', '', 'Warehouse', 'Staples', '5.99', '200', '50', 'pcs', '2025-01-01', '2027-12-31', 'active', 'White 80gsm'],
            ],
            'components' => [
                'headers' => ['name', 'sku', 'serial_number', 'part_number', 'category', 'brand', 'location', 'supplier', 'unit_price', 'total_quantity', 'min_stock_level', 'tracking_type', 'compatible_with', 'purchase_date', 'warranty_expiry', 'status', 'notes'],
                'example' => ['8GB DDR4 RAM', 'CMP-RAM-001', '', 'KVR26N19S8/8', 'Memory', 'Kingston', 'IT Store', 'Kingston Tech', '35.00', '20', '5', 'quantity_only', 'Desktop PCs', '2025-03-01', '2028-03-01', 'active', 'DDR4-2666'],
            ],
        ];
    }
}
