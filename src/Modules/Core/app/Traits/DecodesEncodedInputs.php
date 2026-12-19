<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;

/**
 * Automatically decodes encoded request inputs before validation and enforces strict rejection of invalid/raw values.
 *
 * @mixin FormRequest
 */
trait DecodesEncodedInputs
{
    private const INVALID_SENTINEL = '__invalid_encoded_value__';

    /**
     * List of field keys that failed strict decoding.
     *
     * @var array<int, string>
     */
    private array $invalidEncodedFields = [];

    /**
     * Map of input paths to their encoding context.
     *
     * Examples:
     *   'folder_id' => MediaFolder::class,
     *   'permissions.*' => Permission::class,
     *   'media_ids' => ['context' => Media::class, 'comma_separated' => true],
     *
     * @return array<string, string|array{context: string, comma_separated?: bool, as_array?: bool}>
     */
    abstract protected function encodedFields(): array;

    /**
     * Return the list of field patterns configured for value decoding.
     *
     * @return array<int, string>
     */
    public function encodedFieldKeys(): array
    {
        return array_keys($this->encodedFields());
    }

    protected function prepareForValidation(): void
    {
        $this->decodeConfiguredFields();
    }

    public function withValidator(Validator $validator): void
    {
        if ($this->invalidEncodedFields === []) {
            return;
        }

        $validator->after(function (Validator $validator): void {
            foreach ($this->invalidEncodedFields as $field) {
                if (! $validator->errors()->has($field)) {
                    $validator->errors()->add($field, __('core::common.invalid_encoded_value'));
                }
            }
        });
    }

    protected function decodeConfiguredFields(): void
    {
        $codec = app(ValueCodec::class);

        if (! $codec->isEnabled()) {
            return;
        }

        $this->invalidEncodedFields = [];
        $input = $this->all();
        $mutated = false;

        foreach ($this->encodedFields() as $pattern => $definition) {
            $context = is_array($definition) ? $definition['context'] : $definition;
            $commaSeparated = is_array($definition) && ! empty($definition['comma_separated']);
            $asArray = is_array($definition) && ! empty($definition['as_array']);

            foreach ($this->expandFieldPattern($input, $pattern) as $resolvedPath) {
                $value = Arr::get($input, $resolvedPath);

                if ($value === null || $value === '') {
                    continue;
                }

                if ($commaSeparated && is_string($value)) {
                    $parts = array_values(array_filter(
                        array_map('trim', explode(',', $value)),
                        static fn (string $part): bool => $part !== '',
                    ));

                    $decodedParts = [];
                    $hasInvalid = false;

                    foreach ($parts as $part) {
                        $decoded = $codec->decode($part, $context);

                        if ($decoded === null) {
                            $hasInvalid = true;

                            break;
                        }

                        $decodedParts[] = $decoded;
                    }

                    if ($hasInvalid) {
                        $this->invalidEncodedFields[] = $resolvedPath;
                        Arr::set($input, $resolvedPath, self::INVALID_SENTINEL);
                    } else {
                        Arr::set($input, $resolvedPath, $asArray ? $decodedParts : implode(',', array_map('strval', $decodedParts)));
                    }

                    $mutated = true;

                    continue;
                }

                $decoded = $codec->decode($value, $context);

                if ($decoded === null) {
                    $this->invalidEncodedFields[] = $resolvedPath;
                    Arr::set($input, $resolvedPath, self::INVALID_SENTINEL);
                } else {
                    Arr::set($input, $resolvedPath, $decoded);
                }

                $mutated = true;
            }
        }

        if ($mutated) {
            $this->merge($input);
        }
    }

    /**
     * Expand dot/wildcard patterns (e.g. "permissions.*" or "items.*.folder_id") into concrete keys present in $input.
     *
     * @param  array<string, mixed>  $input
     * @return array<int, string>
     */
    private function expandFieldPattern(array $input, string $pattern): array
    {
        if (! str_contains($pattern, '*')) {
            return Arr::has($input, $pattern) ? [$pattern] : [];
        }

        $segments = explode('.', $pattern);

        return $this->resolveSegments($input, $segments);
    }

    /**
     * @param  array<int, string>  $segments
     * @return array<int, string>
     */
    private function resolveSegments(mixed $current, array $segments, string $prefix = ''): array
    {
        if ($segments === []) {
            return $prefix !== '' ? [$prefix] : [];
        }

        if (! is_array($current)) {
            return [];
        }

        $segment = array_shift($segments);
        $paths = [];

        if ($segment === '*') {
            foreach ($current as $key => $value) {
                $nextPrefix = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
                $paths = [...$paths, ...$this->resolveSegments($value, $segments, $nextPrefix)];
            }

            return $paths;
        }

        if (! array_key_exists($segment, $current)) {
            return [];
        }

        $nextPrefix = $prefix === '' ? $segment : "{$prefix}.{$segment}";

        return $this->resolveSegments($current[$segment], $segments, $nextPrefix);
    }
}
