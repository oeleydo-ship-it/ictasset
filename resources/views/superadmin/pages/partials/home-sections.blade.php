@php
    $stats = old('sections.stats', $page->section('stats', []));
    $highlights = old('sections.highlights', $page->section('highlights', []));
    $workflowSteps = old('sections.workflow_steps', $page->section('workflow_steps', []));
    $testimonials = old('sections.testimonials', $page->section('testimonials', []));
    $faqs = old('sections.faqs', $page->section('faqs', []));
@endphp

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Hero Buttons &amp; Trust Note</div>
    <div class="card-body row g-3">
        <div class="col-md-4">
            <label class="form-label">Primary CTA Text</label>
            <input name="sections[primary_cta_text]" class="form-control" value="{{ old('sections.primary_cta_text', $page->section('primary_cta_text')) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Secondary CTA Text</label>
            <input name="sections[secondary_cta_text]" class="form-control" value="{{ old('sections.secondary_cta_text', $page->section('secondary_cta_text')) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">Trust Note</label>
            <input name="sections[trust_note]" class="form-control" value="{{ old('sections.trust_note', $page->section('trust_note')) }}">
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Key Metrics Strip</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="homeStatsContainer" data-repeater-template="homeStatsTpl">+ Add Metric</button>
    </div>
    <div class="card-body" id="homeStatsContainer" data-next-index="{{ count($stats) }}">
        @foreach($stats as $i => $stat)
            <div class="row g-2 align-items-center mb-2" data-repeater-row>
                <div class="col-md-4"><input name="sections[stats][{{ $i }}][value]" class="form-control" placeholder="Value (e.g. 99.9%)" value="{{ $stat['value'] ?? '' }}"></div>
                <div class="col-md-7"><input name="sections[stats][{{ $i }}][label]" class="form-control" placeholder="Label" value="{{ $stat['label'] ?? '' }}"></div>
                <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-x-lg"></i></button></div>
            </div>
        @endforeach
    </div>
