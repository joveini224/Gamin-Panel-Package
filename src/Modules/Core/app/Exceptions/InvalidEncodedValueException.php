<?php

namespace Gamino\Panel\Modules\Core\Exceptions;

use RuntimeException;

class InvalidEncodedValueException extends RuntimeException
{
    public static function forValue(mixed $value, ?string $context = null): self
    {
        $scope = $context !== null && $context !== '' ? " for context [{$context}]" : '';

        return new self("The encoded value is invalid or tampered{$scope}.");
    }
}
