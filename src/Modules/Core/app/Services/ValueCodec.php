<?php

namespace Gamino\Panel\Modules\Core\Services;

use Gamino\Panel\Modules\Core\Exceptions\InvalidEncodedValueException;
use Gamino\Panel\Modules\Core\Http\Middleware\DecodeEncodedInputs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use RuntimeException;

class ValueCodec
{
    private const CIPHER = 'aes-256-ctr';

    private const TAG_LENGTH = 16;

    private const MIN_TOKEN_LENGTH = 24;

    private const MAX_TOKEN_LENGTH = 180;

    public const DEFAULT_CONTEXT = 'default';

    public function isEnabled(): bool
    {
        return (bool) config('panel.encoding.enabled', false);
    }

    public function isStrict(): bool
    {
        return (bool) config('panel.encoding.strict', true);
    }

    public function prefix(): string
    {
        return (string) config('panel.encoding.prefix', '');
    }

    public function encode(int|string $value, ?string $context = null): string
    {
        $plaintext = (string) $value;

        if ($plaintext === '' || ! $this->isEnabled()) {
            return $plaintext;
        }

        return $this->encrypt($plaintext, $this->normalizeContext($context));
    }

    public function encodeNullable(int|string|null $value, ?string $context = null): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->encode($value, $context);
    }

    /**
     * Encode the value unless it is already a valid encoded token for the given context.
     */
    public function ensureEncoded(int|string $value, ?string $context = null): string
    {
        $stringValue = (string) $value;

        if ($stringValue === '' || ! $this->isEnabled()) {
            return $stringValue;
        }

        if ($this->isEncoded($stringValue, $context)) {
            return $stringValue;
        }

        return $this->encrypt($stringValue, $this->normalizeContext($context));
    }

    /**
     * Decrypt a token and return both its decoded value and embedded context.
     *
     * @return array{value: int|string, context: string}|null
     */
    public function decodePayload(mixed $value): ?array
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $prefix = $this->prefix();

        if ($prefix !== '') {
            if (! str_starts_with($value, $prefix)) {
                return null;
            }

            $token = substr($value, strlen($prefix));
        } else {
            $token = $value;
        }

        $length = strlen($token);

        if ($length < self::MIN_TOKEN_LENGTH || $length > self::MAX_TOKEN_LENGTH) {
            return null;
        }

        $decrypted = $this->decrypt($token);

        if ($decrypted === null || ! str_contains($decrypted, "\0")) {
            return null;
        }

        [$context, $rawValue] = explode("\0", $decrypted, 2);

        if ($context === '' || $rawValue === '') {
            return null;
        }

        return [
            'value' => $this->castDecodedValue($rawValue),
            'context' => $context,
        ];
    }

    public function decode(
        mixed $value,
        ?string $expectedContext = null,
        bool $allowDefaultContext = false,
    ): int|string|null {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_int($value) && ! is_string($value)) {
            return null;
        }

        $stringValue = (string) $value;

        if (! $this->isEnabled()) {
            return $this->castDecodedValue($stringValue);
        }

        $payload = $this->decodePayload($stringValue);

        if ($payload !== null) {
            if ($expectedContext !== null) {
                $normalizedExpected = $this->normalizeContext($expectedContext);
                $matches = $payload['context'] === $normalizedExpected
                    || ($allowDefaultContext && $payload['context'] === self::DEFAULT_CONTEXT);

                if (! $matches) {
                    return null;
                }
            }

            return $payload['value'];
        }

        if ($this->isStrict()) {
            return null;
        }

        return $this->castDecodedValue($stringValue);
    }

    public function decodeInt(
        mixed $value,
        ?string $expectedContext = null,
        bool $allowDefaultContext = false,
    ): ?int {
        $decoded = $this->decode($value, $expectedContext, $allowDefaultContext);

        if (is_int($decoded)) {
            return $decoded;
        }

        if (is_string($decoded) && $this->isCanonicalInteger($decoded)) {
            return (int) $decoded;
        }

        return null;
    }

    public function decodeOrFail(mixed $value, ?string $expectedContext = null): int|string
    {
        $decoded = $this->decode($value, $expectedContext);

        if ($decoded === null) {
            throw InvalidEncodedValueException::forValue($value, $expectedContext);
        }

        return $decoded;
    }

    public function isEncoded(mixed $value, ?string $expectedContext = null): bool
    {
        $payload = $this->decodePayload($value);

        if ($payload === null) {
            return false;
        }

        if ($expectedContext === null) {
            return true;
        }

        return $payload['context'] === $this->normalizeContext($expectedContext);
    }

    public function looksLikeToken(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        $prefix = $this->prefix();

        if ($prefix !== '') {
            return str_starts_with($value, $prefix);
        }

        return preg_match(
            '/^[A-Za-z0-9\-_]{'.self::MIN_TOKEN_LENGTH.','.self::MAX_TOKEN_LENGTH.'}(,[A-Za-z0-9\-_]{'.self::MIN_TOKEN_LENGTH.','.self::MAX_TOKEN_LENGTH.'})*$/',
            $value,
        ) === 1;
    }

    /**
     * Read an integer ID from a Request that has already passed through DecodeEncodedInputs middleware.
     */
    public function decodedIntFromRequest(Request $request, string $key, ?string $expectedContext = null): ?int
    {
        $raw = $request->input($key);

        if ($raw === null || $raw === '') {
            return null;
        }

        if (! $this->isEnabled()) {
            return is_numeric($raw) ? (int) $raw : null;
        }

        $decodedFields = (array) $request->attributes->get(DecodeEncodedInputs::DECODED_ATTRIBUTE, []);

        if (array_key_exists($key, $decodedFields)) {
            $tokenContext = (string) $decodedFields[$key];
            $normalizedExpected = $expectedContext !== null ? $this->normalizeContext($expectedContext) : null;

            if (
                $normalizedExpected !== null
                && $tokenContext !== self::DEFAULT_CONTEXT
                && $tokenContext !== $normalizedExpected
            ) {
                return null;
            }

            return is_numeric($raw) ? (int) $raw : null;
        }

        // Fallback if called outside HTTP middleware (e.g., direct unit tests)
        return $this->decodeInt($raw, $expectedContext, allowDefaultContext: true);
    }

    /**
     * Read an array of integer IDs (e.g., DataTable bulk action `ids[]`) from a Request.
     *
     * @return array<int, int>
     */
    public function decodedIntsFromRequest(Request $request, string $key, ?string $expectedContext = null): array
    {
        $items = (array) $request->input($key, []);
        $decodedFields = (array) $request->attributes->get(DecodeEncodedInputs::DECODED_ATTRIBUTE, []);
        $normalizedExpected = $expectedContext !== null ? $this->normalizeContext($expectedContext) : null;
        $result = [];

        foreach ($items as $index => $item) {
            if ($item === null || $item === '') {
                continue;
            }

            if (! $this->isEnabled()) {
                if (is_numeric($item)) {
                    $result[] = (int) $item;
                }

                continue;
            }

            $dotPath = "{$key}.{$index}";

            if (array_key_exists($dotPath, $decodedFields)) {
                $tokenContext = (string) $decodedFields[$dotPath];

                if (
                    $normalizedExpected === null
                    || $tokenContext === self::DEFAULT_CONTEXT
                    || $tokenContext === $normalizedExpected
                ) {
                    if (is_numeric($item)) {
                        $result[] = (int) $item;
                    }
                }

                continue;
            }

            $decoded = $this->decodeInt($item, $expectedContext, allowDefaultContext: true);

            if ($decoded !== null) {
                $result[] = $decoded;
            }
        }

        return array_values($result);
    }

    public function normalizeContext(?string $context): string
    {
        if ($context === null) {
            return self::DEFAULT_CONTEXT;
        }

        $trimmed = trim($context);

        if ($trimmed === '') {
            return self::DEFAULT_CONTEXT;
        }

        if (class_exists($trimmed) && is_subclass_of($trimmed, Model::class)) {
            /** @var Model $instance */
            $instance = new $trimmed;

            return $instance->getTable();
        }

        return $trimmed;
    }

    public function isCanonicalInteger(string $value): bool
    {
        if ($value === '0') {
            return true;
        }

        return preg_match('/^[1-9][0-9]*$/', $value) === 1 && (string) (int) $value === $value;
    }

    private function encrypt(string $plaintext, string $context): string
    {
        [$encKey, $macKey] = $this->deriveKeys();

        $payload = $context."\0".$plaintext;

        // Synthetic IV (SIV) construction: deterministic 128-bit MAC over context+value used as CTR IV.
        $tag = substr(hash_hmac('sha256', $payload, $macKey, true), 0, self::TAG_LENGTH);

        $ciphertext = openssl_encrypt($payload, self::CIPHER, $encKey, OPENSSL_RAW_DATA, $tag);

        if ($ciphertext === false) {
            throw new RuntimeException('Unable to encode value using OpenSSL.');
        }

        return $this->prefix().$this->base64UrlEncode($tag.$ciphertext);
    }

    private function decrypt(string $token): ?string
    {
        $raw = $this->base64UrlDecode($token);

        if ($raw === null || strlen($raw) <= self::TAG_LENGTH) {
            return null;
        }

        [$encKey, $macKey] = $this->deriveKeys();

        $tag = substr($raw, 0, self::TAG_LENGTH);
        $ciphertext = substr($raw, self::TAG_LENGTH);

        $payload = openssl_decrypt($ciphertext, self::CIPHER, $encKey, OPENSSL_RAW_DATA, $tag);

        if ($payload === false || $payload === '') {
            return null;
        }

        $expectedTag = substr(hash_hmac('sha256', $payload, $macKey, true), 0, self::TAG_LENGTH);

        if (! hash_equals($expectedTag, $tag)) {
            return null;
        }

        return $payload;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function deriveKeys(): array
    {
        $configuredKey = config('panel.encoding.key');
        $rawKey = is_string($configuredKey) && $configuredKey !== ''
            ? $configuredKey
            : (string) config('app.key', '');

        if ($rawKey === '') {
            throw new RuntimeException('Missing application key for value encoding (set CORE_ENCODE_KEY or APP_KEY).');
        }

        if (str_starts_with($rawKey, 'base64:')) {
            $decoded = base64_decode(substr($rawKey, 7), true);

            if ($decoded !== false && $decoded !== '') {
                $rawKey = $decoded;
            }
        }

        $encKey = hash_hmac('sha256', 'core-value-codec:enc:v2', $rawKey, true);
        $macKey = hash_hmac('sha256', 'core-value-codec:mac:v2', $rawKey, true);

        return [$encKey, $macKey];
    }

    private function castDecodedValue(string $value): int|string
    {
        if ($this->isCanonicalInteger($value)) {
            return (int) $value;
        }

        return $value;
    }

    private function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $encoded): ?string
    {
        if (preg_match('/^[A-Za-z0-9\-_]+$/', $encoded) !== 1) {
            return null;
        }

        $remainder = strlen($encoded) % 4;

        if ($remainder === 1) {
            return null;
        }

        if ($remainder > 0) {
            $encoded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
