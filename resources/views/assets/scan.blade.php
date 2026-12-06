@extends('layouts.app')
@section('title', 'Scan Asset Barcode / QR')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="bi bi-qr-code-scan me-2 text-primary"></i>Quick-Scan Asset Lookup</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assets.index') }}">Assets</a></li>
                    <li class="breadcrumb-item active">Scan</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Assets
        </a>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Scanner / Code Input</h6>
                    <form id="scanLookupForm" class="mb-3">
                        <label for="scanCodeInput" class="form-label small text-muted">
                            Scan with a USB/Bluetooth barcode scanner, camera, or type an Asset Code, Serial Number, Barcode, or Service Tag
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                            <input type="text" id="scanCodeInput" class="form-control" placeholder="e.g. AST-000001 or Serial..." autofocus required>
                            <button type="submit" class="btn btn-primary" id="scanLookupBtn">
                                <i class="bi bi-search me-1"></i>Lookup
                            </button>
                        </div>
                    </form>

                    <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="startCameraScanBtn">
                            <i class="bi bi-camera-video me-1"></i>Use Camera Scanner
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm d-none" id="stopCameraScanBtn">
                            <i class="bi bi-stop-circle me-1"></i>Stop Camera
                        </button>
                    </div>
                    <div id="cameraStatus" class="small text-muted mt-2"></div>
                    <div id="cameraWrapper" class="mt-3 d-none">
                        <video id="scanVideo" class="w-100 rounded border bg-dark" autoplay playsinline muted style="max-height: 240px; object-fit: cover;"></video>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small"><i class="bi bi-clock-history me-1"></i>Session Scan Log</span>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="clearScanLogBtn">Clear</button>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush" id="recentScansList">
                        <div class="p-3 text-center text-muted small" id="recentScansEmpty">No scans yet in this session.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body" id="scanResultContainer">
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-qr-code-scan d-block mb-3 text-primary" style="font-size: 48px;"></i>
                        <h6 class="fw-semibold">Ready to Scan</h6>
                        <p class="small mb-0">Place cursor in the scanner box and scan an asset label or type a serial number.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('scanLookupForm');
        const input = document.getElementById('scanCodeInput');
        const resultContainer = document.getElementById('scanResultContainer');
        const recentList = document.getElementById('recentScansList');
        const recentEmpty = document.getElementById('recentScansEmpty');
        const clearBtn = document.getElementById('clearScanLogBtn');
        const startCamBtn = document.getElementById('startCameraScanBtn');
        const stopCamBtn = document.getElementById('stopCameraScanBtn');
        const cameraWrapper = document.getElementById('cameraWrapper');
        const cameraStatus = document.getElementById('cameraStatus');
        const videoEl = document.getElementById('scanVideo');
        const lookupUrl = @json(route('assets.scan.lookup'));

        let cameraStream = null;
        let scanInterval = null;

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function normalizeScannedValue(raw) {
            const trimmed = (raw || '').trim();
            // Support QR codes that encode a full URL ending with AST-... or asset URLs
            try {
                if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) {
                    const url = new URL(trimmed);
                    const parts = url.pathname.split('/').filter(Boolean);
                    if (parts.length) {
                        return parts[parts.length - 1];
                    }
                }
            } catch (e) {}
            return trimmed;
        }

        function prependHistory(asset) {
            if (recentEmpty) {
                recentEmpty.classList.add('d-none');
            }
            const item = document.createElement('a');
            item.href = asset.urls.show;
            item.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2';
            item.innerHTML = `
                <div>
                    <div class="fw-medium small">${escapeHtml(asset.name)}</div>
                    <small class="text-muted"><code>${escapeHtml(asset.asset_code)}</code>${asset.serial_number ? ' &bull; S/N ' + escapeHtml(asset.serial_number) : ''}</small>
                </div>
                <span class="badge bg-${escapeHtml(asset.status_badge)}">${escapeHtml(asset.status_label)}</span>
            `;
            recentList.prepend(item);
        }

        function renderAsset(asset) {
            resultContainer.innerHTML = `
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 border-bottom pb-3 mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">${escapeHtml(asset.name)}</h5>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <code class="fs-6">${escapeHtml(asset.asset_code)}</code>
                            <span class="badge bg-${escapeHtml(asset.status_badge)}">${escapeHtml(asset.status_label)}</span>
                            <span class="badge bg-${escapeHtml(asset.condition_badge)}">${escapeHtml(asset.condition || '-')}</span>
                            <span class="badge bg-${escapeHtml(asset.warranty_status_color)}">${escapeHtml(asset.warranty_status_label)}</span>
                        </div>
                    </div>
                    <div class="d-flex gap-1 flex-wrap">
                        <a href="${escapeHtml(asset.urls.show)}" class="btn btn-primary btn-sm"><i class="bi bi-eye me-1"></i>View</a>
                        ${asset.urls.edit ? `<a href="${escapeHtml(asset.urls.edit)}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>` : ''}
                        <a href="${escapeHtml(asset.urls.print_label)}" target="_blank" class="btn btn-outline-dark btn-sm"><i class="bi bi-printer me-1"></i>Label</a>
                        <a href="${escapeHtml(asset.urls.qrcode)}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-qr-code me-1"></i>QR</a>
                    </div>
                </div>
                <div class="row g-3 small">
                    <div class="col-sm-6"><div class="text-muted">Serial Number</div><div class="fw-medium font-monospace">${escapeHtml(asset.serial_number || '-')}</div></div>
                    <div class="col-sm-6"><div class="text-muted">Barcode</div><div class="fw-medium font-monospace">${escapeHtml(asset.barcode || '-')}</div></div>
                    <div class="col-sm-6"><div class="text-muted">Category</div><div class="fw-medium">${escapeHtml(asset.category || '-')}</div></div>
                    <div class="col-sm-6"><div class="text-muted">Brand / Model</div><div class="fw-medium">${escapeHtml([asset.brand, asset.model].filter(Boolean).join(' ') || '-')}</div></div>
                    <div class="col-sm-6"><div class="text-muted">Location</div><div class="fw-medium">${escapeHtml(asset.location || '-')}</div></div>
                    <div class="col-sm-6"><div class="text-muted">Department</div><div class="fw-medium">${escapeHtml(asset.department || '-')}</div></div>
                    <div class="col-sm-6"><div class="text-muted">Assigned To</div><div class="fw-medium">${escapeHtml(asset.assignee || 'Unassigned')}</div></div>
                </div>
            `;
        }

        async function runLookup(rawCode) {
            const code = normalizeScannedValue(rawCode);
            if (!code) return;

            resultContainer.innerHTML = `<div class="text-center py-5 text-muted"><div class="spinner-border text-primary mb-2" role="status"></div><div class="small">Searching for <code>${escapeHtml(code)}</code>...</div></div>`;
            try {
                const resp = await fetch(`${lookupUrl}?code=${encodeURIComponent(code)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await resp.json();
                if (!resp.ok || !data.found) {
                    resultContainer.innerHTML = `
                        <div class="text-center py-5">
                            <i class="bi bi-exclamation-circle text-warning d-block mb-2" style="font-size: 40px;"></i>
                            <h6 class="fw-semibold">Asset Not Found</h6>
                            <p class="small text-muted mb-0">${escapeHtml(data.message || 'No matching asset found for "' + code + '".')}</p>
                        </div>
                    `;
                    return;
                }
                renderAsset(data.asset);
                prependHistory(data.asset);
            } catch (e) {
                resultContainer.innerHTML = `<div class="alert alert-danger mb-0">Failed to look up asset. Please try again.</div>`;
            } finally {
                input.select();
            }
        }

        form?.addEventListener('submit', function (e) {
            e.preventDefault();
            runLookup(input.value);
        });

        clearBtn?.addEventListener('click', function () {
            Array.from(recentList.querySelectorAll('a')).forEach(el => el.remove());
            if (recentEmpty) {
                recentEmpty.classList.remove('d-none');
            }
        });

        function stopCamera() {
            if (scanInterval) {
                clearInterval(scanInterval);
                scanInterval = null;
            }
            if (cameraStream) {
                cameraStream.getTracks().forEach(t => t.stop());
                cameraStream = null;
            }
            cameraWrapper.classList.add('d-none');
            stopCamBtn.classList.add('d-none');
            startCamBtn.classList.remove('d-none');
        }

        stopCamBtn?.addEventListener('click', stopCamera);

        startCamBtn?.addEventListener('click', async function () {
            if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
                cameraStatus.textContent = 'Camera barcode detection is not supported by this browser. Use a handheld scanner or type the code above.';
                return;
            }
            try {
                cameraStatus.textContent = 'Starting camera...';
                cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                videoEl.srcObject = cameraStream;
                cameraWrapper.classList.remove('d-none');
                startCamBtn.classList.add('d-none');
                stopCamBtn.classList.remove('d-none');
                cameraStatus.textContent = 'Point camera at a barcode or QR label.';

                const detector = new BarcodeDetector({ formats: ['qr_code', 'code_128', 'code_39', 'ean_13'] });
                scanInterval = setInterval(async () => {
                    try {
                        const codes = await detector.detect(videoEl);
                        if (codes.length && codes[0].rawValue) {
                            input.value = codes[0].rawValue;
                            stopCamera();
                            cameraStatus.textContent = 'Scanned: ' + codes[0].rawValue;
                            runLookup(codes[0].rawValue);
                        }
                    } catch (e) {}
                }, 450);
            } catch (err) {
                cameraStatus.textContent = 'Unable to access camera. Check browser permissions.';
                stopCamera();
            }
        });
    })();
</script>
@endpush
