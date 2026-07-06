<?php

declare(strict_types=1);

namespace Panulat\Jwt\Tests\Feature;

use Panulat\Auth\TokenUser;
use Panulat\Foundation\Exception\UnauthorizedException;
use Panulat\Http\Request;
use Panulat\Http\Response;
use Panulat\Http\Uri;
use Panulat\Jwt\JwtMiddleware;
use Panulat\Jwt\JwtService;
use Panulat\Middleware\RequestHandlerInterface;
use PHPUnit\Framework\TestCase;

final class JwtMiddlewareTest extends TestCase
{
    public function testMiddlewareAttachesUserAndJwtClaims(): void
    {
        $jwt = new JwtService('test-secret');
        $token = $jwt->encode(['sub' => '42', 'role' => 'admin', 'exp' => time() + 60]);
        $middleware = new JwtMiddleware($jwt);
        $handler = new CapturingHandler();
        $request = new Request('GET', Uri::fromString('https://example.test/me'), [
            'Authorization' => ['Bearer ' . $token],
        ]);

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertInstanceOf(Request::class, $handler->request);

        $user = $handler->request->getAttribute('user');
        $claims = $handler->request->getAttribute('jwt_claims');

        self::assertInstanceOf(TokenUser::class, $user);
        self::assertSame('42', $user->getAuthIdentifier());
        self::assertIsArray($claims);
        self::assertSame('admin', $claims['role']);
    }

    public function testMiddlewareRejectsMissingBearerToken(): void
    {
        $middleware = new JwtMiddleware(new JwtService('test-secret'));
        $request = new Request('GET', Uri::fromString('https://example.test/me'));

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Missing bearer token.');

        $middleware->process($request, new CapturingHandler());
    }

    public function testMiddlewareConvertsJwtExceptionToUnauthorizedException(): void
    {
        $middleware = new JwtMiddleware(new JwtService('test-secret'));
        $request = new Request('GET', Uri::fromString('https://example.test/me'), [
            'Authorization' => ['Bearer invalid.token.value'],
        ]);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('Invalid token signature.');

        $middleware->process($request, new CapturingHandler());
    }
}

final class CapturingHandler implements RequestHandlerInterface
{
    public ?Request $request = null;

    public function handle(Request $request): Response
    {
        $this->request = $request;

        return Response::json(['ok' => true]);
    }
}
