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
<h2>Consumables Inventory Report</h2>
<div class="meta">Generated: {{ $generatedAt->format('d M Y, H:i') }} &nbsp;|&nbsp; Total: {{ $items->count() }} records</div>
<table>
    <thead>
        <tr>
            <th>#</th><th>Name</th><th>SKU</th><th>Category</th><th>Brand</th>
            <th>Unit</th><th>Total</th><th>Available</th><th>Min Stock</th>
            <th>Status</th><th>Unit Price</th><th>Location</th><th>Supplier</th>
        </tr>
    </thead>
    <tbody>
    @forelse($items as $i => $c)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td><strong>{{ $c->name }}</strong></td>
            <td>{{ $c->sku ?? '-' }}</td>
            <td>{{ $c->category?->name ?? '-' }}</td>
            <td>{{ $c->brand?->name ?? '-' }}</td>
            <td>{{ $c->unit_of_measure ?? '-' }}</td>
            <td>{{ $c->total_quantity }}</td>
            <td>{{ $c->available_quantity }}</td>
            <td>{{ $c->min_stock_level ?? '-' }}</td>
            <td>{{ ucfirst($c->status) }}</td>
            <td>{{ $c->unit_price ? '$'.number_format($c->unit_price,2) : '-' }}</td>
            <td>{{ $c->location?->full_location ?? $c->location?->name ?? '-' }}</td>
            <td>{{ $c->supplier?->name ?? '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="13" style="text-align:center;color:#999;">No records found</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
