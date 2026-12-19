<?php

namespace Gamino\Panel\Modules\Core\Validation;

use Gamino\Panel\Modules\Core\Http\Middleware\DecodeEncodedInputs;
use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Validator;

class CoreValidator extends Validator
{
    /**
     * Enforce strict encoded-ID and table-context verification on `exists` rules when encoding is enabled.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @param  array<int, string>  $parameters
     */
    public function validateExists($attribute, $value, $parameters): bool
    {
        $codec = app(ValueCodec::class);

        if ($codec->isEnabled() && $codec->isStrict() && $this->isIdExistsRule($attribute, $parameters)) {
            $expectedTable = $this->resolveExpectedTable($parameters[0] ?? '');
            $decodedFields = (array) request()->attributes->get(DecodeEncodedInputs::DECODED_ATTRIBUTE, []);

            if (! array_key_exists($attribute, $decodedFields)) {
                return false;
            }

            $tokenContext = (string) $decodedFields[$attribute];

            if (
                $expectedTable !== ''
                && $tokenContext !== ValueCodec::DEFAULT_CONTEXT
                && $tokenContext !== $expectedTable
            ) {
                return false;
            }
        }

        return parent::validateExists($attribute, $value, $parameters);
    }

    /**
     * @param  array<int, string>  $parameters
     */
    private function isIdExistsRule(string $attribute, array $parameters): bool
    {
        $column = $parameters[1] ?? 'NULL';

        if ($column === 'id') {
            return true;
        }

        if ($column === 'NULL') {
            return $attribute === 'id'
                || str_ends_with($attribute, '_id')
                || str_ends_with($attribute, '.id');
        }

        return false;
    }

    private function resolveExpectedTable(string $tableParam): string
    {
        if ($tableParam === '') {
            return '';
        }

        if (class_exists($tableParam) && is_subclass_of($tableParam, Model::class)) {
            /** @var Model $model */
            $model = new $tableParam;

            return $model->getTable();
        }

        if (str_contains($tableParam, '.')) {
            [, $tableParam] = explode('.', $tableParam, 2);
        }

        return $tableParam;
    }
}
