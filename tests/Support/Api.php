<?php

namespace Tests\Support;

// Thin curl wrapper that hits the real, running test server over HTTP - these
// are true integration tests (request in, JSON out), not unit tests against
// classes directly.
class Api
{
    // Set once per test by Tests\TestCase::setUp() to a valid admin's bearer
    // token (or to [] for the catalog test classes, which build their own
    // headers explicitly per call since they test both authenticated and
    // unauthenticated requests in the same file). Falls back into any call
    // that doesn't supply its own $headers, so the ~15 ERP test files that
    // always want an authenticated request needed no per-call changes once
    // every ERP endpoint started requiring a login.
    public static array $autoAuthHeaders = [];

    private static function mergeHeaders(array $headers): array
    {
        return $headers ?: self::$autoAuthHeaders;
    }

    private static function request(string $method, string $path, ?array $json = null, array $headers = []): array
    {
        $ch = curl_init(TEST_SERVER_BASE . $path);
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], self::mergeHeaders($headers)),
        ];
        if ($json !== null) $opts[CURLOPT_POSTFIELDS] = json_encode($json);
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode($body, true);
        return ['status' => $status, 'body' => is_array($decoded) ? $decoded : $body];
    }

    public static function get(string $path, array $headers = []): array
    {
        return self::request('GET', $path, null, $headers);
    }

    public static function post(string $path, array $json = [], array $headers = []): array
    {
        return self::request('POST', $path, $json, $headers);
    }

    public static function put(string $path, array $json = [], array $headers = []): array
    {
        return self::request('PUT', $path, $json, $headers);
    }

    public static function delete(string $path, array $headers = []): array
    {
        return self::request('DELETE', $path, null, $headers);
    }

    // Multipart form upload (fields + files), for the catalog endpoints that
    // accept an image. $files is [fieldName => localFilePath].
    public static function postMultipart(string $path, array $fields, array $files = [], string $method = 'POST', array $headers = []): array
    {
        $body = $fields;
        foreach ($files as $field => $filePath) {
            $body[$field] = new \CURLFile($filePath);
        }
        $ch = curl_init(TEST_SERVER_BASE . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => self::mergeHeaders($headers),
        ]);
        $responseBody = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode($responseBody, true);
        return ['status' => $status, 'body' => is_array($decoded) ? $decoded : $responseBody];
    }
}
