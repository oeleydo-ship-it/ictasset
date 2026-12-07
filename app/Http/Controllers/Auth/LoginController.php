<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\InstallationStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function __construct(protected InstallationStatusService $installationStatus) {}

    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteName(Auth::user()));
        }

        if ($this->installationStatus->needsInitialAdminSetup()) {
            return redirect()->route('setup.admin');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        if (! Auth::check() && $this->installationStatus->needsInitialAdminSetup()) {
            return redirect()->route('setup.admin');
        }
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Rate limiting: max 5 attempts per minute per email+IP
        $throttleKey = Str::lower($request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (! $user->is_active || in_array($user->status, ['inactive', 'suspended'], true)) {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'This account is inactive. Contact your administrator.',
                ])->onlyInput('email');
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            return redirect()->intended(route($this->homeRouteName($user)));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['impersonator_id', 'impersonating_workspace_id']);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    protected function homeRouteName(User $user): string
    {
        if (PlatformSetting::isSaas() && $user->isPlatformAdmin()) {
            return 'superadmin.dashboard';
        }

        return 'dashboard';
    }
}
