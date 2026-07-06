<?php

declare(strict_types=1);

namespace Panulat\Jwt\Tests\Unit;

use Panulat\Jwt\Exceptions\JwtException;
use Panulat\Jwt\JwtService;
use PHPUnit\Framework\TestCase;

final class JwtServiceTest extends TestCase
{
    public function testJwtRoundTrip(): void
    {
        $jwt = new JwtService('test-secret');
        $token = $jwt->encode(['sub' => '1', 'exp' => time() + 60]);
        $claims = $jwt->decode($token, ['sub']);

        self::assertSame('1', $claims['sub']);
    }

    public function testJwtServiceCanBeUsedDirectly(): void
    {
        $jwt = new JwtService('test-secret');
        $token = $jwt->encode(['sub' => 123, 'role' => 'admin']);
        $claims = $jwt->verify($token, ['sub']);

        self::assertSame(123, $claims['sub']);
        self::assertSame('admin', $claims['role']);
    }

    public function testExpiredTokenIsRejected(): void
    {
        $jwt = new JwtService('test-secret');
        $token = $jwt->encode(['sub' => '1', 'exp' => time() - 1]);

        $this->expectException(JwtException::class);
        $this->expectExceptionMessage('Token has expired.');

        $jwt->decode($token, ['sub']);
    }

    public function testLeewayAllowsSmallClockSkew(): void
    {
        $jwt = new JwtService('test-secret', leeway: 10);
        $token = $jwt->encode(['sub' => '1', 'exp' => 100]);
        $claims = $jwt->decode($token, ['sub'], now: 105);

        self::assertSame('1', $claims['sub']);
    }

    public function testMissingRequiredClaimIsRejected(): void
    {
        $jwt = new JwtService('test-secret');
        $token = $jwt->encode(['exp' => time() + 60]);

        $this->expectException(JwtException::class);
        $this->expectExceptionMessage('Token is missing required claim [sub].');

        $jwt->decode($token, ['sub']);
    }

    public function testMalformedJwtPayloadIsRejected(): void
    {
        $jwt = new JwtService('test-secret');
        $token = $this->signedToken($jwt, ['typ' => 'JWT', 'alg' => 'HS256'], '{bad json');

        $this->expectException(JwtException::class);
        $this->expectExceptionMessage('Invalid token payload.');

        $jwt->decode($token);
    }

    public function testUnsupportedJwtAlgorithmIsRejected(): void
    {
        $jwt = new JwtService('test-secret');
        $token = $this->signedToken($jwt, ['typ' => 'JWT', 'alg' => 'none'], ['sub' => '1']);

        $this->expectException(JwtException::class);
        $this->expectExceptionMessage('Unsupported token algorithm.');

        $jwt->decode($token);
    }

    /**
     * @param array<string, mixed> $header
     * @param array<string, mixed> $payload
     */
    private function signedToken(JwtService $jwt, array $header, array|string $payload): string
    {
        $header64 = $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR));
        $payload64 = $this->base64UrlEncode(is_array($payload) ? json_encode($payload, JSON_THROW_ON_ERROR) : $payload);

        $reflection = new \ReflectionClass($jwt);
        $method = $reflection->getMethod('sign');
        $method->setAccessible(true);
        $signature = $method->invoke($jwt, $header64 . '.' . $payload64);

        self::assertIsString($signature);

        return $header64 . '.' . $payload64 . '.' . $signature;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
