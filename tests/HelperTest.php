<?php

declare(strict_types=1);

namespace Tests;

use Foxdeli\ApiPhpSdk\Helper;
use Foxdeli\ApiPhpSdk\Tests\JwtFactory;
use PHPUnit\Framework\TestCase;

final class HelperTest extends TestCase
{
    public function testTokenExpiringLaterIsValid(): void
    {
        $this->assertTrue(Helper::isValidTokenTime(JwtFactory::expiringIn(3600)));
    }

    public function testExpiredTokenIsNotValid(): void
    {
        $this->assertFalse(Helper::isValidTokenTime(JwtFactory::expiringIn(-60)));
    }

    public function testTokenExpiringWithinLeewayIsNotValid(): void
    {
        $this->assertFalse(Helper::isValidTokenTime(JwtFactory::expiringIn(Helper::TOKEN_EXPIRY_LEEWAY - 5)));
    }

    public function testTokenWithoutExpiryIsNotValid(): void
    {
        $this->assertFalse(Helper::isValidTokenTime(JwtFactory::create(['sub' => 'test'])));
    }

    public function testMalformedTokensAreNotValid(): void
    {
        $this->assertFalse(Helper::isValidTokenTime(''));
        $this->assertFalse(Helper::isValidTokenTime('abcd'));
        $this->assertFalse(Helper::isValidTokenTime('abcd.!!!.efgh'));
        $this->assertFalse(Helper::isValidTokenTime('abcd.' . rtrim(base64_encode('not json'), '=') . '.efgh'));
    }

    public function testTokenWithUrlSafeBase64CharactersIsDecoded(): void
    {
        // "subject" chosen so that the encoded payload contains '-' or '_'
        $token = JwtFactory::create(['sub' => '>>>???', 'exp' => time() + 3600]);
        $this->assertMatchesUrlSafeCharacters(explode('.', $token)[1]);
        $this->assertTrue(Helper::isValidTokenTime($token));
    }

    public function testIsValidTime(): void
    {
        $this->assertTrue(Helper::isValidTime(time() + 100));
        $this->assertFalse(Helper::isValidTime(time() - 100));
        $this->assertFalse(Helper::isValidTime(time() + 100, 200));
    }

    private function assertMatchesUrlSafeCharacters(string $segment): void
    {
        $this->assertTrue(
            strpbrk($segment, '-_') !== false,
            'The test payload should exercise base64url characters'
        );
    }
}
