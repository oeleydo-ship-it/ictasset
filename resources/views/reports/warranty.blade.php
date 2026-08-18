@extends('layouts.app')
@section('title', 'Warranty Report')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-1">Warranty Report</h5></div>
        <div class="d-flex gap-1">@include('reports.partials.export-buttons', ['reportType' => 'warranty'])</div>
    </div>
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Asset</th>
                        <th>Warranty Start</th>
                        <th>Warranty End</th>
                        <th>Status</th>
                        <th>Days Left</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assets as $a)
                        @php $daysLeft = now()->diffInDays($a->warranty_end, false); @endphp
                        <tr>
                            <td><code>{{ $a->asset_code }}</code></td>
                            <td><a href="{{ route('assets.show', $a) }}">{{ $a->name }}</a></td>
                            <td>{{ $a->warranty_start?->format('M d, Y') ?? '-' }}</td>
                            <td>{{ $a->warranty_end->format('M d, Y') }}</td>
                            <td><span
                                    class="badge bg-{{ $daysLeft <= 0 ? 'danger' : ($daysLeft <= 90 ? 'warning' : 'success') }}">{{ $daysLeft <= 0 ? 'Expired' : ($daysLeft <= 90 ? 'Expiring Soon' : 'Active') }}</span>
                            </td>
                            <td>{{ $daysLeft > 0 ? $daysLeft . ' days' : 'Expired' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection