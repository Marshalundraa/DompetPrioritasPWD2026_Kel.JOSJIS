<?php

namespace App\Services;

use App\Models\Pengguna;
use RuntimeException;

class JwtService
{
    private string $secret;
    private int $ttlSeconds;

    public function __construct()
    {
        $this->secret = (string) (env('JWT_SECRET') ?: config('app.key'));
        $this->ttlSeconds = (int) env('JWT_TTL', 3600);
    }

    /**
     * Generate a signed HS256 JWT token for the given Pengguna.
     */
    public function generateToken(Pengguna $pengguna): string
    {
        $now = time();

        $header = $this->base64UrlEncode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT',
        ], JSON_THROW_ON_ERROR));

        $payload = $this->base64UrlEncode(json_encode([
            'sub' => $pengguna->id,
            'email' => $pengguna->email,
            'peran' => $pengguna->peran,
            'iat' => $now,
            'exp' => $now + $this->ttlSeconds,
        ], JSON_THROW_ON_ERROR));

        $signature = $this->base64UrlEncode(
            hash_hmac('sha256', $header . '.' . $payload, $this->secret, true)
        );

        return $header . '.' . $payload . '.' . $signature;
    }

    /**
     * Decode and verify an HS256 JWT token.
     *
     * @return array<string, mixed>
     */
    public function decodeToken(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Format token JWT tidak valid.');
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;

        $expectedSignature = $this->base64UrlEncode(
            hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $this->secret, true)
        );

        if (! hash_equals($expectedSignature, $signatureB64)) {
            throw new RuntimeException('Signature token JWT tidak valid.');
        }

        $payloadJson = $this->base64UrlDecode($payloadB64);
        $payload = json_decode($payloadJson, true);

        if (! is_array($payload)) {
            throw new RuntimeException('Payload token JWT tidak valid.');
        }

        if (isset($payload['exp']) && time() >= (int) $payload['exp']) {
            throw new RuntimeException('Token JWT sudah kedaluwarsa.');
        }

        return $payload;
    }

    public function getTtlSeconds(): int
    {
        return $this->ttlSeconds;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Gagal mendecode token JWT.');
        }

        return $decoded;
    }
}
