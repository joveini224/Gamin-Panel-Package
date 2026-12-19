<?php

namespace Gamino\Panel\Modules\Core\Support;

use BackedEnum;
use Closure;
use Countable;
use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use UnitEnum;

class SelectOptions implements Countable
{
    /**
     * @param  array<int|string, string|array<string, mixed>>  $items
     */
    public function __construct(
        private readonly array $items,
        private readonly ?string $context = null,
        private readonly bool $encode = true,
    ) {}

    /**
     * Build SelectOptions from a collection or iterable of Eloquent models.
     *
     * @param  iterable<int, Model>  $models
     * @param  string|Closure(Model): (string|array<string, mixed>)  $label
     */
    public static function fromModels(
        iterable $models,
        string|Closure $label = 'name',
        ?string $valueColumn = null,
        ?string $context = null,
        bool $encode = true,
    ): self {
        $items = [];
        $resolvedContext = $context;

        foreach ($models as $model) {
            if ($resolvedContext === null) {
                $resolvedContext = method_exists($model, 'encodeContext')
                    ? $model::encodeContext()
                    : $model::class;
            }

            $keyName = $valueColumn ?? $model->getKeyName();
            $rawKey = $model->getAttribute($keyName);

            if ($rawKey === null) {
                continue;
            }

            $items[(string) $rawKey] = $label instanceof Closure
                ? $label($model)
                : (string) ($model->getAttribute($label) ?? $rawKey);
        }

        return new self($items, $resolvedContext, $encode);
    }

    /**
     * Build SelectOptions from a PHP Enum class.
     *
     * @param  class-string<UnitEnum>  $enumClass
     * @param  Closure(UnitEnum): (string|array<string, mixed>)|null  $formatter
     */
    public static function fromEnum(
        string $enumClass,
        bool $encode = false,
        ?Closure $formatter = null,
    ): self {
        if (! enum_exists($enumClass)) {
            throw new InvalidArgumentException("Class [{$enumClass}] is not a valid enum.");
        }

        $items = [];

        foreach ($enumClass::cases() as $case) {
            $rawValue = $case instanceof BackedEnum ? (string) $case->value : $case->name;

            if ($formatter !== null) {
                $items[$rawValue] = $formatter($case);

                continue;
            }

            $label = method_exists($case, 'label') ? (string) $case->label() : $case->name;
            $config = ['label' => $label];

            if (method_exists($case, 'labelEn')) {
                $config['en'] = (string) $case->labelEn();
            }

            if (method_exists($case, 'code')) {
                $config['code'] = (string) $case->code();
            } elseif ($case instanceof BackedEnum) {
                $config['code'] = (string) $case->value;
            }

            if (method_exists($case, 'icon')) {
                $config['icon'] = $case->icon();
            }

            if (method_exists($case, 'tone')) {
                $config['tone'] = $case->tone();
            }

            $items[$rawValue] = count($config) === 1 ? $label : $config;
        }

        return new self($items, $enumClass, $encode);
    }

    /**
     * Build SelectOptions from a plain associative array.
     *
     * @param  array<int|string, string|array<string, mixed>>  $items
     */
    public static function fromArray(array $items, ?string $context = null, bool $encode = true): self
    {
        return new self($items, $context, $encode);
    }

    /**
     * @return array<int|string, string|array<string, mixed>>
     */
    public function items(): array
    {
        return $this->items;
    }

    public function context(): ?string
    {
        return $this->context;
    }

    public function shouldEncode(): bool
    {
        return $this->encode;
    }

    public function encodeValue(int|string $value): string
    {
        if (! $this->encode) {
            return (string) $value;
        }

        return app(ValueCodec::class)->encode($value, $this->context);
    }

    public function ensureEncodedValue(int|string $value): string
    {
        if (! $this->encode) {
            return (string) $value;
        }

        return app(ValueCodec::class)->ensureEncoded($value, $this->context);
    }

    /**
     * Return options keyed by encoded values (or raw values when encoding is disabled).
     *
     * @return array<string, string|array<string, mixed>>
     */
    public function toEncodedArray(): array
    {
        $result = [];

        foreach ($this->items as $rawValue => $config) {
            $result[$this->encodeValue($rawValue)] = $config;
        }

        return $result;
    }

    /**
     * Return a JSON-ready list of option objects for AJAX / JavaScript dropdowns.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toJsonOptions(): array
    {
        $result = [];

        foreach ($this->items as $rawValue => $config) {
            $encodedValue = $this->encodeValue($rawValue);

            if (is_array($config)) {
                $result[] = [
                    'value' => $encodedValue,
                    ...$config,
                ];
            } else {
                $result[] = [
                    'value' => $encodedValue,
                    'label' => (string) $config,
                ];
            }
        }

        return $result;
    }

    public function count(): int
    {
        return count($this->items);
    }
}
