@extends('layouts.app')

@section('title', 'Asset QR Code - ' . $asset->asset_code)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Asset QR Code</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assets.index') }}">Assets</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assets.show', $asset) }}">{{ $asset->asset_code }}</a></li>
                    <li class="breadcrumb-item active">QR Code</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('assets.print-label', $asset) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer me-1"></i>Print Label
            </a>
            <button type="button" id="downloadQrSvgBtn" class="btn btn-primary btn-sm">
                <i class="bi bi-download me-1"></i>Download SVG
            </button>
            <a href="{{ route('assets.show', $asset) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back to Asset
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card text-center">
                <div class="card-body p-4">
                    <span class="badge bg-{{ $asset->status_badge }} mb-2">{{ $asset->status_label }}</span>
                    <h5 class="fw-bold mb-1">{{ $asset->name }}</h5>
                    <p class="text-primary fw-semibold mb-3"><code>{{ $asset->asset_code }}</code></p>

                    <div id="qrCodeWrapper" class="d-inline-block p-3 bg-white rounded border mb-3">
                        {!! QrCode::size(260)->generate(route('assets.show', $asset)) !!}
                    </div>

                    <div class="small text-muted text-start border-top pt-3 mt-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Serial Number:</span>
                            <span class="fw-medium">{{ $asset->serial_number ?: '—' }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Category:</span>
                            <span class="fw-medium">{{ $asset->category?->name ?? '—' }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Location:</span>
                            <span class="fw-medium">{{ $asset->location?->full_location ?? $asset->location?->name ?? '—' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('downloadQrSvgBtn')?.addEventListener('click', function () {
            const svg = document.querySelector('#qrCodeWrapper svg');
            if (!svg) return;
            const serializer = new XMLSerializer();
            const source = serializer.serializeToString(svg);
            const blob = new Blob([source], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = '{{ $asset->asset_code }}-qr.svg';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        });
    </script>
@endpush
