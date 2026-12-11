<?php

namespace App\Modules\Seo;

use App\Core\Request;
use App\Support\Db;

class SeoController
{
    // This site has exactly one public URL (the catalog homepage - there are
    // no separate per-product/category pages), so the sitemap is a single
    // entry, but it's still worth submitting in Search Console: it gives
    // Google an explicit signal of the page's last-changed date.
    public function sitemap(Request $req): void
    {
        $origin = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $lastmod = Db::one(
            "SELECT GREATEST(
                COALESCE((SELECT MAX(created_at) FROM catalog_products), '1970-01-01'),
                COALESCE((SELECT MAX(updated_at) FROM catalog_settings), '1970-01-01')
            ) AS lastmod"
        )['lastmod'] ?? gmdate('Y-m-d');

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        echo '  <url>' . "\n";
        echo '    <loc>' . htmlspecialchars($origin . '/', ENT_QUOTES) . '</loc>' . "\n";
        echo '    <lastmod>' . substr((string) $lastmod, 0, 10) . '</lastmod>' . "\n";
        echo '    <changefreq>weekly</changefreq>' . "\n";
        echo '    <priority>1.0</priority>' . "\n";
        echo '  </url>' . "\n";
        echo '</urlset>' . "\n";
    }
}
