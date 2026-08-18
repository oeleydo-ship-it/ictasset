<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (auth()->check()) {
            if (PlatformSetting::isSaas() && auth()->user()->isPlatformAdmin()) {
                return redirect()->route('superadmin.dashboard');
            }

            return redirect()->route('dashboard');
        }

        if (! PlatformSetting::landingEnabled()) {
            return redirect()->route('login');
        }

        $plans = Plan::query()->where('is_active', true)->orderBy('sort_order')->get();
        $platformName = PlatformSetting::get('platform_name', config('app.name', 'ICT Asset'));

        return view('landing', compact('plans', 'platformName'));
    }
}
