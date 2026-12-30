<?php
// Image SEO for every page (Google Images / Lens), called from icr_theme_filter() in header.php on the final HTML.
// Adds, only where the page does not have them yet:
//   - a WebPage schema whose primaryImageOfPage / image list are the photos the page really shows
//     (the destination photo behind the hero + every local <img> with its alt text),
//   - og:image + og:image:alt (link previews), using the same first photo.
// Nothing on the page itself changes.

if (!function_exists('icr_image_seo')) {
    function icr_image_seo($html, $hero_photo = null, $hero_caption = '') {
        $site = 'https://innovacrystarent.com/';
        $head_end = stripos($html, '</head>');
        if ($head_end === false) return $html;

        $photos = [];
        $add = function ($src, $caption) use (&$photos) {
            $src = ltrim(preg_replace('/[?#].*$/', '', html_entity_decode((string) $src, ENT_QUOTES)), '/');
            if ($src === '' || strpos($src, 'images/') !== 0 || isset($photos[$src])) return;
            if (preg_match('#(logo|icon|favicon|avatar)#i', $src) || !is_file(__DIR__ . '/' . $src)) return;
            $photos[$src] = trim(html_entity_decode(strip_tags((string) $caption), ENT_QUOTES, 'UTF-8'));
        };
        // Blog article: its cover photo is the CSS background of .ba-hero-bg (blog.php)
        if (!$hero_photo && preg_match('#class="ba-hero-bg"[^>]*url\([\'"]?([^\'")?]+)#i', $html, $bg)) {
            $hero_photo = $bg[1];
            if ($hero_caption === '' && preg_match('#<h1[^>]*>(.*?)</h1>#is', $html, $h1)) $hero_caption = trim(preg_replace('/\s+/', ' ', strip_tags($h1[1])));
        }
        if ($hero_photo) $add($hero_photo, $hero_caption);
        if (preg_match_all('#<img\b[^>]*>#i', $html, $imgs)) {
            foreach ($imgs[0] as $tag) {
                if (!preg_match('#\bsrc=["\']([^"\']+)#i', $tag, $s)) continue;
                $alt = preg_match('#\balt=["\']([^"\']*)#i', $tag, $a) ? $a[1] : '';
                $add($s[1], $alt);
            }
        }
        if (!$photos) return $html;
        $photos = array_slice($photos, 0, 12, true);

        $canonical = preg_match('#<link rel="canonical" href="([^"]+)"#i', $html, $c) ? html_entity_decode($c[1]) : $site . basename($_SERVER['PHP_SELF'] ?? 'index.php');
        $objects = [];
        foreach ($photos as $src => $caption) {
            $o = ['@type' => 'ImageObject', 'contentUrl' => $site . $src, 'url' => $site . $src];
            if ($caption !== '') { $o['caption'] = $caption; $o['name'] = $caption; }
            $size = @getimagesize(__DIR__ . '/' . $src);
            if ($size) { $o['width'] = $size[0]; $o['height'] = $size[1]; }
            $objects[] = $o;
        }

        $add_head = '';
        if (stripos(substr($html, 0, $head_end), 'og:image') === false) {
            $first = array_key_first($photos);
            $add_head .= '    <meta property="og:image" content="' . htmlspecialchars($site . $first) . '">' . "\n";
            if ($photos[$first] !== '') $add_head .= '    <meta property="og:image:alt" content="' . htmlspecialchars($photos[$first]) . '">' . "\n";
        }
        if (stripos($html, 'primaryImageOfPage') === false) {
            $add_head .= '    <script type="application/ld+json">' . json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'WebPage',
                '@id' => $canonical . '#webpage',
                'url' => $canonical,
                'primaryImageOfPage' => $objects[0],
                'image' => $objects,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
        }
        return $add_head === '' ? $html : substr_replace($html, $add_head, $head_end, 0);
    }
}
