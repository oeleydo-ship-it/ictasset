{{-- Shared filters partial for request list pages --}}
<div class="card mb-3">
    <div class="card-body p-3">
        <form method="GET" action="{{ $filterAction }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search request # or purpose..." value="{{ request('search') }}">
            </div>
            <div class="col-md">
                <select name="request_type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    @foreach(['asset','accessory','consumable','component'] as $t)
                        <option value="{{ $t }}" {{ request('request_type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md">
                <select name="priority" class="form-select form-select-sm">
                    <option value="">All Priorities</option>
                    @foreach(['low','medium','high','urgent'] as $p)
                        <option value="{{ $p }}" {{ request('priority') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
            </div>
            @if(!isset($hideStatus) || !$hideStatus)
            <div class="col-md">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    @foreach(['draft','submitted','under_review','approved','partially_approved','rejected','fulfilled','partially_fulfilled','cancelled'] as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            @if(isset($filters['departments']))
            <div class="col-md">
                <select name="department_id" class="form-select form-select-sm">
                    <option value="">All Departments</option>
                    @foreach($filters['departments'] as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-auto d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="{{ $filterAction }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>
