# Changelog

## 0.1.0 - Initial release

- Initial JWT authentication package for Panulat.
- Provides `Panulat\Jwt\JwtService` for HS256 token encoding/decoding.
- Provides `Panulat\Jwt\JwtMiddleware` for Bearer token authentication.
- Provides `Panulat\Jwt\JwtServiceProvider`, which registers the `auth` and `jwt` middleware aliases.
- Keeps JWT outside `panulat-core` so applications can replace JWT/auth with another package.
