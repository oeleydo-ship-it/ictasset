@extends('layouts.app')
@section('title', 'Edit Maintenance')
@section('content')
    {{-- Edit uses the same view as create; controller passes $maintenance --}}
    @include('maintenance.create')
@endsection