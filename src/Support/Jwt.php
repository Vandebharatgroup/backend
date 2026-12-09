<?php

namespace App\Support;

use App\Config\Env;

// Minimal, dependency-free HS256 JSON Web Token signer/verifier (no external
// library) - just base64url(header).base64url(payload).HMAC-SHA256 signature,
// exactly what the JWT spec describes.
class Jwt
{
    private static function secret(): string
    {
        return Env::required('CATALOG_JWT_SECRET');
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string|false
    {
        $padded = str_pad(strtr($data, '-_', '+/'), strlen($data) % 4 === 0 ? strlen($data) : strlen($data) + (4 - strlen($data) % 4), '=');
        return base64_decode($padded, true);
    }

    public static function sign(array $claims, int $ttlSeconds = 7 * 24 * 60 * 60): string
    {
        $now = time();
        $header = ['typ' => 'JWT', 'alg' => 'HS256'];
        $payload = array_merge($claims, ['iat' => $now, 'exp' => $now + $ttlSeconds]);

        $segments = [
            self::base64UrlEncode(json_encode($header)),
            self::base64UrlEncode(json_encode($payload)),
        ];
        $signature = hash_hmac('sha256', implode('.', $segments), self::secret(), true);
        $segments[] = self::base64UrlEncode($signature);

        return implode('.', $segments);
    }

    // Returns the decoded claims as an array, or null if the token is missing/malformed/
    // tampered with/expired.
    public static function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [$headerB64, $payloadB64, $sigB64] = $parts;

        $expectedSig = hash_hmac('sha256', "$headerB64.$payloadB64", self::secret(), true);
        $actualSig = self::base64UrlDecode($sigB64);
        if ($actualSig === false || !hash_equals($expectedSig, $actualSig)) return null;

        $payloadJson = self::base64UrlDecode($payloadB64);
        if ($payloadJson === false) return null;
        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) return null;

        if (isset($payload['exp']) && time() >= (int) $payload['exp']) return null;

        return $payload;
    }
}
