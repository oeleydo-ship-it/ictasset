@php
    $stats = old('sections.stats', $page->section('stats', []));
    $values = old('sections.values', $page->section('values', []));
    $milestones = old('sections.milestones', $page->section('milestones', []));
@endphp

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Company Story Content</div>
    <div class="card-body">
        <div class="btn-group btn-group-sm mb-2" role="group">
            <button type="button" class="btn btn-outline-secondary" data-insert-target="aboutBodyInput" data-insert-text="&#10;## Section Heading&#10;&#10;">+ ## Heading</button>
            <button type="button" class="btn btn-outline-secondary" data-insert-target="aboutBodyInput" data-insert-text="&#10;- Bullet point">+ Bullet</button>
            <button type="button" class="btn btn-outline-secondary" data-insert-target="aboutBodyInput" data-insert-text="**bold text**">+ Bold</button>
        </div>
        <textarea id="aboutBodyInput" name="body" class="form-control font-monospace" rows="10">{{ old('body', $page->body) }}</textarea>
        <small class="text-muted">Supports <code>## Headings</code>, <code>- Bullet lists</code>, and <code>**bold**</code> text.</small>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">About Stats</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="aboutStatsContainer" data-repeater-template="aboutStatsTpl">+ Add Stat</button>
    </div>
    <div class="card-body" id="aboutStatsContainer" data-next-index="{{ count($stats) }}">
        @foreach($stats as $i => $stat)
            <div class="row g-2 align-items-center mb-2" data-repeater-row>
                <div class="col-md-4"><input name="sections[stats][{{ $i }}][value]" class="form-control" placeholder="Value" value="{{ $stat['value'] ?? '' }}"></div>
                <div class="col-md-7"><input name="sections[stats][{{ $i }}][label]" class="form-control" placeholder="Label" value="{{ $stat['label'] ?? '' }}"></div>
                <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-x-lg"></i></button></div>
            </div>
        @endforeach
    </div>
</div>
<template id="aboutStatsTpl">
    <div class="row g-2 align-items-center mb-2" data-repeater-row>
        <div class="col-md-4"><input name="sections[stats][__INDEX__][value]" class="form-control" placeholder="Value"></div>
        <div class="col-md-7"><input name="sections[stats][__INDEX__][label]" class="form-control" placeholder="Label"></div>
        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-x-lg"></i></button></div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Values &amp; Principles</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="aboutValuesContainer" data-repeater-template="aboutValuesTpl">+ Add Value</button>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">Values Section Heading</label>
            <input name="sections[values_title]" class="form-control" value="{{ old('sections.values_title', $page->section('values_title')) }}">
        </div>
        <div id="aboutValuesContainer" data-next-index="{{ count($values) }}">
            @foreach($values as $i => $val)
                <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
                    <div class="row g-2">
                        <div class="col-md-3"><input name="sections[values][{{ $i }}][icon]" class="form-control" placeholder="bi-bullseye" value="{{ $val['icon'] ?? 'bi-stars' }}"></div>
                        <div class="col-md-8"><input name="sections[values][{{ $i }}][title]" class="form-control" placeholder="Title" value="{{ $val['title'] ?? '' }}"></div>
                        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                        <div class="col-12"><textarea name="sections[values][{{ $i }}][description]" class="form-control" rows="2">{{ $val['description'] ?? '' }}</textarea></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<template id="aboutValuesTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-3"><input name="sections[values][__INDEX__][icon]" class="form-control" value="bi-stars"></div>
            <div class="col-md-8"><input name="sections[values][__INDEX__][title]" class="form-control" placeholder="Title"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[values][__INDEX__][description]" class="form-control" rows="2" placeholder="Description"></textarea></div>
        </div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Milestones</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add="aboutMilestonesContainer" data-repeater-template="aboutMilestonesTpl">+ Add Milestone</button>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">Milestones Heading</label>
            <input name="sections[milestones_title]" class="form-control" value="{{ old('sections.milestones_title', $page->section('milestones_title')) }}">
        </div>
        <div id="aboutMilestonesContainer" data-next-index="{{ count($milestones) }}">
            @foreach($milestones as $i => $ms)
                <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
                    <div class="row g-2">
                        <div class="col-md-3"><input name="sections[milestones][{{ $i }}][year]" class="form-control" placeholder="Stage / Year" value="{{ $ms['year'] ?? '' }}"></div>
                        <div class="col-md-8"><input name="sections[milestones][{{ $i }}][title]" class="form-control" placeholder="Title" value="{{ $ms['title'] ?? '' }}"></div>
                        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
                        <div class="col-12"><textarea name="sections[milestones][{{ $i }}][description]" class="form-control" rows="2">{{ $ms['description'] ?? '' }}</textarea></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<template id="aboutMilestonesTpl">
    <div class="border rounded p-3 mb-2 bg-light" data-repeater-row>
        <div class="row g-2">
            <div class="col-md-3"><input name="sections[milestones][__INDEX__][year]" class="form-control" placeholder="Stage / Year"></div>
            <div class="col-md-8"><input name="sections[milestones][__INDEX__][title]" class="form-control" placeholder="Title"></div>
            <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-repeater-remove><i class="bi bi-trash"></i></button></div>
            <div class="col-12"><textarea name="sections[milestones][__INDEX__][description]" class="form-control" rows="2" placeholder="Description"></textarea></div>
        </div>
    </div>
</template>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Bottom CTA Banner</div>
    <div class="card-body row g-3">
        <div class="col-md-5"><label class="form-label">CTA Title</label><input name="sections[cta_title]" class="form-control" value="{{ old('sections.cta_title', $page->section('cta_title')) }}"></div>
        <div class="col-md-4"><label class="form-label">CTA Subtitle</label><input name="sections[cta_subtitle]" class="form-control" value="{{ old('sections.cta_subtitle', $page->section('cta_subtitle')) }}"></div>
        <div class="col-md-3"><label class="form-label">Button Text</label><input name="sections[cta_button_text]" class="form-control" value="{{ old('sections.cta_button_text', $page->section('cta_button_text')) }}"></div>
    </div>
</div>
