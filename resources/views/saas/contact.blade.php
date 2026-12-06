@extends('layouts.saas')

@section('meta_title', (string) ($page->meta_title ?: ($page->title . ' — ' . $platformName)))
@section('meta_description', (string) ($page->meta_description ?: ($page->hero_subtitle ?? '')))

@section('content')
    <section class="saas-page-hero">
        <div class="container">
            <div style="max-width: 740px;">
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

    @php($channels = $page->section('channels', []))
    @if(! empty($channels))
        <section class="saas-section pb-0">
            <div class="container">
                <div class="row g-4">
                    @foreach($channels as $channel)
                        <div class="col-md-4">
                            <div class="saas-card">
                                <div class="saas-icon-box mb-3">
                                    <i class="bi {{ $channel['icon'] ?? 'bi-chat-dots' }}"></i>
                                </div>
                                <h2 class="h5 fw-bold mb-2" style="color: var(--saas-ink);">{{ $channel['title'] ?? '' }}</h2>
                                <p class="small mb-3" style="color: var(--saas-text); font-size: 0.925rem;">{{ $channel['description'] ?? '' }}</p>
                                @if(! empty($channel['contact_value']))
                                    <div class="fw-semibold small mb-1" style="color: var(--saas-primary);">{{ $channel['contact_value'] }}</div>
                                @endif
                                @if(! empty($channel['sla']))
                                    <div class="small" style="color: var(--saas-muted);">{{ $channel['sla'] }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="saas-section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-7">
                    <div class="saas-card">
                        <h2 class="h4 fw-bold mb-1" style="color: var(--saas-ink);">{{ $page->section('form_title', 'Send us a message') }}</h2>
                        <p class="small mb-4" style="color: var(--saas-text);">{{ $page->section('form_subtitle') }}</p>

                        @if(session('success'))
                            <div class="alert mb-4" style="background-color:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; border-radius:10px;">
                                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="alert mb-4" style="background-color:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:10px;">
                                <ul class="mb-0 ps-3 small">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('saas.contact.submit') }}">
                            @csrf
                            <div class="saas-hp-field" aria-hidden="true">
                                <label for="contactWebsite">Website</label>
                                <input type="text" id="contactWebsite" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control saas-input" value="{{ old('name') }}" placeholder="Jane Doe" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Work Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control saas-input" value="{{ old('email') }}" placeholder="jane@company.com" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Company / Workspace</label>
                                    <input type="text" name="company" class="form-control saas-input" value="{{ old('company') }}" placeholder="Acme Corp">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Topic <span class="text-danger">*</span></label>
                                    <select name="topic" class="form-select saas-input" required>
                                        @foreach(\App\Models\ContactMessage::TOPICS as $key => $label)
                                            <option value="{{ $key }}" @selected(old('topic', 'support') === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Subject <span class="text-danger">*</span></label>
                                    <input type="text" name="subject" class="form-control saas-input" value="{{ old('subject') }}" placeholder="How can we help?" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Message <span class="text-danger">*</span></label>
                                    <textarea name="message" rows="5" class="form-control saas-input" placeholder="Describe your question, workspace details, or request..." required>{{ old('message') }}</textarea>
                                </div>
                                <div class="col-12 pt-2">
                                    <button type="submit" class="btn saas-btn-primary px-4">
                                        Submit inquiry <i class="bi bi-send ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="saas-card mb-4" style="background-color: var(--saas-soft);">
                        <h3 class="h5 fw-bold mb-3" style="color: var(--saas-ink);">Direct Support Information</h3>

                        <div class="mb-3 pb-3 border-bottom">
                            <div class="small fw-semibold text-uppercase" style="color: var(--saas-muted);">Support Email</div>
                            <div class="fw-semibold mt-1" style="color: var(--saas-ink);">{{ $supportEmail ?: ($platformEmail ?: 'support@example.com') }}</div>
                        </div>

                        @if($page->section('phone'))
                            <div class="mb-3 pb-3 border-bottom">
                                <div class="small fw-semibold text-uppercase" style="color: var(--saas-muted);">Phone</div>
                                <div class="fw-semibold mt-1" style="color: var(--saas-ink);">{{ $page->section('phone') }}</div>
                            </div>
                        @endif

                        @if($page->section('support_hours'))
                            <div class="mb-3 pb-3 border-bottom">
                                <div class="small fw-semibold text-uppercase" style="color: var(--saas-muted);">Support Hours</div>
                                <div class="fw-semibold mt-1" style="color: var(--saas-ink);">{{ $page->section('support_hours') }}</div>
                            </div>
                        @endif

                        @if($page->section('office_address'))
                            <div>
                                <div class="small fw-semibold text-uppercase" style="color: var(--saas-muted);">Office</div>
                                <div class="fw-semibold mt-1" style="color: var(--saas-ink);">{{ $page->section('office_address') }}</div>
                            </div>
                        @endif
                    </div>

                    <div class="saas-card">
                        <h3 class="h6 fw-bold text-uppercase mb-3" style="color: var(--saas-muted);">Policies &amp; Legal Resources</h3>
                        <p class="small mb-3" style="color: var(--saas-text);">Looking for privacy terms, billing cancellation rules, or service agreements?</p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('saas.policies') }}" class="btn saas-btn-outline btn-sm">Policies Center</a>
                            <a href="{{ route('saas.terms') }}" class="btn saas-btn-outline btn-sm">Terms &amp; Conditions</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php($faqs = $page->section('faqs', []))
    @if(! empty($faqs))
        <section class="saas-section-alt">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <h2 class="saas-section-title text-center mb-4">{{ $page->section('faq_title', 'Common support topics') }}</h2>
                        <div class="accordion" id="contactFaqAccordion">
                            @foreach($faqs as $idx => $faq)
                                <div class="accordion-item saas-faq-item">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button {{ $idx === 0 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#contactFaq{{ $idx }}">
                                            {{ $faq['question'] ?? '' }}
                                        </button>
                                    </h3>
                                    <div id="contactFaq{{ $idx }}" class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}" data-bs-parent="#contactFaqAccordion">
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
@endsection
