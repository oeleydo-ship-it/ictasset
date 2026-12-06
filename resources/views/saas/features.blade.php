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
                    <p class="saas-lead mb-4">{{ $page->hero_subtitle }}</p>
                @endif

                @php($modules = $page->section('modules', []))
                @if(! empty($modules))
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($modules as $idx => $module)
                            <a href="#feature-module-{{ $idx }}" class="btn saas-btn-outline btn-sm">
                                {{ $module['category'] ?? ($module['title'] ?? 'Module') }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="saas-section">
        <div class="container">
            <div class="row g-4">
                @foreach($page->section('modules', []) as $idx => $module)
                    <div class="col-lg-6" id="feature-module-{{ $idx }}" style="scroll-margin-top: 96px;">
                        <div class="saas-card">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="saas-icon-box">
                                    <i class="bi {{ $module['icon'] ?? 'bi-grid' }}"></i>
                                </div>
                                @if(! empty($module['category']))
                                    <span class="saas-pill-blue">{{ $module['category'] }}</span>
                                @endif
                            </div>
                            <h2 class="h4 fw-bold mb-2" style="color: var(--saas-ink);">{{ $module['title'] ?? '' }}</h2>
                            <p class="mb-3" style="color: var(--saas-text);">{{ $module['description'] ?? '' }}</p>

                            @if(! empty($module['bullets']))
                                <ul class="saas-checklist mb-0">
                                    @foreach($module['bullets'] as $bullet)
                                        <li><i class="bi bi-check-circle-fill"></i><span>{{ $bullet }}</span></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @php($capabilities = $page->section('capabilities', []))
    @if(! empty($capabilities))
        <section class="saas-section-alt">
            <div class="container">
                <div class="text-center mx-auto mb-5" style="max-width: 640px;">
                    <h2 class="saas-section-title mb-2">{{ $page->section('capabilities_title', 'Built-in standards') }}</h2>
                    <p class="mb-0" style="color: var(--saas-text);">{{ $page->section('capabilities_subtitle') }}</p>
                </div>

                <div class="row g-3">
                    @foreach($capabilities as $capability)
                        <div class="col-md-6 col-lg-3">
                            <div class="saas-stat-box d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill mt-1 flex-shrink-0" style="color: var(--saas-primary);"></i>
                                <span class="small fw-semibold" style="color: var(--saas-ink-soft);">{{ $capability }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="py-5">
        <div class="container">
            <div class="saas-cta-band d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div style="max-width: 620px;">
                    <h2 class="h2 fw-bold text-white mb-2">{{ $page->section('cta_title', 'Ready to streamline IT assets?') }}</h2>
                    <p class="mb-0">{{ $page->section('cta_subtitle') }}</p>
                </div>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('saas.plans') }}" class="btn saas-btn-primary btn-lg px-4">
                        {{ $page->section('cta_button_text', 'View plans & pricing') }}
                    </a>
                    <a href="{{ route('saas.contact') }}" class="btn saas-btn-dark-outline btn-lg px-4">Contact support</a>
                </div>
            </div>
        </div>
    </section>
@endsection
