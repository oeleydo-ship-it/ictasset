@extends('layouts.superadmin')
@section('title', 'Edit ' . $page->title)
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h5 class="fw-bold mb-0">Edit: {{ $page->title }}</h5>
                @if($page->is_published)
                    <span class="badge bg-success">Published</span>
                @else
                    <span class="badge bg-secondary">Draft</span>
                @endif
            </div>
            <small class="text-muted">Public URL: <code>{{ $page->slug === 'home' ? '/' : ($page->slug === 'terms' ? '/terms' : ($page->page_type === 'policy' ? '/policies/' . $page->slug : '/' . $page->slug)) }}</code></small>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('superadmin.pages.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Pages
            </a>
            <a href="{{ $page->publicUrl(true) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i> Preview Live
            </a>
            @if($hasDefaults)
                <form method="POST" action="{{ route('superadmin.pages.reset', $page) }}" class="d-inline" onsubmit="return confirm('Restore this page to its default content? Your custom edits on this page will be replaced.');">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning btn-sm">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset to Default
                    </button>
                </form>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('superadmin.pages.update', $page) }}">
        @csrf
        @method('PUT')

        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">Hero &amp; Visibility</div>
            <div class="card-body row g-3">
                <div class="col-md-5">
                    <label class="form-label">Page Title <span class="text-danger">*</span></label>
                    <input name="title" class="form-control" value="{{ old('title', $page->title) }}" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Eyebrow Label</label>
                    <input name="eyebrow" class="form-control" value="{{ old('eyebrow', $page->eyebrow) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $page->sort_order) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Hero Headline</label>
                    <input name="hero_title" class="form-control" value="{{ old('hero_title', $page->hero_title) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Hero Subtitle</label>
                    <textarea name="hero_subtitle" class="form-control" rows="2">{{ old('hero_subtitle', $page->hero_subtitle) }}</textarea>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input type="checkbox" name="is_published" value="1" class="form-check-input" id="pageIsPublished" @checked(old('is_published', $page->is_published))>
                        <label class="form-check-label" for="pageIsPublished">Published (visible on public SaaS website)</label>
                    </div>
                </div>
            </div>
        </div>

        @if($page->slug === 'home')
            @include('superadmin.pages.partials.home-sections', ['page' => $page])
        @elseif($page->slug === 'about')
            @include('superadmin.pages.partials.about-sections', ['page' => $page])
        @elseif($page->slug === 'features')
            @include('superadmin.pages.partials.features-sections', ['page' => $page])
        @elseif($page->slug === 'plans')
            @include('superadmin.pages.partials.plans-sections', ['page' => $page])
        @elseif($page->slug === 'contact')
            @include('superadmin.pages.partials.contact-sections', ['page' => $page])
        @else
            @include('superadmin.pages.partials.legal-sections', ['page' => $page])
        @endif

        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">SEO Metadata</div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">Meta Title</label>
                    <input name="meta_title" class="form-control" value="{{ old('meta_title', $page->meta_title) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Meta Description</label>
                    <textarea name="meta_description" class="form-control" rows="2">{{ old('meta_description', $page->meta_description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ route('superadmin.pages.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-check2-circle me-1"></i> Save Page Changes
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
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

        document.addEventListener('click', function (e) {
            const addBtn = e.target.closest('[data-repeater-add]');
            if (addBtn) {
                const containerId = addBtn.getAttribute('data-repeater-add');
                const tplId = addBtn.getAttribute('data-repeater-template');
                const container = document.getElementById(containerId);
                const tpl = document.getElementById(tplId);
                if (!container || !tpl) return;

                const nextIndex = parseInt(container.getAttribute('data-next-index') || '0', 10);
                const html = tpl.innerHTML.replace(/__INDEX__/g, String(nextIndex));
                container.insertAdjacentHTML('beforeend', html);
                container.setAttribute('data-next-index', String(nextIndex + 1));
                return;
            }

            const removeBtn = e.target.closest('[data-repeater-remove]');
            if (removeBtn) {
                const row = removeBtn.closest('[data-repeater-row]');
                if (row) {
                    row.remove();
                }
            }
        });
    });
</script>
@endpush
