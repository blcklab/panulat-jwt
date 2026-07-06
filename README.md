# Panulat JWT

Lightweight JWT authentication package for Panulat REST APIs.

`blcklab/panulat-jwt` keeps JWT outside `panulat-core`, while still plugging into Panulat through middleware and a service provider.

## Install

```bash
composer require blcklab/panulat-jwt
```

`blcklab/panulat-core` is installed as a package dependency.

## Usage with Panulat

Register the provider in your Panulat app:

```php
Panulat\Jwt\JwtServiceProvider::class
```

Then protect routes using the registered middleware alias:

```php
$router->get('/v1/me', MeController::class, ['auth']);
```

The middleware reads the `Authorization: Bearer <token>` header and attaches these request attributes:

```php
$request->getAttribute('user');
$request->getAttribute('jwt_claims');
```

## Creating tokens

```php
use Panulat\Jwt\JwtService;

$jwt = new JwtService('your-secret-key');

$token = $jwt->encode([
    'sub' => '1',
    'email' => 'user@example.com',
    'exp' => time() + 3600,
]);

$claims = $jwt->decode($token, ['sub']);
```

## Local development with Docker

Use this workspace structure when testing locally:

```txt
workspace/
├── panulat-core/
└── panulat-jwt/
```

Run from `panulat-jwt`:

```bash
docker compose -f docker-compose.dev.yml up --build
```

Or run commands manually:

```bash
docker compose -f docker-compose.dev.yml run --rm jwt composer install
docker compose -f docker-compose.dev.yml run --rm jwt composer stan
docker compose -f docker-compose.dev.yml run --rm jwt composer test
docker compose -f docker-compose.dev.yml run --rm jwt composer check
```

## Quality checks

```bash
composer stan
composer test
composer check
```

## Publish

Before publishing, replace the local development Composer file with the final one:

```bash
cp composer.final.json composer.json
composer validate --strict
composer update
composer check
```

Then tag:

```bash
git tag v0.1.0
git push origin main --tags
```

## Design

The package stays intentionally small:

- `JwtService` handles HS256 JWT encode/decode/verify logic.
- `JwtException` represents JWT-specific failures.
- `JwtMiddleware` adapts JWT errors to Panulat `UnauthorizedException`.
- `JwtServiceProvider` registers the service and the `auth` / `jwt` aliases.

No OAuth, no database token storage, no roles/permissions, and no refresh-token system are included in this package.
