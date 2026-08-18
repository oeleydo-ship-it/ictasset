@extends('layouts.app')
@section('title', 'System Updates')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">System Updates</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Updates</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="alert alert-light border mb-3 small">
        <div class="fw-semibold mb-1"><i class="bi bi-shield-lock me-1"></i>Remote Update API Server</div>
        <div>Check endpoint: <code>{{ url('/api/check') }}</code></div>
        <div>Product: <code>{{ config('version.product') }}</code> | Channel: <code>{{ config('version.channel') }}</code></div>
    </div>

    {{-- Version Info Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">v{{ $currentVersion }}</div>
                <small class="text-muted">Current Version</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-info">{{ $buildDate }}</div>
                <small class="text-muted">Build Date</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">PHP {{ $phpVersion }}</div>
                <small class="text-muted">PHP Version</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-dark">{{ $laravelVersion }}</div>
                <small class="text-muted">Laravel Version</small>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Left: Update Actions --}}
        <div class="col-lg-5">

            {{-- Check for Updates --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-cloud-download me-2"></i>Check for Updates</div>
                <div class="card-body">
                    <p class="small text-muted mb-3">Connect to the update server to check if a new version is available.</p>
                    <button type="button" class="btn btn-primary btn-sm w-100" id="checkUpdatesBtn">
                        <i class="bi bi-arrow-repeat me-1"></i>Check Now
                    </button>
                    <div id="updateResult" class="mt-3" style="display:none;"></div>
                </div>
            </div>

            {{-- Download from URL --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-link-45deg me-2"></i>Download from URL</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.updates.download-url') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small">Update URL <span class="text-danger">*</span></label>
                            <input type="url" name="url" class="form-control form-control-sm" placeholder="https://example.com/updates/v1.1.0.zip" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Version <span class="text-danger">*</span></label>
                            <input type="text" name="version" class="form-control form-control-sm" placeholder="e.g. 1.1.0" required>
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100" onclick="return confirm('This will download and apply the update. A backup will be created first. Continue?')">
                            <i class="bi bi-cloud-arrow-down me-1"></i>Download & Apply
                        </button>
                    </form>
                </div>
            </div>

            {{-- Upload Zip --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-upload me-2"></i>Upload Update Package</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.updates.upload') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small">Update ZIP File <span class="text-danger">*</span></label>
                            <input type="file" name="update_file" class="form-control form-control-sm" accept=".zip" required>
                            <div class="form-text">Max 100 MB. Must contain app files and optionally database/migrations.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Version <span class="text-danger">*</span></label>
                            <input type="text" name="version" class="form-control form-control-sm" placeholder="e.g. 1.1.0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Product</label>
                            <input type="text" name="product" class="form-control form-control-sm" value="{{ config('version.product') }}">
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm w-100" onclick="return confirm('This will apply the uploaded update package. A backup will be created first. Continue?')">
                            <i class="bi bi-box-arrow-in-up me-1"></i>Upload & Apply
                        </button>
                    </form>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-cloud-upload me-2"></i>Host Signed Release</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.updates.releases.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small">Release ZIP <span class="text-danger">*</span></label>
                            <input type="file" name="release_file" class="form-control form-control-sm" accept=".zip" required>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small">Product <span class="text-danger">*</span></label>
                                <input type="text" name="product" class="form-control form-control-sm" value="{{ config('version.product') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Version <span class="text-danger">*</span></label>
                                <input type="text" name="version" class="form-control form-control-sm" placeholder="1.1.0" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4">
                                <label class="form-label small">Channel <span class="text-danger">*</span></label>
                                <input type="text" name="channel" class="form-control form-control-sm" value="{{ config('version.channel') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Type <span class="text-danger">*</span></label>
                                <select name="type" class="form-select form-select-sm" required>
                                    <option value="patch">Patch</option>
                                    <option value="minor">Minor</option>
                                    <option value="major">Major</option>
                                    <option value="hotfix">Hotfix</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Min PHP <span class="text-danger">*</span></label>
                                <input type="text" name="min_php_version" class="form-control form-control-sm" value="8.2" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Description</label>
                            <input type="text" name="description" class="form-control form-control-sm" placeholder="Short summary">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Changelog</label>
                            <textarea name="changelog" class="form-control form-control-sm" rows="3" placeholder="- Added feature X"></textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_published" value="1" id="isPublishedRelease">
                            <label class="form-check-label small" for="isPublishedRelease">Publish immediately</label>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="bi bi-shield-check me-1"></i>Upload, Sign & Save Release
                        </button>
                    </form>
                </div>
            </div>

            {{-- Update Package Structure Guide --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2"></i>Package Structure</div>
                <div class="card-body">
                    <p class="small text-muted mb-2">Your update ZIP should follow this structure:</p>
                    <pre class="small bg-light p-2 rounded mb-0" style="font-size:11px;">update-v1.1.0/
├── app/                    # Updated PHP files
├── config/                 # Updated config files
├── database/
│   └── migrations/         # New migration files
├── resources/
│   └── views/              # Updated Blade views
├── routes/                 # Updated route files
├── public/                 # Updated assets
└── update.json             # Optional manifest
    {
      "version": "1.1.0",
      "type": "minor",
      "description": "Feature update",
      "changelog": "- Added X\n- Fixed Y"
    }</pre>
                </div>
            </div>
        </div>

        {{-- Right: Update History --}}
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-server me-2"></i>Hosted Releases ({{ $releases->count() }})</div>
                <div class="card-body p-0">
                    @if($releases->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0" style="font-size:13px;">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Version</th>
                                        <th>Channel</th>
                                        <th>Status</th>
                                        <th>Checksum</th>
                                        <th>Published</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($releases as $release)
                                        <tr>
                                            <td>
                                                <strong>v{{ $release->version }}</strong>
                                                <br><small class="text-muted">{{ $release->type }}</small>
                                            </td>
                                            <td><span class="badge bg-dark">{{ $release->channel }}</span></td>
                                            <td><span class="badge bg-{{ $release->status_badge }}">{{ $release->status_label }}</span></td>
                                            <td><code style="font-size:11px;">{{ \Illuminate\Support\Str::limit($release->checksum, 16, '...') }}</code></td>
                                            <td><small>{{ $release->published_at?->format('M d, Y H:i') ?? '-' }}</small></td>
                                            <td class="text-nowrap">
                                                @if(!$release->is_published)
                                                    <form method="POST" action="{{ route('admin.updates.releases.publish', $release) }}" class="d-inline">
                                                        @csrf
                                                        <button class="btn btn-outline-success btn-sm" title="Publish"><i class="bi bi-broadcast"></i></button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('admin.updates.releases.destroy', $release) }}" class="d-inline" onsubmit="return confirm('Delete release v{{ $release->version }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-outline-danger btn-sm" title="Delete"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="6" class="bg-light py-1 px-3">
                                                <div class="small text-muted mb-1">{{ $release->description ?: 'No description provided.' }}</div>
                                                <div class="small"><strong>Signature:</strong> <code style="font-size:11px;">{{ \Illuminate\Support\Str::limit($release->signature, 80, '...') }}</code></div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted small">
                            No signed releases hosted yet.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-2"></i>Update History ({{ $history->count() }})</div>
                <div class="card-body p-0">
                    @if($history->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0" style="font-size:13px;">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Version</th>
                                        <th>Type</th>
                                        <th>Source</th>
                                        <th>Files</th>
                                        <th>Migrations</th>
                                        <th>Status</th>
                                        <th>Applied</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($history as $h)
                                        <tr>
                                            <td>
                                                <strong>v{{ $h->version }}</strong>
                                                @if($h->previous_version)
                                                    <br><small class="text-muted">from v{{ $h->previous_version }}</small>
                                                @endif
                                            </td>
                                            <td><span class="badge bg-secondary">{{ ucfirst($h->type) }}</span></td>
                                            <td><small>{{ ucfirst($h->source) }}</small></td>
                                            <td><small>{{ $h->files_updated }}</small></td>
                                            <td>
                                                @if($h->migrations_run)
                                                    <span class="badge bg-info">Yes</span>
                                                @else
                                                    <small class="text-muted">No</small>
                                                @endif
                                            </td>
                                            <td><span class="badge bg-{{ $h->status_badge }}">{{ ucfirst($h->status) }}</span></td>
                                            <td>
                                                <small>{{ $h->applied_at?->format('M d, Y H:i') ?? '-' }}</small>
                                                @if($h->appliedByUser)
                                                    <br><small class="text-muted">{{ $h->appliedByUser->name }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if($h->status === 'completed' && $h->backup_path)
                                                    <form method="POST" action="{{ route('admin.updates.rollback', $h) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to rollback to v{{ $h->previous_version }}? This will restore the backup.')">
                                                        @csrf
                                                        <button class="btn btn-outline-danger btn-sm" title="Rollback"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                    </form>
                                                @endif
                                                @if($h->error_message)
                                                    <button class="btn btn-outline-secondary btn-sm" title="{{ $h->error_message }}" data-bs-toggle="tooltip"><i class="bi bi-exclamation-triangle"></i></button>
                                                @endif
                                            </td>
                                        </tr>
                                        @if($h->changelog)
                                            <tr>
                                                <td colspan="8" class="bg-light py-1 px-3">
                                                    <small class="text-muted">{!! nl2br(e($h->changelog)) !!}</small>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-clock-history d-block fs-3 mb-2"></i>
                            No updates have been applied yet.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
    document.getElementById('checkUpdatesBtn')?.addEventListener('click', function() {
        const btn = this;
        const resultDiv = document.getElementById('updateResult');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Checking...';
        resultDiv.style.display = 'none';

        fetch('{{ route("admin.updates.check") }}', {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
        })
        .then(r => r.json())
        .then(data => {
            resultDiv.style.display = 'block';
            if (data.error) {
                resultDiv.innerHTML = '<div class="alert alert-warning py-2 small mb-0"><i class="bi bi-exclamation-triangle me-1"></i>' + data.error + '</div>';
            } else if (data.available) {
                resultDiv.innerHTML = '<div class="alert alert-success py-2 small mb-0">' +
                    '<strong><i class="bi bi-check-circle me-1"></i>Update Available: v' + data.version + '</strong>' +
                    (data.description ? '<br><small>' + data.description + '</small>' : '') +
                    (data.changelog ? '<br><small>' + data.changelog + '</small>' : '') +
                    '<form method="POST" action="{{ route("admin.updates.download") }}" class="mt-2">' +
                    '<input type="hidden" name="_token" value="{{ csrf_token() }}">' +
                    '<input type="hidden" name="download_url" value="' + data.download_url + '">' +
                    '<input type="hidden" name="version" value="' + data.version + '">' +
                    '<input type="hidden" name="checksum" value="' + (data.checksum || '') + '">' +
                    '<input type="hidden" name="signature" value="' + (data.signature || '') + '">' +
                    '<input type="hidden" name="product" value="' + (data.product || '') + '">' +
                    '<input type="hidden" name="channel" value="' + (data.channel || '') + '">' +
                    '<button type="submit" class="btn btn-success btn-sm" onclick="return confirm(\'Download and apply v' + data.version + '?\')"><i class="bi bi-download me-1"></i>Download & Apply</button>' +
                    '</form></div>';
            } else {
                resultDiv.innerHTML = '<div class="alert alert-info py-2 small mb-0"><i class="bi bi-check-circle me-1"></i>You are running the latest version.</div>';
            }
        })
        .catch(e => {
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div class="alert alert-danger py-2 small mb-0"><i class="bi bi-x-circle me-1"></i>Connection error: ' + e.message + '</div>';
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Check Now';
        });
    });
    </script>

@endsection
