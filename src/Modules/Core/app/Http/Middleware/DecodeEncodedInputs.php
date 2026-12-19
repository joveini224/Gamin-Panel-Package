<?php

namespace Gamino\Panel\Modules\Core\Http\Middleware;

use Closure;
use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DecodeEncodedInputs
{
    public const DECODED_ATTRIBUTE = '_core_decoded_encoded_fields';

    public function __construct(
        private readonly ValueCodec $codec,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->codec->isEnabled()) {
            return $next($request);
        }

        $decodedFields = [];

        $query = $request->query->all();
        if ($query !== []) {
            $decodedQuery = $this->decodeArray($query, $decodedFields);
            $request->query->replace($decodedQuery);
        }

        $post = $request->request->all();
        if ($post !== []) {
            $decodedPost = $this->decodeArray($post, $decodedFields);
            $request->request->replace($decodedPost);
        }

        if ($request->isJson()) {
            $json = $request->json()->all();
            if ($json !== []) {
                $decodedJson = $this->decodeArray($json, $decodedFields);
                $request->json()->replace($decodedJson);
            }
        }

        if ($decodedFields !== []) {
            $request->attributes->set(self::DECODED_ATTRIBUTE, $decodedFields);
        }

        return $next($request);
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @param  array<string, string>  $decodedFields
     * @return array<int|string, mixed>
     */
    private function decodeArray(array $data, array &$decodedFields, string $prefix = ''): array
    {
        foreach ($data as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                $data[$key] = $this->decodeArray($value, $decodedFields, $path);

                continue;
            }

            if (! is_string($value) || $value === '') {
                continue;
            }

            if ($this->codec->looksLikeToken($value)) {
                if (str_contains($value, ',')) {
                    $decodedComma = $this->tryDecodeCommaSeparated($value);

                    if ($decodedComma !== null) {
                        $data[$key] = $decodedComma['value'];
                        $decodedFields[$path] = $decodedComma['context'];
                    }

                    continue;
                }

                $payload = $this->codec->decodePayload($value);

                if ($payload !== null) {
                    $data[$key] = $payload['value'];
                    $decodedFields[$path] = $payload['context'];
                }
            }
        }

        return $data;
    }

    /**
     * @return array{value: string, context: string}|null
     */
    private function tryDecodeCommaSeparated(string $value): ?array
    {
        $parts = array_values(array_filter(
            array_map('trim', explode(',', $value)),
            static fn (string $part): bool => $part !== '',
        ));

        if ($parts === []) {
            return null;
        }

        $decodedValues = [];
        $contexts = [];

        foreach ($parts as $part) {
            $payload = $this->codec->decodePayload($part);

            if ($payload === null) {
                return null;
            }

            $decodedValues[] = (string) $payload['value'];
            $contexts[$payload['context']] = true;
        }

        return [
            'value' => implode(',', $decodedValues),
            'context' => count($contexts) === 1 ? (string) array_key_first($contexts) : ValueCodec::DEFAULT_CONTEXT,
        ];
    }
}
