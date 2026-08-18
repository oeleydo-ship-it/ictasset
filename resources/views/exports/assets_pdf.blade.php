<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
    h2 { font-size: 14px; margin: 0 0 4px; }
    .meta { font-size: 8px; color: #666; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1e3a5f; color: #fff; padding: 5px 4px; text-align: left; font-size: 8px; }
    td { padding: 4px; border-bottom: 1px solid #e0e0e0; vertical-align: top; }
    tr:nth-child(even) td { background: #f5f8ff; }
    .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7px; font-weight: bold; }
    .badge-assigned { background:#d1ecf1; color:#0c5460; }
    .badge-deployed { background:#d4edda; color:#155724; }
    .badge-available { background:#d4edda; color:#155724; }
    .badge-maintenance { background:#fff3cd; color:#856404; }
    .badge-retired { background:#f8d7da; color:#721c24; }
    .badge-default { background:#e2e3e5; color:#383d41; }
</style>
</head>
<body>
<h2>Asset Inventory Report</h2>
<div class="meta">Generated: {{ $generatedAt->format('d M Y, H:i') }} &nbsp;|&nbsp; Total: {{ $assets->count() }} records</div>
<table>
    <thead>
        <tr>
            <th>#</th><th>Asset Code</th><th>Name</th><th>Category</th><th>Brand</th>
            <th>Serial No.</th><th>Status</th><th>Condition</th><th>Location</th>
            <th>Department</th><th>Assigned To</th><th>Purchase Cost</th><th>Warranty End</th>
        </tr>
    </thead>
    <tbody>
    @forelse($assets as $i => $a)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td><strong>{{ $a->asset_code }}</strong></td>
            <td>{{ $a->name }}</td>
            <td>{{ $a->category?->name ?? '-' }}</td>
            <td>{{ $a->brand?->name ?? '-' }}</td>
            <td>{{ $a->serial_number ?? '-' }}</td>
            <td><span class="badge badge-{{ $a->status ?? 'default' }}">{{ ucfirst($a->status) }}</span></td>
            <td>{{ ucfirst($a->condition ?? '-') }}</td>
            <td>{{ $a->location?->full_location ?? $a->location?->name ?? '-' }}</td>
            <td>{{ $a->department?->name ?? '-' }}</td>
            <td>{{ $a->employee?->name ?? '-' }}</td>
            <td>{{ $a->purchase_cost ? '$'.number_format($a->purchase_cost,2) : '-' }}</td>
            <td>{{ $a->warranty_end?->format('Y-m-d') ?? '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="13" style="text-align:center;color:#999;">No records found</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
