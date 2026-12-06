<?php

namespace App\Models;

use App\Support\SaasPageDefaults;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SaasPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'page_type',
        'title',
        'eyebrow',
        'hero_title',
        'hero_subtitle',
        'meta_title',
        'meta_description',
        'body',
        'sections',
        'is_published',
        'is_system',
        'sort_order',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'is_published' => 'boolean',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (SaasPage $page): void {
            self::clearCacheFor($page->slug);

            if ($page->wasChanged('slug')) {
                $originalSlug = $page->getOriginal('slug');
                if (is_string($originalSlug) && $originalSlug !== '') {
                    self::clearCacheFor($originalSlug);
                }
            }
        });

        static::deleted(function (SaasPage $page): void {
            self::clearCacheFor($page->slug);
        });
    }

    public static function clearCacheFor(string $slug): void
    {
        Cache::forget('saas_page_'.$slug);
        Cache::forget('saas_pages_published_policies');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function ensureDefaultsExist(): void
    {
        if (! Schema::hasTable('saas_pages')) {
            return;
        }

        foreach (SaasPageDefaults::all() as $definition) {
            self::query()->firstOrCreate(
                ['slug' => $definition['slug']],
                $definition
            );
        }
    }

    public static function forSlug(string $slug): ?self
    {
        if (! Schema::hasTable('saas_pages')) {
            $default = SaasPageDefaults::get($slug);

            return $default ? (new self)->forceFill($default) : null;
        }

        $page = Cache::rememberForever('saas_page_'.$slug, function () use ($slug): ?self {
            return self::query()->where('slug', $slug)->first();
        });

        if ($page instanceof self) {
            return $page;
        }

        $default = SaasPageDefaults::get($slug);
        if ($default) {
            return (new self)->forceFill($default);
        }

        return null;
    }

    /**
     * @return Collection<int, SaasPage>
     */
    public static function publishedPolicies(): Collection
    {
        if (! Schema::hasTable('saas_pages')) {
            return new Collection(
                collect(SaasPageDefaults::all())
                    ->where('page_type', 'policy')
                    ->where('is_published', true)
                    ->sortBy('sort_order')
                    ->map(fn (array $item): self => (new self)->forceFill($item))
                    ->values()
                    ->all()
            );
        }

        $policies = Cache::rememberForever('saas_pages_published_policies', function (): Collection {
            return self::query()
                ->where('page_type', 'policy')
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        });

        if ($policies->isEmpty() && ! self::query()->where('page_type', 'policy')->exists()) {
            return new Collection(
                collect(SaasPageDefaults::all())
                    ->where('page_type', 'policy')
                    ->where('is_published', true)
                    ->sortBy('sort_order')
                    ->map(fn (array $item): self => (new self)->forceFill($item))
                    ->values()
                    ->all()
            );
        }

        return $policies;
    }

    public function publicUrl(bool $preview = false): string
    {
        $query = $preview ? ['preview' => 1] : [];

        return match ($this->slug) {
            'home' => route('home', $query),
            'about' => route('saas.about', $query),
            'features' => route('saas.features', $query),
            'plans' => route('saas.plans', $query),
            'contact' => route('saas.contact', $query),
            'terms' => route('saas.terms', $query),
            default => route('saas.policies.show', array_merge(['slug' => $this->slug], $query)),
        };
    }

    public function section(string $key, mixed $default = null): mixed
    {
        return data_get($this->sections ?? [], $key, $default);
    }
}
