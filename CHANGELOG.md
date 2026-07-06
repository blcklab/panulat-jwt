# Changelog

## 0.1.0 - Initial Release

First public release of Panulat JWT.

Panulat JWT adds lightweight JWT authentication for Panulat REST APIs while keeping authentication separate from `panulat-core`.

### Added

* `JwtService` for HS256 JWT encoding and decoding
* `JwtMiddleware` for Bearer token authentication
* `JwtServiceProvider` for Panulat integration
* `auth` and `jwt` middleware aliases
* JWT claim validation
* Expiration claim support
* Required claim checks
* JWT-specific exception handling
* Request attributes for authenticated requests:

  * `user`
  * `jwt_claims`

### Design

JWT authentication is provided as a separate package so `panulat-core` can stay lightweight and focused.

Applications can use this package, replace it with their own middleware, or build a custom authentication package on top of Panulat.

This package does not include OAuth, sessions, refresh token storage, roles, permissions, or database token blacklisting.
