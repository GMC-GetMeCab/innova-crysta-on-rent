<?php
// "{City} to X" Innova Crysta route page for the NCR starting cities (Noida, Gurgaon, Ghaziabad, Faridabad).
// Each page file only sets $route_origin and $route_slug and includes this file.
// Distances come from ncr-routes-data.php (worked out per city), fares from pricing_config.php (same rates as Delhi).
// Only the popular destinations in $ncr_indexed are open to search engines; the rest are noindex,follow and stay out of the sitemap.
if (!isset($route_slug, $route_origin)) { header('Location: destinations.php', true, 301); exit; }
require_once __DIR__ . '/ncr-origins.php';
require_once __DIR__ . '/ncr-routes-data.php';
require_once __DIR__ . '/pricing_config.php';
if (!isset($ncr_origins[$route_origin], $ncr_routes[$route_slug][5][$route_origin])) {
    header('Location: destinations.php', true, 301);
    exit;
}

$o = $ncr_origins[$route_origin];
$from = $o['name'];
list($place, $state, $delhi_km, $is_hill, $attractions) = $ncr_routes[$route_slug];
$km = (int) $ncr_routes[$route_slug][5][$route_origin];
$site = 'https://innovacrystarent.com/';
$page_file = $route_origin . '-to-' . $route_slug . '.php';
$delhi_file = 'delhi-to-' . $route_slug . '.php';
$short_place = trim(preg_replace('/\s*\(.*?\)/', '', $place));
$e = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
$inr = function ($n) {
    $n = (string) (int) round($n);
    if (strlen($n) <= 3) return '₹' . $n;
    $last3 = substr($n, -3);
    $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($n, 0, -3));
    return '₹' . $rest . ',' . $last3;
};

// Driving time: hill roads are slower
$hours = $km / ($is_hill ? 44 : 55);
$lo = max(1, (int) floor($hours));
$travel_time = $lo . '-' . ($lo + ($lo < 6 ? 1 : 2)) . ' hours';

// ---------------------------------------------------------------------------
// Road out of this city
// ---------------------------------------------------------------------------
$kumaon = ['almora', 'bhimtal', 'bhowali-range', 'binsar', 'bageshwar', 'champawat', 'chaubatia', 'chaukhutiya', 'chaukori', 'dharchula', 'dwarahat', 'haldwani', 'jeolikote', 'kathgodam', 'kausani', 'kapkot', 'lalkuan', 'mukteshwar', 'munsiyari', 'munsyari', 'naukuchiatal', 'pithoragarh', 'ranikhet', 'reetha-sahib', 'sattal', 'someshwar', 'tanakpur', 'khatima', 'sitarganj', 'kichha', 'rudrapur', 'pantnagar', 'gadarpur', 'bazpur', 'kashipur-uttarakhand', 'jaspur', 'ramnagar', 'jim-corbett'];
$char_dham = ['badrinath', 'kedarnath', 'gangotri', 'yamunotri', 'hemkunt-sahib', 'gaurikund'];
$high_altitude = ['kaza', 'spiti-valley', 'keylong', 'rohtang-la-pass', 'kalpa', 'kinnaur', 'pahalgam', 'auli', 'munsiyari', 'munsyari', 'dharchula', 'chopta', 'sankri'];
switch ($state) {
    case 'Uttarakhand': $dir = in_array($route_slug, $kumaon, true) ? 'kumaon' : 'garhwal'; break;
    case 'Himachal Pradesh': $dir = 'himachal'; break;
    case 'Punjab': case 'Chandigarh': $dir = 'north'; break;
    case 'Jammu and Kashmir': $dir = 'jammu'; break;
    case 'Haryana': $dir = 'haryana'; break;
    case 'Rajasthan': case 'Gujarat': $dir = 'west'; break;
    case 'Madhya Pradesh': $dir = 'south'; break;
    default: $dir = in_array($route_slug, $ncr_braj, true) ? 'braj' : 'east';
}
if ($km >= 1000) {
    $route_text = 'A long-distance drive of about ' . $km . ' km from ' . $from . ' on the national highway and expressway network, usually covered over two days with a night halt on the way.';
} else {
    $last = $dir === 'kumaon' ? ($is_hill ? 'Kumaon hill roads' : 'local roads') : ($is_hill ? 'Garhwal hill roads' : 'local roads');
    $route_text = strtr($o['roads'][$dir], ['{P}' => $place, '{LAST}' => $last, '{THEN}' => $route_slug === 'jammu' ? '.' : ', then on to ' . $place . '.']);
}
$diff = $km - $delhi_km;
if ($diff <= -10) $vs_delhi = 'That is about ' . abs($diff) . ' km less than starting from central Delhi (about ' . $delhi_km . ' km), because ' . $from . ' is already on the ' . $short_place . ' side of the city.';
elseif ($diff >= 10) $vs_delhi = 'That is about ' . $diff . ' km more than starting from central Delhi (about ' . $delhi_km . ' km), as ' . $from . ' is on the far side of the city for this route.';
else $vs_delhi = 'That is about the same as starting from central Delhi (about ' . $delhi_km . ' km).';

