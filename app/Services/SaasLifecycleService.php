<?php

namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\Notification;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\Workspace;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SaasLifecycleService
{
    /**
     * Synchronize expired trials, overdue paid subscriptions, grace expirations, and trial reminders.
     *
     * @return array{expired_trials: int, past_due: int, expired_subscriptions: int, reminders_sent: int}
     */
    public function syncSubscriptions(): array
    {
        $stats = [
            'expired_trials' => 0,
            'past_due' => 0,
            'expired_subscriptions' => 0,
            'reminders_sent' => 0,
        ];

        if (PlatformSetting::isSingleCompany()) {
            return $stats;
        }

        // 1. Mark expired trialing subscriptions
        $expiredTrials = Subscription::query()
            ->with('workspace')
            ->where('status', 'trialing')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', now())
            ->get();

        foreach ($expiredTrials as $subscription) {
            $subscription->update(['status' => 'expired']);
            $stats['expired_trials']++;
        }

        // 2. Mark overdue paid active subscriptions past ends_at as past_due or expired after grace period
        $activePaid = Subscription::query()
            ->with(['plan', 'workspace'])
            ->whereIn('status', ['active', 'past_due'])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now())
            ->get();

        foreach ($activePaid as $subscription) {
            if ($subscription->plan?->is_free) {
                continue;
            }

            $graceDays = (int) ($subscription->plan?->grace_period_days ?? 7);
            $graceEnds = $subscription->ends_at->copy()->addDays($graceDays);

            if ($graceEnds->isPast()) {
                $subscription->update(['status' => 'expired']);
                $stats['expired_subscriptions']++;
            } elseif ($subscription->status === 'active') {
                $subscription->update(['status' => 'past_due']);
                $stats['past_due']++;
            }
        }

        // 3. Send trial-ending notifications/emails for trials ending in the next 3 days
        $expiringWorkspaces = Workspace::query()
            ->with('owner')
            ->where('status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->whereBetween('trial_ends_at', [now(), now()->addDays(3)])
            ->get();

        foreach ($expiringWorkspaces as $workspace) {
            if (! $workspace->owner) {
                continue;
            }

            $alreadyNotifiedToday = Notification::query()
                ->withoutGlobalScope('workspace')
                ->where('workspace_id', $workspace->id)
                ->where('user_id', $workspace->owner->id)
                ->where('type', 'trial_ending')
                ->whereDate('created_at', today())
                ->exists();

            if ($alreadyNotifiedToday) {
                continue;
            }

            $daysLeft = max(0, (int) now()->diffInDays($workspace->trial_ends_at, false));
            Notification::create([
                'workspace_id' => $workspace->id,
                'user_id' => $workspace->owner->id,
                'type' => 'trial_ending',
                'title' => 'Workspace trial ending soon',
                'message' => "Your trial for {$workspace->name} ends in {$daysLeft} day(s). Choose a plan to keep uninterrupted access.",
                'data' => ['url' => route('billing.index')],
            ]);

            if ($workspace->owner->email) {
                $this->sendTemplateEmail('trial-ending', $workspace->owner->email, [
                    'name' => $workspace->owner->name,
                    'workspace' => $workspace->name,
                ]);
            }

            $stats['reminders_sent']++;
        }

        return $stats;
    }

    /**
     * Render and send an active EmailTemplate safely.
     *
     * @param  array<string, string>  $placeholders
     */
    public function sendTemplateEmail(string $slug, string $toEmail, array $placeholders = []): void
    {
        if (blank($toEmail)) {
            return;
        }

        $template = EmailTemplate::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $template) {
            return;
        }

        $subject = $this->replacePlaceholders($template->subject, $placeholders);
        $body = $this->replacePlaceholders($template->body, $placeholders);

        try {
            MailConfigService::applyPlatformOrDefault();
            Mail::raw($body, function ($message) use ($toEmail, $subject): void {
                $message->to($toEmail)->subject($subject);
            });
        } catch (Throwable $e) {
            Log::warning('SaaS template email failed', [
                'slug' => $slug,
                'to' => $toEmail,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, string>  $placeholders
     */
    protected function replacePlaceholders(string $text, array $placeholders): string
    {
        foreach ($placeholders as $key => $value) {
            $text = str_replace('{'.$key.'}', (string) $value, $text);
        }

        return $text;
    }
}
