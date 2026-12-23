<?php

namespace Gamino\Panel\Modules\Settings\Services;

use Gamino\Panel\Modules\Settings\Models\Setting;
use Gamino\Panel\Modules\Settings\Support\SettingField;
use Gamino\Panel\Modules\Settings\Support\SettingsRegistry;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SettingsService
{
    public const string CACHE_KEY = 'gamino.panel.settings.all';

    public function __construct(protected SettingsRegistry $registry) {}

    /**
     * Get a setting value using "group.key" notation.
     */
    public function get(string $dotKey, mixed $default = null, ?string $locale = null): mixed
    {
        [$group, $key] = $this->splitKey($dotKey);
        $all = $this->allRaw();

        if (! isset($all[$group][$key])) {
            $field = $this->registry->findField($group, $key);

            return $default ?? $field?->default;
        }

        $record = $all[$group][$key];

        return $this->resolveValue($record['value'], $record['type'], (bool) $record['is_translatable'], $locale);
    }

    /**
     * Return raw stored value (useful for admin forms where all locales are needed).
     */
    public function getRaw(string $group, string $key, mixed $default = null): mixed
    {
        $all = $this->allRaw();

        if (! isset($all[$group][$key])) {
            return $default;
        }

        $record = $all[$group][$key];
        if ((bool) $record['is_translatable']) {
            $decoded = json_decode((string) $record['value'], true);

            return is_array($decoded) ? $decoded : [];
        }

        return $this->castValue($record['value'], $record['type']);
    }

    /**
     * Get all resolved settings for a group.
     *
     * @return array<string, mixed>
     */
    public function group(string $group, ?string $locale = null): array
    {
        $result = [];
        $all = $this->allRaw();

        foreach ($all[$group] ?? [] as $key => $record) {
            $result[$key] = $this->resolveValue(
                $record['value'],
                $record['type'],
                (bool) $record['is_translatable'],
                $locale,
            );
        }

        return $result;
    }

    public function set(string $group, string $key, mixed $value, string $type = 'text', bool $translatable = false): void
    {
        $stored = $this->serializeValue($value, $type, $translatable);

        Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            [
                'value' => $stored,
                'type' => $type,
                'is_translatable' => $translatable,
            ],
        );

        $this->clearCache();
    }

    /**
     * Save all submitted fields for a registered tab.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveTab(string $group, array $input): void
    {
        $tab = $this->registry->getTab($group);
        if ($tab === null) {
            return;
        }

        foreach ($tab->fields as $field) {
            /** @var SettingField $field */
            $value = $input[$field->key] ?? ($field->type === 'switch' ? false : null);

            $stored = $this->serializeValue($value, $field->type, $field->translatable);

            Setting::query()->updateOrCreate(
                ['group' => $group, 'key' => $field->key],
                [
                    'value' => $stored,
                    'type' => $field->type,
                    'is_translatable' => $field->translatable,
                ],
            );
        }

        $this->clearCache();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, array<string, array{value: ?string, type: string, is_translatable: bool}>>
     */
    protected function allRaw(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, static function (): array {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            $grouped = [];

            foreach (Setting::query()->get() as $setting) {
                $grouped[$setting->group][$setting->key] = [
                    'value' => $setting->value,
                    'type' => $setting->type,
                    'is_translatable' => (bool) $setting->is_translatable,
                ];
            }

            return $grouped;
        });
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function splitKey(string $dotKey): array
    {
        if (str_contains($dotKey, '.')) {
            [$group, $key] = explode('.', $dotKey, 2);

            return [$group, $key];
        }

        return ['general', $dotKey];
    }

    protected function serializeValue(mixed $value, string $type, bool $translatable): ?string
    {
        if ($translatable) {
            $arr = is_array($value) ? $value : [(string) config('locales.default', 'fa') => $value];

            return json_encode($arr, JSON_UNESCAPED_UNICODE);
        }

        if ($type === 'switch' || $type === 'boolean') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return $value === null ? null : (string) $value;
    }

    protected function resolveValue(?string $raw, string $type, bool $translatable, ?string $locale = null): mixed
    {
        if ($translatable) {
            $decoded = json_decode((string) $raw, true);
            if (! is_array($decoded)) {
                return $raw;
            }

            $target = $locale ?: App::getLocale();
            if (isset($decoded[$target]) && $decoded[$target] !== '') {
                return $decoded[$target];
            }

            $fallback = (string) config('locales.default', 'fa');
            if (isset($decoded[$fallback]) && $decoded[$fallback] !== '') {
                return $decoded[$fallback];
            }

            foreach ($decoded as $val) {
                if ($val !== null && $val !== '') {
                    return $val;
                }
            }

            return null;
        }

        return $this->castValue($raw, $type);
    }

    protected function castValue(?string $raw, string $type): mixed
    {
        if ($raw === null) {
            return null;
        }

        return match ($type) {
            'switch', 'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
            'number', 'integer' => is_numeric($raw) ? (int) $raw : 0,
            'json' => json_decode($raw, true) ?? [],
            default => $raw,
        };
    }
}
