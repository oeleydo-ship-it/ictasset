@extends('layouts.saas')

@section('meta_title', (string) ($page->meta_title ?: ($page->title . ' — ' . $platformName)))
@section('meta_description', (string) ($page->meta_description ?: ($page->hero_subtitle ?? '')))

@section('content')
    <section class="saas-page-hero">
        <div class="container">
            <div style="max-width: 760px;">
                @if($page->eyebrow)
                    <span class="saas-eyebrow mb-3">{{ $page->eyebrow }}</span>
                @endif
                <h1 class="saas-page-title mb-3">{{ $page->hero_title ?: $page->title }}</h1>
                @if($page->hero_subtitle)
                    <p class="saas-lead mb-0">{{ $page->hero_subtitle }}</p>
                @endif
            </div>

            @php($stats = $page->section('stats', []))
            @if(! empty($stats))
                <div class="row g-3 mt-4">
                    @foreach($stats as $stat)
                        <div class="col-6 col-lg-3">
                            <div class="saas-stat-box">
                                <div class="saas-stat-value">{{ $stat['value'] ?? '' }}</div>
                                <div class="saas-stat-label">{{ $stat['label'] ?? '' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="saas-section">
        <div class="container">
            <div class="row g-5 align-items-start">
                <div class="col-lg-8">
                    <div class="saas-prose">
                        {!! $rendered['html'] !!}
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="saas-card" style="background-color: var(--saas-soft);">
                        <h3 class="h5 fw-bold mb-3" style="color: var(--saas-ink);">At a glance</h3>
                        <ul class="saas-checklist mb-4">
                            <li><i class="bi bi-check-circle-fill"></i><span>Multi-tenant isolated workspaces</span></li>
                            <li><i class="bi bi-check-circle-fill"></i><span>Full hardware, license, and stock lifecycles</span></li>
                            <li><i class="bi bi-check-circle-fill"></i><span>Role-based permissions &amp; audit trails</span></li>
                            <li><i class="bi bi-check-circle-fill"></i><span>Printable QR tags and PDF receipts</span></li>
                        </ul>
                        <a href="{{ route('saas.contact') }}" class="btn saas-btn-primary w-100">Talk with our team</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php($values = $page->section('values', []))
    @if(! empty($values))
        <section class="saas-section-alt">
            <div class="container">
                <h2 class="saas-section-title mb-4">{{ $page->section('values_title', 'Our Principles') }}</h2>
                <div class="row g-4">
                    @foreach($values as $value)
                        <div class="col-md-6 col-lg-3">
                            <div class="saas-card">
                                <div class="saas-icon-box mb-3">
                                    <i class="bi {{ $value['icon'] ?? 'bi-stars' }}"></i>
                                </div>
                                <h3 class="h5 fw-bold mb-2" style="color: var(--saas-ink);">{{ $value['title'] ?? '' }}</h3>
                                <p class="small mb-0" style="color: var(--saas-text); font-size: 0.925rem;">{{ $value['description'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @php($milestones = $page->section('milestones', []))
    @if(! empty($milestones))
        <section class="saas-section">
            <div class="container">
                <h2 class="saas-section-title mb-4">{{ $page->section('milestones_title', 'Platform Evolution') }}</h2>
                <div class="row g-4">
                    @foreach($milestones as $milestone)
                        <div class="col-md-6">
                            <div class="saas-card">
                                <span class="saas-eyebrow mb-3">{{ $milestone['year'] ?? '' }}</span>
                                <h3 class="h5 fw-bold mb-2" style="color: var(--saas-ink);">{{ $milestone['title'] ?? '' }}</h3>
                                <p class="mb-0" style="color: var(--saas-text); font-size: 0.9375rem;">{{ $milestone['description'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="pb-5">
        <div class="container">
            <div class="saas-cta-band d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div style="max-width: 620px;">
                    <h2 class="h2 fw-bold text-white mb-2">{{ $page->section('cta_title', 'See how it fits your organization') }}</h2>
                    <p class="mb-0">{{ $page->section('cta_subtitle') }}</p>
                </div>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('saas.features') }}" class="btn saas-btn-primary btn-lg px-4">
                        {{ $page->section('cta_button_text', 'Explore features') }}
                    </a>
                    <a href="{{ route('saas.plans') }}" class="btn saas-btn-dark-outline btn-lg px-4">View plans</a>
                </div>
            </div>
        </div>
    </section>
@endsection
