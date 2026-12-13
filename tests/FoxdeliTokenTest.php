<?php

declare(strict_types=1);

namespace Tests;

use Foxdeli\ApiPhpSdk\Configuration\Configuration;
use Foxdeli\ApiPhpSdk\Customer;
use Foxdeli\ApiPhpSdk\Foxdeli;
use Foxdeli\ApiPhpSdk\Model\Order;
use Foxdeli\ApiPhpSdk\Tests\JwtFactory;
use Foxdeli\ApiPhpSdk\Token;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * How the Foxdeli facade decides between logging in, refreshing the token
 * and reusing the one it has.
 */
final class FoxdeliTokenTest extends TestCase
{
    private const ORDER_ID = '22222222-2222-2222-2222-222222222222';

    /** @var RequestInterface[] requests sent, in order */
    private $requests = [];

    public function testValidTokenIsReusedForFurtherCalls(): void
    {
        $accessToken = JwtFactory::expiringIn(3600);
        $foxdeli = $this->createFoxdeli(new Customer('user', 'password'), [
            $this->tokenResponse($accessToken, JwtFactory::expiringIn(86400)),
            $this->orderResponse(),
            $this->orderResponse(),
        ]);

        $this->findOrder($foxdeli);
        $this->findOrder($foxdeli);

        $this->assertSame(
            ['/customer/api/v1/token/authorize', '/tracking/api/v1/order/' . self::ORDER_ID, '/tracking/api/v1/order/' . self::ORDER_ID],
            $this->requestedPaths()
        );
        $this->assertSame($accessToken, $this->request(2)->getHeaderLine('X-API-Key'));
    }

    public function testExpiredAccessTokenIsRefreshed(): void
    {
        $customer = new Customer('user', 'password');
        $customer->setToken(new Token(JwtFactory::expiringIn(-60), JwtFactory::expiringIn(86400)));
        $newAccessToken = JwtFactory::expiringIn(3600);
        $foxdeli = $this->createFoxdeli($customer, [
            $this->tokenResponse($newAccessToken, JwtFactory::expiringIn(86400)),
            $this->orderResponse(),
        ]);

        $foxdeli->findOrderById(self::ORDER_ID);

        $this->assertSame(['/customer/api/v1/token/refresh', '/tracking/api/v1/order/' . self::ORDER_ID], $this->requestedPaths());
        $this->assertSame($newAccessToken, $this->request(1)->getHeaderLine('X-API-Key'));
    }

    public function testRejectedRefreshLeadsToNewLogin(): void
    {
        // e.g. a refresh token revoked, or already refreshed by another process
        $customer = new Customer('user', 'password');
        $customer->setToken(new Token(JwtFactory::expiringIn(-60), JwtFactory::expiringIn(86400)));
        $newAccessToken = JwtFactory::expiringIn(3600);
        $foxdeli = $this->createFoxdeli($customer, [
            new Response(
                401,
                ['Content-Type' => 'application/problem+json'],
                (string) json_encode(['type' => 'about:blank', 'title' => 'Unauthorized', 'status' => 401])
            ),
            $this->tokenResponse($newAccessToken, JwtFactory::expiringIn(86400)),
            $this->orderResponse(),
        ]);

        $foxdeli->findOrderById(self::ORDER_ID);

        $this->assertSame(
            ['/customer/api/v1/token/refresh', '/customer/api/v1/token/authorize', '/tracking/api/v1/order/' . self::ORDER_ID],
            $this->requestedPaths()
        );
        $this->assertSame($newAccessToken, $this->request(2)->getHeaderLine('X-API-Key'));
    }

    public function testExpiredRefreshTokenLeadsToNewLogin(): void
    {
        $customer = new Customer('user', 'password');
        $customer->setToken(new Token(JwtFactory::expiringIn(-60), JwtFactory::expiringIn(-60)));
        $foxdeli = $this->createFoxdeli($customer, [
            $this->tokenResponse(JwtFactory::expiringIn(3600), JwtFactory::expiringIn(86400)),
            $this->orderResponse(),
        ]);

        $foxdeli->findOrderById(self::ORDER_ID);

        $this->assertSame(['/customer/api/v1/token/authorize', '/tracking/api/v1/order/' . self::ORDER_ID], $this->requestedPaths());
    }

    public function testTokenSetOnCustomerIsUsedWithoutLogin(): void
    {
        // e.g. a token pair restored from a cache between PHP requests
        $accessToken = JwtFactory::expiringIn(3600);
        $customer = new Customer('user', 'password');
        $customer->setToken(new Token($accessToken, JwtFactory::expiringIn(86400)));
        $foxdeli = $this->createFoxdeli($customer, [$this->orderResponse()]);

        $foxdeli->findOrderById(self::ORDER_ID);

        $this->assertSame(['/tracking/api/v1/order/' . self::ORDER_ID], $this->requestedPaths());
        $this->assertSame($accessToken, $this->request(0)->getHeaderLine('X-API-Key'));
    }

    /**
     * @param Response[] $responses
     */
    private function createFoxdeli(Customer $customer, array $responses): Foxdeli
    {
        $this->requests = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::mapRequest(function (RequestInterface $request): RequestInterface {
            $this->requests[] = $request;
            return $request;
        }));

        return new Foxdeli(
            $customer,
            new Client(['handler' => $stack]),
            (new Configuration())->setBaseHost('https://api.example.test')
        );
    }

    /**
     * @return string[]
     */
    private function requestedPaths(): array
    {
        return array_map(function (RequestInterface $request): string {
            return $request->getUri()->getPath();
        }, $this->requests);
    }

    private function request(int $index): RequestInterface
    {
        $this->assertArrayHasKey($index, $this->requests);

        return $this->requests[$index];
    }

    private function findOrder(Foxdeli $foxdeli): Order
    {
        $order = $foxdeli->findOrderById(self::ORDER_ID);
        if (!$order instanceof Order) {
            $this->fail('Expected an order, got ' . get_class($order));
        }

        return $order;
    }

    private function tokenResponse(string $accessToken, string $refreshToken): Response
    {
        return new Response(
            200,
            ['Content-Type' => 'application/json'],
            (string) json_encode(['token' => $accessToken, 'refreshToken' => $refreshToken])
        );
    }

    private function orderResponse(): Response
    {
        return new Response(
            200,
            ['Content-Type' => 'application/json'],
            (string) json_encode(['id' => self::ORDER_ID, 'orderState' => 'CREATED'])
        );
    }
}
