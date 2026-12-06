@php
    $modules = old('sections.modules', $page->section('modules', []));
    $capabilitiesText = old('sections.capabilities_text', implode("\n", $page->section('capabilities', [])));
@endphp

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Feature Modules</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="featuresModulesContainer" data-repeater-template="featuresModulesTpl">+ Add Module</button>
    </div>
    <div class="card-body" id="featuresModulesContainer" data-next-index="{{ count($modules) }}">
        @foreach($modules as $i => $module)
            @php
                $bulletsText = $module['bullets_text'] ?? implode("\n", $module['bullets'] ?? []);
            @endphp
            <div class="border rounded p-3 mb-3 bg-light" data-repeater-row>
                <div class="row g-2">
                    <div class="col-md-3"><input name="sections[modules][{{ $i }}][icon]" class="form-control" placeholder="bi-pc-display" value="{{ $module['icon'] ?? 'bi-grid' }}"></div>
                    <div class="col-md-3"><input name="sections[modules][{{ $i }}][category]" class="form-control" placeholder="Category" value="{{ $module['category'] ?? '' }}"></div>
                    <div class="col-md-5"><input name="sections[modules][{{ $i }}][title]" class="form-control" placeholder="Module Title" value="{{ $module['title'] ?? '' }}"></div>
                    <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                    <div class="col-12"><textarea name="sections[modules][{{ $i }}][description]" class="form-control" rows="2" placeholder="Description">{{ $module['description'] ?? '' }}</textarea></div>
                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Key Bullet Points (one per line)</label>
                        <textarea name="sections[modules][{{ $i }}][bullets_text]" class="form-control" rows="4">{{ $bulletsText }}</textarea>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
<template id="featuresModulesTpl">
    <div class="border rounded p-3 mb-3 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-3"><input name="sections[modules][__INDEX__][icon]" class="form-control" placeholder="bi-grid" value="bi-grid"></div>
            <div class="col-md-3"><input name="sections[modules][__INDEX__][category]" class="form-control" placeholder="Category"></div>
            <div class="col-md-5"><input name="sections[modules][__INDEX__][title]" class="form-control" placeholder="Module Title"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[modules][__INDEX__][description]" class="form-control" rows="2" placeholder="Description"></textarea></div>
            <div class="col-12">
                <label class="form-label small text-muted mb-1">Key Bullet Points (one per line)</label>
                <textarea name="sections[modules][__INDEX__][bullets_text]" class="form-control" rows="4"></textarea>
            </div>
        </div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Platform Standards Checklist</div>
    <div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label">Heading</label><input name="sections[capabilities_title]" class="form-control" value="{{ old('sections.capabilities_title', $page->section('capabilities_title')) }}"></div>
        <div class="col-md-6"><label class="form-label">Subtitle</label><input name="sections[capabilities_subtitle]" class="form-control" value="{{ old('sections.capabilities_subtitle', $page->section('capabilities_subtitle')) }}"></div>
        <div class="col-12">
            <label class="form-label">Checklist Items (one per line)</label>
            <textarea name="sections[capabilities_text]" class="form-control" rows="6">{{ $capabilitiesText }}</textarea>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Bottom CTA Banner</div>
    <div class="card-body row g-3">
        <div class="col-md-5"><label class="form-label">CTA Title</label><input name="sections[cta_title]" class="form-control" value="{{ old('sections.cta_title', $page->section('cta_title')) }}"></div>
        <div class="col-md-4"><label class="form-label">CTA Subtitle</label><input name="sections[cta_subtitle]" class="form-control" value="{{ old('sections.cta_subtitle', $page->section('cta_subtitle')) }}"></div>
        <div class="col-md-3"><label class="form-label">Button Text</label><input name="sections[cta_button_text]" class="form-control" value="{{ old('sections.cta_button_text', $page->section('cta_button_text')) }}"></div>
    </div>
</div>
