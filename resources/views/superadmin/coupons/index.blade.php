@extends('layouts.superadmin')
@section('title', 'Coupons')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold mb-0">Coupons</h5>
        <a href="{{ route('superadmin.coupons.create') }}" class="btn btn-primary btn-sm">New coupon</a>
    </div>
    <div class="card table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Code</th><th>Name</th><th>Value</th><th>Uses</th><th>Window</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
                @forelse($coupons as $coupon)
                    <tr>
                        <td><code>{{ $coupon->code }}</code></td>
                        <td>{{ $coupon->name }}</td>
                        <td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : $coupon->value }}</td>
                        <td>{{ $coupon->used_count }} / {{ $coupon->max_uses ?? '∞' }}</td>
                        <td class="small text-muted">
                            {{ $coupon->starts_at?->format('M d, Y') ?? 'Now' }} → {{ $coupon->expires_at?->format('M d, Y') ?? 'No expiry' }}
                        </td>
                        <td><span class="badge {{ $coupon->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $coupon->is_active ? 'Active' : 'Off' }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('superadmin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form method="POST" action="{{ route('superadmin.coupons.destroy', $coupon) }}" class="d-inline" onsubmit="return confirm('Delete this coupon?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">No coupons.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
