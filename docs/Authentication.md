# Authorization

Foxdeli API SDK makes Authorization easy. 

It's required to initialize library over `init()` call.

Before every request it checks JWT tokens and their time validity. 
If not valid it try to reauthorize or authorize.

Authentication and Refresh Token can be called directly, but it shouldn't be necessary.

## Initiation

First step for using Foxdeli API PHP SDK is initialize library.

```php
$foxdeli = Foxdeli\ApiPhpSdk\Foxdeli::init("username", "password");
```

## Authentication

Authorization can be used next to obtain access & refresh tokens.

```php
$foxdeli->authorize();
```

## Refresh Token

For refreshing access token can be called 

```php
$foxdeli->refreshToken();
```

## Keeping tokens between requests

A new `Foxdeli` instance logs in on its first call. To reuse the tokens in the next PHP request instead, set
the saved pair on the customer before the calls and save the current pair after them.

The pair gives access to the account like the password does, so store it as safely. Keep one pair per account
and environment: the SDK does not check that a pair belongs to the username, or to sandbox or production.

```php
$foxdeli = \Foxdeli\ApiPhpSdk\Foxdeli::init($username, $password, $isProd);
$cacheKey = 'foxdeli-tokens-' . ($isProd ? 'production' : 'sandbox') . '-' . sha1($username);

$saved = $cache->get($cacheKey); // your own storage
if ($saved !== null) {
    $foxdeli->getCustomer()->setToken(new \Foxdeli\ApiPhpSdk\Token($saved['access'], $saved['refresh']));
}

// ... calls through $foxdeli ...

if ($foxdeli->getCustomer()->getIsTokenSet()) {
    $token = $foxdeli->getCustomer()->getToken();
    $cache->set($cacheKey, ['access' => $token->getAccessToken(), 'refresh' => $token->getRefreshToken()]);
}
```

Save the pair after every run, not only after the first login: a refresh replaces both tokens.

When a saved token has expired, the SDK refreshes it or logs in again, and it also logs in again when the
refresh is rejected. It cannot tell, though, that the API rejects an access token which has not expired yet,
e.g. a revoked one: such a call fails with an `ApiException` with code 401. Delete the saved pair then, so that
the next run logs in again.

## Exception

When call for Authentication or Refresh Token fail it return `\Foxdeli\ApiPhpSdk\ApiException`

```php
$foxdeli = Foxdeli\ApiPhpSdk\Foxdeli::init("username", "password");
try {
    $foxdeli->authorize();
    $foxdeli->refreshToken();
} catch (\Foxdeli\ApiPhpSdk\ApiException $e) {
    echo 'Exception with status code: '. $e->getCode(), PHP_EOL;
    echo 'With more detail in '. $e->getResponseBody(), PHP_EOL;
}
```