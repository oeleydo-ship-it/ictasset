@php
    $includedText = old('sections.included_items_text', implode("\n", $page->section('included_items', [])));
    $faqs = old('sections.faqs', $page->section('faqs', []));
@endphp

<div class="alert alert-info d-flex justify-content-between align-items-center mb-4">
    <div>
        <i class="bi bi-layers me-2"></i>
        The pricing tiers, prices, limits, and plan features displayed on this page are managed dynamically in <strong>Superadmin &rarr; Plans</strong>.
    </div>
    <a href="{{ route('superadmin.plans.index') }}" class="btn btn-sm btn-primary flex-shrink-0">Manage Plans</a>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Billing Toggle &amp; Included Features</div>
    <div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label">Monthly Label</label><input name="sections[monthly_label]" class="form-control" value="{{ old('sections.monthly_label', $page->section('monthly_label')) }}"></div>
        <div class="col-md-4"><label class="form-label">Yearly Label</label><input name="sections[yearly_label]" class="form-control" value="{{ old('sections.yearly_label', $page->section('yearly_label')) }}"></div>
        <div class="col-md-4"><label class="form-label">Yearly Badge</label><input name="sections[yearly_badge]" class="form-control" value="{{ old('sections.yearly_badge', $page->section('yearly_badge')) }}"></div>
        <div class="col-12"><label class="form-label">Included Section Heading</label><input name="sections[included_title]" class="form-control" value="{{ old('sections.included_title', $page->section('included_title')) }}"></div>
        <div class="col-12">
            <label class="form-label">Included In Every Plan (one per line)</label>
            <textarea name="sections[included_items_text]" class="form-control" rows="5">{{ $includedText }}</textarea>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Enterprise Callout Card</div>
    <div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label">Title</label><input name="sections[enterprise_title]" class="form-control" value="{{ old('sections.enterprise_title', $page->section('enterprise_title')) }}"></div>
        <div class="col-md-6"><label class="form-label">Button Text</label><input name="sections[enterprise_button_text]" class="form-control" value="{{ old('sections.enterprise_button_text', $page->section('enterprise_button_text')) }}"></div>
        <div class="col-12"><label class="form-label">Description</label><textarea name="sections[enterprise_description]" class="form-control" rows="2">{{ old('sections.enterprise_description', $page->section('enterprise_description')) }}</textarea></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Pricing FAQs</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="plansFaqsContainer" data-repeater-template="plansFaqsTpl">+ Add FAQ</button>
    </div>
    <div class="card-body">
        <div class="mb-3"><label class="form-label">FAQ Heading</label><input name="sections[faq_title]" class="form-control" value="{{ old('sections.faq_title', $page->section('faq_title')) }}"></div>
        <div id="plansFaqsContainer" data-next-index="{{ count($faqs) }}">
            @foreach($faqs as $i => $faq)
                <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
                    <div class="row g-2">
                        <div class="col-md-11"><input name="sections[faqs][{{ $i }}][question]" class="form-control" value="{{ $faq['question'] ?? '' }}" placeholder="Question"></div>
                        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                        <div class="col-12"><textarea name="sections[faqs][{{ $i }}][answer]" class="form-control" rows="2" placeholder="Answer">{{ $faq['answer'] ?? '' }}</textarea></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<template id="plansFaqsTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-11"><input name="sections[faqs][__INDEX__][question]" class="form-control" placeholder="Question"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[faqs][__INDEX__][answer]" class="form-control" rows="2" placeholder="Answer"></textarea></div>
        </div>
    </div>
</template>
