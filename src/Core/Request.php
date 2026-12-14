<?php

namespace App\Core;

use App\Support\ApiException;

class Request
{
    public string $method;
    // The method used for ROUTING. Equal to $method except when a POST
    // carries an X-HTTP-Method-Override header - see parseBody() for why
    // multipart uploads are sent that way for PUT endpoints.
    public string $routeMethod;
    public string $path;
    public array $query;
    public array $params = [];
    public array $body;
    public array $files;
    public ?array $catalogAdmin = null;
    private array $headers;

    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $this->path = rtrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/') ?: '/';
        $this->query = $_GET ?? [];
        $this->files = [];
        $this->headers = self::collectHeaders();
        $this->routeMethod = $this->method;
        $override = $this->headers['x-http-method-override'] ?? null;
        if ($this->method === 'POST' && $override) {
            $this->routeMethod = strtoupper($override);
        }
        $this->body = $this->parseBody();
    }

    private static function collectHeaders(): array
    {
        if (function_exists('getallheaders')) {
            $raw = getallheaders() ?: [];
        } else {
            $raw = [];
            foreach ($_SERVER as $k => $v) {
                if (str_starts_with($k, 'HTTP_')) {
                    $name = str_replace('_', '-', substr($k, 5));
                    $raw[$name] = $v;
                }
            }
        }
        $out = [];
        foreach ($raw as $k => $v) $out[strtolower($k)] = $v;
        return $out;
    }

    // When an upload's raw body exceeds php.ini's post_max_size, PHP discards
    // the whole request body before this code ever runs - $_POST/$_FILES and
    // php://input all come back empty, with nothing distinguishing it from a
    // genuinely empty request. That silent failure is exactly what a user
    // sees as "the image just doesn't upload, no error" - so check the
    // Content-Length against the configured limit up front and fail loudly.
    private function checkBodyNotTruncated(): void
    {
        $limit = self::iniBytes(ini_get('post_max_size'));
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($limit > 0 && $length > $limit) {
            $limitMb = round($limit / 1024 / 1024, 1);
            throw new ApiException("That file is too large for this server to accept (max {$limitMb}MB). Try a smaller photo.", 413);
        }
    }

    private static function iniBytes(string $val): int
    {
        $val = trim($val);
        if ($val === '') return 0;
        $unit = strtolower(substr($val, -1));
        $num = (int) $val;
        return match ($unit) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => (int) $val,
        };
    }

    private function parseBody(): array
    {
        $contentType = $this->headers['content-type'] ?? '';

        if (str_contains($contentType, 'multipart/form-data')) {
            $this->checkBodyNotTruncated();
            // PHP only auto-parses multipart bodies into $_POST/$_FILES for POST
            // requests; php://input is left empty for those (PHP consumes the
            // stream itself), so a POST must read the superglobals instead of
            // the hand-rolled parser below. PUT/PATCH/DELETE never get that
            // native parsing, so php://input is still available there and this
            // app's PUT /settings and PUT /products/:id (both carry an optional
            // image as multipart form data) need the manual parse.
            if ($this->method === 'POST') {
                $this->files = $_FILES;
                return $_POST;
            }
            preg_match('/boundary=(?:"([^"]+)"|([^;]+))/', $contentType, $m);
            $boundary = $m[1] ?? ($m[2] ?? null);
            if ($boundary === null) return [];
            return $this->parseMultipart(file_get_contents('php://input') ?: '', trim($boundary));
        }

        $raw = file_get_contents('php://input') ?: '';
        if ($raw === '') return [];
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function parseMultipart(string $raw, string $boundary): array
    {
        $fields = [];
        $parts = explode("--$boundary", $raw);

        foreach ($parts as $part) {
            $part = ltrim($part, "\r\n");
            if ($part === '' || $part === '--' || str_starts_with($part, '--')) continue;

            [$rawHeaders, $body] = array_pad(explode("\r\n\r\n", $part, 2), 2, '');
            $body = substr($body, 0, -2); // drop the trailing \r\n before the next boundary

            $name = null;
            $filename = null;
            $mimeType = 'application/octet-stream';
            foreach (explode("\r\n", $rawHeaders) as $headerLine) {
                if (preg_match('/^Content-Disposition:/i', $headerLine)) {
                    if (preg_match('/name="([^"]*)"/', $headerLine, $nm)) $name = $nm[1];
                    if (preg_match('/filename="([^"]*)"/', $headerLine, $fn)) $filename = $fn[1];
                } elseif (preg_match('/^Content-Type:\s*(.+)$/i', $headerLine, $ct)) {
                    $mimeType = trim($ct[1]);
                }
            }
            if ($name === null) continue;

            if ($filename !== null) {
                if ($filename === '') continue; // an empty file input submits an empty filename
                $tmpPath = tempnam(sys_get_temp_dir(), 'upl');
                file_put_contents($tmpPath, $body);
                $this->files[$name] = [
                    'name' => $filename, 'type' => $mimeType, 'tmp_name' => $tmpPath,
                    'error' => UPLOAD_ERR_OK, 'size' => strlen($body),
                ];
            } else {
                $fields[$name] = $body;
            }
        }

        return $fields;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function input(string $key, $default = null)
    {
        return $this->body[$key] ?? $default;
    }

    public function param(string $key, $default = null)
    {
        return $this->params[$key] ?? $default;
    }

    public function queryParam(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }
}
