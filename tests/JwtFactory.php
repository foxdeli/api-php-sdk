<?php

declare(strict_types=1);

namespace Foxdeli\ApiPhpSdk\Tests;

/**
 * Builds unsigned JWTs whose payload the SDK reads (only `exp` matters to it).
 */
final class JwtFactory
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function create(array $payload): string
    {
        return self::encode(['alg' => 'HS256', 'typ' => 'JWT'])
            . '.' . self::encode($payload)
            . '.signature';
    }

    public static function expiringIn(int $seconds): string
    {
        return self::create(['sub' => 'test', 'exp' => time() + $seconds]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function encode(array $data): string
    {
        return rtrim(strtr(base64_encode((string) json_encode($data)), '+/', '-_'), '=');
    }
}
