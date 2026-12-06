@extends('layouts.superadmin')
@section('title', 'New Policy Page')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Create Policy Page</h5>
            <p class="text-muted small mb-0">Add a custom policy document that automatically appears in the Policies Center and website footer.</p>
        </div>
        <a href="{{ route('superadmin.pages.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Pages
        </a>
    </div>

    <form method="POST" action="{{ route('superadmin.pages.store') }}">
        @csrf
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">Page Details</div>
            <div class="card-body row g-3">
                <div class="col-md-5">
                    <label class="form-label">Policy Title <span class="text-danger">*</span></label>
                    <input name="title" class="form-control" value="{{ old('title') }}" placeholder="e.g. Acceptable Use Policy" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">URL Slug</label>
                    <input name="slug" class="form-control" value="{{ old('slug') }}" placeholder="acceptable-use-policy">
                    <small class="text-muted">Served at <code>/policies/{slug}</code></small>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 30) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Eyebrow Badge</label>
                    <input name="eyebrow" class="form-control" value="{{ old('eyebrow', 'Legal & Compliance') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Effective Date</label>
                    <input name="effective_date" class="form-control" value="{{ old('effective_date', now()->format('F j, Y')) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Hero Title</label>
                    <input name="hero_title" class="form-control" value="{{ old('hero_title') }}" placeholder="Leave blank to use Policy Title">
                </div>
                <div class="col-12">
                    <label class="form-label">Hero Subtitle</label>
                    <textarea name="hero_subtitle" class="form-control" rows="2">{{ old('hero_subtitle') }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Plain-English Summary</label>
                    <textarea name="summary" class="form-control" rows="2">{{ old('summary') }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Document Content <span class="text-danger">*</span></label>
                    <div class="btn-group btn-group-sm mb-2" role="group">
                        <button type="button" class="btn btn-outline-secondary" data-insert-target="policyBodyCreate" data-insert-text="&#10;## Section Title&#10;&#10;">+ ## Heading</button>
                        <button type="button" class="btn btn-outline-secondary" data-insert-target="policyBodyCreate" data-insert-text="&#10;### Subheading&#10;&#10;">+ ### Subheading</button>
                        <button type="button" class="btn btn-outline-secondary" data-insert-target="policyBodyCreate" data-insert-text="&#10;- Bullet item">+ Bullet</button>
                        <button type="button" class="btn btn-outline-secondary" data-insert-target="policyBodyCreate" data-insert-text="**bold text**">+ Bold</button>
                    </div>
                    <textarea id="policyBodyCreate" name="body" class="form-control font-monospace" rows="12" required>{{ old('body', "## Overview\n\nDescribe the scope and purpose of this policy.\n\n## Key Guidelines\n\n- Guideline one\n- Guideline two") }}</textarea>
                    <small class="text-muted">Use <code>## Heading</code> to generate sections and table-of-contents links automatically.</small>
                </div>
                <div class="col-12">
                    <label class="form-label">Contact Note</label>
                    <input name="contact_note" class="form-control" value="{{ old('contact_note', 'Contact our support team if you have questions about this policy.') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">SEO Meta Title</label>
                    <input name="meta_title" class="form-control" value="{{ old('meta_title') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">SEO Meta Description</label>
                    <input name="meta_description" class="form-control" value="{{ old('meta_description') }}">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input type="checkbox" name="is_published" value="1" class="form-check-input" id="createPublished" @checked(old('is_published', true))>
                        <label class="form-check-label" for="createPublished">Publish immediately</label>
                    </div>
                </div>
            </div>
            <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary">Create Policy Page</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-insert-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = document.getElementById(btn.getAttribute('data-insert-target'));
            if (!target) return;
            const snippet = btn.getAttribute('data-insert-text') || '';
            const start = target.selectionStart || target.value.length;
            const end = target.selectionEnd || target.value.length;
            target.value = target.value.slice(0, start) + snippet + target.value.slice(end);
            target.focus();
            target.selectionStart = target.selectionEnd = start + snippet.length;
        });
    });
</script>
@endpush
