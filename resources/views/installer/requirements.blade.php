@extends('installer.layout')
@section('title', 'Requirements')
@section('step-title', 'Step 2 of 5 — Server Requirements')
@section('step1-class', 'done')
@section('step2-class', 'active')
@section('content')

    <h5 class="fw-bold mb-3"><i class="bi bi-gear me-1"></i>PHP Extensions</h5>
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
                        <td class="text-end"><small class="text-muted">{{ $req['current'] }}</small></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h5 class="fw-bold mb-3"><i class="bi bi-folder me-1"></i>Directory Permissions</h5>
    <div class="table-responsive mb-4">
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
                        <td class="text-end"><small class="{{ $perm['passed'] ? 'text-success' : 'text-danger' }}">{{ $perm['current'] }}</small></td>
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
            <button class="btn btn-secondary flex-fill" disabled>
                <i class="bi bi-x-circle me-1"></i>Fix Issues First
            </button>
        @endif
    </div>

@endsection
