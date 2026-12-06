<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Policy / Legal Document Content</div>
    <div class="card-body row g-3">
        <div class="col-md-4">
            <label class="form-label">Effective Date</label>
            <input name="sections[effective_date]" class="form-control" value="{{ old('sections.effective_date', $page->section('effective_date')) }}" placeholder="January 1, 2026">
        </div>
        <div class="col-md-8">
            <label class="form-label">Contact Note (bottom callout)</label>
            <input name="sections[contact_note]" class="form-control" value="{{ old('sections.contact_note', $page->section('contact_note')) }}">
        </div>
        <div class="col-12">
            <label class="form-label">Plain-English Summary Callout</label>
            <textarea name="sections[summary]" class="form-control" rows="2">{{ old('sections.summary', $page->section('summary')) }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label">Full Document Body</label>
            <div class="btn-group btn-group-sm mb-2" role="group">
                <button type="button" class="btn btn-outline-secondary" data-insert-target="legalBodyInput" data-insert-text="&#10;## Section Heading&#10;&#10;">+ ## Heading</button>
                <button type="button" class="btn btn-outline-secondary" data-insert-target="legalBodyInput" data-insert-text="&#10;### Subheading&#10;&#10;">+ ### Subheading</button>
                <button type="button" class="btn btn-outline-secondary" data-insert-target="legalBodyInput" data-insert-text="&#10;- Bullet item">+ Bullet</button>
                <button type="button" class="btn btn-outline-secondary" data-insert-target="legalBodyInput" data-insert-text="**bold text**">+ Bold</button>
            </div>
            <textarea id="legalBodyInput" name="body" class="form-control font-monospace" rows="16">{{ old('body', $page->body) }}</textarea>
            <small class="text-muted">Use <code>## Heading</code> lines to generate sections and automatic Table of Contents links on the public page.</small>
        </div>
    </div>
</div>
