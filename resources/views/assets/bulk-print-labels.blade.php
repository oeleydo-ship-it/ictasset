<!DOCTYPE html>
<html>
<head>
    <title>Bulk Asset Labels ({{ $assets->count() }})</title>
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f8f9fa;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding: 10px 14px;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
        }
        .grid {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            justify-content: flex-start;
        }
        .label {
            background: #fff;
            border: 2px solid #333;
            padding: 14px;
            width: {{ max(200, (int) ($labelSettings['width'] ?? 350)) }}px;
            min-height: {{ max(0, (int) ($labelSettings['height'] ?? 0)) }}px;
            border-radius: 8px;
            box-sizing: border-box;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .label h3 {
            margin: 0 0 4px;
            font-size: 13px;
            color: #1d3557;
        }
        .label .code {
            font-size: 18px;
            font-weight: 700;
            color: #4361ee;
            margin-bottom: 8px;
        }
        .label .info {
            font-size: 11px;
            color: #555;
            margin: 2px 0;
        }
        .label .qr {
            text-align: center;
            margin-top: 10px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <strong>Printing {{ $assets->count() }} asset label(s)</strong>
        <button type="button" onclick="window.print()" style="padding:6px 14px;cursor:pointer;">Print Labels</button>
    </div>

    <div class="grid">
        @php
            $primaryCodeVisible = in_array('asset_code', $selectedFields ?? [], true);
            $metaFields = collect($selectedFields ?? [])->reject(fn ($field) => $field === 'asset_code')->values();
        @endphp

        @foreach($assets as $asset)
            @php
                $labelValues = [
                    'asset_code' => $asset->asset_code,
                    'name' => $asset->name,
                    'serial_number' => $asset->serial_number,
                    'service_tag' => $asset->service_tag,
                    'category' => $asset->category?->name,
                    'brand' => $asset->brand?->name,
                    'model' => $asset->assetModel?->name,
                    'status' => $asset->status_label,
                    'condition' => ucfirst((string) $asset->condition),
                    'location' => $asset->location?->full_location,
                    'department' => $asset->department?->name,
                    'purchase_date' => $asset->purchase_date?->format('M d, Y'),
                    'warranty_end' => $asset->warranty_end?->format('M d, Y'),
                    'company_name' => $companyName,
                ];
            @endphp
            <div class="label">
                <h3>{{ $labelSettings['title'] ?? 'ICT Asset Management' }}</h3>
                @if($primaryCodeVisible)
                    <div class="code">{{ $labelValues['asset_code'] ?? $asset->asset_code }}</div>
                @endif
                <div class="meta">
                    @foreach($metaFields as $field)
                        @php $value = $labelValues[$field] ?? null; @endphp
                        @if($value !== null && $value !== '')
                            <div class="info"><strong>{{ $fieldLabels[$field] ?? ucwords(str_replace('_', ' ', $field)) }}:</strong> {{ $value }}</div>
                        @endif
                    @endforeach
                </div>
                @if(($labelSettings['show_qr'] ?? true))
                    <div class="qr">
                        {!! QrCode::size(110)->generate(route('assets.show', $asset)) !!}
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</body>
</html>
