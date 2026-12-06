@extends('installer.layout')
@section('title', 'Installation Complete')
@section('step-title', 'Installation Complete!')
@section('step1-class', 'done')
@section('step2-class', 'done')
@section('step3-class', 'done')
@section('step4-class', 'done')
@section('step5-class', 'done')
@section('content')

    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 rounded-circle mb-3" style="width: 72px; height: 72px;">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 2.25rem;"></i>
        </div>
        <h4 class="fw-bold">Installation Successful!</h4>
        <p class="text-muted small mb-0">
            ICT Asset Management is ready in <strong>{{ ($deploymentMode ?? 'single') === 'saas' ? 'Multi-Tenant SaaS' : 'Single Company' }}</strong> mode
            ({{ $envSummary['panel']['name'] ?? 'Server' }}).
        </p>
    </div>

    {{-- Media & Symlink Delivery Status --}}
    @php
        $symlinkOk = $mediaStatus['symlink_active'] ?? (file_exists(public_path('storage')) && is_link(public_path('storage')));
    @endphp
    @if($symlinkOk)
        <div class="alert alert-success border-0 mb-3 py-2 small d-flex align-items-center gap-2">
            <i class="bi bi-link-45deg flex-shrink-0"></i>
            <span><strong>Storage symlink &amp; /media delivery are active.</strong> Logos, avatars, and uploaded files will render cleanly.</span>
        </div>
    @else
        <div class="alert alert-info border-0 mb-3 py-2 small d-flex align-items-start gap-2">
            <i class="bi bi-info-circle-fill mt-1 flex-shrink-0"></i>
            <div>
                <strong>Built-in <code>/media</code> file delivery is active.</strong>
                Your host does not have a <code>public/storage</code> symlink{{ ($mediaStatus['symlink_disabled'] ?? false) ? ' (symlink() is disabled by host)' : '' }}, so uploads are served securely via Laravel's <code>/media</code> route without needing shell access.
            </div>
        </div>
    @endif

    {{-- Detected Cron Command --}}
    <div class="card bg-light border-0 mb-3">
        <div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-semibold mb-0 small"><i class="bi bi-clock-history me-1 text-primary"></i>Scheduled Cron Command ({{ $envSummary['panel']['name'] ?? 'Panel' }})</h6>
                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" id="copyCronBtn">
                    <i class="bi bi-clipboard me-1"></i>Copy
                </button>
            </div>
            <code class="d-block bg-white border rounded p-2 small user-select-all" id="cronCommandCode">{{ $cronCommand }}</code>
            <small class="text-muted d-block mt-1" style="font-size: 11px;">{{ $envSummary['panel']['cron_hint'] ?? 'Run every minute for subscription syncs, warranty/license expiry alerts, and inventory alerts.' }}</small>
        </div>
    </div>

    {{-- Control Panel Setup Guides --}}
    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2 small"><i class="bi bi-hdd-rack me-1"></i>Control Panel Post-Install Guides</h6>
            <div class="accordion accordion-flush" id="panelAccordion">
                @foreach(($panelGuides ?? []) as $guideKey => $guide)
                    @php $isDetected = ($envSummary['panel']['key'] ?? '') === $guideKey; @endphp
                    <div class="accordion-item bg-transparent border-0">
                        <h2 class="accordion-header">
                            <button class="accordion-button {{ $isDetected ? '' : 'collapsed' }} bg-transparent p-1 small fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#guide_{{ $guideKey }}">
                                {{ $guide['title'] }}
                                @if($isDetected)<span class="badge bg-primary ms-2">Detected</span>@endif
                            </button>
                        </h2>
                        <div id="guide_{{ $guideKey }}" class="accordion-collapse collapse {{ $isDetected ? 'show' : '' }}" data-bs-parent="#panelAccordion">
                            <div class="small text-muted py-2" style="font-size: 12px;">
                                <ol class="mb-0" style="padding-left: 1.2rem;">
                                    @foreach($guide['steps'] as $stepHtml)
                                        <li>{!! $stepHtml !!}</li>
                                    @endforeach
                                </ol>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <a href="{{ url('/login') }}" class="btn btn-primary w-100">
        <i class="bi bi-box-arrow-in-right me-1"></i>Go to Login
    </a>

@push('scripts')
<script>
document.getElementById('copyCronBtn')?.addEventListener('click', function () {
    const code = document.getElementById('cronCommandCode')?.textContent || '';
    if (navigator.clipboard && code) {
        navigator.clipboard.writeText(code);
        this.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied';
    }
});
</script>
@endpush

@endsection
