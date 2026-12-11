<?php

namespace App\Modules\Uploads;

use App\Core\Request;

// Serves uploaded catalog images through the PHP app itself rather than
// relying on the webserver/CDN to serve them as static files. On this host,
// static-file serving only covers files that were part of a git deploy -
// images written to disk at runtime by ImageUpload::store() never qualify,
// so requesting them directly always fell through to the SPA's index.html
// fallback in App::run(). Routing through here guarantees the same reliable
// delivery already proven for every other /api/* response.
class UploadsController
{
    private const MIME_TYPES = [
        'webp' => 'image/webp',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
    ];

    public function catalog(Request $req): void
    {
        $filename = basename((string) ($req->params['filename'] ?? ''));
        $path = dirname(__DIR__, 3) . '/public/uploads/catalog/' . $filename;

        if ($filename === '' || !is_file($path)) {
            http_response_code(404);
            return;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        header('Content-Type: ' . (self::MIME_TYPES[$ext] ?? 'application/octet-stream'));
        header('Cache-Control: public, max-age=31536000, immutable');
        header('Content-Length: ' . filesize($path));
        readfile($path);
    }
}
