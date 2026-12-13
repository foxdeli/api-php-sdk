<?php

declare(strict_types=1);

namespace Tests;

use Foxdeli\ApiPhpSdk\Customer;
use Foxdeli\ApiPhpSdk\Endpoint\Authorize;
use Foxdeli\ApiPhpSdk\Endpoint\Refresh;
use Foxdeli\ApiPhpSdk\Token;
use PHPUnit\Framework\TestCase;

final class EndpointBodyTest extends TestCase
{
    public function testAuthorizeBodyKeepsSpecialCharactersInCredentials(): void
    {
        $email = 'eshop+api@example.com';
        $password = 'pa"ss\\wo/rd {}, žluťoučký';

        $body = json_decode((new Authorize(new Customer($email, $password)))->getBody(), true);

        $this->assertSame(['email' => $email, 'password' => $password], $body);
    }

    public function testRefreshBodyCarriesRefreshToken(): void
    {
        $customer = new Customer('user', 'password');
        $customer->setToken(new Token('access', 'refresh"token'));

        $body = json_decode((new Refresh($customer))->getBody(), true);

        $this->assertSame(['refreshToken' => 'refresh"token'], $body);
    }

    public function testAuthorizeBodyRejectsInvalidUtf8(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Authorize(new Customer('user', "\xB1\x31")))->getBody();
    }
}
