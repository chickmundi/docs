<?php
/**
 * Speed: self-hosted fonts, minified files, scripts out of the way, HTML fragment cache.
 */
defined('ABSPATH') || exit;

// ---------- Fragment cache (homepage sections, category menus) ----------

/** Cache "version": changes whenever products, prices, stock, promotions or settings change. */
function chst_cache_ver(): string
{
    return (string) get_option('chst_cache_ver', '1');
}

function chst_cache_flush(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    update_option('chst_cache_ver', (string) time(), true);
}

foreach (['save_post_product', 'woocommerce_update_product', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock',
    'woocommerce_product_set_stock_status', 'woocommerce_scheduled_sales', 'edited_product_cat', 'created_product_cat',
    'delete_product_cat', 'chk_promo_switch', 'trashed_post', 'switch_theme'] as $hook) {
    add_action($hook, 'chst_cache_flush');
}
add_action('updated_option', function ($name) {
    if (str_starts_with($name, 'chk_') && !preg_match('/^chk_(fbt_|llms|push_|report_|content_|rem_|ai_|vapid|tax_)/', $name) || in_array($name, ['woocommerce_currency', 'woocommerce_price_num_decimals'], true)) {
        chst_cache_flush();
    }
});

/**
 * Print a piece of HTML from the cache, or build it with $render and keep it 15 minutes.
 * Only for visitors who are not logged in (what they see is the same for everyone).
 * Icons used inside are remembered too, so the icon sprite still includes them.
 */
function chst_cached(string $name, callable $render, int $ttl = 15 * MINUTE_IN_SECONDS): void
{
    if (is_user_logged_in() || is_customize_preview() || isset($_GET['nocache'])) { // phpcs:ignore WordPress.Security.NonceVerification
        $render();
        return;
    }
    $wa = function_exists('chk_wa_allowed') && chk_wa_allowed() ? 'wa' : 'nowa'; // WhatsApp links only for visitors in Canada
    $key = 'chst_frag_' . md5($name . '|' . chk_lang() . '|' . chst_cache_ver() . '|' . CHST_VERSION . '|' . $wa);
    $hit = get_transient($key);
    if (is_array($hit) && isset($hit['html'])) {
        echo '<!-- chk-cache: hit -->';
        foreach ((array) $hit['icons'] as $i) {
            $GLOBALS['chk_icons_used'][$i] = true;
        }
        echo $hit['html']; // phpcs:ignore WordPress.Security.EscapeOutput
        return;
    }
    $before = array_keys($GLOBALS['chk_icons_used'] ?? []);
    $GLOBALS['chk_icons_used'] = [];
    ob_start();
    $render();
    $html = (string) ob_get_clean();
    $icons = array_keys($GLOBALS['chk_icons_used']);
    foreach ($before as $i) {
        $GLOBALS['chk_icons_used'][$i] = true;
    }
    set_transient($key, ['html' => $html, 'icons' => $icons], $ttl);
    echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
}

// ---------- Fonts: served from the site, preloaded, no Google request ----------

add_action('wp_head', function () {
    $css = (string) @file_get_contents(CHST_DIR . '/assets/fonts.css'); // phpcs:ignore
    if ($css === '') {
        return;
    }
    $base = CHST_URL . '/assets/';
    $brand = function_exists('chk_brand') ? chk_brand() : ['uses_fraunces' => true, 'uses_jakarta' => true];
    // Only the fonts the brand uses are declared and preloaded.
    $blocks = preg_split('/(?=\/\*[^*]*\*\/\s*@font-face)/', $css);
    $css = implode('', array_filter($blocks, fn($b) => (!str_contains($b, "'Fraunces'") || $brand['uses_fraunces']) && (!str_contains($b, "'Plus Jakarta Sans'") || $brand['uses_jakarta'])));
    $prefixes = array_filter(['plus-jakarta-sans-normal-latin-' => $brand['uses_jakarta'], 'fraunces-normal-latin-' => $brand['uses_fraunces']]);
    foreach (array_keys($prefixes) as $prefix) { // latin only: the -ext files load if needed
        foreach ((array) glob(CHST_DIR . '/assets/fonts/' . $prefix . '[0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f].woff2') as $f) {
            printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($base . 'fonts/' . basename($f)));
        }
    }
    echo '<style id="chk-fonts">' . str_replace("url(fonts/", 'url(' . esc_url($base) . 'fonts/', preg_replace('/\s+/', ' ', $css)) . "</style>\n"; // phpcs:ignore
}, 2);

// ---------- Brand: the store's colours and fonts (Chick Commerce > Paramètres > Marque) ----------

add_action('wp_head', function () {
    if (!function_exists('chk_brand')) {
        return;
    }
    $b = chk_brand();
    $out = '';
    foreach ($b['vars'] as $k => $v) {
        $out .= $k . ':' . $v . ';';
    }
    $out .= '--font-display:' . $b['font_display'] . ';--font-head:' . $b['font_body'] . ';--font-body:' . $b['font_body'] . ';';
    echo '<style id="chk-brand">:root:root{' . wp_strip_all_tags($out) . "}</style>\n"; // phpcs:ignore
}, 3);

