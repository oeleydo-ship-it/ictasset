@extends('layouts.app')
@section('title', 'Edit Consumable')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">Edit Consumable: {{ $consumable->name }}</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('consumables.index') }}">Consumables</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </nav>
    </div>

    @include('consumables.create', ['consumable' => $consumable, 'brands' => $brands, 'suppliers' => $suppliers, 'mode' => 'edit'])

@endsection