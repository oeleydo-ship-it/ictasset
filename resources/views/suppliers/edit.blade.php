@extends('layouts.app')
@section('title', 'Edit Supplier')
@section('content')
    @include('suppliers.create', ['supplier' => $supplier])
@endsection