if (in_array($route_slug, $char_dham, true)) $best_time = 'May–June and September–October. The shrine is open roughly from May to November and closes in winter; avoid the July–August monsoon.';
elseif (in_array($route_slug, $high_altitude, true)) $best_time = 'May/June to October, when the high roads are open. Heavy snow can close the route in winter.';
elseif ($is_hill) $best_time = 'March to June and September to November are the most pleasant. Winter brings snow at higher places; the July–August monsoon can cause landslides.';
else $best_time = 'October to March is the most comfortable. Summer afternoons (April–June) get very hot, so start early.';

$tip = $o['tip'];
if ($hours >= 12) $tip .= ' This is a long drive, so plan a night halt on the way and keep the driver well rested.';
elseif ($is_hill) $tip .= ' Hill roads are slow and winding, so keep a light jacket and motion-sickness tablets handy.';
elseif ($km <= 150) $tip .= ' It is an easy same-day trip and you can be back in ' . $from . ' the same evening.';
else $tip .= ' Tell us your stops in advance and the driver will plan the halts for your family.';

$attr_text = $attractions ? implode(', ', $attractions) : '';

// ---------------------------------------------------------------------------
// Fares (same rate card as the Delhi pages, on this city's distance)
// ---------------------------------------------------------------------------
$round_km = 2 * $km;
$vehicles = getFleetVehiclesPricing($round_km);
$days = max(1, (int) ceil(($round_km - 100) / 400));
$days_word = $days === 1 ? '1 day' : $days . ' days';
$trip_cost = [];
foreach ($FLEET_CONFIG as $key => $c) {
    $trip_cost[$key] = calculateTripPrice($round_km, $days, $c['base_price'], $c['extra_rate'], $c['daily_limit'])['finalPrice'];
}
$c7 = $FLEET_CONFIG['crysta_7'];
$c8 = $FLEET_CONFIG['crysta_8'];
$hy = $FLEET_CONFIG['hycross'];
$wa = function ($text) { return 'https://wa.me/917290885949?text=' . rawurlencode($text); };
$quote_link = function ($v, $d, $price) use ($wa, $from, $place) {
    return $wa('Hello, I want to book a ' . $v['name'] . ' from ' . $from . ' to ' . $place . ' for ' . $d . ' day(s). Total price: ₹' . number_format($price) . '. Please confirm availability.');
};

// ---------------------------------------------------------------------------
// Who books this trip
// ---------------------------------------------------------------------------
$hay = strtolower($attr_text . ' ' . $route_slug);
$has = function (array $words) use ($hay) { foreach ($words as $w) if (strpos($hay, $w) !== false) return true; return false; };
// A hill station with one temple on its list (e.g. Manali, Hadimba Temple) is still a hill trip; strong pilgrimage words win
if ($has(['national park', 'tiger', 'safari', 'wildlife', 'corbett'])) $trip_type = 'wildlife';
elseif (in_array($route_slug, $char_dham, true) || $has(['gurdwara', 'dargah', 'shrine', 'jyotirlinga', 'dham', 'sahib', 'balaji', 'shakti', 'holy', 'krishna', 'ganga', 'aarti', 'devi'])) $trip_type = 'pilgrimage';
elseif ($is_hill) $trip_type = 'hill';
elseif ($has(['temple', 'mandir', 'ghat'])) $trip_type = 'pilgrimage';
elseif ($has(['fort', 'palace', 'haveli', 'monument', 'mahal', 'lake'])) $trip_type = 'heritage';
else $trip_type = 'general';
$who = [
    'wildlife' => 'Families and friend groups from ' . $from . ' book the Innova Crysta for safari weekends. It drops you at the park gate and the resort, waits while you are on safari and has room for camera bags and luggage.',
    'pilgrimage' => 'Families from ' . $from . ', often with elders, book the Innova Crysta for darshan trips. The captain seats and the high seating position make the long drive easy for older passengers, and the driver plans the start time around aarti and darshan.',
    'hill' => 'Couples, families and friend groups from ' . $from . ' book the Innova Crysta for hill holidays and long weekends. It is strong on the climbs, steady on the bends and roomy enough for six or seven people with their bags.',
    'heritage' => 'Families and small groups from ' . $from . ' book the Innova Crysta for heritage trips, covering forts, palaces and old markets at their own pace with the car waiting at each stop.',
    'general' => 'From ' . $from . ', the Innova Crysta is booked for family functions, weddings, business visits and sightseeing. Tell us your plan and we will suggest the right car and start time.',
];

