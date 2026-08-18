<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function general(): View
    {
        return view('superadmin.settings.general');
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['required', 'string', 'max:255'],
            'platform_email' => ['nullable', 'email', 'max:255'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
            'timezone' => ['required', 'string', 'max:64'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'platform_logo' => ['nullable', 'image', 'max:2048'],
        ]);

        PlatformSetting::set('platform_name', $validated['platform_name']);
        PlatformSetting::set('platform_email', $validated['platform_email'] ?? '');
        PlatformSetting::set('support_email', $validated['support_email'] ?? '');
        PlatformSetting::set('currency', $validated['currency']);
        PlatformSetting::set('timezone', $validated['timezone']);
        PlatformSetting::set('footer_text', $validated['footer_text'] ?? '');
        PlatformSetting::set('deployment_mode', $request->input('deployment_mode') === 'saas' ? 'saas' : 'single');
        PlatformSetting::set('registration_enabled', $request->boolean('registration_enabled') ? '1' : '0');
        PlatformSetting::set('landing_enabled', $request->boolean('landing_enabled') ? '1' : '0');

        if (PlatformSetting::isSingleCompany()) {
            PlatformSetting::set('registration_enabled', '0');
            PlatformSetting::set('landing_enabled', '0');
        }

        if ($request->hasFile('platform_logo')) {
            $old = PlatformSetting::get('platform_logo');
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
            PlatformSetting::set('platform_logo', $request->file('platform_logo')->store('platform', 'public'));
        }

        return back()->with('success', 'General settings saved.');
    }

    public function smtp(): View
    {
        return view('superadmin.settings.smtp');
    }

    public function updateSmtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mail_driver' => ['required', 'in:smtp,microsoft365,resend,log'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'mail_encryption' => ['nullable', 'in:tls,ssl,none'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
            'mail_resend_api_key' => ['nullable', 'string', 'max:500'],
        ]);

        foreach (['mail_driver', 'mail_host', 'mail_port', 'mail_username', 'mail_encryption', 'mail_from_address', 'mail_from_name'] as $key) {
            if (array_key_exists($key, $validated)) {
                PlatformSetting::set($key, (string) ($validated[$key] ?? ''));
            }
        }

        if (! empty($validated['mail_password'])) {
            PlatformSetting::set('mail_password', encrypt($validated['mail_password']));
        }

        if (! empty($validated['mail_resend_api_key'])) {
            PlatformSetting::set('mail_resend_api_key', encrypt($validated['mail_resend_api_key']));
        }

        return back()->with('success', 'SMTP settings saved.');
    }

    public function testSmtp(Request $request): RedirectResponse
    {
        $request->validate(['test_email' => ['required', 'email']]);

        try {
            $appName = PlatformSetting::get('platform_name', config('app.name'));
            Mail::raw(
                "This is a test email from {$appName} Superadmin.",
                function ($message) use ($request, $appName) {
                    $message->to($request->string('test_email')->toString())
                        ->subject("{$appName} — SMTP Test");
                }
            );

            return back()->with('success', 'Test email sent to '.$request->string('test_email'));
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to send test email: '.$e->getMessage());
        }
    }

    public function templates(): View
    {
        $templates = EmailTemplate::orderBy('name')->get();

        return view('superadmin.settings.templates', compact('templates'));
    }

    public function updateTemplate(Request $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $emailTemplate->update([
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Email template updated.');
    }
}
