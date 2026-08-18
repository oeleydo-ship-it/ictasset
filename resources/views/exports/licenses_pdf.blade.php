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
<h2>Software Licenses Report</h2>
<div class="meta">Generated: {{ $generatedAt->format('d M Y, H:i') }} &nbsp;|&nbsp; Total: {{ $items->count() }} records</div>
<table>
    <thead>
        <tr>
            <th>#</th><th>Name</th><th>Publisher</th><th>Version</th><th>License Type</th>
            <th>Category</th><th>Total Seats</th><th>Used</th><th>Available</th>
            <th>Status</th><th>Expiry Date</th><th>Cost</th><th>Supplier</th>
        </tr>
    </thead>
    <tbody>
    @forelse($items as $i => $l)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td><strong>{{ $l->name }}</strong></td>
            <td>{{ $l->publisher ?? '-' }}</td>
            <td>{{ $l->version ?? '-' }}</td>
            <td>{{ ucfirst(str_replace('_', ' ', $l->license_type ?? '-')) }}</td>
            <td>{{ $l->category?->name ?? '-' }}</td>
            <td>{{ $l->total_seats }}</td>
            <td>{{ $l->used_seats }}</td>
            <td>{{ $l->available_seats }}</td>
            <td>{{ ucfirst($l->status) }}</td>
            <td>{{ $l->expiry_date?->format('Y-m-d') ?? '-' }}</td>
            <td>{{ $l->purchase_cost ? '$'.number_format($l->purchase_cost,2) : '-' }}</td>
            <td>{{ $l->supplier?->name ?? '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="13" style="text-align:center;color:#999;">No records found</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
