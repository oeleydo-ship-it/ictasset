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
<h2>Maintenance Records Report</h2>
<div class="meta">Generated: {{ $generatedAt->format('d M Y, H:i') }} &nbsp;|&nbsp; Total: {{ $items->count() }} records</div>
<table>
    <thead>
        <tr>
            <th>#</th><th>Asset</th><th>Code</th><th>Title</th><th>Type</th>
            <th>Priority</th><th>Status</th><th>Start Date</th><th>Due Date</th>
            <th>End Date</th><th>Cost</th><th>Technician</th><th>Provider</th>
        </tr>
    </thead>
    <tbody>
    @forelse($items as $i => $m)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $m->asset?->name ?? '-' }}</td>
            <td>{{ $m->asset?->asset_code ?? '-' }}</td>
            <td><strong>{{ $m->title }}</strong></td>
            <td>{{ ucfirst(str_replace('_',' ', $m->maintenance_type ?? '-')) }}</td>
            <td>{{ ucfirst($m->priority) }}</td>
            <td>{{ ucfirst($m->status) }}</td>
            <td>{{ $m->start_date?->format('Y-m-d') ?? '-' }}</td>
            <td>{{ $m->due_date?->format('Y-m-d') ?? '-' }}</td>
            <td>{{ $m->end_date?->format('Y-m-d') ?? '-' }}</td>
            <td>{{ $m->cost ? '$'.number_format($m->cost,2) : '-' }}</td>
            <td>{{ $m->technician ?? '-' }}</td>
            <td>{{ $m->service_provider ?? '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="13" style="text-align:center;color:#999;">No records found</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
