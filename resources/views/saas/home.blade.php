@extends('layouts.saas')

@section('meta_title', (string) ($page->meta_title ?: ($page->title . ' — ' . $platformName)))
@section('meta_description', (string) ($page->meta_description ?: ($page->hero_subtitle ?? '')))

@section('content')
    <section class="saas-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    @if($page->eyebrow)
                        <span class="saas-eyebrow mb-3">
                            <i class="bi bi-layers"></i> {{ $page->eyebrow }}
                        </span>
                    @endif
                    <h1 class="saas-hero-title mb-3">{{ $page->hero_title }}</h1>
                    <p class="saas-lead mb-4">{{ $page->hero_subtitle }}</p>

                    <div class="d-flex flex-wrap gap-3 mb-3">
                        @if(\App\Models\PlatformSetting::registrationEnabled())
                            <a href="{{ route('register') }}" class="btn saas-btn-primary btn-lg px-4">
                                {{ $page->section('primary_cta_text', 'Start free trial') }}
                                <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                        @else
                            <a href="{{ route('saas.contact') }}" class="btn saas-btn-primary btn-lg px-4">
                                {{ $page->section('primary_cta_text', 'Request access') }}
                                <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                        @endif
                        <a href="{{ route('saas.features') }}" class="btn saas-btn-outline btn-lg px-4">
                            {{ $page->section('secondary_cta_text', 'Explore features') }}
                        </a>
                    </div>

                    @if($page->section('trust_note'))
                        <p class="small mb-0" style="color: var(--saas-muted);">
                            <i class="bi bi-shield-check me-1" style="color: var(--saas-success);"></i>
                            {{ $page->section('trust_note') }}
                        </p>
                    @endif
                </div>

                <div class="col-lg-6">
                    <div class="saas-mock-window">
                        <div class="saas-mock-topbar">
                            <div class="saas-mock-dots">
                                <span class="saas-mock-dot" style="background-color:#ef4444;"></span>
                                <span class="saas-mock-dot" style="background-color:#f59e0b;"></span>
                                <span class="saas-mock-dot" style="background-color:#10b981;"></span>
                            </div>
                            <span>{{ $platformName }} · Workspace Overview</span>
                            <span class="saas-pill-green">Live Sync</span>
                        </div>
                        <div class="saas-mock-body">
                            <div class="row g-2 mb-3">
                                <div class="col-6 col-sm-3">
                                    <div class="saas-mock-kpi">
                                        <div class="saas-mock-kpi-val">2,480</div>
                                        <div class="saas-mock-kpi-lbl">Tracked Assets</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="saas-mock-kpi">
                                        <div class="saas-mock-kpi-val">94.2%</div>
                                        <div class="saas-mock-kpi-lbl">Assigned</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="saas-mock-kpi">
                                        <div class="saas-mock-kpi-val">18</div>
                                        <div class="saas-mock-kpi-lbl">Open Requests</div>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="saas-mock-kpi">
                                        <div class="saas-mock-kpi-val">99.4%</div>
                                        <div class="saas-mock-kpi-lbl">License Compliance</div>
                                    </div>
                                </div>
                            </div>

                            <div class="saas-mock-panel mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="small" style="color: var(--saas-ink);">Recent Asset Activity</strong>
                                    <span class="small" style="color: var(--saas-muted);">Isolated Workspace</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center py-2 border-top small">
                                    <div>
                                        <span class="fw-semibold" style="color: var(--saas-ink);">AST-00142</span>
                                        <span class="ms-2" style="color: var(--saas-muted);">MacBook Pro 14"</span>
                                    </div>
                                    <span class="saas-pill-blue">Assigned</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center py-2 border-top small">
                                    <div>
                                        <span class="fw-semibold" style="color: var(--saas-ink);">AST-00143</span>
                                        <span class="ms-2" style="color: var(--saas-muted);">Dell Latitude 5540</span>
                                    </div>
                                    <span class="saas-pill-green">Available</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                                    <div>
                                        <span class="fw-semibold" style="color: var(--saas-ink);">LIC-MS365</span>
                                        <span class="ms-2" style="color: var(--saas-muted);">48 / 50 Seats Active</span>
                                    </div>
                                    <span class="saas-pill-amber">Renewal 14d</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php($stats = $page->section('stats', []))
            @if(! empty($stats))
                <div class="row g-3 mt-5">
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
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-5">
                <div style="max-width: 640px;">
                    <h2 class="saas-section-title mb-2">{{ $page->section('highlights_title', 'Core Capabilities') }}</h2>
                    <p class="mb-0" style="color: var(--saas-text);">{{ $page->section('highlights_subtitle') }}</p>
                </div>
                <a href="{{ route('saas.features') }}" class="btn saas-btn-outline flex-shrink-0">
                    All features <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="row g-4">
                @foreach($page->section('highlights', []) as $item)
                    <div class="col-md-6 col-lg-4">
                        <div class="saas-card">
                            <div class="saas-icon-box mb-3">
                                <i class="bi {{ $item['icon'] ?? 'bi-check2-square' }}"></i>
                            </div>
                            <h3 class="h5 fw-bold mb-2" style="color: var(--saas-ink);">{{ $item['title'] ?? '' }}</h3>
                            <p class="mb-0 small" style="color: var(--saas-text); font-size: 0.9375rem;">{{ $item['description'] ?? '' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="saas-section-alt">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 640px;">
                <h2 class="saas-section-title mb-2">{{ $page->section('workflow_title', 'How it works') }}</h2>
                <p class="mb-0" style="color: var(--saas-text);">{{ $page->section('workflow_subtitle') }}</p>
            </div>

            <div class="row g-4">
                @foreach($page->section('workflow_steps', []) as $index => $step)
                    <div class="col-lg-4">
                        <div class="saas-card">
                            <div class="saas-icon-box-dark mb-3">{{ $step['step'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</div>
                            <h3 class="h5 fw-bold mb-2" style="color: var(--saas-ink);">{{ $step['title'] ?? '' }}</h3>
                            <p class="mb-0" style="color: var(--saas-text); font-size: 0.9375rem;">{{ $step['description'] ?? '' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="saas-section">
        <div class="container">
            <div class="text-center mx-auto mb-4" style="max-width: 640px;">
                <h2 class="saas-section-title mb-2">{{ $page->section('pricing_title', 'Plans') }}</h2>
                <p class="mb-0" style="color: var(--saas-text);">{{ $page->section('pricing_subtitle') }}</p>
            </div>

            @include('saas.partials.plan-cards', ['plans' => $plans])

            <div class="text-center mt-4">
                <a href="{{ route('saas.plans') }}" class="fw-semibold" style="color: var(--saas-primary);">
                    Compare full plan details &amp; billing FAQs <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </section>

    @php($testimonials = $page->section('testimonials', []))
    @if(! empty($testimonials))
        <section class="saas-section-alt">
            <div class="container">
                <div class="text-center mx-auto mb-5" style="max-width: 640px;">
                    <h2 class="saas-section-title mb-0">{{ $page->section('testimonials_title', 'Trusted by IT teams') }}</h2>
                </div>
                <div class="row g-4">
                    @foreach($testimonials as $testimonial)
                        <div class="col-lg-4">
                            <div class="saas-card d-flex flex-column justify-content-between">
                                <p class="mb-4" style="color: var(--saas-ink-soft); font-size: 0.975rem;">
                                    “{{ $testimonial['quote'] ?? '' }}”
                                </p>
                                <div class="pt-3 border-top">
                                    <div class="fw-bold" style="color: var(--saas-ink);">{{ $testimonial['author'] ?? '' }}</div>
                                    <div class="small" style="color: var(--saas-muted);">{{ $testimonial['role'] ?? '' }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @php($faqs = $page->section('faqs', []))
    @if(! empty($faqs))
        <section class="saas-section">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <h2 class="saas-section-title text-center mb-4">{{ $page->section('faq_title', 'Frequently asked questions') }}</h2>
                        <div class="accordion" id="homeFaqAccordion">
                            @foreach($faqs as $idx => $faq)
                                <div class="accordion-item saas-faq-item">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button {{ $idx === 0 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#homeFaq{{ $idx }}">
                                            {{ $faq['question'] ?? '' }}
                                        </button>
                                    </h3>
                                    <div id="homeFaq{{ $idx }}" class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}" data-bs-parent="#homeFaqAccordion">
                                        <div class="accordion-body">{{ $faq['answer'] ?? '' }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <section class="pb-5">
        <div class="container">
            <div class="saas-cta-band d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div style="max-width: 620px;">
                    <h2 class="h2 fw-bold text-white mb-2">{{ $page->section('cta_title', 'Ready to get started?') }}</h2>
                    <p class="mb-0">{{ $page->section('cta_subtitle') }}</p>
                </div>
                <div class="d-flex flex-wrap gap-3 flex-shrink-0">
                    @if(\App\Models\PlatformSetting::registrationEnabled())
                        <a href="{{ route('register') }}" class="btn saas-btn-primary btn-lg px-4">
                            {{ $page->section('cta_button_text', 'Create your workspace') }}
                        </a>
                    @endif
                    <a href="{{ route('saas.contact') }}" class="btn saas-btn-dark-outline btn-lg px-4">
                        Contact support
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
