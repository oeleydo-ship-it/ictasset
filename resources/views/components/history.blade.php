@extends('layouts.app')
@section('title', 'Component History')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">Stock History: {{ $component->name }}</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('components.index') }}">Components</a></li>
                <li class="breadcrumb-item"><a href="{{ route('components.show', $component) }}">{{ $component->name }}</a></li>
                <li class="breadcrumb-item active">History</li>
            </ol>
        </nav>
    </div>

    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-clock-history me-2"></i>Stock Movements ({{ $movements->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Qty</th>
                        <th>Before</th>
                        <th>After</th>
                        <th>Asset</th>
                        <th>Unit</th>
                        <th>By</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $mv)
                        <tr>
                            <td class="text-nowrap">{{ $mv->created_at->format('M d, Y H:i') }}</td>
                            <td><span class="badge bg-{{ $mv->type_badge }}">{{ $mv->type_label }}</span></td>
                            <td class="{{ $mv->quantity >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">{{ $mv->quantity >= 0 ? '+' : '' }}{{ $mv->quantity }}</td>
                            <td>{{ $mv->stock_before }}</td>
                            <td>{{ $mv->stock_after }}</td>
                            <td>
                                @if($mv->asset)
                                    <a href="{{ route('assets.show', $mv->asset) }}" class="text-decoration-none">{{ $mv->asset->name }}</a>
                                @else - @endif
                            </td>
                            <td>
                                @if($mv->componentUnit)
                                    <small class="font-monospace">{{ $mv->componentUnit->serial_number ?? '#' . $mv->componentUnit->id }}</small>
                                @else - @endif
                            </td>
                            <td><small>{{ $mv->performedBy?->name ?? '-' }}</small></td>
                            <td><small>{{ $mv->reason ?? '-' }}</small></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-5 text-muted">No stock movements recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($movements->hasPages())
            <div class="p-3 border-top">{{ $movements->links() }}</div>
        @endif
    </div>
@endsection
