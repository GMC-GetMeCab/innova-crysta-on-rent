<?php
// Command-line tool only (php generate_sitemap.php). Opening it in a browser used to rewrite sitemap.xml for anyone.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/ncr-origins.php';
$dir = __DIR__;
$files = scandir($dir);
$baseUrl = 'https://innovacrystarent.com/'; // Replace with actual base URL if known, but let's assume it's this or something similar. Actually, let's just make it relative or use a placeholder. Wait, sitemaps usually require absolute URLs.
$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($files as $file) {
    if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
        // Exclude some common includes if necessary, like header, footer, etc.
        $exclude = ['header.php', 'footer.php', 'destinations_table.php', 'distances.php', 'reviews_data.php', 'generate_sitemap.php',
            'pricing_config.php', 'seo_keywords.php', 'blog_extras.php', 'ncr-origins.php', 'ncr-routes-data.php', 'ncr-route.php', 'destination-detail.php'];
        // Duplicate "-innova-on-rent" pages point to delhi-to-X.php; NCR city pages outside $ncr_indexed are noindex
        if (preg_match('/^delhi-to-.+-innova-on-rent\.php$/', $file)) continue;
        if (preg_match('/^(noida|gurgaon|ghaziabad|faridabad)-to-(.+)\.php$/', $file, $m) && !in_array($m[2], $ncr_indexed, true)) continue;
        if (!in_array($file, $exclude)) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($baseUrl . $file) . "</loc>\n";
            $xml .= "    <lastmod>" . date('Y-m-d', filemtime($dir . '/' . $file)) . "</lastmod>\n";
            $xml .= "  </url>\n";
        }
    }
}

$xml .= '</urlset>';
file_put_contents($dir . '/sitemap.xml', $xml);
echo "sitemap.xml generated successfully.\n";
?>
