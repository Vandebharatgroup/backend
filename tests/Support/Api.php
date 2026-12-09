<?php

namespace Tests\Support;

// Thin curl wrapper that hits the real, running test server over HTTP - these
// are true integration tests (request in, JSON out), not unit tests against
// classes directly.
class Api
{
    private static function request(string $method, string $path, ?array $json = null, array $headers = []): array
    {
        $ch = curl_init(TEST_SERVER_BASE . $path);
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers),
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
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $responseBody = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode($responseBody, true);
        return ['status' => $status, 'body' => is_array($decoded) ? $decoded : $responseBody];
    }
}
