@extends('layouts.superadmin')
@section('title', 'Coupons')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold mb-0">Coupons</h5>
        <a href="{{ route('superadmin.coupons.create') }}" class="btn btn-primary btn-sm">New coupon</a>
    </div>
    <div class="card table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Value</th><th>Uses</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($coupons as $coupon)
                    <tr>
                        <td><code>{{ $coupon->code }}</code></td>
                        <td>{{ $coupon->name }}</td>
                        <td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : $coupon->value }}</td>
                        <td>{{ $coupon->used_count }} / {{ $coupon->max_uses ?? '∞' }}</td>
                        <td>{{ $coupon->is_active ? 'Active' : 'Off' }}</td>
                        <td><a href="{{ route('superadmin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-secondary">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No coupons.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
