<?php

namespace App\Support;

// Injects real, server-rendered SEO content into the built SPA's index.html
// for the public catalog homepage - the only public-facing route this site
// has (there are no separate per-product/category URLs). Without this,
// Google's first look at the page is an almost-empty <div id="root"></div>
// shell, since the real catalog content only appears after React's JS runs.
class SeoHtml
{
    // No dedicated "city" field exists in catalog_settings - hardcoded here
    // per the shop's actual location, matching the title format the SEO
    // consultant asked for ("...Phones & Accessories in [City]").
    private const CITY = 'Jhunjhunu';

    public static function renderHome(string $origin): string
    {
        $indexPath = dirname(__DIR__, 2) . '/public/index.html';
        $html = file_get_contents($indexPath) ?: '';
        if ($html === '') return $html;

        $settings = Db::one('SELECT * FROM catalog_settings WHERE id = 1') ?? [];
        $products = Db::all(
            'SELECT p.*, s.title AS section_title, s.sort_order AS section_sort
             FROM catalog_products p
             LEFT JOIN catalog_sections s ON s.id = p.section_id
             WHERE p.visible = 1
             ORDER BY COALESCE(s.sort_order, 999999) ASC, p.sort_order ASC'
        );

        $shopName = trim((string) ($settings['shop_name'] ?? '')) ?: 'Mobile Shop';
        $tagline = trim((string) ($settings['tagline'] ?? ''));
        $heroSubheading = trim((string) ($settings['hero_subheading'] ?? ''));
        $aboutText = trim((string) ($settings['about_text'] ?? ''));
        $phone = trim((string) ($settings['phone'] ?? ''));
        $address = trim((string) ($settings['address'] ?? ''));

        $title = "$shopName | Phones & Accessories in " . self::CITY;
        $descriptionSource = implode('. ', array_filter([$tagline, $heroSubheading, $aboutText]));
        $description = self::truncate($descriptionSource !== '' ? $descriptionSource : "$shopName - genuine mobile phones and accessories.", 160);

        $imagePath = $settings['logo_path'] ?? $settings['hero_image_path'] ?? ($products[0]['image_path'] ?? null);
        $ogImage = $imagePath ? self::absoluteUrl($origin, $imagePath) : null;

        $html = self::replaceTag($html, '<title>', '</title>', self::esc($title));
        $html = preg_replace(
            '/<meta\s+name="description"[^>]*>/i',
            '<meta name="description" content="' . self::esc($description) . '" />',
            $html,
            1
        );

        $headExtra = self::buildHeadTags($title, $description, $origin, $ogImage, $shopName, $phone, $address, $products, $origin);
        $html = str_replace('</head>', $headExtra . "\n</head>", $html);

        $noscript = self::buildNoscript($shopName, $tagline, $aboutText, $products);
        $html = str_replace('<div id="root">', $noscript . "\n  <div id=\"root\">", $html);

        return $html;
    }

    private static function buildHeadTags(
        string $title, string $description, string $origin, ?string $ogImage,
        string $shopName, string $phone, string $address, array $products, string $canonicalBase
    ): string {
        $canonical = rtrim($canonicalBase, '/') . '/';
        $tags = [];
        $tags[] = '<link rel="canonical" href="' . self::esc($canonical) . '" />';
        $tags[] = '<meta property="og:type" content="website" />';
        $tags[] = '<meta property="og:title" content="' . self::esc($title) . '" />';
        $tags[] = '<meta property="og:description" content="' . self::esc($description) . '" />';
        $tags[] = '<meta property="og:url" content="' . self::esc($canonical) . '" />';
        if ($ogImage) $tags[] = '<meta property="og:image" content="' . self::esc($ogImage) . '" />';
        $tags[] = '<meta name="twitter:card" content="summary_large_image" />';
        $tags[] = '<meta name="twitter:title" content="' . self::esc($title) . '" />';
        $tags[] = '<meta name="twitter:description" content="' . self::esc($description) . '" />';

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'MobilePhoneStore',
            'name' => $shopName,
            'url' => $canonical,
            'telephone' => $phone ?: null,
            'address' => $address ? ['@type' => 'PostalAddress', 'streetAddress' => $address] : null,
        ];
        $jsonLd = array_filter($jsonLd, fn($v) => $v !== null);

        if ($products !== []) {
            $items = [];
            foreach (array_slice($products, 0, 50) as $i => $p) {
                $item = [
                    '@type' => 'Product',
                    'name' => $p['name'],
                    'description' => $p['description'] ?: null,
                ];
                if ($p['image_path']) $item['image'] = self::absoluteUrl($canonicalBase, $p['image_path']);
                $price = $p['on_sale'] && $p['sale_price'] !== null ? $p['sale_price'] : $p['price'];
                if ($price !== null) {
                    $item['offers'] = [
                        '@type' => 'Offer',
                        'price' => (string) $price,
                        'priceCurrency' => 'INR',
                        'availability' => ((int) $p['in_stock']) === 1 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    ];
                }
                $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'item' => array_filter($item, fn($v) => $v !== null)];
            }
            $jsonLd2 = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $items];
            $tags[] = '<script type="application/ld+json">' . json_encode($jsonLd2, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
        }

        $tags[] = '<script type="application/ld+json">' . json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';

        return implode("\n  ", $tags);
    }

    // A <noscript> block is invisible to normal browsers (JS is on, React
    // renders as usual) but IS read by search engines and link-preview bots
    // that don't execute JavaScript, giving them real text instead of nothing.
    private static function buildNoscript(string $shopName, string $tagline, string $aboutText, array $products): string
    {
        $parts = [];
        $parts[] = '<noscript>';
        $parts[] = '<h1>' . self::esc($shopName) . '</h1>';
        if ($tagline !== '') $parts[] = '<p>' . self::esc($tagline) . '</p>';
        if ($aboutText !== '') $parts[] = '<p>' . self::esc($aboutText) . '</p>';

        $bySection = [];
        foreach ($products as $p) {
            $section = $p['section_title'] ?: 'Products';
            $bySection[$section][] = $p;
        }
        foreach ($bySection as $section => $items) {
            $parts[] = '<h2>' . self::esc($section) . '</h2>';
            $parts[] = '<ul>';
            foreach ($items as $p) {
                $price = $p['on_sale'] && $p['sale_price'] !== null ? $p['sale_price'] : $p['price'];
                $priceText = $price !== null ? " - \u{20B9}" . self::esc((string) $price) : '';
                $desc = $p['description'] ? ' - ' . self::esc($p['description']) : '';
                $parts[] = '<li>' . self::esc($p['name']) . $priceText . $desc . '</li>';
            }
            $parts[] = '</ul>';
        }
        $parts[] = '</noscript>';
        return implode("\n  ", $parts);
    }

    // Older demo/seed data stored full external URLs (e.g. a Supabase storage
    // link); new uploads store a relative "/uploads/catalog/..." path. Only
    // prefix the domain onto the latter.
    private static function absoluteUrl(string $origin, string $path): string
    {
        return preg_match('#^https?://#i', $path) ? $path : rtrim($origin, '/') . $path;
    }

    private static function replaceTag(string $html, string $open, string $close, string $content): string
    {
        $pattern = '/' . preg_quote($open, '/') . '.*?' . preg_quote($close, '/') . '/is';
        return preg_replace($pattern, $open . $content . $close, $html, 1);
    }

    private static function truncate(string $text, int $max): string
    {
        $text = preg_replace('/\s+/', ' ', $text);
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '…' : $text;
    }

    private static function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
