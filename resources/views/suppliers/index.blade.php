@extends('layouts.app')
@section('title', 'Suppliers')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Suppliers</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Suppliers</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('suppliers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Supplier</a>
    </div>
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-truck me-2"></i>Suppliers ({{ $suppliers->total() }})</h5>
            <form class="search-box" method="GET"><i class="bi bi-search"></i><input type="text" name="search"
                    class="form-control" placeholder="Search..." value="{{ request('search') }}"></form>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Assets</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $sup)
                        <tr>
                            <td class="fw-medium">{{ $sup->name }}</td>
                            <td>{{ $sup->contact_person ?? '-' }}</td>
                            <td>{{ $sup->email ?? '-' }}</td>
                            <td>{{ $sup->phone ?? '-' }}</td>
                            <td><span class="badge bg-primary">{{ $sup->assets_count }}</span></td>
                            <td>
                                <div class="action-btns"><a href="{{ route('suppliers.show', $sup) }}"
                                        class="btn btn-icon btn-outline-info btn-sm"><i class="bi bi-eye"></i></a><a
                                        href="{{ route('suppliers.edit', $sup) }}"
                                        class="btn btn-icon btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('suppliers.destroy', $sup) }}" class="d-inline"
                                        onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button
                                            class="btn btn-icon btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty<tr>
                        <td colspan="6" class="text-center py-4 text-muted">No suppliers found</td>
                    </tr>@endforelse
                </tbody>
            </table>
        </div>
        @if($suppliers->hasPages())
        <div class="p-3">{{ $suppliers->links() }}</div>@endif
    </div>
@endsection