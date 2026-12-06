@extends('installer.layout')
@section('title', 'Requirements')
@section('step-title', 'Step 2 of 5 — Server Requirements & Hosting Diagnostics')
@section('step1-class', 'done')
@section('step2-class', 'active')
@section('content')

    <h6 class="fw-bold mb-2"><i class="bi bi-gear me-1"></i>PHP Requirements &amp; Extensions</h6>
    <div class="table-responsive mb-4">
        <table class="table table-sm mb-0" style="font-size: 13px;">
            <tbody>
                @foreach($requirements as $req)
                    <tr>
                        <td>
                            @if($req['passed'])
                                <i class="bi bi-check-circle-fill text-success me-1"></i>
                            @else
                                <i class="bi bi-x-circle-fill text-danger me-1"></i>
                            @endif
                            {{ $req['name'] }}
                        </td>
                        <td class="text-end"><small class="{{ $req['passed'] ? 'text-muted' : 'text-danger fw-semibold' }}">{{ $req['current'] }}</small></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h6 class="fw-bold mb-2"><i class="bi bi-folder me-1"></i>Directory &amp; Configuration Permissions</h6>
    <div class="table-responsive mb-3">
        <table class="table table-sm mb-0" style="font-size: 13px;">
            <tbody>
                @foreach($permissions as $perm)
                    <tr>
                        <td>
                            @if($perm['passed'])
                                <i class="bi bi-check-circle-fill text-success me-1"></i>
                            @else
                                <i class="bi bi-x-circle-fill text-danger me-1"></i>
                            @endif
                            <code>{{ $perm['name'] }}</code>
                        </td>
                        <td class="text-end"><small class="{{ $perm['passed'] ? 'text-success' : 'text-danger fw-semibold' }}">{{ $perm['current'] }}</small></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if(!$permsPassed)
        <div class="alert alert-danger py-2 px-3 small mb-4">
            <strong>Fix Permissions:</strong> In cPanel/DirectAdmin File Manager, set permissions to <code>0755</code> (or <code>0775</code> if PHP runs as a different user) recursively on <code>storage/</code> and <code>bootstrap/cache/</code>, and ensure <code>.env</code> is writable.
        </div>
    @endif

    <h6 class="fw-bold mb-2"><i class="bi bi-activity me-1"></i>Shared Hosting Diagnostics</h6>
    <div class="table-responsive mb-4">
        <table class="table table-sm mb-0" style="font-size: 13px;">
            <tbody>
                @foreach($diagnostics as $diag)
                    <tr>
                        <td>
                            @if($diag['status'] === 'ok')
                                <i class="bi bi-check-circle-fill text-success me-1"></i>
                            @else
                                <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                            @endif
                            {{ $diag['label'] }}
                            <div class="text-muted" style="font-size: 11px;">{{ $diag['hint'] }}</div>
                        </td>
                        <td class="text-end text-nowrap">
                            <small class="{{ $diag['status'] === 'ok' ? 'text-success' : 'text-warning fw-semibold' }}">{{ $diag['current'] }}</small>
                            <div class="text-muted" style="font-size: 11px;">Rec: {{ $diag['recommended'] }}</div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('install.index') }}" class="btn btn-outline-secondary flex-fill">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
        @if($allPassed && $permsPassed)
            <a href="{{ route('install.database') }}" class="btn btn-primary flex-fill">
                <i class="bi bi-arrow-right me-1"></i>Continue
            </a>
        @else
            <a href="{{ route('install.requirements') }}" class="btn btn-warning flex-fill">
                <i class="bi bi-arrow-clockwise me-1"></i>Re-Check Requirements
            </a>
        @endif
    </div>

@endsection
