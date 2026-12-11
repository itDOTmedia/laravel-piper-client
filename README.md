# laravel-piper-client

Calls Piper procedures from a Laravel app: the app pushes data to the system behind Piper or reads it on demand. For the other direction (that system calls your app) see [laravel-piper-link](https://github.com/itDOTmedia/laravel-piper-link).

## Installation

```bash
composer config repositories.laravel-piper-client vcs https://github.com/itDOTmedia/laravel-piper-client
composer require itdotmedia/laravel-piper-client
```

Set these in `.env`:

```dotenv
PIPER_BASE_URL=
PIPER_API_KEY=      # API key of the Piper connection, sent as X-API-Key
```

`PIPER_CONNECTION` (licence, sent as `Piper-Connection`) is the older way and still works when it is set; with an API key it is not needed.

Check the connection:

```bash
php artisan piper:ping
```

Optional: `php artisan vendor:publish --tag=piper-config` publishes `config/piper.php` (also `PIPER_TIMEOUT`, default 30 s).

## Usage

`Idm\LaravelPiperClient\Client` is bound as a singleton:

```php
use Idm\LaravelPiperClient\Client;
use Idm\LaravelPiperClient\PiperRequestException;

$rows = app(Client::class)->procedure('IDM_APP_GET_ARTIKEL', ['I_SEARCH' => 'Schraube'], limit: 500, offset: 0);
```

- `procedure()` returns the `Entries` of the response. `emptyOn404: true` returns `[]` instead of throwing on 404.
- On failure it throws `PiperRequestException` (`status` is `null` when Piper is not reachable, `reason` holds Piper's `Messages`). `isUnavailable()` tells a temporary outage (retry later) from a rejected request.
- Parameters are never logged, they may contain customer data.

## Versioning

Projects only accept stable releases (`minimum-stability: stable`), so the package needs a release tag: without one, `composer require` (and `idm:install --piper`) fails. `composer require` writes `^1.0` into the project: minor and patch releases arrive with `composer update` or as a Dependabot PR. Breaking changes (renamed classes, methods or config keys, new required env values) need a new major version, which projects only get by raising the constraint.

To release, push a new tag. Release tags are never moved:

```bash
git tag v1.0.0
git push origin v1.0.0
```

## Tests

```bash
composer install
composer test
```
