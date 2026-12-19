<?php

namespace Gamino\Panel\Modules\Core\Validation;

use Closure;
use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;
use ReflectionObject;
use Stringable;

class RequestValidationSchema
{
    /**
     * Rules that can be evaluated instantaneously on the client side.
     *
     * @var array<int, string>
     */
    private const array CLIENT_RULES = [
        'required',
        'nullable',
        'accepted',
        'boolean',
        'string',
        'numeric',
        'integer',
        'email',
        'url',
        'alpha',
        'alpha_num',
        'alpha_dash',
        'regex',
        'min',
        'max',
        'between',
        'size',
        'digits',
        'digits_between',
        'confirmed',
        'same',
        'different',
        'in',
        'not_in',
        'image',
        'mimes',
        'file',
    ];

    /**
     * Rules that should always trigger a Laravel Precognition server check.
     *
     * @var array<int, string>
     */
    private const array SERVER_RULES = [
        'unique',
        'exists',
        'current_password',
        'required_if',
        'required_unless',
        'required_with',
        'required_with_all',
        'required_without',
        'required_without_all',
        'prohibited',
        'prohibited_if',
        'prohibited_unless',
        'exclude_if',
        'exclude_unless',
        'dimensions',
        'mimetypes',
    ];

    /**
     * Build a structured validation schema from a Laravel FormRequest class or instance.
     *
     * @param  class-string<FormRequest>|FormRequest  $requestClass
     * @param  array{precognition?: bool, showValid?: bool}  $options
     * @return array<string, mixed>
     */
    public function build(string|FormRequest $requestClass, array $options = []): array
    {
        $formRequest = $this->instantiateFormRequest($requestClass);

        $rawRules = method_exists($formRequest, 'rules') ? $formRequest->rules() : [];
        $customMessages = $formRequest->messages();
        $customAttributes = $formRequest->attributes();

        $encodingEnabled = app(ValueCodec::class)->isEnabled();
        $encodedFields = method_exists($formRequest, 'encodedFieldKeys') && $encodingEnabled
            ? $formRequest->encodedFieldKeys()
            : [];

        $schema = $this->buildFromRules($rawRules, $customMessages, $customAttributes, $options);

        if ($encodingEnabled) {
            foreach ($rawRules as $field => $fieldRules) {
                $fieldKey = (string) $field;

                if (! isset($schema['fields'][$fieldKey])) {
                    continue;
                }

                $isEncoded = in_array($fieldKey, $encodedFields, true)
                    || $this->hasIdExistsRule($fieldKey, $fieldRules);

                if (! $isEncoded) {
                    continue;
                }

                $schema['fields'][$fieldKey]['rules'] = array_values(array_filter(
                    $schema['fields'][$fieldKey]['rules'],
                    static fn (array $rule): bool => ! in_array($rule['name'], ['integer', 'numeric', 'digits', 'digits_between', 'in', 'not_in'], true),
                ));
                $schema['fields'][$fieldKey]['type'] = 'string';
                $schema['fields'][$fieldKey]['server'] = true;
            }
        }

        return $schema;
    }

    /**
     * Build a structured validation schema directly from raw rules, messages, and attributes.
     *
     * @param  array<string, mixed>  $rawRules
     * @param  array<string, string>  $customMessages
     * @param  array<string, string>  $customAttributes
     * @param  array{precognition?: bool, showValid?: bool}  $options
     * @return array<string, mixed>
     */
    public function buildFromRules(
        array $rawRules,
        array $customMessages = [],
        array $customAttributes = [],
        array $options = [],
    ): array {
        $fields = [];

        foreach ($rawRules as $field => $fieldRules) {
            $parsed = $this->parseFieldRules($fieldRules);
            $valueType = $this->detectValueType($parsed['rules']);
            $attributeLabel = (string) ($customAttributes[$field] ?? str_replace('_', ' ', (string) $field));

            $messages = [];
            foreach ($parsed['rules'] as $rule) {
                $ruleName = $rule['name'];
                if ($ruleName === 'nullable' || $ruleName === 'file') {
                    continue;
                }

                $messages[$ruleName] = $this->resolveMessage(
                    field: (string) $field,
                    ruleName: $ruleName,
                    params: $rule['params'],
                    valueType: $valueType,
                    attributeLabel: $attributeLabel,
                    customMessages: $customMessages,
                    customAttributes: $customAttributes,
                );
            }

            $fields[(string) $field] = [
                'rules' => $parsed['rules'],
                'server' => $parsed['server'],
                'type' => $valueType,
                'attribute' => $attributeLabel,
                'messages' => $messages,
            ];
        }

        return [
            'precognition' => (bool) ($options['precognition'] ?? true),
            'showValid' => (bool) ($options['showValid'] ?? false),
            'validateOn' => (string) ($options['validateOn'] ?? 'live'),
            'fields' => $fields,
        ];
    }

