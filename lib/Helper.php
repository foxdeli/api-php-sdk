<?php

namespace Foxdeli\ApiPhpSdk;

class Helper
{
    /**
     * Seconds before its expiry from which a token is no longer used, so that
     * it cannot expire between this check and the request that carries it.
     */
    public const TOKEN_EXPIRY_LEEWAY = 30;

    /**
     * Whether a moment (Unix timestamp) is still more than $leeway seconds away.
     */
    public static function isValidTime(int $time, int $leeway = 0): bool
    {
        return $time - $leeway > time();
    }

    /**
     * Whether a JWT can still be used: it is well formed, carries an expiry
     * (`exp`) and expires later than TOKEN_EXPIRY_LEEWAY seconds from now.
     */
    public static function isValidTokenTime(string $token): bool
    {
        $parts = explode('.', $token);
        if (count($parts) < 2) {
            return false;
        }

        $baseDecoded = base64_decode(strtr($parts[1], '-_', '+/'), true);
        if (!$baseDecoded) {
            return false;
        }

        $decodedToken = json_decode($baseDecoded);
        if (!is_object($decodedToken) || !isset($decodedToken->exp) || !is_numeric($decodedToken->exp)) {
            return false;
        }

        return self::isValidTime((int) $decodedToken->exp, self::TOKEN_EXPIRY_LEEWAY);
    }
}
