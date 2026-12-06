@extends('layouts.app')
@section('title', 'Assets')

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Asset Management</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Assets</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-download me-1"></i>Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('assets.export','pdf').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-pdf me-2 text-danger"></i>PDF</a></li>
                    <li><a class="dropdown-item" href="{{ route('assets.export','csv').'?'.http_build_query(request()->query()) }}"><i class="bi bi-filetype-csv me-2 text-success"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('assets.export','excel').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</a></li>
                </ul>
            </div>
            @if(auth()->user()?->hasPermission('assets.view'))
                <a href="{{ route('assets.scan') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-qr-code-scan me-1"></i>Scan</a>
            @endif
            @if(auth()->user()?->hasPermission('assets.create'))
                <a href="{{ route('assets.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Asset</a>
            @endif
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-primary">{{ $summary['total'] }}</div>
                    <small class="text-muted">Total</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-success">{{ $summary['available'] }}</div>
                    <small class="text-muted">Available</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-info">{{ $summary['assigned'] }}</div>
                    <small class="text-muted">Assigned</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-warning">{{ $summary['maintenance'] }}</div>
                    <small class="text-muted">Maintenance</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-dark">${{ number_format($summary['total_value'], 0) }}</div>
                    <small class="text-muted">Total Value</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('assets.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search code, name, serial, hostname..." value="{{ request('search') }}">
                </div>
                <div class="col-md">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach(\App\Models\Asset::statusLabels() as $s => $label)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">All Depts</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="location_id" class="form-select form-select-sm">
                        <option value="">All Locations</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="condition" class="form-select form-select-sm">
                        <option value="">All Conditions</option>
                        @foreach(['new','excellent','good','fair','poor','damaged'] as $c)
                            <option value="{{ $c }}" {{ request('condition') === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Bulk Actions Toolbar --}}
    <div class="card mb-3 d-none border-primary" id="bulkActionsBar">
        <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center gap-2 justify-content-between">
            <div class="fw-semibold small">
                <span id="selectedAssetsCount">0</span> asset(s) selected
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if(auth()->user()->hasPermission('assets.edit'))
                    <form method="POST" action="{{ route('assets.bulk-action') }}" id="bulkStatusForm" class="d-flex align-items-center gap-1">
                        @csrf
                        <input type="hidden" name="action" value="update_status">
                        <div class="bulk-asset-ids"></div>
                        <select name="status" class="form-select form-select-sm" required style="width:auto;">
                            <option value="">Set status...</option>
                            @foreach(['draft','in_stock','available','reserved','maintenance','in_repair','retired','disposed','lost','stolen'] as $bulkStatus)
                                <option value="{{ $bulkStatus }}">{{ \App\Models\Asset::statusLabel($bulkStatus) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary">Apply Status</button>
                    </form>

                    <form method="POST" action="{{ route('assets.bulk-action') }}" id="bulkTransferForm" class="d-flex align-items-center gap-1">
                        @csrf
                        <input type="hidden" name="action" value="transfer_location">
                        <div class="bulk-asset-ids"></div>
                        <select name="location_id" class="form-select form-select-sm" required style="width:auto;">
                            <option value="">Move to location...</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->full_location ?? $loc->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Move</button>
                    </form>
                @endif

                <form method="GET" action="{{ route('assets.bulk-print-labels') }}" target="_blank" id="bulkPrintForm" class="d-inline">
                    <div class="bulk-asset-ids"></div>
                    <button type="submit" class="btn btn-sm btn-outline-dark">
                        <i class="bi bi-printer me-1"></i>Print Labels
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Assets Table --}}
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-box-seam me-2"></i>Assets ({{ $assets->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 36px;">
                            <input type="checkbox" class="form-check-input" id="selectAllAssets" title="Select all">
                        </th>
                        <th>Asset Code</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Brand / Model</th>
                        <th>Assigned To</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Condition</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $asset)
                        <tr>
                            <td>
                                <input type="checkbox" class="form-check-input asset-checkbox" value="{{ $asset->id }}">
                            </td>
                            <td><code class="text-nowrap">{{ $asset->asset_code }}</code></td>
                            <td>
                                <a href="{{ route('assets.show', $asset) }}" class="text-decoration-none fw-medium">{{ $asset->name }}</a>
                                @if($asset->serial_number)
                                    <br><small class="text-muted font-monospace">S/N: {{ $asset->serial_number }}</small>
                                @endif
                            </td>
                            <td><small>{{ $asset->category?->name ?? '-' }}</small></td>
                            <td>
                                <small>{{ $asset->brand?->name ?? '' }}</small>
                                @if($asset->assetModel)<br><small class="text-muted">{{ $asset->assetModel->name }}</small>@endif
                            </td>
                            <td>
                                @if($asset->status === 'deployed')
                                    @if($asset->activeAssignment && $asset->activeAssignment->assignment_type === 'location')
                                        <small><i class="bi bi-geo-alt-fill text-info me-1"></i>Assigned to Location</small>
                                    @elseif($asset->activeAssignment && $asset->activeAssignment->assignment_type === 'department' && $asset->activeAssignment->department)
                                        <small><i class="bi bi-building-fill text-success me-1"></i>{{ $asset->activeAssignment->department->name }}</small>
                                    @elseif($asset->department)
                                        <small><i class="bi bi-building-fill text-success me-1"></i>{{ $asset->department->name }}</small>
                                    @elseif($asset->location)
                                        <small><i class="bi bi-geo-alt-fill text-info me-1"></i>Assigned to Location</small>
                                    @else
                                        <small class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Unassigned</small>
                                    @endif
                                @elseif($asset->assigned_employee)
                                    <small><i class="bi bi-person-fill text-primary me-1"></i>{{ $asset->assigned_employee->name }}</small>
                                @else
                                    <small class="text-muted">-</small>
                                @endif
                            </td>
                            <td>
                                @if($asset->status === 'deployed' && $asset->location)
                                    <small>{{ $asset->location->full_location ?? $asset->location->name }}</small>
                                @else
                                    <small>{{ $asset->location?->full_location ?? '-' }}</small>
                                @endif
                            </td>
                            <td><span class="badge bg-{{ $asset->status_badge }}">{{ $asset->status_label }}</span></td>
                            <td><span class="badge bg-{{ $asset->condition_badge }}">{{ ucfirst($asset->condition) }}</span></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="{{ route('assets.show', $asset) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                    @if(auth()->user()?->hasPermission('assets.edit'))
                                        <a href="{{ route('assets.edit', $asset) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    <a href="{{ route('assets.print-label', $asset) }}" class="btn btn-sm btn-outline-dark" title="Print Label" target="_blank"><i class="bi bi-printer"></i></a>
                                    @if(auth()->user()->hasPermission('assets.delete') && !in_array($asset->status, ['assigned','deployed','maintenance','in_repair']))
                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete"
                                                onclick="document.getElementById('deleteAssetId').value='{{ $asset->id }}'; document.getElementById('deleteAssetName').textContent='{{ e($asset->name) }} ({{ $asset->asset_code }})'; document.getElementById('deleteForm').action='{{ route('assets.destroy', $asset) }}'; new bootstrap.Modal(document.getElementById('deleteAssetModal')).show();">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-box-seam fs-3 d-block mb-2"></i>No assets found.
                                @if(request()->hasAny(['search','status','category_id','department_id','location_id','condition']))
                                    <a href="{{ route('assets.index') }}" class="ms-1">Clear filters</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assets->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">{{ $assets->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>

    {{-- Delete Confirmation Modal --}}
    @if(auth()->user()->hasPermission('assets.delete'))
    <div class="modal fade" id="deleteAssetModal" tabindex="-1" aria-labelledby="deleteAssetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-danger">
                    <h5 class="modal-title text-danger" id="deleteAssetModalLabel"><i class="bi bi-exclamation-triangle me-2"></i>Delete Asset</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong id="deleteAssetName"></strong>?</p>
                    <div class="alert alert-warning small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        This asset will be soft-deleted. All related history (assignments, maintenance, transfers, audits) will be preserved. The asset will no longer appear in active lists or counts.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <form id="deleteForm" method="POST" action="" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" id="deleteAssetId" name="asset_id" value="">
                        <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete Asset</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selectAll = document.getElementById('selectAllAssets');
            const checkboxes = Array.from(document.querySelectorAll('.asset-checkbox'));
            const bulkBar = document.getElementById('bulkActionsBar');
            const countEl = document.getElementById('selectedAssetsCount');

            function syncSelection() {
                const selectedIds = checkboxes.filter(cb => cb.checked).map(cb => cb.value);
                if (countEl) countEl.textContent = selectedIds.length;
                if (bulkBar) bulkBar.classList.toggle('d-none', selectedIds.length === 0);

                document.querySelectorAll('.bulk-asset-ids').forEach(container => {
                    container.innerHTML = '';
                    selectedIds.forEach(id => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'asset_ids[]';
                        input.value = id;
                        container.appendChild(input);
                    });
                });

                if (selectAll && checkboxes.length) {
                    selectAll.checked = selectedIds.length === checkboxes.length;
                    selectAll.indeterminate = selectedIds.length > 0 && selectedIds.length < checkboxes.length;
                }
            }

            selectAll?.addEventListener('change', function () {
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
                syncSelection();
            });

            checkboxes.forEach(cb => cb.addEventListener('change', syncSelection));
        });
    </script>
@endpush