    /**
     * Render HTML attributes to attach directly to a Blade <form> element.
     *
     * @param  class-string<FormRequest>|FormRequest  $requestClass
     * @param  array{precognition?: bool, showValid?: bool}  $options
     */
    public function renderAttributes(string|FormRequest $requestClass, array $options = []): string
    {
        $schema = $this->build($requestClass, $options);
        $json = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return 'novalidate data-validate-request="true" data-validate-schema="'.e((string) $json).'"';
    }

    /**
     * Instantiate a FormRequest with the current request context without triggering validation.
     *
     * @param  class-string<FormRequest>|FormRequest  $requestClass
     */
    private function instantiateFormRequest(string|FormRequest $requestClass): FormRequest
    {
        if ($requestClass instanceof FormRequest) {
            return $requestClass;
        }

        if (! class_exists($requestClass) || ! is_subclass_of($requestClass, FormRequest::class)) {
            throw new InvalidArgumentException("Class [{$requestClass}] must extend ".FormRequest::class.'.');
        }

        $current = request();
        /** @var FormRequest $instance */
        $instance = new $requestClass;
        $instance->setContainer(app());
        $instance->setUserResolver($current->getUserResolver());
        $instance->setRouteResolver($current->getRouteResolver());

        return $instance;
    }

    /**
     * Parse raw Laravel rules for a field into client-evaluable rules and a server-check flag.
     *
     * @return array{rules: array<int, array{name: string, params: array<int, string>}>, server: bool}
     */
    private function parseFieldRules(mixed $fieldRules): array
    {
        $items = is_string($fieldRules)
            ? explode('|', $fieldRules)
            : (is_array($fieldRules) ? $fieldRules : [$fieldRules]);

        $clientRules = [];
        $needsServer = false;

        foreach ($items as $item) {
            if ($item === null || $item === '') {
                continue;
            }

            if ($item instanceof Closure) {
                $needsServer = true;

                continue;
            }

            if ($item instanceof Password) {
                $passwordParsed = $this->extractPasswordRule($item);
                foreach ($passwordParsed['rules'] as $r) {
                    $clientRules[] = $r;
                }
                if ($passwordParsed['server']) {
                    $needsServer = true;
                }

                continue;
            }

            if (is_object($item)) {
                if ($item instanceof Stringable) {
                    $asString = (string) $item;
                    if ($asString !== '' && $this->tryParseStringRule($asString, $clientRules, $needsServer)) {
                        continue;
                    }
                }

                $needsServer = true;

                continue;
            }

            if (is_string($item)) {
                $this->tryParseStringRule($item, $clientRules, $needsServer);
            }
        }

        return [
            'rules' => $clientRules,
            'server' => $needsServer,
        ];
    }

    /**
     * @param  array<int, array{name: string, params: array<int, string>}>  $clientRules
     */
    private function tryParseStringRule(string $raw, array &$clientRules, bool &$needsServer): bool
    {
        $raw = trim($raw);
        if ($raw === '') {
            return true;
        }

        $name = $raw;
        $params = [];

        if (str_contains($raw, ':')) {
            [$name, $paramString] = explode(':', $raw, 2);
            $name = trim($name);
            $params = $name === 'regex'
                ? [$paramString]
                : array_map(static fn (string $p): string => trim($p, " \"'"), explode(',', $paramString));
        }

        $normalized = strtolower($name);

        if (in_array($normalized, self::SERVER_RULES, true)) {
            $needsServer = true;

            return true;
        }

        if (in_array($normalized, self::CLIENT_RULES, true)) {
            $clientRules[] = [
                'name' => $normalized,
                'params' => $params,
            ];

            return true;
        }

        $needsServer = true;

        return false;
    }

