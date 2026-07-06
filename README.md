<p align="left">
  <img src="https://img.shields.io/packagist/v/blcklab/panulat-jwt?style=flat-square" alt="Packagist version" />
  <img src="https://img.shields.io/packagist/dm/blcklab/panulat-jwt?style=flat-square" alt="downloads" />
  <img src="https://github.com/blcklab/panulat-jwt/actions/workflows/ci.yml/badge.svg" alt="CI" />
  <img src="https://img.shields.io/github/license/blcklab/panulat-jwt?v=2" alt="license" />
</p>


# Panulat JWT

Lightweight JWT authentication for Panulat REST APIs.

`blcklab/panulat-jwt` adds JWT support to Panulat through a service provider, middleware, and route middleware aliases.

## Install

```bash
composer require blcklab/panulat-jwt
```

`blcklab/panulat-core` is installed automatically as a package dependency.

## Register the Provider

Add the JWT service provider to your Panulat application providers:

```php
Panulat\Jwt\JwtServiceProvider::class
```

The provider registers:

* `Panulat\Jwt\JwtService`
* `Panulat\Jwt\JwtMiddleware`
* `auth` middleware alias
* `jwt` middleware alias

## Configuration

The JWT service uses your application JWT configuration.

Example:

```php
return [
    'secret' => panulat_env('JWT_SECRET', 'change-me'),
    'ttl' => 3600,
];
```

For production, always use a strong secret:

```env
JWT_SECRET=your-secure-random-secret
```

## Creating Tokens

```php
use Panulat\Jwt\JwtService;

$jwt = new JwtService('your-secret-key');

$token = $jwt->encode([
    'sub' => '1',
    'email' => 'user@example.com',
    'exp' => time() + 3600,
]);
```

## Decoding Tokens

```php
$claims = $jwt->decode($token, ['sub']);
```

The second argument defines the required claims. If a required claim is missing, or if the token is invalid, a JWT exception is thrown.

## Protecting Routes

Use the `auth` or `jwt` middleware alias to protect routes:

```php
$router->get('/v1/me', [MeController::class, 'show'], ['auth']);
```

or:

```php
$router->get('/v1/me', [MeController::class, 'show'], ['jwt']);
```

The middleware reads the bearer token from the request header:

```http
Authorization: Bearer <token>
```

## Request Attributes

After a valid token is decoded, the middleware attaches JWT data to the request:

```php
$request->getAttribute('user');
$request->getAttribute('jwt_claims');
```

`user` contains the resolved user value from the token when available.

`jwt_claims` contains the decoded token claims.

## Example Controller

```php
use Panulat\Http\Request;
use Panulat\Http\Response;

final class MeController
{
    public function show(Request $request): Response
    {
        return Response::json([
            'data' => [
                'user' => $request->getAttribute('user'),
                'claims' => $request->getAttribute('jwt_claims'),
            ],
        ]);
    }
}
```

## Error Handling

Invalid, expired, missing, or malformed tokens are converted into Panulat unauthorized responses by the middleware.

Typical response status:

```txt
401 Unauthorized
```

## Scope

This package intentionally stays small.

Included:

* HS256 JWT encode and decode support
* JWT validation
* Expiration handling
* Required claim checks
* Panulat middleware integration
* `auth` and `jwt` middleware aliases

Not included:

* OAuth
* Sessions
* Refresh token storage
* Database token blacklist
* Roles and permissions
* Social login

Those features can be added through separate packages or application code.

## Quality Checks

```bash
composer stan
composer test
composer check
```

## License

MIT
