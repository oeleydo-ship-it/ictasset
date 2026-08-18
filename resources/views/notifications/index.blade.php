@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Notifications</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Notifications</li>
                </ol>
            </nav>
        </div>
        <form method="POST" action="{{ route('notifications.mark-all-read') }}">
            @csrf
            <button class="btn btn-primary btn-sm"><i class="bi bi-check-all me-1"></i>Mark All Read</button>
        </form>
    </div>
    <div class="card">
        <div class="card-body p-0">
            @forelse($notifications as $n)
                @php
                    $iconMap = [
                        'stock_alert' => ['bi-exclamation-triangle', 'warning'],
                        'assignment'  => ['bi-person-check', 'primary'],
                        'maintenance' => ['bi-tools', 'info'],
                        'warranty'    => ['bi-shield-exclamation', 'danger'],
                        'license'     => ['bi-key', 'dark'],
                        'system'      => ['bi-gear', 'secondary'],
                    ];
                    $iconInfo = $iconMap[$n->type] ?? ['bi-bell', 'primary'];
                    $bgColor  = $n->read_at ? 'secondary' : $iconInfo[1];
                    $url      = $n->data['url'] ?? null;
                @endphp
                <div class="d-flex align-items-start gap-3 p-3 border-bottom {{ $n->read_at ? '' : 'bg-light' }}">
                    <div class="flex-shrink-0">
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $bgColor }}"
                            style="width:36px;height:36px;">
                            <i class="bi {{ $iconInfo[0] }} text-white" style="font-size:16px;"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="mb-1 fw-semibold" style="font-size:14px;">
                            @if($url)
                                <a href="{{ $url }}" class="text-decoration-none text-dark">{{ $n->title }}</a>
                            @else
                                {{ $n->title }}
                            @endif
                        </h6>
                        <p class="mb-1 text-muted" style="font-size:13px;">{{ $n->message }}</p>
                        <div class="d-flex align-items-center gap-2">
                            <small class="text-muted">{{ $n->created_at->diffForHumans() }}</small>
                            <span class="badge bg-{{ $iconInfo[1] }} bg-opacity-10 text-{{ $iconInfo[1] }}" style="font-size:10px;">{{ ucwords(str_replace('_', ' ', $n->type)) }}</span>
                        </div>
                    </div>
                    <div class="flex-shrink-0 d-flex align-items-center gap-2">
                        @if($url)
                            <a href="{{ $url }}" class="btn btn-outline-secondary btn-sm" title="View"><i class="bi bi-arrow-right"></i></a>
                        @endif
                        @if(!$n->read_at)
                            <form method="POST" action="{{ route('notifications.mark-read', $n) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-outline-primary btn-sm" title="Mark as read"><i class="bi bi-check"></i></button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>No notifications
                </div>
            @endforelse
        </div>
        @if($notifications->hasPages())
            <div class="p-3 border-top">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection