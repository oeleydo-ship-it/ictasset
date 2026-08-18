@extends('layouts.app')
@section('title', 'Supplier Details')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">{{ $supplier->name }}</h5>
    </div>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-truck me-2 text-primary"></i>Supplier Details</h6>
                <div class="detail-row"><span class="detail-label">Name</span><span
                        class="detail-value">{{ $supplier->name }}</span></div>
                <div class="detail-row"><span class="detail-label">Contact Person</span><span
                        class="detail-value">{{ $supplier->contact_person ?? '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Email</span><span
                        class="detail-value">{{ $supplier->email ?? '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Phone</span><span
                        class="detail-value">{{ $supplier->phone ?? '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Website</span><span
                        class="detail-value">{{ $supplier->website ?? '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Address</span><span
                        class="detail-value">{{ $supplier->address ?? '-' }}</span></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-box-seam me-2 text-primary"></i>Supplied Assets
                    ({{ $supplier->assets->count() }})</h6>
                @if($supplier->assets->count())
                    <ul class="list-unstyled mb-0">@foreach($supplier->assets as $a)<li class="py-1"><a
                    href="{{ route('assets.show', $a) }}">{{ $a->asset_code }} - {{ $a->name }}</a></li>@endforeach
                </ul>@else<p class="text-muted mb-0">No assets from this supplier</p>@endif
            </div>
        </div>
    </div>
@endsection