<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; margin: 24px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #2563eb; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; color: #2563eb; }
        .meta { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; }
        th { background-color: #f3f4f6; }
        .text-right { text-align: right; }
        .total-row td { font-weight: bold; background: #f9fafb; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="title">{{ \App\Models\PlatformSetting::get('platform_name', config('app.name', 'ICT Asset')) }}</div>
            <div>{{ \App\Models\PlatformSetting::get('platform_email', '') }}</div>
        </div>
        <div class="text-right">
            <div><strong>INVOICE</strong></div>
            <div>{{ $invoice->number }}</div>
            <div>Status: {{ strtoupper($invoice->status) }}</div>
            <div>Date: {{ $invoice->created_at?->format('M d, Y') }}</div>
        </div>
    </div>

    <div class="meta">
        <strong>Billed To:</strong><br>
        {{ $invoice->workspace?->company_name ?: $invoice->workspace?->name }}<br>
        {{ $invoice->workspace?->email }}<br>
        @if($invoice->paid_at)
            Paid on: {{ $invoice->paid_at->format('M d, Y H:i') }} ({{ ucfirst($invoice->gateway ?: 'manual') }})
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th>Billing Cycle</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $invoice->plan?->name ?? 'Workspace Subscription' }}</td>
                <td>{{ ucfirst($invoice->subscription?->billing_cycle ?? 'monthly') }}</td>
                <td class="text-right">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</td>
            </tr>
            @if((float) $invoice->discount > 0)
                <tr>
                    <td colspan="2" class="text-right">Discount</td>
                    <td class="text-right">-{{ $invoice->currency }} {{ number_format((float) $invoice->discount, 2) }}</td>
                </tr>
            @endif
            @if((float) $invoice->tax > 0)
                <tr>
                    <td colspan="2" class="text-right">Tax</td>
                    <td class="text-right">{{ $invoice->currency }} {{ number_format((float) $invoice->tax, 2) }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td colspan="2" class="text-right">Total</td>
                <td class="text-right">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
