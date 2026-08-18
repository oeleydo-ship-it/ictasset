@extends('layouts.app')
@section('title', 'Maintenance Report')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Maintenance Report</h5>
        </div>
        <div class="d-flex gap-1">@include('reports.partials.export-buttons', ['reportType' => 'maintenance'])</div>
    </div>
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Type</th>
                        <th>Provider</th>
                        <th>Cost</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalCost = 0; @endphp
                    @foreach($records as $r)
                        @php $totalCost += $r->cost; @endphp
                        <tr>
                            <td>{{ $r->asset->name }}</td>
                            <td>{{ ucfirst($r->type) }}</td>
                            <td>{{ $r->service_provider ?? '-' }}</td>
                            <td>${{ number_format($r->cost, 2) }}</td>
                            <td>{{ $r->start_date->format('M d, Y') }}</td>
                            <td>{{ $r->end_date?->format('M d, Y') ?? '-' }}</td>
                            <td><span class="badge bg-{{ $r->status_badge }}">{{ ucfirst($r->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3">Total Maintenance Cost</th>
                        <th colspan="4">${{ number_format($totalCost, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection