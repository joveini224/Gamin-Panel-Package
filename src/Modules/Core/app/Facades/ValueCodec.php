<?php

namespace Gamino\Panel\Modules\Core\Facades;

use Gamino\Panel\Modules\Core\Services\ValueCodec as ValueCodecService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool isEnabled()
 * @method static bool isStrict()
 * @method static string encode(int|string $value, ?string $context = null)
 * @method static string|null encodeNullable(int|string|null $value, ?string $context = null)
 * @method static string ensureEncoded(int|string $value, ?string $context = null)
 * @method static array{value: int|string, context: string}|null decodePayload(mixed $value)
 * @method static int|string|null decode(mixed $value, ?string $expectedContext = null, bool $allowDefaultContext = false)
 * @method static int|null decodeInt(mixed $value, ?string $expectedContext = null, bool $allowDefaultContext = false)
 * @method static int|string decodeOrFail(mixed $value, ?string $expectedContext = null)
 * @method static bool isEncoded(mixed $value, ?string $expectedContext = null)
 * @method static bool looksLikeToken(mixed $value)
 * @method static bool isCanonicalInteger(string $value)
 * @method static string normalizeContext(?string $context)
 *
 * @see ValueCodecService
 */
class ValueCodec extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ValueCodecService::class;
    }
}