</div>
<template id="homeStatsTpl">
    <div class="row g-2 align-items-center mb-2" data-repeater-row>
        <div class="col-md-4"><input name="sections[stats][__INDEX__][value]" class="form-control" placeholder="Value"></div>
        <div class="col-md-7"><input name="sections[stats][__INDEX__][label]" class="form-control" placeholder="Label"></div>
        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-x-lg"></i></button></div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Core Highlights Grid</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="homeHighlightsContainer" data-repeater-template="homeHighlightsTpl">+ Add Highlight</button>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Section Heading</label>
                <input name="sections[highlights_title]" class="form-control" value="{{ old('sections.highlights_title', $page->section('highlights_title')) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Section Subtitle</label>
                <input name="sections[highlights_subtitle]" class="form-control" value="{{ old('sections.highlights_subtitle', $page->section('highlights_subtitle')) }}">
            </div>
        </div>
        <div id="homeHighlightsContainer" data-next-index="{{ count($highlights) }}">
            @foreach($highlights as $i => $item)
                <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
                    <div class="row g-2">
                        <div class="col-md-3"><input name="sections[highlights][{{ $i }}][icon]" class="form-control" placeholder="bi-laptop" value="{{ $item['icon'] ?? 'bi-check2-square' }}"></div>
                        <div class="col-md-8"><input name="sections[highlights][{{ $i }}][title]" class="form-control" placeholder="Title" value="{{ $item['title'] ?? '' }}"></div>
                        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                        <div class="col-12"><textarea name="sections[highlights][{{ $i }}][description]" class="form-control" rows="2" placeholder="Description">{{ $item['description'] ?? '' }}</textarea></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<template id="homeHighlightsTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-3"><input name="sections[highlights][__INDEX__][icon]" class="form-control" placeholder="bi-laptop" value="bi-check2-square"></div>
            <div class="col-md-8"><input name="sections[highlights][__INDEX__][title]" class="form-control" placeholder="Title"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[highlights][__INDEX__][description]" class="form-control" rows="2" placeholder="Description"></textarea></div>
        </div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">3-Step Workflow Section</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="homeStepsContainer" data-repeater-template="homeStepsTpl">+ Add Step</button>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Workflow Heading</label>
                <input name="sections[workflow_title]" class="form-control" value="{{ old('sections.workflow_title', $page->section('workflow_title')) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Workflow Subtitle</label>
                <input name="sections[workflow_subtitle]" class="form-control" value="{{ old('sections.workflow_subtitle', $page->section('workflow_subtitle')) }}">
            </div>
        </div>
        <div id="homeStepsContainer" data-next-index="{{ count($workflowSteps) }}">
            @foreach($workflowSteps as $i => $step)
                <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
                    <div class="row g-2">
                        <div class="col-md-2"><input name="sections[workflow_steps][{{ $i }}][step]" class="form-control" placeholder="01" value="{{ $step['step'] ?? '' }}"></div>
                        <div class="col-md-9"><input name="sections[workflow_steps][{{ $i }}][title]" class="form-control" placeholder="Step title" value="{{ $step['title'] ?? '' }}"></div>
                        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                        <div class="col-12"><textarea name="sections[workflow_steps][{{ $i }}][description]" class="form-control" rows="2" placeholder="Step description">{{ $step['description'] ?? '' }}</textarea></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<template id="homeStepsTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-2"><input name="sections[workflow_steps][__INDEX__][step]" class="form-control" placeholder="04"></div>
            <div class="col-md-9"><input name="sections[workflow_steps][__INDEX__][title]" class="form-control" placeholder="Step title"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[workflow_steps][__INDEX__][description]" class="form-control" rows="2" placeholder="Step description"></textarea></div>
        </div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Plans Preview Header</div>
    <div class="card-body row g-3">
        <div class="col-md-6">
            <label class="form-label">Pricing Heading</label>
            <input name="sections[pricing_title]" class="form-control" value="{{ old('sections.pricing_title', $page->section('pricing_title')) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Pricing Subtitle</label>
            <input name="sections[pricing_subtitle]" class="form-control" value="{{ old('sections.pricing_subtitle', $page->section('pricing_subtitle')) }}">
        </div>
        <div class="col-12 small text-muted">
            Plan cards shown on the landing page come directly from <a href="{{ route('superadmin.plans.index') }}">Superadmin &rarr; Plans</a>.
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Testimonials</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="homeTestimonialsContainer" data-repeater-template="homeTestimonialsTpl">+ Add Testimonial</button>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">Testimonials Heading</label>
            <input name="sections[testimonials_title]" class="form-control" value="{{ old('sections.testimonials_title', $page->section('testimonials_title')) }}">
        </div>
        <div id="homeTestimonialsContainer" data-next-index="{{ count($testimonials) }}">
            @foreach($testimonials as $i => $item)
                <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
                    <div class="row g-2">
                        <div class="col-md-5"><input name="sections[testimonials][{{ $i }}][author]" class="form-control" placeholder="Author" value="{{ $item['author'] ?? '' }}"></div>
                        <div class="col-md-6"><input name="sections[testimonials][{{ $i }}][role]" class="form-control" placeholder="Role &amp; Company" value="{{ $item['role'] ?? '' }}"></div>
                        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                        <div class="col-12"><textarea name="sections[testimonials][{{ $i }}][quote]" class="form-control" rows="2" placeholder="Quote">{{ $item['quote'] ?? '' }}</textarea></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<template id="homeTestimonialsTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-5"><input name="sections[testimonials][__INDEX__][author]" class="form-control" placeholder="Author"></div>
            <div class="col-md-6"><input name="sections[testimonials][__INDEX__][role]" class="form-control" placeholder="Role &amp; Company"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[testimonials][__INDEX__][quote]" class="form-control" rows="2" placeholder="Quote"></textarea></div>
        </div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">FAQs</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="homeFaqsContainer" data-repeater-template="homeFaqsTpl">+ Add FAQ</button>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">FAQ Heading</label>
            <input name="sections[faq_title]" class="form-control" value="{{ old('sections.faq_title', $page->section('faq_title')) }}">
        </div>
        <div id="homeFaqsContainer" data-next-index="{{ count($faqs) }}">
            @foreach($faqs as $i => $faq)
                <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
                    <div class="row g-2">
                        <div class="col-md-11"><input name="sections[faqs][{{ $i }}][question]" class="form-control" placeholder="Question" value="{{ $faq['question'] ?? '' }}"></div>
                        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                        <div class="col-12"><textarea name="sections[faqs][{{ $i }}][answer]" class="form-control" rows="2" placeholder="Answer">{{ $faq['answer'] ?? '' }}</textarea></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<template id="homeFaqsTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-11"><input name="sections[faqs][__INDEX__][question]" class="form-control" placeholder="Question"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[faqs][__INDEX__][answer]" class="form-control" rows="2" placeholder="Answer"></textarea></div>
        </div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Bottom Call-To-Action Banner</div>
    <div class="card-body row g-3">
        <div class="col-md-5">
            <label class="form-label">CTA Title</label>
            <input name="sections[cta_title]" class="form-control" value="{{ old('sections.cta_title', $page->section('cta_title')) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label">CTA Subtitle</label>
            <input name="sections[cta_subtitle]" class="form-control" value="{{ old('sections.cta_subtitle', $page->section('cta_subtitle')) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">CTA Button Text</label>
            <input name="sections[cta_button_text]" class="form-control" value="{{ old('sections.cta_button_text', $page->section('cta_button_text')) }}">
        </div>
    </div>
</div>
