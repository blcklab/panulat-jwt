<?php

declare(strict_types=1);

namespace Panulat\Jwt;

use Panulat\Jwt\Exceptions\JwtException;

final readonly class JwtService
{
    private const ALGORITHM = 'HS256';

    public function __construct(
        private string $secret,
        private int $leeway = 0,
    ) {
        if ($this->secret === '') {
            throw new \InvalidArgumentException('JWT secret must not be empty.');
        }

        if ($this->leeway < 0) {
            throw new \InvalidArgumentException('JWT leeway must not be negative.');
        }
    }

    /**
     * @param array<string, mixed> $claims
     * @param array<string, mixed> $headers
     */
    public function encode(array $claims, array $headers = []): string
    {
        $header = array_merge($headers, [
            'typ' => 'JWT',
            'alg' => self::ALGORITHM,
        ]);

        $segments = [
            $this->base64UrlEncode($this->jsonEncode($header)),
            $this->base64UrlEncode($this->jsonEncode($claims)),
        ];

        $segments[] = $this->sign($segments[0] . '.' . $segments[1]);

        return implode('.', $segments);
    }

    /**
     * @param list<string> $requiredClaims
     * @return array<string, mixed>
     */
    public function decode(string $token, array $requiredClaims = [], ?int $now = null): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new JwtException('Invalid token format.');
        }

        [$header64, $payload64, $signature] = $parts;

        if ($header64 === '' || $payload64 === '' || $signature === '') {
            throw new JwtException('Invalid token format.');
        }

        $expected = $this->sign($header64 . '.' . $payload64);

        if (! hash_equals($expected, $signature)) {
            throw new JwtException('Invalid token signature.');
        }

        $header = $this->decodeJsonSegment($header64, 'Invalid token header.');
        $claims = $this->decodeJsonSegment($payload64, 'Invalid token payload.');

        if (($header['alg'] ?? null) !== self::ALGORITHM) {
            throw new JwtException('Unsupported token algorithm.');
        }

        if (($header['typ'] ?? 'JWT') !== 'JWT') {
            throw new JwtException('Unsupported token type.');
        }

        $this->validateTimeClaims($claims, $now ?? time());
        $this->validateRequiredClaims($claims, $requiredClaims);

        return $claims;
    }

    /**
     * @param list<string> $requiredClaims
     * @return array<string, mixed>
     */
    public function verify(string $token, array $requiredClaims = [], ?int $now = null): array
    {
        return $this->decode($token, $requiredClaims, $now);
    }

    private function sign(string $value): string
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $value, $this->secret, true));
    }

    /** @param array<string, mixed> $claims */
    private function validateTimeClaims(array $claims, int $now): void
    {
        if (isset($claims['exp']) && ! is_numeric($claims['exp'])) {
            throw new JwtException('Token expiration claim must be numeric.');
        }

        if (isset($claims['nbf']) && ! is_numeric($claims['nbf'])) {
            throw new JwtException('Token not-before claim must be numeric.');
        }

        if (isset($claims['iat']) && ! is_numeric($claims['iat'])) {
            throw new JwtException('Token issued-at claim must be numeric.');
        }

        if (isset($claims['exp']) && (int) $claims['exp'] <= ($now - $this->leeway)) {
            throw new JwtException('Token has expired.');
        }

        if (isset($claims['nbf']) && (int) $claims['nbf'] > ($now + $this->leeway)) {
            throw new JwtException('Token is not valid yet.');
        }
    }

    /**
     * @param array<string, mixed> $claims
     * @param list<string> $requiredClaims
     */
    private function validateRequiredClaims(array $claims, array $requiredClaims): void
    {
        foreach ($requiredClaims as $claim) {
            if (! array_key_exists($claim, $claims)) {
                throw new JwtException(sprintf('Token is missing required claim [%s].', $claim));
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function jsonEncode(array $data): string
    {
        try {
            return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (\JsonException $exception) {
            throw new JwtException('Unable to encode JWT JSON.', previous: $exception);
        }
    }

    /** @return array<string, mixed> */
    private function decodeJsonSegment(string $segment, string $message): array
    {
        try {
            $decoded = json_decode($this->base64UrlDecode($segment), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new JwtException($message, previous: $exception);
        }

        if (! is_array($decoded)) {
            throw new JwtException($message);
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        if ($value === '') {
            throw new JwtException('Invalid base64 token segment.');
        }

        $padding = strlen($value) % 4;

        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        if ($decoded === false) {
            throw new JwtException('Invalid base64 token segment.');
        }

        return $decoded;
    }
}
