<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\SaasPage;
use App\Services\MailConfigService;
use App\Support\RichTextRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $previewing = $this->isPreviewing($request);

        if (auth()->check() && ! $previewing) {
            if (PlatformSetting::isSaas() && auth()->user()->isPlatformAdmin()) {
                return redirect()->route('superadmin.dashboard');
            }

            return redirect()->route('dashboard');
        }

        if (! PlatformSetting::landingEnabled() && ! $previewing) {
            return redirect()->route('login');
        }

        $page = $this->resolvePage('home', $request);
        $plans = Plan::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('saas.home', compact('page', 'plans'));
    }

    public function about(Request $request): View|RedirectResponse
    {
        if (! $this->canAccessPublicPages($request)) {
            return redirect()->route('login');
        }

        $page = $this->resolvePage('about', $request);
        $rendered = RichTextRenderer::render($page->body);

        return view('saas.about', compact('page', 'rendered'));
    }

    public function features(Request $request): View|RedirectResponse
    {
        if (! $this->canAccessPublicPages($request)) {
            return redirect()->route('login');
        }

        $page = $this->resolvePage('features', $request);

        return view('saas.features', compact('page'));
    }

    public function plans(Request $request): View|RedirectResponse
    {
        if (! $this->canAccessPublicPages($request)) {
            return redirect()->route('login');
        }

        $page = $this->resolvePage('plans', $request);
        $plans = Plan::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('saas.plans', compact('page', 'plans'));
    }

    public function contact(Request $request): View|RedirectResponse
    {
        if (! $this->canAccessPublicPages($request)) {
            return redirect()->route('login');
        }

        $page = $this->resolvePage('contact', $request);

        return view('saas.contact', compact('page'));
    }

    public function submitContact(ContactMessageRequest $request): RedirectResponse
    {
        if (! $this->canAccessPublicPages($request)) {
            return redirect()->route('login');
        }

        $validated = $request->validated();

        $contactMessage = ContactMessage::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'company' => $validated['company'] ?? null,
            'topic' => $validated['topic'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        $recipient = PlatformSetting::get('support_email') ?: PlatformSetting::get('platform_email');
        if (is_string($recipient) && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            try {
                MailConfigService::applyPlatformOrDefault();
                $platformName = PlatformSetting::get('platform_name', config('app.name', 'ICT Asset'));
                $topicLabel = $contactMessage->topic_label;
                $body = implode("\n", [
                    "New support / contact inquiry submitted on {$platformName}:",
                    '',
                    "From: {$contactMessage->name} <{$contactMessage->email}>",
                    'Company: '.($contactMessage->company ?: 'N/A'),
                    "Topic: {$topicLabel}",
                    "Subject: {$contactMessage->subject}",
                    '',
                    $contactMessage->message,
                ]);

                Mail::raw($body, function ($mail) use ($recipient, $contactMessage, $platformName): void {
                    $mail->to($recipient)
                        ->replyTo($contactMessage->email, $contactMessage->name)
                        ->subject("[{$platformName}] {$contactMessage->subject}");
                });
            } catch (\Throwable) {
                // Keep inquiry saved even if outbound SMTP is not configured.
            }
        }

        $page = SaasPage::forSlug('contact');
        $successMessage = $page?->section(
            'success_message',
            'Thank you for reaching out. Our support team will respond shortly.'
        );

        return redirect()
            ->route('saas.contact')
            ->with('success', $successMessage);
    }

    public function policies(Request $request): View|RedirectResponse
    {
        if (! $this->canAccessPublicPages($request)) {
            return redirect()->route('login');
        }

        $policies = SaasPage::publishedPolicies();
        $terms = SaasPage::forSlug('terms');
        $isPlatformAdmin = auth()->check() && auth()->user()->isPlatformAdmin();

        if ($terms && ! $terms->is_published && ! $isPlatformAdmin) {
            $terms = null;
        }

        return view('saas.policies-index', compact('policies', 'terms'));
    }

    public function policy(Request $request, string $slug): View|RedirectResponse
    {
        if (! $this->canAccessPublicPages($request)) {
            return redirect()->route('login');
        }

        $page = $this->resolvePage($slug, $request);
        if ($page->page_type !== 'policy') {
            abort(404);
        }

        $rendered = RichTextRenderer::render($page->body);
        $policies = SaasPage::publishedPolicies();
        $terms = SaasPage::forSlug('terms');
        $isPlatformAdmin = auth()->check() && auth()->user()->isPlatformAdmin();

        if ($terms && ! $terms->is_published && ! $isPlatformAdmin) {
            $terms = null;
        }

        return view('saas.legal', compact('page', 'rendered', 'policies', 'terms'));
    }

    public function terms(Request $request): View|RedirectResponse
    {
        if (! $this->canAccessPublicPages($request)) {
            return redirect()->route('login');
        }

        $page = $this->resolvePage('terms', $request);
        $rendered = RichTextRenderer::render($page->body);
        $policies = SaasPage::publishedPolicies();
        $terms = $page;

        return view('saas.legal', compact('page', 'rendered', 'policies', 'terms'));
    }

    private function isPreviewing(Request $request): bool
    {
        return auth()->check() && auth()->user()->isPlatformAdmin() && $request->boolean('preview');
    }

    private function canAccessPublicPages(Request $request): bool
    {
        if (PlatformSetting::landingEnabled()) {
            return true;
        }

        return auth()->check() && auth()->user()->isPlatformAdmin();
    }

    private function resolvePage(string $slug, Request $request): SaasPage
    {
        $page = SaasPage::forSlug($slug);
        if (! $page) {
            abort(404);
        }

        $isPlatformAdmin = auth()->check() && auth()->user()->isPlatformAdmin();
        if (! $page->is_published && ! $isPlatformAdmin) {
            abort(404);
        }

        return $page;
    }
}
