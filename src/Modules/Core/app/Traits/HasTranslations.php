<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\App;

/**
 * Provides JSON-backed multi-language attributes aligned with config('locales.supported').
 *
 * Models using this trait should define:
 *   protected array $translatable = ['title', 'summary', 'body'];
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        foreach ($this->getTranslatableAttributes() as $attribute) {
            if (! array_key_exists($attribute, $this->casts)) {
                $this->casts[$attribute] = 'array';
            }
        }
    }

    /**
     * @return array<int, string>
     */
    public function getTranslatableAttributes(): array
    {
        return property_exists($this, 'translatable') && is_array($this->translatable)
            ? $this->translatable
            : [];
    }

    public function isTranslatableAttribute(string $key): bool
    {
        return in_array($key, $this->getTranslatableAttributes(), true);
    }

    /**
     * @return array<int, string>
     */
    public static function supportedLocales(): array
    {
        return array_keys((array) config('locales.supported', ['fa' => []]));
    }

    public static function defaultLocale(): string
    {
        return (string) config('locales.default', config('app.locale', 'fa'));
    }

    public function getAttributeValue($key): mixed
    {
        if (! $this->isTranslatableAttribute((string) $key)) {
            return parent::getAttributeValue($key);
        }

        return $this->getTranslation((string) $key, App::getLocale());
    }

    public function setAttribute($key, $value): mixed
    {
        if (! $this->isTranslatableAttribute((string) $key)) {
            return parent::setAttribute($key, $value);
        }

        if (is_array($value)) {
            return $this->setTranslations((string) $key, $value);
        }

        return $this->setTranslation((string) $key, App::getLocale(), $value);
    }

    /**
     * Get the translated value for a specific locale, with optional fallback.
     */
    public function getTranslation(string $key, ?string $locale = null, bool $useFallback = true): ?string
    {
        $translations = $this->getTranslations($key);
        $locale = $locale ?: App::getLocale();

        if (array_key_exists($locale, $translations) && $translations[$locale] !== null && $translations[$locale] !== '') {
            return (string) $translations[$locale];
        }

        if (! $useFallback) {
            return null;
        }

        $fallbackLocale = static::defaultLocale();
        if (array_key_exists($fallbackLocale, $translations) && $translations[$fallbackLocale] !== null && $translations[$fallbackLocale] !== '') {
            return (string) $translations[$fallbackLocale];
        }

        foreach ($translations as $val) {
            if ($val !== null && $val !== '') {
                return (string) $val;
            }
        }

        return null;
    }

    /**
     * Convenience alias for getTranslation().
     */
    public function trans(string $key, ?string $locale = null, bool $useFallback = true): ?string
    {
        return $this->getTranslation($key, $locale, $useFallback);
    }

    /**
     * Return the raw associative array of translations for a field.
     *
     * @return array<string, ?string>
     */
    public function getTranslations(string $key): array
    {
        $raw = parent::getAttributeValue($key);

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }

            return [static::defaultLocale() => $raw];
        }

        return [];
    }

    public function setTranslation(string $key, string $locale, mixed $value): static
    {
        $translations = $this->getTranslations($key);
        $translations[$locale] = $value === null ? null : (string) $value;

        parent::setAttribute($key, $translations);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $translations
     */
    public function setTranslations(string $key, array $translations): static
    {
        $normalized = [];

        foreach ($translations as $locale => $value) {
            if (! is_string($locale) || $locale === '') {
                continue;
            }
            $normalized[$locale] = $value === null ? null : (string) $value;
        }

        parent::setAttribute($key, $normalized);

        return $this;
    }

    public function hasTranslation(string $key, string $locale): bool
    {
        $translations = $this->getTranslations($key);

        return isset($translations[$locale]) && $translations[$locale] !== '';
    }

    /**
     * Search a JSON-translated column using a portable LIKE clause.
     */
    public function scopeWhereTranslationLike(Builder $query, string $column, string $term, ?string $locale = null): Builder
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }

        if ($locale !== null) {
            return $query->where("{$column}->{$locale}", 'like', "%{$term}%");
        }

        return $query->where($column, 'like', "%{$term}%");
    }
}
