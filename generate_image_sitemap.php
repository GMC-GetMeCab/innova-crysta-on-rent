<?php
/*
 * Builds sitemap-images.xml (Google Images / Lens) for the pages in sitemap.xml.
 * It opens every page on a local copy of the site and lists the photos from that page's
 * WebPage schema (added by icr-image-seo.php), so the sitemap always matches what the pages show.
 *   php -S 127.0.0.1:8002            (in this folder, in another terminal)
 *   php generate_image_sitemap.php http://127.0.0.1:8002
 * Command line only.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8002', '/');
$site = 'https://innovacrystarent.com';
$xml = (string) @file_get_contents(__DIR__ . '/sitemap.xml');
preg_match_all('#<loc>([^<]+)</loc>#', $xml, $m);
$urls = array_values(array_unique(array_map('html_entity_decode', $m[1])));

$ctx = stream_context_create(['http' => ['timeout' => 60, 'ignore_errors' => true]]);
$out = [];
$images = 0;
$failed = 0;
foreach ($urls as $url) {
    $local = $base . substr($url, strlen($site));
    $html = @file_get_contents($local, false, $ctx);
    if ($html === false) { $failed++; continue; }
    $locs = [];
    if (preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $ld)) {
        foreach ($ld[1] as $json) {
            $d = json_decode($json, true);
            if (!is_array($d) || ($d['@type'] ?? '') !== 'WebPage' || empty($d['image'])) continue;
            foreach ($d['image'] as $im) if (!empty($im['contentUrl'])) $locs[] = $im['contentUrl'];
        }
    }
    $locs = array_slice(array_values(array_unique($locs)), 0, 20);
    if (!$locs) continue;
    $images += count($locs);
    $out[] = '  <url><loc>' . htmlspecialchars($url, ENT_XML1) . '</loc>' . implode('', array_map(function ($l) {
        return '<image:image><image:loc>' . htmlspecialchars($l, ENT_XML1) . '</image:loc></image:image>';
    }, $locs)) . '</url>';
}

$body = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n"
    . implode("\n", $out) . "\n</urlset>\n";
file_put_contents(__DIR__ . '/sitemap-images.xml', $body);
echo 'sitemap-images.xml: ' . count($out) . ' of ' . count($urls) . " pages, $images images, $failed failed\n";