$pick_sample = array_slice($o['pickups'][array_keys($o['pickups'])[0]][1], 0, 6);
$faqs = [
    ['How far is ' . $place . ' from ' . $from . ' by road?', 'About ' . $km . ' km, which usually takes ' . $travel_time . ' by car with normal breaks. ' . $vs_delhi],
    ['Which route does the driver take from ' . $from . ' to ' . $place . '?', $route_text . ' The driver may change the road on the day to avoid traffic jams or road work.'],
    ['Where in ' . $from . ' can you pick us up?', 'Anywhere in ' . $o['long_name'] . ' – for example ' . implode(', ', $pick_sample) . '. We also pick up from metro stations, hotels, offices and the airport. Share the exact address when you book.'],
    ['How much does an Innova Crysta from ' . $from . ' to ' . $place . ' cost?', 'For a ' . $days_word . ' round trip (about ' . $round_km . ' km), a 7 seater Innova Crysta comes to about ' . $inr($trip_cost['crysta_7']) . ', an 8 seater about ' . $inr($trip_cost['crysta_8']) . ' and the luxury HyCross about ' . $inr($trip_cost['hycross']) . ', plus GST.'],
    ['Is the rate from ' . $from . ' different from Delhi?', 'No. The rate card is the same: ' . $inr($c7['base_price']) . '/day for the 7 seater, ' . $inr($c8['base_price']) . '/day for the 8 seater and ' . $inr($hy['base_price']) . '/day for the HyCross, each with ' . $c7['daily_limit'] . ' km a day included and ₹' . $c7['extra_rate'] . ', ₹' . $c8['extra_rate'] . ' and ₹' . $hy['extra_rate'] . ' per extra km. Only the distance changes: about ' . $km . ' km one way from ' . $from . ' against about ' . $delhi_km . ' km from Delhi.'],
    ['What time should we leave ' . $from . ' for ' . $place . '?', $tip],
];

// Other places from the same city: same state first, then closest distance
$cands = [];
foreach ($ncr_routes as $slug => $r) {
    if ($slug === $route_slug || !isset($r[5][$route_origin])) continue;
    $cands[$slug] = abs($r[5][$route_origin] - $km) + ($r[1] === $state ? 0 : 100000) + (in_array($slug, $ncr_indexed, true) ? 0 : 50);
}
asort($cands);
$nearby = [];
foreach (array_slice($cands, 0, 11, true) as $slug => $unused) $nearby[$route_origin . '-to-' . $slug . '.php'] = $from . ' to ' . $ncr_routes[$slug][0];
$nearby[$delhi_file] = 'Delhi to ' . $place;

// ---------------------------------------------------------------------------
// Head tags (printed by header.php)
// ---------------------------------------------------------------------------
$title = $from . ' to ' . $place . ' Innova Crysta – ' . $km . ' km Cab on Rent';
if (strlen($title) > 70) $title = $from . ' to ' . $short_place . ' Innova Crysta on Rent';
$page_seo = [
    'title' => $title,
    'description' => 'Book an Innova Crysta or HyCross from ' . $from . ' to ' . $place . ' (about ' . $km . ' km, ' . $travel_time . '). Pickup from ' . implode(', ', $o['hubs']) . ' or anywhere in ' . $from . '. 7 & 8 seater with driver.',
    'keywords' => strtolower($from . ' to ' . $short_place . ' innova crysta, ' . $from . ' to ' . $short_place . ' cab, innova crysta on rent in ' . $from . ', ' . $from . ' to ' . $short_place . ' taxi'),
];
$page_canonical = $site . $page_file;
if (!in_array($route_slug, $ncr_indexed, true)) $page_robots = 'noindex, follow';
$schema = [
    ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $site],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Destinations', 'item' => $site . 'destinations.php'],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $from . ' to ' . $place, 'item' => $page_canonical],
    ]],
    ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(function ($f) {
        return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]];
    }, $faqs)],
];
$page_head_extra = '    <meta property="og:title" content="' . $e($title) . '">' . "\n"
    . '    <meta property="og:description" content="' . $e($page_seo['description']) . '">' . "\n"
    . '    <meta property="og:url" content="' . $e($page_canonical) . '">' . "\n"
    . '    <meta property="og:type" content="website">' . "\n";
