<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Gamino\Panel\Modules\Core\Models\SeoMeta;
use Gamino\Panel\Modules\Media\Models\Media;
use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Adds polymorphic, multilingual SEO metadata support to any Eloquent model.
 */
trait HasSeo
{
    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    /**
     * Save or update SEO fields from a request array (e.g. $request->input('seo', [])).
     *
     * @param  array<string, mixed>  $data
     */
    public function syncSeo(array $data): SeoMeta
    {
        $payload = [
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'meta_keywords' => $data['meta_keywords'] ?? null,
            'canonical_url' => filled($data['canonical_url'] ?? null) ? (string) $data['canonical_url'] : null,
            'robots' => filled($data['robots'] ?? null) ? (string) $data['robots'] : 'index, follow',
            'og_image_id' => filled($data['og_image_id'] ?? null) ? (int) $data['og_image_id'] : null,
            'schema_json' => $data['schema_json'] ?? null,
        ];

        /** @var SeoMeta $meta */
        $meta = $this->seoMeta()->updateOrCreate([], $payload);

        return $meta;
    }

    /**
     * Resolve complete SEO metadata array ready for Blade <x-core::seo.meta-tags> or Headless API.
     *
     * @return array<string, mixed>
     */
    public function seoData(?string $locale = null): array
    {
        $meta = $this->relationLoaded('seoMeta') ? $this->seoMeta : $this->seoMeta()->first();
        $settings = app()->bound(SettingsService::class) ? app(SettingsService::class) : null;

        $fallbackTitle = $this->resolveSeoFallbackTitle($locale);
        $fallbackDescription = $this->resolveSeoFallbackDescription($locale);

        $title = $meta?->getTranslation('meta_title', $locale)
            ?: $fallbackTitle
            ?: $settings?->get('seo.default_meta_title', config('app.name'), $locale);

        $description = $meta?->getTranslation('meta_description', $locale)
            ?: $fallbackDescription
            ?: $settings?->get('seo.default_meta_description', null, $locale);

        $keywords = $meta?->getTranslation('meta_keywords', $locale)
            ?: $settings?->get('seo.default_meta_keywords', null, $locale);

        $ogImageId = $meta?->og_image_id ?: $settings?->get('seo.default_og_image');
        $ogImageUrl = null;
        if ($ogImageId && class_exists(Media::class)) {
            $media = Media::query()->find($ogImageId);
            if ($media !== null && method_exists($media, 'url')) {
                $ogImageUrl = $media->url();
            }
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'canonical' => $meta?->canonical_url ?: url()->current(),
            'robots' => $meta?->robots ?: 'index, follow',
            'og_image' => $ogImageUrl,
            'schema' => $meta?->schema_json,
        ];
    }

    protected function resolveSeoFallbackTitle(?string $locale = null): ?string
    {
        foreach (['title', 'name'] as $attr) {
            if (method_exists($this, 'isTranslatableAttribute') && $this->isTranslatableAttribute($attr)) {
                $val = $this->getTranslation($attr, $locale);
                if (filled($val)) {
                    return $val;
                }
            } elseif (isset($this->{$attr}) && filled($this->{$attr})) {
                return (string) $this->{$attr};
            }
        }

        return null;
    }

    protected function resolveSeoFallbackDescription(?string $locale = null): ?string
    {
        foreach (['excerpt', 'summary', 'short_description'] as $attr) {
            if (method_exists($this, 'isTranslatableAttribute') && $this->isTranslatableAttribute($attr)) {
                $val = $this->getTranslation($attr, $locale);
                if (filled($val)) {
                    return strip_tags($val);
                }
            } elseif (isset($this->{$attr}) && filled($this->{$attr})) {
                return strip_tags((string) $this->{$attr});
            }
        }

        return null;
    }
}
