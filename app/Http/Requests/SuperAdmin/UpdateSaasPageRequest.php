<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSaasPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isPlatformAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'hero_title' => ['nullable', 'string', 'max:255'],
            'hero_subtitle' => ['nullable', 'string', 'max:1000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['nullable', 'boolean'],

            // Home & Shared Sections
            'sections.primary_cta_text' => ['nullable', 'string', 'max:100'],
            'sections.secondary_cta_text' => ['nullable', 'string', 'max:100'],
            'sections.trust_note' => ['nullable', 'string', 'max:255'],
            'sections.highlights_title' => ['nullable', 'string', 'max:255'],
            'sections.highlights_subtitle' => ['nullable', 'string', 'max:500'],
            'sections.workflow_title' => ['nullable', 'string', 'max:255'],
            'sections.workflow_subtitle' => ['nullable', 'string', 'max:500'],
            'sections.pricing_title' => ['nullable', 'string', 'max:255'],
            'sections.pricing_subtitle' => ['nullable', 'string', 'max:500'],
            'sections.testimonials_title' => ['nullable', 'string', 'max:255'],
            'sections.faq_title' => ['nullable', 'string', 'max:255'],
            'sections.cta_title' => ['nullable', 'string', 'max:255'],
            'sections.cta_subtitle' => ['nullable', 'string', 'max:500'],
            'sections.cta_button_text' => ['nullable', 'string', 'max:100'],

            // About Sections
            'sections.values_title' => ['nullable', 'string', 'max:255'],
            'sections.milestones_title' => ['nullable', 'string', 'max:255'],

            // Features Sections
            'sections.capabilities_title' => ['nullable', 'string', 'max:255'],
            'sections.capabilities_subtitle' => ['nullable', 'string', 'max:500'],
            'sections.capabilities_text' => ['nullable', 'string'],

            // Plans Sections
            'sections.monthly_label' => ['nullable', 'string', 'max:80'],
            'sections.yearly_label' => ['nullable', 'string', 'max:80'],
            'sections.yearly_badge' => ['nullable', 'string', 'max:80'],
            'sections.included_title' => ['nullable', 'string', 'max:255'],
            'sections.included_items_text' => ['nullable', 'string'],
            'sections.enterprise_title' => ['nullable', 'string', 'max:255'],
            'sections.enterprise_description' => ['nullable', 'string', 'max:500'],
            'sections.enterprise_button_text' => ['nullable', 'string', 'max:100'],

            // Contact Sections
            'sections.office_address' => ['nullable', 'string', 'max:255'],
            'sections.support_hours' => ['nullable', 'string', 'max:255'],
            'sections.phone' => ['nullable', 'string', 'max:80'],
            'sections.form_title' => ['nullable', 'string', 'max:255'],
            'sections.form_subtitle' => ['nullable', 'string', 'max:500'],
            'sections.success_message' => ['nullable', 'string', 'max:500'],

            // Policy / Legal Sections
            'sections.effective_date' => ['nullable', 'string', 'max:100'],
            'sections.summary' => ['nullable', 'string', 'max:1000'],
            'sections.contact_note' => ['nullable', 'string', 'max:500'],

            // Repeaters
            'sections.stats' => ['nullable', 'array'],
            'sections.stats.*.value' => ['nullable', 'string', 'max:80'],
            'sections.stats.*.label' => ['nullable', 'string', 'max:150'],

            'sections.highlights' => ['nullable', 'array'],
            'sections.highlights.*.icon' => ['nullable', 'string', 'max:80'],
            'sections.highlights.*.title' => ['nullable', 'string', 'max:150'],
            'sections.highlights.*.description' => ['nullable', 'string', 'max:500'],

            'sections.workflow_steps' => ['nullable', 'array'],
            'sections.workflow_steps.*.step' => ['nullable', 'string', 'max:20'],
            'sections.workflow_steps.*.title' => ['nullable', 'string', 'max:150'],
            'sections.workflow_steps.*.description' => ['nullable', 'string', 'max:500'],

            'sections.testimonials' => ['nullable', 'array'],
            'sections.testimonials.*.quote' => ['nullable', 'string', 'max:600'],
            'sections.testimonials.*.author' => ['nullable', 'string', 'max:120'],
            'sections.testimonials.*.role' => ['nullable', 'string', 'max:150'],

            'sections.faqs' => ['nullable', 'array'],
            'sections.faqs.*.question' => ['nullable', 'string', 'max:255'],
            'sections.faqs.*.answer' => ['nullable', 'string', 'max:1000'],

            'sections.values' => ['nullable', 'array'],
            'sections.values.*.icon' => ['nullable', 'string', 'max:80'],
            'sections.values.*.title' => ['nullable', 'string', 'max:150'],
            'sections.values.*.description' => ['nullable', 'string', 'max:500'],

            'sections.milestones' => ['nullable', 'array'],
            'sections.milestones.*.year' => ['nullable', 'string', 'max:60'],
            'sections.milestones.*.title' => ['nullable', 'string', 'max:150'],
            'sections.milestones.*.description' => ['nullable', 'string', 'max:500'],

            'sections.modules' => ['nullable', 'array'],
            'sections.modules.*.icon' => ['nullable', 'string', 'max:80'],
            'sections.modules.*.category' => ['nullable', 'string', 'max:80'],
            'sections.modules.*.title' => ['nullable', 'string', 'max:150'],
            'sections.modules.*.description' => ['nullable', 'string', 'max:500'],
            'sections.modules.*.bullets_text' => ['nullable', 'string'],

            'sections.channels' => ['nullable', 'array'],
            'sections.channels.*.icon' => ['nullable', 'string', 'max:80'],
            'sections.channels.*.title' => ['nullable', 'string', 'max:150'],
            'sections.channels.*.description' => ['nullable', 'string', 'max:500'],
            'sections.channels.*.contact_value' => ['nullable', 'string', 'max:150'],
            'sections.channels.*.sla' => ['nullable', 'string', 'max:150'],
        ];
    }
}
