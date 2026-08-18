@extends('layouts.superadmin')
@section('title', 'Email templates')
@section('content')
    <h5 class="fw-bold mb-3">Email templates</h5>
    @foreach($templates as $template)
        <form method="POST" action="{{ route('superadmin.settings.templates.update', $template) }}" class="card mb-3">
            @csrf @method('PUT')
            <div class="card-header bg-white d-flex justify-content-between">
                <strong>{{ $template->name }}</strong>
                <div class="form-check mb-0">
                    <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($template->is_active)>
                    <label class="form-check-label">Active</label>
                </div>
            </div>
            <div class="card-body">
                <input name="subject" class="form-control mb-2" value="{{ $template->subject }}">
                <textarea name="body" class="form-control" rows="5">{{ $template->body }}</textarea>
                <small class="text-muted">Placeholders: {name} {workspace} {plan} {amount}</small>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    @endforeach
@endsection
