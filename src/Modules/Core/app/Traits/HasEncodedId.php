<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Closure;
use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Gamino\Panel\Modules\Core\Support\SelectOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Provides context-bound value encoding for Eloquent model keys, route model binding, and select options.
 *
 * @mixin Model
 */
trait HasEncodedId
{
    public static function encodeContext(): string
    {
        return (new static)->getTable();
    }

    public static function encodeId(int|string|null $id): ?string
    {
        return app(ValueCodec::class)->encodeNullable($id, static::encodeContext());
    }

    public static function decodeId(mixed $value): ?int
    {
        return app(ValueCodec::class)->decodeInt($value, static::encodeContext());
    }

    public static function decodeKey(mixed $value): int|string|null
    {
        return app(ValueCodec::class)->decode($value, static::encodeContext());
    }

    public function encodedId(): ?string
    {
        $key = $this->getKey();

        if ($key === null) {
            return null;
        }

        return static::encodeId($key);
    }

    public function getRouteKey(): mixed
    {
        if ($this->getRouteKeyName() === $this->getKeyName() && app(ValueCodec::class)->isEnabled()) {
            return $this->encodedId();
        }

        return parent::getRouteKey();
    }

    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field === null && $this->getRouteKeyName() === $this->getKeyName() && app(ValueCodec::class)->isEnabled()) {
            $decoded = static::decodeKey($value);

            if ($decoded === null) {
                return null;
            }

            return parent::resolveRouteBinding($decoded, $field);
        }

        return parent::resolveRouteBinding($value, $field);
    }

    public function resolveSoftDeletableRouteBinding($value, $field = null): ?Model
    {
        if ($field === null && $this->getRouteKeyName() === $this->getKeyName() && app(ValueCodec::class)->isEnabled()) {
            $decoded = static::decodeKey($value);

            if ($decoded === null) {
                return null;
            }

            return parent::resolveSoftDeletableRouteBinding($decoded, $field);
        }

        return parent::resolveSoftDeletableRouteBinding($value, $field);
    }

    /**
     * Convert a query directly into a SelectOptions instance bound to this model's context.
     *
     * @param  string|Closure(static): (string|array<string, mixed>)  $label
     */
    public function scopeToSelectOptions(
        Builder $query,
        string|Closure $label = 'name',
        ?string $valueColumn = null,
        bool $encode = true,
    ): SelectOptions {
        return SelectOptions::fromModels(
            models: $query->get(),
            label: $label,
            valueColumn: $valueColumn,
            context: static::encodeContext(),
            encode: $encode,
        );
    }
}
