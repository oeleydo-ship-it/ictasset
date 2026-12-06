<!DOCTYPE html>
<html>

<head>
    <title>Asset Label - {{ $asset->asset_code }}</title>
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }

        .label {
            border: 2px solid #333;
            padding: 15px;
            width: {{ max(200, (int) ($labelSettings['width'] ?? 350)) }}px;
            min-height: {{ max(0, (int) ($labelSettings['height'] ?? 0)) }}px;
            margin: 0 auto;
            border-radius: 8px;
            box-sizing: border-box;
        }

        .label h3 {
            margin: 0 0 5px;
            font-size: 14px;
            color: #1d3557;
        }

        .label .code {
            font-size: 20px;
            font-weight: 700;
            color: #4361ee;
            margin-bottom: 10px;
        }

        .label .info {
            font-size: 11px;
            color: #555;
            margin: 3px 0;
        }

        .label .qr {
            text-align: center;
            margin-top: 10px;
        }

        .label .meta {
            margin-top: 8px;
        }

        @media print {
            body {
                padding: 0;
            }
        }
    </style>
</head>

<body>
    <div class="label">
        <h3>{{ $labelSettings['title'] ?? 'ICT Asset Management' }}</h3>

        @php
            $primaryCodeVisible = in_array('asset_code', $selectedFields ?? [], true);
            $metaFields = collect($selectedFields ?? [])->reject(fn ($field) => $field === 'asset_code')->values();
        @endphp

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
                {!! QrCode::size(120)->generate(route('assets.show', $asset)) !!}
            </div>
        @endif
    </div>
    <script>window.print();</script>
</body>

</html>