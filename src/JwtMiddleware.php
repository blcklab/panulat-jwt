<?php

declare(strict_types=1);

namespace Panulat\Jwt;

use Panulat\Auth\TokenUser;
use Panulat\Foundation\Exception\UnauthorizedException;
use Panulat\Http\Request;
use Panulat\Http\Response;
use Panulat\Jwt\Exceptions\JwtException;
use Panulat\Middleware\MiddlewareInterface;
use Panulat\Middleware\RequestHandlerInterface;

final readonly class JwtMiddleware implements MiddlewareInterface
{
    /** @param list<string> $requiredClaims */
    public function __construct(
        private JwtService $jwt,
        private array $requiredClaims = ['sub'],
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $handler): Response
    {
        $header = trim($request->getHeaderLine('Authorization'));

        if (! preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            throw new UnauthorizedException('Missing bearer token.');
        }

        try {
            $claims = $this->jwt->decode(trim($matches[1]), $this->requiredClaims);
        } catch (JwtException $exception) {
            throw new UnauthorizedException($exception->getMessage(), previous: $exception);
        }

        $subject = $claims['sub'] ?? null;

        if (! is_string($subject) && ! is_int($subject)) {
            throw new UnauthorizedException('Token subject claim must be a string or integer.');
        }

        $user = new TokenUser($subject, $claims);

        return $handler->handle(
            $request
                ->withAttribute('user', $user)
                ->withAttribute('jwt_claims', $claims),
        );
    }
}
