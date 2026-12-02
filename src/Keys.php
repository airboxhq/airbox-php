<?php

declare(strict_types=1);

namespace Airbox;

/**
 * Writes camelCase keys as the API's snake_case. Used by the resources, not part of the public API.
 *
 * @internal
 */
final class Keys
{
    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    public static function toApi(array $value): array
    {
        $out = [];

        foreach ($value as $key => $item) {
            $out[is_string($key) ? self::snake($key) : $key] = is_array($item) ? self::toApi($item) : $item;
        }

        return $out;
    }

    public static function snake(string $key): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $key));
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, string>
     */
    public static function idempotency(array $options): array
    {
        $key = $options['idempotency_key'] ?? $options['idempotencyKey'] ?? null;

        return $key !== null ? ['Idempotency-Key' => (string) $key] : [];
    }
}
