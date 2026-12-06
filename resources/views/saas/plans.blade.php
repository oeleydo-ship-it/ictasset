@extends('layouts.saas')

@section('meta_title', (string) ($page->meta_title ?: ($page->title . ' — ' . $platformName)))
@section('meta_description', (string) ($page->meta_description ?: ($page->hero_subtitle ?? '')))

@section('content')
    <section class="saas-page-hero">
        <div class="container text-center">
            <div class="mx-auto" style="max-width: 740px;">
                @if($page->eyebrow)
                    <span class="saas-eyebrow mb-3">{{ $page->eyebrow }}</span>
                @endif
                <h1 class="saas-page-title mb-3">{{ $page->hero_title ?: $page->title }}</h1>
                @if($page->hero_subtitle)
                    <p class="saas-lead mb-0">{{ $page->hero_subtitle }}</p>
                @endif
            </div>
        </div>
    </section>

    <section class="saas-section">
        <div class="container">
            @include('saas.partials.plan-cards', [
                'plans' => $plans,
                'monthlyLabel' => $page->section('monthly_label', 'Monthly billing'),
                'yearlyLabel' => $page->section('yearly_label', 'Yearly billing'),
                'yearlyBadge' => $page->section('yearly_badge', 'Save with annual'),
            ])
        </div>
    </section>

    @php($included = $page->section('included_items', []))
    @if(! empty($included))
        <section class="saas-section-alt">
            <div class="container">
                <div class="text-center mx-auto mb-4" style="max-width: 620px;">
                    <h2 class="saas-section-title mb-0">{{ $page->section('included_title', 'Included in every plan') }}</h2>
                </div>
                <div class="row g-3">
                    @foreach($included as $item)
                        <div class="col-md-6 col-lg-4">
                            <div class="saas-stat-box d-flex align-items-start gap-2">
                                <i class="bi bi-check2-circle mt-1 flex-shrink-0" style="color: var(--saas-success);"></i>
                                <span class="fw-medium" style="color: var(--saas-ink-soft); font-size: 0.9375rem;">{{ $item }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="saas-section">
        <div class="container">
            <div class="saas-cta-band d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4 mb-5">
                <div style="max-width: 640px;">
                    <span class="saas-plan-badge mb-3">Enterprise &amp; Custom</span>
                    <h2 class="h3 fw-bold text-white mb-2">{{ $page->section('enterprise_title', 'Need custom limits or invoicing?') }}</h2>
                    <p class="mb-0">{{ $page->section('enterprise_description') }}</p>
                </div>
                <div class="flex-shrink-0">
                    <a href="{{ route('saas.contact') }}" class="btn saas-btn-primary btn-lg px-4">
                        {{ $page->section('enterprise_button_text', 'Contact sales') }}
                    </a>
                </div>
            </div>

            @php($faqs = $page->section('faqs', []))
            @if(! empty($faqs))
                <div class="row justify-content-center pt-3">
                    <div class="col-lg-8">
                        <h2 class="saas-section-title text-center mb-4">{{ $page->section('faq_title', 'Billing & plan questions') }}</h2>
                        <div class="accordion" id="plansFaqAccordion">
                            @foreach($faqs as $idx => $faq)
                                <div class="accordion-item saas-faq-item">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button {{ $idx === 0 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#plansFaq{{ $idx }}">
                                            {{ $faq['question'] ?? '' }}
                                        </button>
                                    </h3>
                                    <div id="plansFaq{{ $idx }}" class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}" data-bs-parent="#plansFaqAccordion">
                                        <div class="accordion-body">{{ $faq['answer'] ?? '' }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
