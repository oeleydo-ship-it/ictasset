<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Accessory;
use App\Models\Consumable;
use App\Models\Component;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Department;
use App\Models\Supplier;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ImportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('role:admin,it_staff'),
        ];
    }

    // ── CSV Template Downloads ───────────────────────────────────────

    public function template(string $type)
    {
        $templates = $this->getTemplateHeaders();

        if (!isset($templates[$type])) {
            abort(404, 'Unknown import type.');
        }

        $headers = $templates[$type]['headers'];
        $example = $templates[$type]['example'];
        $filename = $type . '_import_template.csv';

        return response()->streamDownload(function () use ($headers, $example) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
            fputcsv($out, $headers);
            fputcsv($out, $example);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── Process Import ───────────────────────────────────────────────

    public function process(string $type, Request $request)
    {
        $redirect = redirect()->route('reports.index');

        $request->validate([
            'csv_file' => 'required|file|max:10240|mimes:csv,txt',
        ]);

        // Verify file extension manually (mimes: rule fails for many valid CSVs)
        $ext = strtolower($request->file('csv_file')->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'txt'])) {
            return $redirect->with('error', 'Invalid file type. Please upload a .csv or .txt file.');
        }

        $processors = [
            'assets'      => 'importAssets',
            'accessories' => 'importAccessories',
            'consumables' => 'importConsumables',
            'components'  => 'importComponents',
        ];

        if (!isset($processors[$type])) {
            abort(404, 'Unknown import type.');
        }

        $skipDuplicates = $request->boolean('skip_duplicates', true);
        $file = $request->file('csv_file');

        try {
            $rows = $this->parseCsv($file->getRealPath());
        } catch (\Throwable $e) {
            return $redirect->with('error', 'Failed to parse CSV file: ' . $e->getMessage());
        }

        if (empty($rows)) {
            return $redirect->with('error', 'The CSV file is empty or could not be parsed. Ensure it has a header row and at least one data row.');
        }

        try {
            $result = $this->{$processors[$type]}($rows, $skipDuplicates);
        } catch (\Throwable $e) {
            return $redirect->with('error', 'Import failed: ' . $e->getMessage());
        }

        $message = sprintf(
            'Import complete: %d created, %d skipped, %d errors.',
            $result['created'],
            $result['skipped'],
            count($result['errors'])
        );

        if (!empty($result['errors'])) {
            $errorDetails = implode(' | ', array_slice($result['errors'], 0, 10));
            $message .= ' First errors: ' . $errorDetails;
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

        foreach ($rows as $i => $row) {
            try {
                $code = trim($row['asset_code'] ?? $row['asset code'] ?? '');

                if (empty($code)) {
                    $code = Asset::generateAssetCode();
                }

                if ($skipDuplicates && Asset::where('asset_code', $code)->exists()) {
                    $skipped++;
                    continue;
                }

                $categoryId   = $this->resolveLookup(Category::class, $row, 'category');
                $brandId      = $this->resolveLookup(Brand::class, $row, 'brand');
                $locationId   = $this->resolveLookup(Location::class, $row, 'location');
                $departmentId = $this->resolveLookup(Department::class, $row, 'department');
                $supplierId   = $this->resolveLookup(Supplier::class, $row, 'supplier');

                Asset::create([
                    'asset_code'     => $code,
                    'name'           => trim($row['name'] ?? ''),
                    'description'    => trim($row['description'] ?? ''),
                    'serial_number'  => trim($row['serial_number'] ?? $row['serial number'] ?? ''),
                    'category_id'    => $categoryId,
                    'brand_id'       => $brandId,
                    'location_id'    => $locationId,
                    'department_id'  => $departmentId,
                    'supplier_id'    => $supplierId,
                    'status'         => $this->normalizeStatus(trim($row['status'] ?? ''), Asset::STATUSES, 'in_stock'),
                    'condition'      => $this->normalizeEnum(trim($row['condition'] ?? ''), ['new','excellent','good','fair','poor','damaged'], 'good'),
                    'purchase_cost'  => $this->parseDecimal($row['purchase_cost'] ?? $row['purchase cost'] ?? ''),
                    'purchase_date'  => $this->parseDate($row['purchase_date'] ?? $row['purchase date'] ?? ''),
                    'warranty_start' => $this->parseDate($row['warranty_start'] ?? $row['warranty start'] ?? ''),
                    'warranty_end'   => $this->parseDate($row['warranty_end'] ?? $row['warranty end'] ?? ''),
                    'notes'          => trim($row['notes'] ?? ''),
                    'created_by'     => auth()->id(),
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Row " . ($i + 2) . ": " . $e->getMessage();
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

        foreach ($rows as $i => $row) {
            try {
                $name = trim($row['name'] ?? '');
                $sku  = trim($row['sku'] ?? '');

                if (empty($name)) {
                    $errors[] = "Row " . ($i + 2) . ": Name is required.";
                    continue;
                }

                if ($skipDuplicates && !empty($sku) && Accessory::where('sku', $sku)->exists()) {
                    $skipped++;
                    continue;
                }
                if ($skipDuplicates && empty($sku) && Accessory::where('name', $name)->exists()) {
                    $skipped++;
                    continue;
                }

                $categoryId  = $this->resolveLookup(Category::class, $row, 'category');
                $brandId     = $this->resolveLookup(Brand::class, $row, 'brand');
                $locationId  = $this->resolveLookup(Location::class, $row, 'location');
                $supplierId  = $this->resolveLookup(Supplier::class, $row, 'supplier');
                $totalQty    = max(0, (int)($row['total_quantity'] ?? $row['total quantity'] ?? 0));

                Accessory::create([
                    'name'               => $name,
                    'sku'                => $sku ?: null,
                    'description'        => trim($row['description'] ?? ''),
                    'category_id'        => $categoryId,
                    'brand_id'           => $brandId,
                    'location_id'        => $locationId,
                    'supplier_id'        => $supplierId,
                    'unit_price'         => $this->parseDecimal($row['unit_price'] ?? $row['unit price'] ?? ''),
                    'total_quantity'     => $totalQty,
                    'available_quantity' => $totalQty,
                    'min_stock_level'    => max(0, (int)($row['min_stock_level'] ?? $row['min stock level'] ?? 0)),
                    'tracking_type'      => $this->normalizeEnum(trim($row['tracking_type'] ?? $row['tracking type'] ?? ''), ['bulk','serialized'], 'bulk'),
                    'issue_type'         => $this->normalizeEnum(trim($row['issue_type'] ?? $row['issue type'] ?? ''), ['consumable','returnable'], 'consumable'),
                    'status'             => $this->normalizeEnum(trim($row['status'] ?? ''), ['active','inactive'], 'active'),
                    'notes'              => trim($row['notes'] ?? ''),
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Row " . ($i + 2) . ": " . $e->getMessage();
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

        foreach ($rows as $i => $row) {
            try {
                $name = trim($row['name'] ?? '');
                $sku  = trim($row['sku'] ?? '');

                if (empty($name)) {
                    $errors[] = "Row " . ($i + 2) . ": Name is required.";
                    continue;
                }

                if ($skipDuplicates && !empty($sku) && Consumable::where('sku', $sku)->exists()) {
                    $skipped++;
                    continue;
                }
                if ($skipDuplicates && empty($sku) && Consumable::where('name', $name)->exists()) {
                    $skipped++;
                    continue;
                }

                $categoryId = $this->resolveLookup(Category::class, $row, 'category');
                $brandId    = $this->resolveLookup(Brand::class, $row, 'brand');
                $locationId = $this->resolveLookup(Location::class, $row, 'location');
                $supplierId = $this->resolveLookup(Supplier::class, $row, 'supplier');
                $totalQty   = max(0, (int)($row['total_quantity'] ?? $row['total quantity'] ?? 0));

                Consumable::create([
                    'name'               => $name,
                    'sku'                => $sku ?: null,
                    'category_id'        => $categoryId,
                    'brand_id'           => $brandId,
                    'location_id'        => $locationId,
                    'supplier_id'        => $supplierId,
                    'unit_price'         => $this->parseDecimal($row['unit_price'] ?? $row['unit price'] ?? ''),
                    'total_quantity'     => $totalQty,
                    'available_quantity' => $totalQty,
                    'opening_stock'      => $totalQty,
                    'min_stock_level'    => max(0, (int)($row['min_stock_level'] ?? $row['min stock level'] ?? 0)),
                    'unit_of_measure'    => trim($row['unit_of_measure'] ?? $row['unit of measure'] ?? 'pcs'),
                    'purchase_date'      => $this->parseDate($row['purchase_date'] ?? $row['purchase date'] ?? ''),
                    'expiry_date'        => $this->parseDate($row['expiry_date'] ?? $row['expiry date'] ?? ''),
                    'status'             => $this->normalizeEnum(trim($row['status'] ?? ''), ['active','inactive'], 'active'),
                    'notes'              => trim($row['notes'] ?? ''),
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Row " . ($i + 2) . ": " . $e->getMessage();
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

        foreach ($rows as $i => $row) {
            try {
                $name = trim($row['name'] ?? '');
                $sku  = trim($row['sku'] ?? '');

                if (empty($name)) {
                    $errors[] = "Row " . ($i + 2) . ": Name is required.";
                    continue;
                }

                if ($skipDuplicates && !empty($sku) && Component::where('sku', $sku)->exists()) {
                    $skipped++;
                    continue;
                }
                if ($skipDuplicates && empty($sku) && Component::where('name', $name)->exists()) {
                    $skipped++;
                    continue;
                }

                $categoryId = $this->resolveLookup(Category::class, $row, 'category');
                $brandId    = $this->resolveLookup(Brand::class, $row, 'brand');
                $locationId = $this->resolveLookup(Location::class, $row, 'location');
                $supplierId = $this->resolveLookup(Supplier::class, $row, 'supplier');
                $totalQty   = max(0, (int)($row['total_quantity'] ?? $row['total quantity'] ?? 0));

                Component::create([
                    'name'               => $name,
                    'sku'                => $sku ?: null,
                    'serial_number'      => trim($row['serial_number'] ?? $row['serial number'] ?? '') ?: null,
                    'part_number'        => trim($row['part_number'] ?? $row['part number'] ?? '') ?: null,
                    'category_id'        => $categoryId,
                    'brand_id'           => $brandId,
                    'location_id'        => $locationId,
                    'supplier_id'        => $supplierId,
                    'unit_price'         => $this->parseDecimal($row['unit_price'] ?? $row['unit price'] ?? ''),
                    'total_quantity'     => $totalQty,
                    'available_quantity' => $totalQty,
                    'min_stock_level'    => max(0, (int)($row['min_stock_level'] ?? $row['min stock level'] ?? 0)),
                    'tracking_type'      => $this->normalizeEnum(trim($row['tracking_type'] ?? $row['tracking type'] ?? ''), ['bulk','serialized'], 'bulk'),
                    'compatible_with'    => trim($row['compatible_with'] ?? $row['compatible with'] ?? '') ?: null,
                    'purchase_date'      => $this->parseDate($row['purchase_date'] ?? $row['purchase date'] ?? ''),
                    'warranty_expiry'    => $this->parseDate($row['warranty_expiry'] ?? $row['warranty expiry'] ?? ''),
                    'status'             => $this->normalizeEnum(trim($row['status'] ?? ''), ['active','inactive'], 'active'),
                    'notes'              => trim($row['notes'] ?? ''),
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Row " . ($i + 2) . ": " . $e->getMessage();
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
        if ($bom !== chr(0xEF) . chr(0xBB) . chr(0xBF)) {
            rewind($handle);
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            return $rows;
        }

        // Normalize header names to lowercase with underscores
        $headers = array_map(function ($h) {
            return strtolower(trim($h));
        }, $headers);

        $headerCount = count($headers);
        while (($data = fgetcsv($handle)) !== false) {
            // Skip completely empty rows
            if (count($data) === 1 && trim((string)$data[0]) === '') {
                continue;
            }
            // Pad short rows with empty strings, trim long rows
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

    private function resolveLookup(string $modelClass, array $row, string $field): ?int
    {
        $name = trim($row[$field] ?? $row[$field . '_name'] ?? '');
        if (empty($name)) {
            return null;
        }

        $record = $modelClass::where('name', $name)->first();
        return $record?->id;
    }

    private function normalizeStatus(string $value, array $allowed, string $default): string
    {
        $normalized = strtolower(str_replace(' ', '_', $value));
        return in_array($normalized, $allowed) ? $normalized : $default;
    }

    private function normalizeEnum(string $value, array $allowed, string $default): string
    {
        $normalized = strtolower(str_replace(' ', '_', $value));
        return in_array($normalized, $allowed) ? $normalized : $default;
    }

    private function parseDecimal(string $value): ?float
    {
        $cleaned = preg_replace('/[^0-9.\-]/', '', $value);
        return $cleaned !== '' ? round((float) $cleaned, 2) : null;
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if (empty($value)) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d');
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
                'example' => ['AST-000001', 'Dell Latitude 5520', 'Laptop for office use', 'SN123456', 'Laptops', 'Dell', 'Head Office', 'IT Department', 'Dell Inc', 'in_stock', 'new', '1200.00', '2025-01-15', '2025-01-15', '2028-01-15', 'Standard config'],
            ],
            'accessories' => [
                'headers' => ['name', 'sku', 'description', 'category', 'brand', 'location', 'supplier', 'unit_price', 'total_quantity', 'min_stock_level', 'tracking_type', 'issue_type', 'status', 'notes'],
                'example' => ['Wireless Mouse', 'ACC-MOUSE-001', 'Logitech wireless mouse', 'Peripherals', 'Logitech', 'Head Office', 'Amazon', '29.99', '50', '10', 'bulk', 'consumable', 'active', ''],
            ],
            'consumables' => [
                'headers' => ['name', 'sku', 'category', 'brand', 'location', 'supplier', 'unit_price', 'total_quantity', 'min_stock_level', 'unit_of_measure', 'purchase_date', 'expiry_date', 'status', 'notes'],
                'example' => ['A4 Paper Ream', 'CON-PAPER-001', 'Office Supplies', '', 'Warehouse', 'Staples', '5.99', '200', '50', 'pcs', '2025-01-01', '2027-12-31', 'active', 'White 80gsm'],
            ],
            'components' => [
                'headers' => ['name', 'sku', 'serial_number', 'part_number', 'category', 'brand', 'location', 'supplier', 'unit_price', 'total_quantity', 'min_stock_level', 'tracking_type', 'compatible_with', 'purchase_date', 'warranty_expiry', 'status', 'notes'],
                'example' => ['8GB DDR4 RAM', 'CMP-RAM-001', '', 'KVR26N19S8/8', 'Memory', 'Kingston', 'IT Store', 'Kingston Tech', '35.00', '20', '5', 'bulk', 'Desktop PCs', '2025-03-01', '2028-03-01', 'active', 'DDR4-2666'],
            ],
        ];
    }
}
