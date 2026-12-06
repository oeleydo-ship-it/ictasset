@extends('layouts.saas')

@section('meta_title', (string) ($page->meta_title ?: ($page->title . ' — ' . $platformName)))
@section('meta_description', (string) ($page->meta_description ?: ($page->hero_subtitle ?? '')))

@section('content')
    <section class="saas-page-hero">
        <div class="container">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home', auth()->check() && auth()->user()->isPlatformAdmin() ? ['preview' => 1] : []) }}" style="color: var(--saas-muted);">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('saas.policies') }}" style="color: var(--saas-muted);">Policies</a></li>
                    <li class="breadcrumb-item active fw-semibold" style="color: var(--saas-ink);">{{ $page->title }}</li>
                </ol>
            </nav>

            <div style="max-width: 780px;">
                @if($page->eyebrow)
                    <span class="saas-eyebrow mb-3">{{ $page->eyebrow }}</span>
                @endif
                <h1 class="saas-page-title mb-3">{{ $page->hero_title ?: $page->title }}</h1>
                @if($page->hero_subtitle)
                    <p class="saas-lead mb-3">{{ $page->hero_subtitle }}</p>
                @endif

                <div class="d-flex flex-wrap gap-4 small" style="color: var(--saas-muted);">
                    @if($page->section('effective_date'))
                        <span><i class="bi bi-calendar3 me-1"></i>Effective: {{ $page->section('effective_date') }}</span>
                    @endif
                    @if($page->updated_at)
                        <span><i class="bi bi-clock-history me-1"></i>Last updated: {{ $page->updated_at->format('M j, Y') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="saas-section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-3">
                    <div class="saas-legal-sidebar">
                        @if(! empty($rendered['toc']))
                            <div class="saas-legal-nav mb-4">
                                <div class="small fw-bold text-uppercase mb-2" style="color: var(--saas-muted);">On this page</div>
                                @foreach($rendered['toc'] as $heading)
                                    <a href="#{{ $heading['id'] }}" class="saas-legal-nav-link">{{ $heading['title'] }}</a>
                                @endforeach
                            </div>
                        @endif

                        <div class="saas-legal-nav">
                            <div class="small fw-bold text-uppercase mb-2" style="color: var(--saas-muted);">All Legal Documents</div>
                            @foreach($policies as $policyItem)
                                <a href="{{ route('saas.policies.show', $policyItem->slug) }}"
                                   class="saas-legal-nav-link {{ $page->slug === $policyItem->slug ? 'active' : '' }}">
                                    {{ $policyItem->title }}
                                </a>
                            @endforeach
                            @if(! empty($terms))
                                <a href="{{ route('saas.terms') }}"
                                   class="saas-legal-nav-link {{ $page->slug === 'terms' ? 'active' : '' }}">
                                    {{ $terms->title }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-lg-9">
                    @if($page->section('summary'))
                        <div class="saas-summary-callout mb-4">
                            <div class="fw-bold small text-uppercase mb-1" style="color: var(--saas-primary-ink);">Plain-English Summary</div>
                            <div>{{ $page->section('summary') }}</div>
                        </div>
                    @endif

                    <div class="saas-card p-4 p-md-5">
                        <div class="saas-prose">
                            {!! $rendered['html'] !!}
                        </div>

                        @if($page->section('contact_note'))
                            <div class="mt-5 p-4 rounded-3" style="background-color: var(--saas-soft); border: 1px solid var(--saas-border);">
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                    <div class="small" style="color: var(--saas-text);">
                                        <strong class="d-block mb-1" style="color: var(--saas-ink);">Questions about this document?</strong>
                                        {{ $page->section('contact_note') }}
                                    </div>
                                    <a href="{{ route('saas.contact') }}" class="btn saas-btn-outline btn-sm flex-shrink-0">Contact Support</a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
