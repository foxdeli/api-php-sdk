
# Change Log
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [Unreleased]

### Fixed

- Responses with an enum value the SDK does not know yet (a new carrier, workflow or tracking state) no longer
  throw `InvalidArgumentException`; the value is kept as a string. Enum values sent to the API are validated as before.
- An access token is reused until shortly before it expires; the SDK no longer logs in again before every call
  (`Helper::isValidTime()` had the comparison reversed), and an expired access token is refreshed.
- When the refresh before an API call is rejected, the SDK logs in again instead of throwing `ApiException`.
  An explicit `refreshToken()` call still throws.
- Credentials and refresh tokens containing quotes, backslashes or control characters are sent as valid JSON.
- Requests with a body work with Guzzle 6.5 again: the generated API classes called `GuzzleHttp\Utils::jsonEncode()`,
  which only Guzzle 7 has.

### Changed

- `guzzlehttp/guzzle` is limited to `^6.5.8 || ^7.17.4` (was `>6.5`) and `guzzlehttp/psr7` to `^1.9.1 || ^2.13.4`
  (was `>1.7`). Guzzle 8 is not supported yet; with it, every request with a body failed. Guzzle 7.17.4 and
  PSR-7 2.13.4 are the first releases that fix all their security advisories published as of December 2026.
  On PHP 7.1 only Guzzle 6.5 with PSR-7 1.9 can be installed, and the advisories published in 2026 have no fix
  there: use PHP 7.2.5 or later to get the fixes.
- `Helper::isValidTime()` now returns `true` for a time in the future, as its name says; it returned the opposite.

### Added

- A token pair set on the `Customer` (e.g. restored from a cache) is used without logging in again;
  [docs/Authentication.md](docs/Authentication.md) shows how to keep it between requests.

## [1.3.2] - 2024-11-11

### Fixed

- Fixed problem with sending request header `Accept` with `,` instead of `.` in q-factor causing `406 Not Acceptable` error

## [1.3] - 2024-10-31
Here we would have the update steps for 1.3 for people to follow.
More info at [Foxdeli Api Changelog Blog](https://api.foxdeli.com/changelog/addorderfiles)

### Added

- New Endpoint `Foxdeli->uploadFile($orderId, $file)` see [File]([docs/Model/PaymentRequest.md](https://api.foxdeli.com/changelog/addorderfiles))

## [1.2] - 2024-10-17
Here we would have the update steps for 1.2 for people to follow.

### Added

- `PaymentRequest->state` [PaymentRequest](docs/Model/PaymentRequest.md)
- `PaymentRequest->occurred` [PaymentRequest](docs/Model/PaymentRequest.md)
- `PaymentResponse->state` [PaymentRequest](docs/Model/PaymentResponse.md)
- `PaymentRequest->occurred` [PaymentRequest](docs/Model/PaymentResponse.md)
- New Carriers: `FAN_COURIER`, `POST_AG`

### Changed

- `OrderUpdate->payment` from `PaymentRequest` to `PaymentUpdateRequest` [OrderUpdate](docs/Model/OrderUpdate.md)

### Deprecated

- `PaymentRequest->paid` use `state` instead [PaymentRequest](docs/Model/PaymentRequest.md)
- `PaymentResponse->paid` use `state` instead [PaymentRequest](docs/Model/PaymentResponse.md)-
