<?php

namespace App\Core;

use App\Support\ApiException;
use App\Support\SeoHtml;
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
        $match = $this->router->match($request->routeMethod, $request->path);

        if ($match === null) {
            // Not an API route: if the built React SPA is present, hand it the
            // request so client-side routing (e.g. a direct link to /erp/dashboard)
            // works instead of getting a JSON 404 - mirrors the Node server's
            // "serve index.html for anything unmatched" fallback.
            $indexHtml = dirname(__DIR__, 2) . '/public/index.html';
            if ($method === 'GET' && !str_starts_with($request->path, '/api/') && is_file($indexHtml)) {
                header('Content-Type: text/html; charset=utf-8');
                if ($request->path === '/') {
                    // The public catalog homepage is this site's only real
                    // public URL - serve it with real server-rendered SEO
                    // content (title/meta/OG/JSON-LD + a noscript content
                    // block) instead of the bare SPA shell, so crawlers that
                    // don't wait for React to render still see something real.
                    try {
                        $origin = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
                        echo SeoHtml::renderHome($origin);
                        return;
                    } catch (Throwable $e) {
                        error_log($e->getMessage());
                        // Fall through to the plain shell below if SEO
                        // rendering fails for any reason - the site must
                        // never go down because of this.
                    }
                }
                readfile($indexHtml);
                return;
            }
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
            // ApiException messages are always developer-authored, user-safe
            // strings (e.g. "Party not found") - fine to return as-is.
            Response::json(['error' => $e->getMessage()], $e->status);
        } catch (PDOException $e) {
            // Unlike ApiException, this carries raw DB error text (table/column
            // names, constraint names) - log it for debugging but never send it
            // to the client.
            error_log($e->getMessage() . "\n" . $e->getTraceAsString());
            Response::json(['error' => 'Request failed'], 400);
        } catch (Throwable $e) {
            error_log($e->getMessage() . "\n" . $e->getTraceAsString());
            Response::json(['error' => 'Request failed'], 400);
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
        // Only honored by browsers over an actual HTTPS connection, so this is
        // harmless locally over plain HTTP - once Hostinger's SSL is live, it
        // tells browsers to never downgrade back to HTTP for this host.
        header('Strict-Transport-Security: max-age=63072000; includeSubDomains');
    }

    // Auth here is a Bearer token read from localStorage (see client/src/api.js
    // and catalogApi.js), never a cookie, so credentialed CORS was never
    // actually needed - dropping it narrows an otherwise wide-open
    // reflect-any-origin policy down to "any origin can read public catalog
    // data, but cookies/credentials are never sent regardless of origin."
    private function sendCorsHeaders(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        header("Access-Control-Allow-Origin: $origin");
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-HTTP-Method-Override');
    }
}
