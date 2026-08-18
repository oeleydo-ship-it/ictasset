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
</style>
</head>
<body>
<h2>Accessories Inventory Report</h2>
<div class="meta">Generated: {{ $generatedAt->format('d M Y, H:i') }} &nbsp;|&nbsp; Total: {{ $items->count() }} records</div>
<table>
    <thead>
        <tr>
            <th>#</th><th>Name</th><th>SKU</th><th>Category</th><th>Brand</th>
            <th>Tracking</th><th>Issue Type</th><th>Total</th><th>Available</th>
            <th>Issued</th><th>Status</th><th>Unit Price</th><th>Location</th>
        </tr>
    </thead>
    <tbody>
    @forelse($items as $i => $a)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td><strong>{{ $a->name }}</strong></td>
            <td>{{ $a->sku ?? '-' }}</td>
            <td>{{ $a->category?->name ?? '-' }}</td>
            <td>{{ $a->brand?->name ?? '-' }}</td>
            <td>{{ ucfirst($a->tracking_type) }}</td>
            <td>{{ ucfirst($a->issue_type) }}</td>
            <td>{{ $a->total_quantity }}</td>
            <td>{{ $a->available_quantity }}</td>
            <td>{{ $a->issued_quantity }}</td>
            <td>{{ ucfirst($a->status) }}</td>
            <td>{{ $a->unit_price ? '$'.number_format($a->unit_price,2) : '-' }}</td>
            <td>{{ $a->location?->full_location ?? $a->location?->name ?? '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="13" style="text-align:center;color:#999;">No records found</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
