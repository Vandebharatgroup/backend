<?php

namespace App\Core;

use App\Support\ApiException;
use PDOException;
use Throwable;

class App
{
    private Router $router;

    public function __construct(Router $router)
    {
        $this->router = $router;
    }

    public function run(): void
    {
        $this->sendSecurityHeaders();
        $this->sendCorsHeaders();

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'OPTIONS') {
            http_response_code(204);
            return;
        }

        $request = new Request();
        $match = $this->router->match($request->method, $request->path);

        if ($match === null) {
            Response::json(['error' => 'Not found'], 404);
            return;
        }

        $request->params = $match['params'];

        try {
            foreach ($match['middleware'] as $middleware) {
                $middleware($request);
            }
            ($match['handler'])($request);
        } catch (ApiException $e) {
            Response::json(['error' => $e->getMessage()], $e->status);
        } catch (PDOException $e) {
            Response::json(['error' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log($e->getMessage() . "\n" . $e->getTraceAsString());
            Response::json(['error' => $e->getMessage() ?: 'Request failed'], 400);
        }
    }

    // Equivalent of helmet()'s safe-by-default headers; CSP is left off for the
    // same reason as the Node backend - this process also serves the built SPA.
    private function sendSecurityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('X-Permitted-Cross-Domain-Policies: none');
    }

    private function sendCorsHeaders(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        header("Access-Control-Allow-Origin: $origin");
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Credentials: true');
    }
}
