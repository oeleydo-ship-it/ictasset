@extends('layouts.app')
@section('title', 'Depreciation & Valuation Report')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1">Asset Depreciation &amp; Financial Valuation Report</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reports</a></li>
                    <li class="breadcrumb-item active">Depreciation</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-1">@include('reports.partials.export-buttons', ['reportType' => 'depreciation'])</div>
    </div>

    {{-- Summary KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Assets Valued</small>
                    <div class="fs-4 fw-bold text-primary">{{ $summary['asset_count'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Original Cost</small>
                    <div class="fs-4 fw-bold">${{ number_format($summary['total_purchase_cost'], 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Current Book Value</small>
                    <div class="fs-4 fw-bold text-success">${{ number_format($summary['total_book_value'], 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Accumulated Depreciation</small>
                    <div class="fs-4 fw-bold text-danger">
                        ${{ number_format($summary['total_depreciation'], 2) }}
                        <small class="fs-6 fw-normal text-muted">({{ $summary['overall_depreciation_pct'] }}%)</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2 px-3">
            <form method="GET" action="{{ route('reports.depreciation') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Category</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Department</label>
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (string) request('department_id') === (string) $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach(['available', 'assigned', 'deployed', 'maintenance', 'in_repair', 'retired', 'disposed'] as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('reports.depreciation') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Category Breakdown --}}
    @if($byCategory->isNotEmpty())
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-transparent fw-semibold">
                <i class="bi bi-pie-chart me-2 text-primary"></i>Valuation by Category
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="text-end">Assets</th>
                            <th class="text-end">Original Cost</th>
                            <th class="text-end">Book Value</th>
                            <th class="text-end">Depreciation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($byCategory as $cat)
                            <tr>
                                <td class="fw-medium">{{ $cat['category'] }}</td>
                                <td class="text-end">{{ $cat['count'] }}</td>
                                <td class="text-end">${{ number_format($cat['purchase_cost'], 2) }}</td>
                                <td class="text-end text-success fw-medium">${{ number_format($cat['book_value'], 2) }}</td>
                                <td class="text-end text-danger">${{ number_format($cat['depreciation'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Asset-Level Depreciation Table --}}
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Asset</th>
                        <th>Category</th>
                        <th>Purchase Date</th>
                        <th>Method</th>
                        <th class="text-end">Purchase Cost</th>
                        <th class="text-end">Book Value</th>
                        <th class="text-end">Depreciation</th>
                        <th class="text-end">Dep. %</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $item)
                        @php $a = $item['asset']; @endphp
                        <tr>
                            <td><code>{{ $a->asset_code }}</code></td>
                            <td>
                                <a href="{{ route('assets.show', $a) }}" class="text-decoration-none fw-medium">{{ $a->name }}</a>
                            </td>
                            <td>{{ $a->category?->name ?? '-' }}</td>
                            <td class="text-nowrap">{{ $a->purchase_date?->format('M d, Y') ?? '-' }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', (string) ($a->depreciation_method ?? 'declining_balance'))) }}</td>
                            <td class="text-end">${{ number_format($item['purchase_cost'], 2) }}</td>
                            <td class="text-end text-success fw-semibold">${{ number_format($item['book_value'], 2) }}</td>
                            <td class="text-end text-danger">${{ number_format($item['accumulated_depreciation'], 2) }}</td>
                            <td class="text-end">{{ $item['depreciation_percent'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No assets with purchase cost found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-muted mt-2">Total: {{ $summary['asset_count'] }} assets | Generated: {{ now()->format('M d, Y H:i') }}</p>
@endsection