foreach ($schema as $s) $page_head_extra .= '    <script type="application/ld+json">' . json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
// Route page styles inline (like the Delhi route pages), so the site theme filter in header.php recolours them the same way
$page_head_extra .= "    <style>\n" . file_get_contents(__DIR__ . '/assets/ncr-route.css');
$hero_photo = null;
foreach (["images/blogs/delhi-to-$route_slug.jpg", "images/site/routes/$route_slug.jpg"] as $cand) {
    if (is_file(__DIR__ . '/' . $cand)) { $hero_photo = $cand; break; }
}
$page_head_extra .= "\nsection.hero{background:linear-gradient(180deg,rgba(8,20,36,.72),rgba(8,20,36,.88)),url('" . ($hero_photo ?: 'images/site/expressway-night.jpg') . "') center/cover no-repeat !important;}\n    </style>\n";

include 'header.php';
?>

<div class="breadcrumb">
    <div class="container">
        <a href="index.php"><i class="fas fa-home"></i> Home</a>
        <span class="sep">/</span>
        <a href="destinations.php">Destinations</a>
        <span class="sep">/</span>
        <span><?php echo $e($from . ' to ' . $place); ?></span>
    </div>
</div>

<section class="hero">
    <div class="container content">
        <div class="badge"><i class="fas fa-location-dot" style="color:#fbbf24;"></i> Pickup from <?php echo $e($o['long_name']); ?></div>
        <h1><i class="fas fa-taxi"></i><?php echo $e($from . ' to ' . $place); ?> Innova Crysta on Rent</h1>
        <div class="info">
            <span><i class="fas fa-route"></i> <?php echo $km; ?> km</span>
            <span><i class="fas fa-clock"></i> <?php echo $e($travel_time); ?></span>
            <span><i class="fas fa-car"></i> Innova Crysta &amp; HyCross</span>
            <span><i class="fas fa-map-marker-alt"></i> <?php echo $e($state); ?></span>
        </div>
    </div>
</section>

