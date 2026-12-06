@extends('layouts.superadmin')
@section('title', 'Website Pages & CMS')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Website Pages &amp; Legal CMS</h5>
            <p class="text-muted small mb-0">Edit your public SaaS landing page, marketing subpages, policies, and terms &amp; conditions.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('superadmin.plans.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-layers me-1"></i> Manage Plans
            </a>
            <a href="{{ route('home', ['preview' => 1]) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i> Preview Site
            </a>
            <a href="{{ route('superadmin.pages.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i> New Policy Page
            </a>
        </div>
    </div>

    @if(! $landingEnabled)
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>Public landing site is currently disabled.</strong> Guests visiting <code>/</code> are redirected to Sign In until you enable SaaS mode and Public Landing Page.
            </div>
            <a href="{{ route('superadmin.settings.general') }}" class="btn btn-sm btn-warning">Open General Settings</a>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-window-sidebar me-2"></i>Core Website Pages</span>
            <span class="badge bg-light text-dark border">{{ $corePages->count() }} pages</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Page</th>
                        <th>Route</th>
                        <th>Hero Headline</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($corePages as $page)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $page->title }}</div>
                                <small class="text-muted">{{ $page->eyebrow }}</small>
                            </td>
                            <td><code>{{ $page->slug === 'home' ? '/' : '/' . $page->slug }}</code></td>
                            <td class="small text-muted" style="max-width: 340px;">{{ \Illuminate\Support\Str::limit($page->hero_title, 75) }}</td>
                            <td>
                                @if($page->is_published)
                                    <span class="badge bg-success">Published</span>
                                @else
                                    <span class="badge bg-secondary">Draft</span>
                                @endif
                            </td>
                            <td class="small text-muted">
                                {{ $page->updated_at?->diffForHumans() ?? '—' }}
                                @if($page->updatedBy)
                                    <div class="text-muted" style="font-size: 11px;">by {{ $page->updatedBy->name }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ $page->publicUrl(true) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Preview">
                                    <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                                <a href="{{ route('superadmin.pages.edit', $page) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-pencil-square me-1"></i>Edit
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-shield-check me-2"></i>Policies &amp; Terms Pages</span>
            <span class="badge bg-light text-dark border">{{ $legalPages->count() }} documents</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>URL</th>
                        <th>Type</th>
                        <th>Effective Date</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($legalPages as $page)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $page->title }}</div>
                                <small class="text-muted">{{ \Illuminate\Support\Str::limit($page->section('summary') ?: $page->hero_subtitle, 70) }}</small>
                            </td>
                            <td><code>{{ $page->slug === 'terms' ? '/terms' : '/policies/' . $page->slug }}</code></td>
                            <td>
                                <span class="badge {{ $page->page_type === 'legal' ? 'bg-dark' : 'bg-info text-dark' }}">
                                    {{ ucfirst($page->page_type) }}
                                </span>
                                @if($page->is_system)
                                    <span class="badge bg-light text-muted border">Built-in</span>
                                @else
                                    <span class="badge bg-light text-primary border">Custom</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $page->section('effective_date', '—') }}</td>
                            <td>
                                @if($page->is_published)
                                    <span class="badge bg-success">Published</span>
                                @else
                                    <span class="badge bg-secondary">Draft</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ $page->publicUrl(true) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Preview">
                                    <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                                <a href="{{ route('superadmin.pages.edit', $page) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-pencil-square me-1"></i>Edit
                                </a>
                                @if(! $page->is_system)
                                    <form method="POST" action="{{ route('superadmin.pages.destroy', $page) }}" class="d-inline" onsubmit="return confirm('Delete this custom policy page?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
