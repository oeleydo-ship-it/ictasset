<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Handover Receipt #{{ $assignment->id }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.5; margin: 24px; }
        .header { border-bottom: 2px solid #4361ee; padding-bottom: 12px; margin-bottom: 18px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: top; }
        .header-right { display: table-cell; text-align: right; vertical-align: top; color: #475569; font-size: 10px; }
        .company-name { font-size: 16px; font-weight: bold; color: #1d3557; margin: 0 0 2px; }
        .doc-title { font-size: 13px; font-weight: bold; color: #4361ee; text-transform: uppercase; letter-spacing: 0.5px; margin: 0; }
        .section-title { background: #f1f5f9; border-left: 3px solid #4361ee; padding: 6px 10px; font-weight: bold; font-size: 11px; color: #1d3557; margin: 16px 0 8px; text-transform: uppercase; }
        table.info-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.info-table td { padding: 6px 8px; border: 1px solid #e2e8f0; vertical-align: top; }
        table.info-table td.label { width: 22%; background: #f8fafc; font-weight: bold; color: #475569; }
        .acknowledgment { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 10px 12px; margin-top: 14px; font-size: 10px; color: #334155; }
        .signatures { width: 100%; margin-top: 38px; border-collapse: collapse; }
        .signatures td { width: 48%; vertical-align: bottom; padding: 0 12px; }
        .sig-line { border-top: 1px solid #334155; padding-top: 6px; margin-top: 36px; font-size: 10px; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 10px; font-weight: bold; background: #e0e7ff; color: #3730a3; }
        .footer { margin-top: 28px; border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 9px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <p class="company-name">{{ $companyName }}</p>
            <p class="doc-title">{{ $assignment->returned_date ? 'Asset Handover & Return Receipt' : 'Asset Handover Receipt' }}</p>
        </div>
        <div class="header-right">
            <div><strong>Receipt #:</strong> ASN-{{ str_pad((string) $assignment->id, 5, '0', STR_PAD_LEFT) }}</div>
            <div><strong>Status:</strong> <span class="badge">{{ $assignment->status_label }}</span></div>
            <div><strong>Generated:</strong> {{ $generatedAt->format('M d, Y H:i') }}</div>
        </div>
    </div>

    <div class="section-title">Asset Details</div>
    <table class="info-table">
        <tr>
            <td class="label">Asset Name</td>
            <td>{{ $assignment->asset?->name ?? '-' }}</td>
            <td class="label">Asset Code</td>
            <td><strong>{{ $assignment->asset?->asset_code ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">Category</td>
            <td>{{ $assignment->asset?->category?->name ?? '-' }}</td>
            <td class="label">Brand / Model</td>
            <td>{{ trim(($assignment->asset?->brand?->name ?? '') . ' ' . ($assignment->asset?->assetModel?->name ?? '')) ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Serial Number</td>
            <td>{{ $assignment->asset?->serial_number ?? '-' }}</td>
            <td class="label">Condition on Issue</td>
            <td>{{ $assignment->condition_on_issue ? ucfirst($assignment->condition_on_issue) : '-' }}</td>
        </tr>
        @if($assignment->returned_date)
            <tr>
                <td class="label">Returned Date</td>
                <td>{{ $assignment->returned_date->format('M d, Y') }}</td>
                <td class="label">Condition on Return</td>
                <td>{{ $assignment->condition_on_return ? ucfirst($assignment->condition_on_return) : '-' }}</td>
            </tr>
        @endif
    </table>

    <div class="section-title">Custodian & Assignment Details</div>
    <table class="info-table">
        <tr>
            <td class="label">Assignment Type</td>
            <td>{{ ucfirst($assignment->assignment_type) }}</td>
            <td class="label">Assigned To</td>
            <td>{{ $assignment->assigned_to_name }}</td>
        </tr>
        @if($assignment->employee)
            <tr>
                <td class="label">Employee Code</td>
                <td>{{ $assignment->employee->employee_code ?? '-' }}</td>
                <td class="label">Department</td>
                <td>{{ $assignment->employee->department?->name ?? ($assignment->department?->name ?? '-') }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Assigned Date</td>
            <td>{{ $assignment->assigned_date?->format('M d, Y') ?? '-' }}</td>
            <td class="label">Expected Return</td>
            <td>{{ $assignment->expected_return_date?->format('M d, Y') ?? 'Not specified' }}</td>
        </tr>
        <tr>
            <td class="label">Issued By</td>
            <td>{{ $assignment->assignedByUser?->name ?? '-' }}</td>
            <td class="label">Purpose</td>
            <td>{{ $assignment->purpose ?: '-' }}</td>
        </tr>
        @if($assignment->notes || $assignment->return_notes)
            <tr>
                <td class="label">Notes</td>
                <td colspan="3">{{ trim(($assignment->notes ?? '') . ' ' . ($assignment->return_notes ? '[Return] ' . $assignment->return_notes : '')) }}</td>
            </tr>
        @endif
    </table>

    <div class="acknowledgment">
        <strong>Custody Acknowledgment:</strong>
        The recipient acknowledges receipt of the IT asset listed above in the stated condition and agrees to safeguard it in accordance with company ICT policy, report any loss or malfunction promptly, and return the equipment upon request, role change, or separation.
    </div>

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line">
                    <strong>Issued By (IT / Admin):</strong> {{ $assignment->assignedByUser?->name ?? '____________________' }}<br>
                    Signature &amp; Date
                </div>
            </td>
            <td style="width: 4%;"></td>
            <td>
                <div class="sig-line">
                    <strong>Received By (Custodian):</strong> {{ $assignment->employee?->name ?? $assignment->assigned_to_name }}<br>
                    Signature &amp; Date
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Generated by {{ $companyName }} &bull; Assignment #{{ $assignment->id }} &bull; Document for internal IT asset custody tracking
    </div>
</body>
</html>