// ---------- Minified files when present (built by build.sh) ----------

add_filter('style_loader_src', fn($src, $handle) => chst_min_src($src, $handle), 10, 2);
add_filter('script_loader_src', fn($src, $handle) => chst_min_src($src, $handle), 10, 2);
function chst_min_src($src, $handle)
{
    if ($handle !== 'chk' || !is_string($src)) {
        return $src;
    }
    static $map = null;
    if ($map === null) {
        // build.sh records the source each minified file was made from; a stale one is never used.
        $map = (array) json_decode((string) @file_get_contents(CHST_DIR . '/assets/min.json'), true); // phpcs:ignore
    }
    foreach (['theme.css' => 'theme.min.css', 'theme.js' => 'theme.min.js'] as $from => $to) {
        if (str_contains($src, '/assets/' . $from) && isset($map[$from]) && is_readable(CHST_DIR . '/assets/' . $to)
            && $map[$from] === md5_file(CHST_DIR . '/assets/' . $from)) {
            return str_replace('/assets/' . $from, '/assets/' . $to, $src);
        }
    }
    return $src;
}

// ---------- jQuery: at the end of the page, without jquery-migrate (front end only) ----------

add_action('wp_enqueue_scripts', function () {
    $s = wp_scripts();
    if (isset($s->registered['jquery'])) {
        $s->registered['jquery']->deps = array_values(array_diff($s->registered['jquery']->deps, ['jquery-migrate']));
    }
}, 1);

// Every script that needs jQuery (WooCommerce's gallery, add to cart…) goes to the end of the page
// with it, so nothing blocks the first paint. Inline jQuery code is printed after them, as before.
add_action('wp_enqueue_scripts', function () {
    if (is_admin()) {
        return;
    }
    $s = wp_scripts();
    $needs = function (string $h, array $seen = []) use (&$needs, $s): bool {
        if (in_array($h, ['jquery', 'jquery-core'], true)) {
            return true;
        }
        if (isset($seen[$h]) || !isset($s->registered[$h])) {
            return false;
        }
        $seen[$h] = true;
        foreach ($s->registered[$h]->deps as $d) {
            if ($needs($d, $seen)) {
                return true;
            }
        }
        return false;
    };
    $all = ['jquery', 'jquery-core'];
    foreach ($s->queue as $h) {
        $stack = [$h];
        while ($stack) {
            $x = array_pop($stack);
            if (in_array($x, $all, true) || !isset($s->registered[$x])) {
                continue;
            }
            if ($needs($x)) {
                $all[] = $x;
            }
            $stack = array_merge($stack, $s->registered[$x]->deps);
        }
    }
    foreach ($all as $h) {
        $s->add_data($h, 'group', 1);
    }
}, 9999);

// ---------- Product page: the main photo is the largest element, load it first ----------

add_filter('woocommerce_gallery_image_html_attachment_image_params', function ($params, $id, $size, $main) {
    if ($main) {
        $params['fetchpriority'] = 'high';
        $params['loading'] = 'eager';
        $params['decoding'] = 'async';
    }
    return $params;
}, 10, 4);

// ---------- Browser cache: photos, fonts, styles and scripts kept a year (theme files are versioned) ----------
add_action('init', function () {
    if (get_option('chst_htaccess_cache') === '1') {
        return;
    }
    if (!function_exists('insert_with_markers')) {
        require_once ABSPATH . 'wp-admin/includes/misc.php';
    }
    $file = ABSPATH . '.htaccess';
    if (!is_writable($file)) {
        return;
    }
    $rules = [
        '<IfModule mod_expires.c>',
        'ExpiresActive On',
        'ExpiresByType image/webp "access plus 1 year"',
        'ExpiresByType image/avif "access plus 1 year"',
        'ExpiresByType image/jpeg "access plus 1 year"',
        'ExpiresByType image/png "access plus 1 year"',
        'ExpiresByType image/gif "access plus 1 year"',
        'ExpiresByType image/svg+xml "access plus 1 year"',
        'ExpiresByType font/woff2 "access plus 1 year"',
        'ExpiresByType text/css "access plus 1 year"',
        'ExpiresByType application/javascript "access plus 1 year"',
        'ExpiresByType text/javascript "access plus 1 year"',
        '</IfModule>',
        '<IfModule mod_headers.c>',
        '<FilesMatch "\\.(webp|avif|jpe?g|png|gif|svg|ico|woff2|css|js)$">',
        'Header set Cache-Control "public, max-age=31536000"',
        '</FilesMatch>',
        '</IfModule>',
    ];
    if (insert_with_markers($file, 'CHK browser cache', $rules)) {
        update_option('chst_htaccess_cache', '1', true);
    }
}, 20);
