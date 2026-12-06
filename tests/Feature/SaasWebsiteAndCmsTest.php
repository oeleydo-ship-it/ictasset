<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\SaasPage;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SaasWebsiteAndCmsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function enablePublicSaasSite(): void
    {
        PlatformSetting::set('deployment_mode', 'saas');
        PlatformSetting::set('landing_enabled', '1');
        PlatformSetting::set('registration_enabled', '1');
    }

    public function test_all_public_saas_pages_render_successfully(): void
    {
        $this->enablePublicSaasSite();
        $plan = Plan::factory()->create([
            'name' => 'Growth Tier',
            'price_monthly' => 79,
            'price_yearly' => 790,
            'is_active' => true,
        ]);

        $this->get(route('home'))->assertOk()->assertSee($plan->name);
        $this->get(route('saas.about'))->assertOk()->assertSee('Our Story');
        $this->get(route('saas.features'))->assertOk()->assertSee('Asset Lifecycle Management');
        $this->get(route('saas.plans'))->assertOk()->assertSee($plan->name);
        $this->get(route('saas.contact'))->assertOk()->assertSee('Send us a message');
        $this->get(route('saas.policies'))->assertOk()->assertSee('Privacy Policy');
        $this->get(route('saas.policies.show', 'privacy-policy'))->assertOk()->assertSee('Privacy Policy');
        $this->get(route('saas.policies.show', 'cookie-policy'))->assertOk()->assertSee('Cookie Policy');
        $this->get(route('saas.policies.show', 'refund-policy'))->assertOk()->assertSee('Refund & Cancellation Policy');
        $this->get(route('saas.terms'))->assertOk()->assertSee('Terms & Conditions');
    }

    public function test_public_saas_subpages_redirect_guests_when_landing_disabled_or_single_company(): void
    {
        PlatformSetting::set('deployment_mode', 'single');
        PlatformSetting::set('landing_enabled', '0');

        foreach ([
            route('home'),
            route('saas.about'),
            route('saas.features'),
            route('saas.plans'),
            route('saas.contact'),
            route('saas.policies'),
            route('saas.policies.show', 'privacy-policy'),
            route('saas.terms'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $platformAdmin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);

        $this->actingAs($platformAdmin)
            ->get(route('home', ['preview' => 1]))
            ->assertOk()
            ->assertSee('Superadmin Preview Mode');

        $this->actingAs($platformAdmin)
            ->get(route('saas.policies'))
            ->assertOk();
    }

    public function test_public_contact_form_saves_message_and_blocks_honeypot(): void
    {
        $this->enablePublicSaasSite();

        $this->post(route('saas.contact.submit'), [
            'name' => 'Alex Rivera',
            'email' => 'alex@example.com',
            'company' => 'Rivera Tech',
            'topic' => 'support',
            'subject' => 'Need onboarding help',
            'message' => 'Could you guide us on importing 300 laptops via CSV?',
            'website' => '',
        ])->assertRedirect(route('saas.contact'))->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'alex@example.com',
            'topic' => 'support',
            'status' => 'new',
        ]);

        $this->post(route('saas.contact.submit'), [
            'name' => 'Spam Bot',
            'email' => 'bot@spam.test',
            'topic' => 'general',
            'subject' => 'Spam',
            'message' => 'This is automated spam content.',
            'website' => 'https://spam.example.com',
        ])->assertSessionHasErrors('website');

        $this->assertDatabaseMissing('contact_messages', [
            'email' => 'bot@spam.test',
        ]);
    }

    public function test_non_platform_admin_cannot_access_superadmin_pages_or_support_inbox(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => false,
        ]);
        SaasPage::ensureDefaultsExist();
        $page = SaasPage::where('slug', 'home')->firstOrFail();
        $msg = ContactMessage::factory()->create();

        $this->actingAs($admin)->get(route('superadmin.pages.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('superadmin.pages.edit', $page))->assertForbidden();
        $this->actingAs($admin)->put(route('superadmin.pages.update', $page), ['title' => 'Hacked'])->assertForbidden();
        $this->actingAs($admin)->get(route('superadmin.support-messages.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('superadmin.support-messages.show', $msg))->assertForbidden();
    }

    public function test_platform_admin_can_edit_core_and_legal_pages_and_changes_appear_publicly(): void
    {
        $this->enablePublicSaasSite();
        $platformAdmin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);

        SaasPage::ensureDefaultsExist();

        $home = SaasPage::where('slug', 'home')->firstOrFail();
        $this->actingAs($platformAdmin)
            ->put(route('superadmin.pages.update', $home), [
                'title' => 'Home',
                'eyebrow' => 'Updated Eyebrow',
                'hero_title' => 'Custom Hero Headline For Tests',
                'hero_subtitle' => 'Updated landing subtitle copy.',
                'is_published' => '1',
                'sections' => [
                    'primary_cta_text' => 'Launch Now',
                    'secondary_cta_text' => 'See Modules',
                    'trust_note' => 'SOC-ready workflows',
                    'stats' => [['value' => '500+', 'label' => 'Active fleets']],
                    'highlights_title' => 'Highlights Updated',
                    'highlights_subtitle' => 'Built for speed',
                    'highlights' => [['icon' => 'bi-laptop', 'title' => 'Fast Tracking', 'description' => 'Track every device.']],
                    'workflow_title' => 'Steps',
                    'workflow_subtitle' => 'Simple setup',
                    'workflow_steps' => [['step' => '01', 'title' => 'Sign up', 'description' => 'Create workspace.']],
                    'pricing_title' => 'Simple Pricing',
                    'pricing_subtitle' => 'Pick a tier',
                    'testimonials_title' => 'Reviews',
                    'testimonials' => [['quote' => 'Great tool.', 'author' => 'Pat', 'role' => 'CTO']],
                    'faq_title' => 'FAQs',
                    'faqs' => [['question' => 'Is it isolated?', 'answer' => 'Yes.']],
                    'cta_title' => 'Start Today',
                    'cta_subtitle' => 'Join now',
                    'cta_button_text' => 'Get Started',
                ],
            ])
            ->assertRedirect(route('superadmin.pages.edit', $home));

        $about = SaasPage::where('slug', 'about')->firstOrFail();
        $this->actingAs($platformAdmin)
            ->put(route('superadmin.pages.update', $about), [
                'title' => 'About Us',
                'hero_title' => 'Custom About Title',
                'body' => "## Our Mission\n\nWe simplify asset tracking.\n\n<script>alert('xss')</script>",
                'is_published' => '1',
                'sections' => [
                    'stats' => [['value' => '100%', 'label' => 'Accountability']],
                    'values_title' => 'Values',
                    'values' => [['icon' => 'bi-lock', 'title' => 'Security', 'description' => 'Safe by design.']],
                    'milestones_title' => 'History',
                    'milestones' => [['year' => '2026', 'title' => 'Launch', 'description' => 'SaaS release.']],
                    'cta_title' => 'Learn more',
                    'cta_subtitle' => 'Explore',
                    'cta_button_text' => 'Features',
                ],
            ])
            ->assertRedirect(route('superadmin.pages.edit', $about));

        $features = SaasPage::where('slug', 'features')->firstOrFail();
        $this->actingAs($platformAdmin)
            ->put(route('superadmin.pages.update', $features), [
                'title' => 'Features',
                'hero_title' => 'Custom Features Headline',
                'is_published' => '1',
                'sections' => [
                    'modules' => [[
                        'icon' => 'bi-cpu',
                        'category' => 'Hardware',
                        'title' => 'Custom Hardware Module',
                        'description' => 'Full lifecycle control.',
                        'bullets_text' => "Serial tracking\nWarranty alerts",
                    ]],
                    'capabilities_title' => 'Standards',
                    'capabilities_subtitle' => 'Included',
                    'capabilities_text' => "CSV Import\nQR Labels",
                    'cta_title' => 'Ready?',
                    'cta_subtitle' => 'Go',
                    'cta_button_text' => 'Plans',
                ],
            ])
            ->assertRedirect(route('superadmin.pages.edit', $features));

        $plansPage = SaasPage::where('slug', 'plans')->firstOrFail();
        $this->actingAs($platformAdmin)
            ->put(route('superadmin.pages.update', $plansPage), [
                'title' => 'Plans',
                'hero_title' => 'Custom Plans Headline',
                'is_published' => '1',
                'sections' => [
                    'monthly_label' => 'Monthly',
                    'yearly_label' => 'Annual',
                    'yearly_badge' => '2 months free',
                    'included_title' => 'Included Always',
                    'included_items_text' => 'Isolated workspaces',
                    'enterprise_title' => 'Enterprise Options',
                    'enterprise_description' => 'Custom quotas available.',
                    'enterprise_button_text' => 'Talk to Sales',
                    'faq_title' => 'Pricing FAQ',
                    'faqs' => [['question' => 'Can I cancel?', 'answer' => 'Anytime.']],
                ],
            ])
            ->assertRedirect(route('superadmin.pages.edit', $plansPage));

        $contactPage = SaasPage::where('slug', 'contact')->firstOrFail();
        $this->actingAs($platformAdmin)
            ->put(route('superadmin.pages.update', $contactPage), [
                'title' => 'Contact',
                'hero_title' => 'Custom Contact Headline',
                'is_published' => '1',
                'sections' => [
                    'channels' => [[
                        'icon' => 'bi-headset',
                        'title' => 'Priority Desk',
                        'description' => 'Direct team access',
                        'contact_value' => 'desk@example.com',
                        'sla' => '4h response',
                    ]],
                    'office_address' => '200 Cloud Ave',
                    'support_hours' => '24/5 Support',
                    'phone' => '+1 555 222 3333',
                    'form_title' => 'Open a Ticket',
                    'form_subtitle' => 'We reply fast.',
                    'success_message' => 'Ticket received.',
                    'faq_title' => 'Help FAQs',
                    'faqs' => [['question' => 'Where is support?', 'answer' => 'Right here.']],
                ],
            ])
            ->assertRedirect(route('superadmin.pages.edit', $contactPage));

        $privacy = SaasPage::where('slug', 'privacy-policy')->firstOrFail();
        $this->actingAs($platformAdmin)
            ->put(route('superadmin.pages.update', $privacy), [
                'title' => 'Privacy Policy',
                'hero_title' => 'Updated Privacy Policy',
                'body' => "## Data Collection\n\nUpdated privacy text here.",
                'is_published' => '1',
                'sections' => [
                    'effective_date' => 'March 1, 2026',
                    'summary' => 'Custom summary text.',
                    'contact_note' => 'Email privacy@example.com.',
                ],
            ])
            ->assertRedirect(route('superadmin.pages.edit', $privacy));

        $terms = SaasPage::where('slug', 'terms')->firstOrFail();
        $this->actingAs($platformAdmin)
            ->put(route('superadmin.pages.update', $terms), [
                'title' => 'Terms & Conditions',
                'hero_title' => 'Updated Terms & Conditions',
                'body' => "## Agreement\n\nUpdated terms content.",
                'is_published' => '1',
                'sections' => [
                    'effective_date' => 'March 1, 2026',
                    'summary' => 'Updated terms summary.',
                    'contact_note' => 'Legal contact note.',
                ],
            ])
            ->assertRedirect(route('superadmin.pages.edit', $terms));

        $this->app['auth']->forgetGuards();

        $this->get(route('home'))->assertOk()->assertSee('Custom Hero Headline For Tests');
        $this->get(route('saas.about'))
            ->assertOk()
            ->assertSee('Custom About Title')
            ->assertSee('We simplify asset tracking.')
            ->assertDontSee("<script>alert('xss')</script>", false);
        $this->get(route('saas.features'))->assertOk()->assertSee('Custom Hardware Module');
        $this->get(route('saas.plans'))->assertOk()->assertSee('Custom Plans Headline');
        $this->get(route('saas.contact'))->assertOk()->assertSee('Custom Contact Headline')->assertSee('200 Cloud Ave');
        $this->get(route('saas.policies.show', 'privacy-policy'))->assertOk()->assertSee('Updated privacy text here.');
        $this->get(route('saas.terms'))->assertOk()->assertSee('Updated terms content.');
    }

    public function test_platform_admin_can_create_unpublish_reset_and_delete_policy_pages(): void
    {
        $this->enablePublicSaasSite();
        $platformAdmin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);

        SaasPage::ensureDefaultsExist();

        // Create custom policy
        $this->actingAs($platformAdmin)
            ->post(route('superadmin.pages.store'), [
                'title' => 'Data Retention Policy',
                'slug' => 'data-retention-policy',
                'body' => "## Retention Windows\n\nWorkspace backups are retained for 30 days.",
                'effective_date' => 'April 1, 2026',
                'summary' => 'Backup and retention windows.',
                'is_published' => '1',
            ])
            ->assertRedirect();

        $custom = SaasPage::where('slug', 'data-retention-policy')->firstOrFail();

        $this->app['auth']->forgetGuards();
        $this->get(route('saas.policies.show', 'data-retention-policy'))
            ->assertOk()
            ->assertSee('Workspace backups are retained for 30 days.');

        // Unpublish custom policy -> guest gets 404
        $this->actingAs($platformAdmin)
            ->put(route('superadmin.pages.update', $custom), [
                'title' => 'Data Retention Policy',
                'body' => $custom->body,
                'is_published' => '0',
                'sections' => ['effective_date' => 'April 1, 2026', 'summary' => 'Hidden', 'contact_note' => ''],
            ])
            ->assertRedirect();

        $this->app['auth']->forgetGuards();
        $this->get(route('saas.policies.show', 'data-retention-policy'))->assertNotFound();

        // System policy cannot be deleted
        $privacy = SaasPage::where('slug', 'privacy-policy')->firstOrFail();
        $this->actingAs($platformAdmin)
            ->delete(route('superadmin.pages.destroy', $privacy))
            ->assertRedirect();
        $this->assertDatabaseHas('saas_pages', ['id' => $privacy->id]);

        // Reset system page restores default hero_title
        $privacy->update(['hero_title' => 'Temporary Title']);
        $this->actingAs($platformAdmin)
            ->post(route('superadmin.pages.reset', $privacy))
            ->assertRedirect(route('superadmin.pages.edit', $privacy));
        $this->assertSame('Privacy Policy', $privacy->fresh()->hero_title);

        // Delete custom policy
        $this->actingAs($platformAdmin)
            ->delete(route('superadmin.pages.destroy', $custom))
            ->assertRedirect(route('superadmin.pages.index'));
        $this->assertDatabaseMissing('saas_pages', ['id' => $custom->id]);
    }

    public function test_platform_admin_can_manage_support_messages_in_inbox(): void
    {
        $platformAdmin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);

        $message = ContactMessage::factory()->create([
            'subject' => 'Enterprise quote request',
            'status' => 'new',
        ]);

        $this->actingAs($platformAdmin)
            ->get(route('superadmin.support-messages.index', ['status' => 'new']))
            ->assertOk()
            ->assertSee('Enterprise quote request');

        $this->actingAs($platformAdmin)
            ->patch(route('superadmin.support-messages.update', $message), [
                'status' => 'resolved',
                'admin_notes' => 'Sent custom enterprise proposal.',
            ])
            ->assertRedirect(route('superadmin.support-messages.show', $message));

        $fresh = $message->fresh();
        $this->assertSame('resolved', $fresh->status);
        $this->assertSame('Sent custom enterprise proposal.', $fresh->admin_notes);
        $this->assertNotNull($fresh->resolved_at);

        $this->actingAs($platformAdmin)
            ->delete(route('superadmin.support-messages.destroy', $message))
            ->assertRedirect(route('superadmin.support-messages.index'));

        $this->assertDatabaseMissing('contact_messages', ['id' => $message->id]);
    }

    public function test_saas_css_and_public_views_contain_zero_gradients(): void
    {
        $filesToCheck = array_merge(
            [
                resource_path('css/saas.css'),
                resource_path('views/layouts/saas.blade.php'),
            ],
            collect(File::allFiles(resource_path('views/saas')))
                ->map(fn ($file): string => $file->getPathname())
                ->all()
        );

        foreach ($filesToCheck as $filePath) {
            $contents = File::get($filePath);
            $this->assertDoesNotMatchRegularExpression(
                '/(linear-gradient|radial-gradient|conic-gradient|repeating-linear-gradient|bg-gradient-)/i',
                $contents,
                "Gradient found in {$filePath}"
            );
        }
    }
}