    /**
     * Extract min-length and server flag from Laravel's Password rule object.
     *
     * @return array{rules: array<int, array{name: string, params: array<int, string>}>, server: bool}
     */
    private function extractPasswordRule(Password $password): array
    {
        $rules = [];
        $needsServer = false;
        $ref = new ReflectionObject($password);

        if ($ref->hasProperty('min')) {
            $prop = $ref->getProperty('min');
            $min = $prop->getValue($password);
            if (is_int($min) && $min > 0) {
                $rules[] = ['name' => 'min', 'params' => [(string) $min]];
            }
        }

        foreach (['mixedCase', 'letters', 'numbers', 'symbols', 'uncompromised'] as $flag) {
            if ($ref->hasProperty($flag)) {
                $prop = $ref->getProperty($flag);
                if ((bool) $prop->getValue($password)) {
                    $needsServer = true;
                }
            }
        }

        return ['rules' => $rules, 'server' => $needsServer];
    }

    /**
     * @param  array<int, array{name: string, params: array<int, string>}>  $rules
     */
    private function detectValueType(array $rules): string
    {
        $names = array_column($rules, 'name');

        if (array_intersect($names, ['image', 'mimes', 'file']) !== []) {
            return 'file';
        }

        if (array_intersect($names, ['numeric', 'integer']) !== []) {
            return 'numeric';
        }

        return 'string';
    }

    /**
     * Resolve the best translated validation message for a field and rule.
     *
     * @param  array<int, string>  $params
     * @param  array<string, string>  $customMessages
     * @param  array<string, string>  $customAttributes
     */
    private function resolveMessage(
        string $field,
        string $ruleName,
        array $params,
        string $valueType,
        string $attributeLabel,
        array $customMessages,
        array $customAttributes,
    ): string {
        $template = $customMessages["{$field}.{$ruleName}"]
            ?? $customMessages[$ruleName]
            ?? null;

        if ($template === null) {
            $sizedRules = ['min', 'max', 'between', 'size'];
            $suffix = in_array($ruleName, $sizedRules, true) ? "{$ruleName}.{$valueType}" : $ruleName;

            $laravelKey = "validation.{$suffix}";
            $laravelTranslated = __($laravelKey);

            if (is_string($laravelTranslated) && $laravelTranslated !== $laravelKey) {
                $template = $laravelTranslated;
            } else {
                $coreKey = "core::validation.{$suffix}";
                $coreTranslated = __($coreKey);
                $template = (is_string($coreTranslated) && $coreTranslated !== $coreKey) ? $coreTranslated : $ruleName;
            }
        }

        $otherField = $params[0] ?? '';
        $otherLabel = $customAttributes[$otherField] ?? str_replace('_', ' ', $otherField);

        $replacements = [
            ':attribute' => $attributeLabel,
            ':min' => $params[0] ?? '',
            ':max' => $params[1] ?? ($params[0] ?? ''),
            ':size' => $params[0] ?? '',
            ':digits' => $params[0] ?? '',
            ':other' => $otherLabel,
            ':values' => implode(', ', $params),
        ];

        return strtr((string) $template, $replacements);
    }

    private function hasIdExistsRule(string $field, mixed $fieldRules): bool
    {
        $items = is_string($fieldRules)
            ? explode('|', $fieldRules)
            : (is_array($fieldRules) ? $fieldRules : [$fieldRules]);

        foreach ($items as $item) {
            $asString = is_string($item) ? $item : ($item instanceof Stringable ? (string) $item : null);

            if ($asString === null || ! str_starts_with(strtolower(trim($asString)), 'exists:')) {
                continue;
            }

            $params = explode(',', substr(trim($asString), 7));
            $column = trim($params[1] ?? 'NULL', " \"'");

            if (
                $column === 'id'
                || ($column === 'NULL' && ($field === 'id' || str_ends_with($field, '_id') || str_ends_with($field, '.id')))
            ) {
                return true;
            }
        }

        return false;
    }
}
