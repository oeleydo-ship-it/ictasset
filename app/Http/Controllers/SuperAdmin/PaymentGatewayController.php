<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentGatewayController extends Controller
{
    public function index(): View
    {
        $gateways = PaymentGateway::orderBy('sort_order')->orderBy('id')->get();

        return view('superadmin.settings.payments', compact('gateways'));
    }

    public function update(Request $request, PaymentGateway $paymentGateway): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:sandbox,live'],
            'instructions' => ['nullable', 'string'],
            'credentials' => ['nullable', 'array'],
        ]);

        $credentials = array_filter(
            $request->input('credentials', []),
            fn ($value) => $value !== null && $value !== ''
        );

        $merged = array_merge($paymentGateway->credentials ?? [], $credentials);

        $paymentGateway->update([
            'is_enabled' => $request->boolean('is_enabled'),
            'mode' => $validated['mode'],
            'instructions' => $validated['instructions'] ?? $paymentGateway->instructions,
            'credentials' => $merged,
        ]);

        return back()->with('success', $paymentGateway->name.' settings saved.');
    }
}
