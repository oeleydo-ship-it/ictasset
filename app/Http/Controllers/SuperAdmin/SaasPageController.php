<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreSaasPageRequest;
use App\Http\Requests\SuperAdmin\UpdateSaasPageRequest;
use App\Models\PlatformSetting;
use App\Models\SaasPage;
use App\Support\SaasPageDefaults;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SaasPageController extends Controller
{
    public function index(): View
    {
        SaasPage::ensureDefaultsExist();

        $pages = SaasPage::query()
            ->with('updatedBy')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $corePages = $pages->where('page_type', 'core')->values();
        $legalPages = $pages->whereIn('page_type', ['policy', 'legal'])->values();
        $landingEnabled = PlatformSetting::landingEnabled();

        return view('superadmin.pages.index', compact('corePages', 'legalPages', 'landingEnabled'));
    }

    public function create(): View
    {
        return view('superadmin.pages.create');
    }

    public function store(StoreSaasPageRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $page = SaasPage::create([
            'slug' => $validated['slug'],
            'page_type' => 'policy',
            'title' => $validated['title'],
            'eyebrow' => ($validated['eyebrow'] ?? null) ?: 'Legal & Compliance',
            'hero_title' => ($validated['hero_title'] ?? null) ?: $validated['title'],
            'hero_subtitle' => $validated['hero_subtitle'] ?? null,
            'meta_title' => ($validated['meta_title'] ?? null) ?: $validated['title'],
            'meta_description' => $validated['meta_description'] ?? null,
            'body' => $validated['body'],
            'sections' => [
                'effective_date' => $validated['effective_date'] ?? '',
                'summary' => $validated['summary'] ?? '',
                'contact_note' => $validated['contact_note'] ?? '',
            ],
            'sort_order' => $validated['sort_order'] ?? 30,
            'is_published' => $request->boolean('is_published', true),
            'is_system' => false,
            'updated_by' => auth()->id(),
        ]);

        return redirect()
            ->route('superadmin.pages.edit', $page)
            ->with('success', 'Policy page created successfully.');
    }

    public function edit(SaasPage $saasPage): View
    {
        $hasDefaults = SaasPageDefaults::get($saasPage->slug) !== null;

        return view('superadmin.pages.edit', [
            'page' => $saasPage,
            'hasDefaults' => $hasDefaults,
        ]);
    }

    public function update(UpdateSaasPageRequest $request, SaasPage $saasPage): RedirectResponse
    {
        $validated = $request->validated();
        $sections = $this->buildSections($saasPage, $request->input('sections', []));

        $saasPage->update([
            'title' => $validated['title'],
            'eyebrow' => $validated['eyebrow'] ?? null,
            'hero_title' => $validated['hero_title'] ?? null,
            'hero_subtitle' => $validated['hero_subtitle'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'body' => array_key_exists('body', $validated) ? $validated['body'] : $saasPage->body,
            'sections' => $sections,
            'sort_order' => $validated['sort_order'] ?? $saasPage->sort_order,
            'is_published' => $request->boolean('is_published'),
            'updated_by' => auth()->id(),
        ]);

        return redirect()
            ->route('superadmin.pages.edit', $saasPage)
            ->with('success', "{$saasPage->title} page saved.");
    }

    public function reset(SaasPage $saasPage): RedirectResponse
    {
        $default = SaasPageDefaults::get($saasPage->slug);
        if (! $default) {
            return back()->with('error', 'No built-in default template exists for this page.');
        }

        $saasPage->update([
            'title' => $default['title'],
            'eyebrow' => $default['eyebrow'] ?? null,
            'hero_title' => $default['hero_title'] ?? null,
            'hero_subtitle' => $default['hero_subtitle'] ?? null,
            'meta_title' => $default['meta_title'] ?? null,
            'meta_description' => $default['meta_description'] ?? null,
            'body' => $default['body'] ?? null,
            'sections' => $default['sections'] ?? [],
            'is_published' => $default['is_published'] ?? true,
            'sort_order' => $default['sort_order'] ?? $saasPage->sort_order,
            'updated_by' => auth()->id(),
        ]);

        return redirect()
            ->route('superadmin.pages.edit', $saasPage)
            ->with('success', "{$saasPage->title} has been restored to default content.");
    }

    public function destroy(SaasPage $saasPage): RedirectResponse
    {
        if ($saasPage->is_system) {
            return back()->with('error', 'Built-in system pages cannot be deleted. You can unpublish them instead.');
        }

        $title = $saasPage->title;
        $saasPage->delete();

        return redirect()
            ->route('superadmin.pages.index')
            ->with('success', "{$title} deleted.");
    }

    /**
     * Build clean structured sections array from request input.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function buildSections(SaasPage $page, array $input): array
    {
        $existing = $page->sections ?? [];

        if ($page->slug === 'home') {
            return [
                'primary_cta_text' => trim((string) ($input['primary_cta_text'] ?? '')),
                'secondary_cta_text' => trim((string) ($input['secondary_cta_text'] ?? '')),
                'trust_note' => trim((string) ($input['trust_note'] ?? '')),
                'stats' => $this->filterRows($input['stats'] ?? [], ['value', 'label']),
                'highlights_title' => trim((string) ($input['highlights_title'] ?? '')),
                'highlights_subtitle' => trim((string) ($input['highlights_subtitle'] ?? '')),
                'highlights' => $this->filterRows($input['highlights'] ?? [], ['icon', 'title', 'description']),
                'workflow_title' => trim((string) ($input['workflow_title'] ?? '')),
                'workflow_subtitle' => trim((string) ($input['workflow_subtitle'] ?? '')),
                'workflow_steps' => $this->filterRows($input['workflow_steps'] ?? [], ['step', 'title', 'description']),
                'pricing_title' => trim((string) ($input['pricing_title'] ?? '')),
                'pricing_subtitle' => trim((string) ($input['pricing_subtitle'] ?? '')),
                'testimonials_title' => trim((string) ($input['testimonials_title'] ?? '')),
                'testimonials' => $this->filterRows($input['testimonials'] ?? [], ['quote', 'author', 'role']),
                'faq_title' => trim((string) ($input['faq_title'] ?? '')),
                'faqs' => $this->filterRows($input['faqs'] ?? [], ['question', 'answer']),
                'cta_title' => trim((string) ($input['cta_title'] ?? '')),
                'cta_subtitle' => trim((string) ($input['cta_subtitle'] ?? '')),
                'cta_button_text' => trim((string) ($input['cta_button_text'] ?? '')),
            ];
        }

        if ($page->slug === 'about') {
            return [
                'stats' => $this->filterRows($input['stats'] ?? [], ['value', 'label']),
                'values_title' => trim((string) ($input['values_title'] ?? '')),
                'values' => $this->filterRows($input['values'] ?? [], ['icon', 'title', 'description']),
                'milestones_title' => trim((string) ($input['milestones_title'] ?? '')),
                'milestones' => $this->filterRows($input['milestones'] ?? [], ['year', 'title', 'description']),
                'cta_title' => trim((string) ($input['cta_title'] ?? '')),
                'cta_subtitle' => trim((string) ($input['cta_subtitle'] ?? '')),
                'cta_button_text' => trim((string) ($input['cta_button_text'] ?? '')),
            ];
        }

        if ($page->slug === 'features') {
            $modules = collect($input['modules'] ?? [])
                ->map(function ($row): array {
                    $row = is_array($row) ? $row : [];

                    return [
                        'icon' => trim((string) ($row['icon'] ?? 'bi-grid')),
                        'category' => trim((string) ($row['category'] ?? '')),
                        'title' => trim((string) ($row['title'] ?? '')),
                        'description' => trim((string) ($row['description'] ?? '')),
                        'bullets' => $this->parseLines((string) ($row['bullets_text'] ?? '')),
                    ];
                })
                ->filter(fn (array $row): bool => $row['title'] !== '' || $row['description'] !== '')
                ->values()
                ->all();

            return [
                'modules' => $modules,
                'capabilities_title' => trim((string) ($input['capabilities_title'] ?? '')),
                'capabilities_subtitle' => trim((string) ($input['capabilities_subtitle'] ?? '')),
                'capabilities' => $this->parseLines((string) ($input['capabilities_text'] ?? '')),
                'cta_title' => trim((string) ($input['cta_title'] ?? '')),
                'cta_subtitle' => trim((string) ($input['cta_subtitle'] ?? '')),
                'cta_button_text' => trim((string) ($input['cta_button_text'] ?? '')),
            ];
        }

        if ($page->slug === 'plans') {
            return [
                'monthly_label' => trim((string) ($input['monthly_label'] ?? 'Monthly billing')),
                'yearly_label' => trim((string) ($input['yearly_label'] ?? 'Yearly billing')),
                'yearly_badge' => trim((string) ($input['yearly_badge'] ?? '')),
                'included_title' => trim((string) ($input['included_title'] ?? '')),
                'included_items' => $this->parseLines((string) ($input['included_items_text'] ?? '')),
                'enterprise_title' => trim((string) ($input['enterprise_title'] ?? '')),
                'enterprise_description' => trim((string) ($input['enterprise_description'] ?? '')),
                'enterprise_button_text' => trim((string) ($input['enterprise_button_text'] ?? '')),
                'faq_title' => trim((string) ($input['faq_title'] ?? '')),
                'faqs' => $this->filterRows($input['faqs'] ?? [], ['question', 'answer']),
            ];
        }

        if ($page->slug === 'contact') {
            return [
                'channels' => $this->filterRows($input['channels'] ?? [], ['icon', 'title', 'description', 'contact_value', 'sla']),
                'office_address' => trim((string) ($input['office_address'] ?? '')),
                'support_hours' => trim((string) ($input['support_hours'] ?? '')),
                'phone' => trim((string) ($input['phone'] ?? '')),
                'form_title' => trim((string) ($input['form_title'] ?? '')),
                'form_subtitle' => trim((string) ($input['form_subtitle'] ?? '')),
                'success_message' => trim((string) ($input['success_message'] ?? '')),
                'faq_title' => trim((string) ($input['faq_title'] ?? '')),
                'faqs' => $this->filterRows($input['faqs'] ?? [], ['question', 'answer']),
            ];
        }

        if (in_array($page->page_type, ['policy', 'legal'], true)) {
            return [
                'effective_date' => trim((string) ($input['effective_date'] ?? '')),
                'summary' => trim((string) ($input['summary'] ?? '')),
                'contact_note' => trim((string) ($input['contact_note'] ?? '')),
            ];
        }

        return $existing;
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @param  array<int, string>  $keys
     * @return array<int, array<string, string>>
     */
    private function filterRows(array $rows, array $keys): array
    {
        return collect($rows)
            ->map(function ($row) use ($keys): array {
                $row = is_array($row) ? $row : [];
                $cleaned = [];
                foreach ($keys as $key) {
                    $cleaned[$key] = trim((string) ($row[$key] ?? ''));
                }

                return $cleaned;
            })
            ->filter(function (array $row): bool {
                foreach ($row as $key => $value) {
                    if ($key !== 'icon' && $value !== '') {
                        return true;
                    }
                }

                return false;
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function parseLines(string $text): array
    {
        return collect(preg_split("/\r\n|\n|\r/", $text) ?: [])
            ->map(fn ($line): string => trim((string) $line))
            ->filter(fn (string $line): bool => $line !== '')
            ->values()
            ->all();
    }
}
