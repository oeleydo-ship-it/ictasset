@extends('layouts.saas')

@section('meta_title', 'Policies & Legal Center — ' . $platformName)
@section('meta_description', 'Review all platform policies, privacy commitments, refund rules, and terms of service.')

@section('content')
    <section class="saas-page-hero">
        <div class="container">
            <div style="max-width: 740px;">
                <span class="saas-eyebrow mb-3">Legal &amp; Governance</span>
                <h1 class="saas-page-title mb-3">Policies &amp; Legal Center</h1>
                <p class="saas-lead mb-0">
                    Transparent documentation covering privacy protection, browser cookies, subscription refunds, and service terms for {{ $platformName }}.
                </p>
            </div>
        </div>
    </section>

    <section class="saas-section">
        <div class="container">
            <div class="row g-4">
                @foreach($policies as $policy)
                    <div class="col-md-6 col-lg-4">
                        <div class="saas-card d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="saas-icon-box">
                                        <i class="bi bi-file-earmark-check"></i>
                                    </div>
                                    @if($policy->section('effective_date'))
                                        <span class="small fw-medium" style="color: var(--saas-muted);">
                                            Effective {{ $policy->section('effective_date') }}
                                        </span>
                                    @endif
                                </div>
                                <h2 class="h5 fw-bold mb-2" style="color: var(--saas-ink);">{{ $policy->title }}</h2>
                                <p class="small mb-4" style="color: var(--saas-text); font-size: 0.9375rem;">
                                    {{ $policy->section('summary') ?: $policy->hero_subtitle }}
                                </p>
                            </div>
                            <a href="{{ route('saas.policies.show', $policy->slug) }}" class="fw-semibold small" style="color: var(--saas-primary);">
                                Read {{ $policy->title }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                @endforeach

                @if($terms)
                    <div class="col-md-6 col-lg-4">
                        <div class="saas-card d-flex flex-column justify-content-between" style="background-color: var(--saas-soft);">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div class="saas-icon-box-dark">
                                        <i class="bi bi-journal-text"></i>
                                    </div>
                                    @if($terms->section('effective_date'))
                                        <span class="small fw-medium" style="color: var(--saas-muted);">
                                            Effective {{ $terms->section('effective_date') }}
                                        </span>
                                    @endif
                                </div>
                                <h2 class="h5 fw-bold mb-2" style="color: var(--saas-ink);">{{ $terms->title }}</h2>
                                <p class="small mb-4" style="color: var(--saas-text); font-size: 0.9375rem;">
                                    {{ $terms->section('summary') ?: $terms->hero_subtitle }}
                                </p>
                            </div>
                            <a href="{{ route('saas.terms') }}" class="fw-semibold small" style="color: var(--saas-primary);">
                                Read {{ $terms->title }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="pb-5">
        <div class="container">
            <div class="saas-cta-band d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div style="max-width: 620px;">
                    <h2 class="h3 fw-bold text-white mb-2">Need compliance or legal clarification?</h2>
                    <p class="mb-0">Reach out to our support team for security questionnaires, billing terms, or privacy requests.</p>
                </div>
                <a href="{{ route('saas.contact') }}" class="btn saas-btn-primary btn-lg px-4 flex-shrink-0">Contact Support</a>
            </div>
        </div>
    </section>
@endsection