<section class="main">
    <div class="container">

        <div class="section-title"><i class="fas fa-car"></i> Choose Your Ride</div>
        <div class="vehicle-grid">
            <?php foreach ($vehicles as $v):
                $img = strpos($v['name'], '8 Seater') !== false ? 'images/crysta-2.jpg' : (strpos($v['name'], 'HyCross') !== false ? 'images/crysta-3.jpg' : 'images/crysta-1.jpg'); ?>
            <div class="vehicle-card <?php echo $v['recommended'] ? 'recommended' : ''; ?>">
                <?php if ($v['recommended']): ?><div class="badge-recommended">★ Recommended</div><?php endif; ?>
                <div class="car-image-wrap" style="width:100%;height:140px;border-radius:10px;overflow:hidden;margin-bottom:15px;box-shadow:0 4px 10px rgba(0,0,0,0.1);">
                    <img src="<?php echo $img; ?>" alt="<?php echo $e($v['name'] . ' from ' . $from . ' to ' . $place); ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
                </div>
                <div class="v-info">
                    <h4><?php echo $e($v['name']); ?></h4>
                    <div class="seats"><i class="fas fa-users"></i> <?php echo $e($v['seats']); ?></div>
                    <div class="price">₹<?php echo number_format($v['price_1day']); ?><small>/day</small></div>
                    <div class="base-label">Base Price: <span>₹<?php echo number_format($v['base_price']); ?></span></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <h2><i class="fas fa-info-circle"></i> <?php echo $e($from . ' to ' . $place); ?> by Innova Crysta</h2>
            <p><?php echo $e($o['intro']); ?></p>
            <p>By road, <strong><?php echo $e($place); ?></strong> is about <strong><?php echo $km; ?> km</strong> from <?php echo $e($from); ?>, usually <strong><?php echo $e($travel_time); ?></strong> by car. <?php echo $e($vs_delhi); ?></p>
            <p><?php echo $e($who[$trip_type]); ?></p>
            <?php if ($attr_text !== ''): ?><p>Popular places to cover on the trip: <?php echo $e($attr_text); ?>. The car stays with you, so local sightseeing is easy to add.</p><?php endif; ?>
        </div>

        <div class="card">
            <h2><i class="fas fa-rupee-sign"></i> Fare Details from <?php echo $e($from); ?></h2>
            <p style="color:#64748b;font-size:0.85rem;margin-bottom:12px;">
                <i class="fas fa-info-circle" style="color:#0d9488;"></i>
                One way: <strong><?php echo $km; ?> km</strong> • Round trip: <strong><?php echo $round_km; ?> km</strong> • Daily limit: <strong><?php echo (int) $c7['daily_limit']; ?> km</strong>
            </p>
            <div class="table-wrap">
                <table class="price-table">
                    <thead><tr><th>Vehicle</th><th>1 Day</th><th>2 Days</th><th>3 Days</th></tr></thead>
                    <tbody>
                        <?php foreach ($vehicles as $v): ?>
                        <tr class="<?php echo $v['recommended'] ? 'highlight' : ''; ?>">
                            <td class="vname"><i class="fas <?php echo $e($v['icon']); ?>"></i> <?php echo $e($v['name']); ?></td>
                            <?php foreach ([1 => 'price_1day', 2 => 'price_2day', 3 => 'price_3day'] as $d => $k): ?>
                            <td class="amount">
                                <a href="<?php echo $e($quote_link($v, $d, $v[$k])); ?>" target="_blank" rel="noopener noreferrer" class="whatsapp-link">
                                    ₹<?php echo number_format($v[$k]); ?> <i class="fab fa-whatsapp"></i><span class="hint">Quote</span>
                                </a>
                            </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="price-note">
                <i class="fas fa-info-circle"></i>
                <span>Round trip of <?php echo $round_km; ?> km • Base price includes <?php echo (int) $c7['daily_limit']; ?> km/day • Extra km at ₹<?php echo (int) $c7['extra_rate']; ?> / ₹<?php echo (int) $c8['extra_rate']; ?> / ₹<?php echo (int) $hy['extra_rate']; ?> per km • GST extra</span>
            </div>
        </div>

        <div class="card">
            <h2><i class="fas fa-route"></i> <?php echo $e($from . ' to ' . $place); ?> Route Guide</h2>
            <div class="route-facts">
                <div><strong><i class="fas fa-road"></i>Distance &amp; time</strong>About <?php echo $km; ?> km, usually <?php echo $e($travel_time); ?> depending on traffic and breaks.</div>
                <div><strong><i class="fas fa-route"></i>Best route</strong><?php echo $e($route_text); ?></div>
                <div><strong><i class="fas fa-map-location-dot"></i>Places to visit</strong><?php echo $e($attr_text !== '' ? $attr_text . '.' : 'Tell us your plans and we will cover the local temples, markets and sights in and around ' . $place . '.'); ?></div>
                <div><strong><i class="fas fa-calendar-days"></i>Best time to go</strong><?php echo $e($best_time); ?></div>
                <div><strong><i class="fas fa-lightbulb"></i>Travel tip</strong><?php echo $e($tip); ?></div>
            </div>
        </div>

        <div class="card">
            <h2><i class="fas fa-location-dot"></i> Innova Crysta Pickup Points in <?php echo $e($o['long_name']); ?></h2>
            <p>We pick you up from home, office, hotel, metro station or the airport. Popular pickup points in <?php echo $e($from); ?>:</p>
            <?php foreach ($o['pickups'] as $group => $g): ?>
            <div class="pick-group">
                <h3><i class="fas <?php echo $e($g[0]); ?>"></i><?php echo $e($group); ?></h3>
                <ul class="chip-list"><?php foreach ($g[1] as $pt): ?><li><?php echo $e($pt); ?></li><?php endforeach; ?></ul>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <h2><i class="fas fa-circle-question"></i> Frequently Asked Questions</h2>
            <?php foreach ($faqs as $f): ?>
            <div class="faq-item">
                <h3><?php echo $e($f[0]); ?></h3>
                <p><?php echo $e($f[1]); ?></p>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <h2><i class="fas fa-map-signs"></i> More Innova Crysta Routes from <?php echo $e($from); ?></h2>
            <ul class="chip-list">
                <?php foreach ($nearby as $file => $label): ?><li style="padding:0;border:0;background:none;"><a href="<?php echo $e($file); ?>"><?php echo $e($label); ?></a></li><?php endforeach; ?>
            </ul>
            <div class="btn-group">
                <a href="tel:+917290885949" class="btn btn-primary"><i class="fas fa-phone"></i> Call to Book</a>
                <a href="<?php echo $e($wa('Hello, I want to book an Innova Crysta from ' . $from . ' to ' . $place . '.')); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp Inquiry</a>
                <a href="contact.php" class="btn btn-outline"><i class="fas fa-envelope"></i> Contact Us</a>
            </div>
        </div>

        <a href="destinations.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to all destinations</a>
    </div>
</section>

<?php include 'seo_keywords.php'; ?>
<?php include 'footer.php'; ?>
</body>
