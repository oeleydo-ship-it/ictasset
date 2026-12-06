@php
    $channels = old('sections.channels', $page->section('channels', []));
    $faqs = old('sections.faqs', $page->section('faqs', []));
@endphp

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Support Channels</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="contactChannelsContainer" data-repeater-template="contactChannelsTpl">+ Add Channel</button>
    </div>
    <div class="card-body" id="contactChannelsContainer" data-next-index="{{ count($channels) }}">
        @foreach($channels as $i => $channel)
            <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
                <div class="row g-2">
                    <div class="col-md-3"><input name="sections[channels][{{ $i }}][icon]" class="form-control" placeholder="bi-life-preserver" value="{{ $channel['icon'] ?? 'bi-chat-dots' }}"></div>
                    <div class="col-md-4"><input name="sections[channels][{{ $i }}][title]" class="form-control" placeholder="Channel Title" value="{{ $channel['title'] ?? '' }}"></div>
                    <div class="col-md-4"><input name="sections[channels][{{ $i }}][contact_value]" class="form-control" placeholder="support@company.com" value="{{ $channel['contact_value'] ?? '' }}"></div>
                    <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                    <div class="col-md-8"><input name="sections[channels][{{ $i }}][description]" class="form-control" placeholder="Description" value="{{ $channel['description'] ?? '' }}"></div>
                    <div class="col-md-4"><input name="sections[channels][{{ $i }}][sla]" class="form-control" placeholder="Response SLA" value="{{ $channel['sla'] ?? '' }}"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>
<template id="contactChannelsTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-3"><input name="sections[channels][__INDEX__][icon]" class="form-control" value="bi-chat-dots"></div>
            <div class="col-md-4"><input name="sections[channels][__INDEX__][title]" class="form-control" placeholder="Channel Title"></div>
            <div class="col-md-4"><input name="sections[channels][__INDEX__][contact_value]" class="form-control" placeholder="support@company.com"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-md-8"><input name="sections[channels][__INDEX__][description]" class="form-control" placeholder="Description"></div>
            <div class="col-md-4"><input name="sections[channels][__INDEX__][sla]" class="form-control" placeholder="Response SLA"></div>
        </div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Contact Info &amp; Form Settings</div>
    <div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label">Phone</label><input name="sections[phone]" class="form-control" value="{{ old('sections.phone', $page->section('phone')) }}"></div>
        <div class="col-md-4"><label class="form-label">Support Hours</label><input name="sections[support_hours]" class="form-control" value="{{ old('sections.support_hours', $page->section('support_hours')) }}"></div>
        <div class="col-md-4"><label class="form-label">Office Address</label><input name="sections[office_address]" class="form-control" value="{{ old('sections.office_address', $page->section('office_address')) }}"></div>
        <div class="col-md-6"><label class="form-label">Form Title</label><input name="sections[form_title]" class="form-control" value="{{ old('sections.form_title', $page->section('form_title')) }}"></div>
        <div class="col-md-6"><label class="form-label">Form Subtitle</label><input name="sections[form_subtitle]" class="form-control" value="{{ old('sections.form_subtitle', $page->section('form_subtitle')) }}"></div>
        <div class="col-12"><label class="form-label">Submission Success Message</label><input name="sections[success_message]" class="form-control" value="{{ old('sections.success_message', $page->section('success_message')) }}"></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Support FAQs</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="contactFaqsContainer" data-repeater-template="contactFaqsTpl">+ Add FAQ</button>
    </div>
    <div class="card-body">
        <div class="mb-3"><label class="form-label">FAQ Heading</label><input name="sections[faq_title]" class="form-control" value="{{ old('sections.faq_title', $page->section('faq_title')) }}"></div>
        <div id="contactFaqsContainer" data-next-index="{{ count($faqs) }}">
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
<template id="contactFaqsTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-11"><input name="sections[faqs][__INDEX__][question]" class="form-control" placeholder="Question"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[faqs][__INDEX__][answer]" class="form-control" rows="2" placeholder="Answer"></textarea></div>
        </div>
    </div>
</template>
