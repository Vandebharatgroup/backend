<?php

namespace App\Support;

// Local-disk equivalent of the original's Supabase Storage upload helper.
// Files are saved under public/uploads/catalog and served directly by the
// webserver as static files (same folder the Node version served /uploads from).
class ImageUpload
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const ALLOWED_EXT = ['.jpg', '.jpeg', '.png', '.webp', '.gif'];
    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    private static function uploadsDir(): string
    {
        return dirname(__DIR__, 2) . '/public/uploads/catalog';
    }

    // Validates and moves an uploaded $_FILES[...] entry, returning its public
    // URL path (e.g. "/uploads/catalog/172...-a1b2c3.jpg"). Throws ApiException
    // on anything that fails validation.
    public static function store(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new ApiException('Image upload failed', 400);
        }
        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new ApiException('Image must be 5MB or smaller', 400);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_MIME, true)) {
            throw new ApiException('Only image files are allowed', 400);
        }

        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        $ext = in_array(".$ext", self::ALLOWED_EXT, true) ? ".$ext" : '.jpg';

        $dir = self::uploadsDir();
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $filename = sprintf('%d-%s%s', (int) (microtime(true) * 1000), bin2hex(random_bytes(6)), $ext);
        $destination = "$dir/$filename";

        if (!move_uploaded_file($file['tmp_name'], $destination) && !@rename($file['tmp_name'], $destination)) {
            throw new ApiException('Could not save uploaded image', 500);
        }

        return "/uploads/catalog/$filename";
    }

    // Removes a previously uploaded catalog image given its public URL path.
    // No-ops for anything that isn't one of our own local upload paths, so
    // callers can call it unconditionally without extra guards.
    public static function delete(?string $publicPath): void
    {
        if (!$publicPath || !str_starts_with($publicPath, '/uploads/catalog/')) return;
        $path = dirname(__DIR__, 2) . '/public' . $publicPath;
        if (is_file($path)) @unlink($path);
    }
}
