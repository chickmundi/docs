<?php
/**
 * Being found by Google and by AI assistants (ChatGPT, Perplexity, Gemini, Claude):
 *  - the store as a "GroceryStore" (address, map position, hours, phone, delivery area) and
 *    the site search, as schema.org JSON-LD;
 *  - meta descriptions and link previews (Open Graph) for the home page, categories and pages;
 *  - the seller on WooCommerce's own product data;
 *  - /llms.txt: a plain summary of the store for AI assistants.
 * Everything comes from Chick Commerce settings and the real catalogue. Skipped when an SEO
 * plugin (Yoast, Rank Math, All in One SEO) already writes descriptions.
 */
defined('ABSPATH') || exit;

function chk_seo_plugin_active(): bool
{
    return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION');
}

function chk_seo_clip(string $text, int $max = 158): string
{
    $text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(html_entity_decode($text, ENT_QUOTES))));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');
    return rtrim($space > 80 ? mb_substr($cut, 0, $space) : $cut, " ,;:.-") . '…';
}

/** Opening hours as schema.org OpeningHoursSpecification entries. */
function chk_seo_hours(): array
{
    $names = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $out = [];
    foreach ((array) chk_setting('hours') as $d => $h) {
        if (!isset($names[(int) $d]) || !empty($h['closed']) || empty($h['open']) || empty($h['close'])) {
            continue;
        }
        $out[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/' . $names[(int) $d], 'opens' => $h['open'], 'closes' => $h['close']];
    }
    return $out;
}

function chk_seo_store_schema(): array
{
    $s = chk_setting('store');
    $home = home_url('/');
    $logo = chk_logo_url();
    $d = chk_setting('delivery');
    $store = [
        '@type' => ['grocery' => 'GroceryStore', 'restaurant' => 'Restaurant', 'retail' => 'Store'][$s['type'] ?? ''] ?? 'LocalBusiness',
        '@id' => untrailingslashit((string) get_option('home')) . '/#store',
        'name' => chk_store_name(),
        'description' => chk_store_summary(chk_is_en()),
        'url' => $home,
        'telephone' => $s['phone'],
        'email' => $s['email'],
        'priceRange' => '$$',
        'currenciesAccepted' => 'CAD',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s['street'], 'addressLocality' => $s['city'], 'addressRegion' => $s['region'], 'postalCode' => $s['postal_code'], 'addressCountry' => 'CA'],
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => (float) $s['lat'], 'longitude' => (float) $s['lon']],
        'openingHoursSpecification' => chk_seo_hours(),
        'sameAs' => array_values(array_filter([$s['facebook'] ?? '', $s['instagram'] ?? ''])),
        'knowsLanguage' => ['fr-CA', 'en-CA'],
    ];
    if ($logo) {
        $store['logo'] = $logo;
        $store['image'] = [$logo];
    }
    if (!empty($d['enabled'])) {
        $store['areaServed'] = ['@type' => 'GeoCircle', 'geoMidpoint' => $store['geo'], 'geoRadius' => (int) round((float) $d['max_km'] * 1000)];
    }
    return $store;
}

// ---------------------------------------------------------------- <head>

add_action('wp_head', function () {
    if (is_admin() || is_feed()) {
        return;
    }
    $graph = [chk_seo_store_schema()];
    if (is_front_page()) {
        $graph[] = [
            '@type' => 'WebSite',
            '@id' => untrailingslashit((string) get_option('home')) . '/#website',
            'url' => home_url('/'),
            'name' => chk_store_name(),
            'inLanguage' => chk_is_en() ? 'en-CA' : 'fr-CA',
            'publisher' => ['@id' => untrailingslashit((string) get_option('home')) . '/#store'],
            'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => add_query_arg(['post_type' => 'product'], home_url('/')) . '&s={search_term_string}'], 'query-input' => 'required name=search_term_string'],
        ];
    }
    echo "\n<script type=\"application/ld+json\">" . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";

    if (chk_seo_plugin_active()) {
        return;
    }
    $en = chk_is_en();
    $desc = '';
    $img = '';
    $type = 'website';
    if (is_front_page()) {
        $desc = chk_store_summary($en);
    } elseif (function_exists('is_product_category') && (is_product_category() || is_product_tag())) {
        $t = get_queried_object();
        if ($t instanceof WP_Term) {
            $n = function_exists('chk_category_count') ? chk_category_count($t) : (int) $t->count;
            $desc = trim((string) term_description($t)) !== '' ? (string) term_description($t) : sprintf($en ? '%1$s at %3$s: %2$d products.' : '%1$s chez %3$s : %2$d produits.', $t->name, $n, chk_store_name()) . (chk_service_line($en) !== '' ? ' ' . ucfirst(chk_service_line($en)) . '.' : '');
            $thumb = (int) get_term_meta($t->term_id, 'thumbnail_id', true);
            $img = $thumb ? (string) wp_get_attachment_image_url($thumb, 'large') : '';
        }
    } elseif (is_singular() && !(function_exists('is_product') && is_product())) {
        $post = get_queried_object();
        if ($post instanceof WP_Post) {
            $desc = has_excerpt($post) ? $post->post_excerpt : strip_shortcodes((string) $post->post_content);
            $type = 'article';
            $img = (string) get_the_post_thumbnail_url($post, 'large');
        }
    } elseif (function_exists('is_product') && is_product()) {
        $p = wc_get_product(get_queried_object_id());
        if ($p) {
            $desc = $p->get_short_description() ?: $p->get_description();
            if ($desc === '') {
                $desc = sprintf($en ? '%s at %s.' : '%s chez %s.', $p->get_name(), chk_store_name()) . (chk_service_line($en) !== '' ? ' ' . ucfirst(chk_service_line($en)) . '.' : '');
            }
        }
    } elseif (function_exists('is_shop') && is_shop()) {
        $desc = ($en ? 'All our products online at ' : 'Tous nos produits en ligne chez ') . chk_store_name() . '.' . (chk_service_line($en) !== '' ? ' ' . ucfirst(chk_service_line($en)) . '.' : '');
    }
    $desc = chk_seo_clip((string) $desc);
    if ($desc !== '') {
        echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    }
    // Product pages get their own link-preview tags from the theme.
    if ((function_exists('is_product') && is_product()) || $desc === '') {
        return;
    }
    $title = wp_get_document_title();
    // Pages without their own image (home, shop, categories…) show a photo of the store in link previews (WhatsApp, Facebook…).
    $shop_photo = !$img && is_readable(CHK_DIR . 'assets/og-boutique.jpg');
    $img = $img ?: ($shop_photo ? CHK_URL . 'assets/og-boutique.jpg?v=' . CHK_VERSION : (string) (get_site_icon_url(512) ?: ''));
    echo '<meta property="og:type" content="' . esc_attr($type) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr((string) chk_setting('store', 'name')) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url(chk_switch_url(chk_lang())) . '">' . "\n";
    echo '<meta property="og:locale" content="' . ($en ? 'en_CA' : 'fr_CA') . '">' . "\n";
    if ($img) {
        echo '<meta property="og:image" content="' . esc_url($img) . '">' . "\n";
        if ($shop_photo) {
            echo '<meta property="og:image:width" content="1200">' . "\n" . '<meta property="og:image:height" content="630">' . "\n";
            echo '<meta property="og:image:alt" content="' . esc_attr(chk_store_name()) . '">' . "\n";
        }
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    }
}, 4);

// The store as the seller on WooCommerce's own product data.
add_filter('woocommerce_structured_data_product', function ($markup) {
    if (!is_array($markup)) {
        return $markup;
    }
    if (isset($markup['offers']) && is_array($markup['offers'])) {
        foreach ($markup['offers'] as &$offer) {
            if (is_array($offer)) {
                $offer['seller'] = ['@id' => untrailingslashit((string) get_option('home')) . '/#store'];
            }
        }
        unset($offer);
    }
    return $markup;
});

// ---------------------------------------------------------------- /llms.txt

function chk_llms_txt(): string
{
    $s = chk_setting('store');
    $d = chk_setting('delivery');
    $home = untrailingslashit((string) get_option('home'));
    $days = ['', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
    $hours = [];
    $clock = function (string $t): string {
        [$h, $m] = array_map('intval', explode(':', $t . ':0'));
        return $m ? sprintf('%d h %02d', $h, $m) : sprintf('%d h', $h);
    };
    foreach ((array) chk_setting('hours') as $i => $h) {
        $hours[] = '- ' . ucfirst($days[(int) $i] ?? (string) $i) . ' : ' . (!empty($h['closed']) ? 'fermé' : $clock((string) $h['open']) . ' – ' . $clock((string) $h['close']));
    }
    $money = fn($v) => html_entity_decode(wp_strip_all_tags(wc_price((float) $v)));
    $tiers = [];
    foreach ((array) ($d['tiers'] ?? []) as $t) {
        $tiers[] = sprintf('- De %s à %s km : %s', rtrim(rtrim(number_format((float) $t['from_km'], 1, ',', ''), '0'), ','), rtrim(rtrim(number_format((float) $t['to_km'], 1, ',', ''), '0'), ','), $money($t['fee']));
    }
    $cats = [];
    foreach (function_exists('chk_top_categories') ? chk_top_categories() : [] as $c) {
        $n = function_exists('chk_category_count') ? chk_category_count($c) : (int) $c->count;
        if ($n > 0 && !in_array($c->slug, ['autres', 'tout'], true)) {
            $cats[] = sprintf('- [%s](%s) : %d produits', $c->name, $home . '/fr/product-category/' . $c->slug . '/', $n);
        }
    }
    $page = fn(string $slug) => $home . '/fr/' . $slug . '/';
    $L = [
        '# ' . chk_store_name(),
        '',
        '> ' . chk_store_summary(false) . ' Site en français et en anglais (/fr/, /en/).',
        '',
        '## Magasin',
        '',
        '- Adresse : ' . $s['street'] . ', ' . $s['city'] . ', ' . $s['region'] . ' ' . $s['postal_code'] . ', Canada',
        '- Téléphone : ' . $s['phone'],
        '- WhatsApp : ' . ($s['whatsapp_display'] ?? ''),
        '- Courriel : ' . $s['email'],
        '',
        '## Heures d’ouverture',
        '',
        ...$hours,
        '',
        '## Livraison et cueillette',
        '',
        !empty($d['enabled']) ? sprintf('Livraison jusqu’à %s km du magasin, prix selon la distance par la route :', rtrim(rtrim(number_format((float) $d['max_km'], 1, ',', ''), '0'), ',')) : 'Livraison : non disponible pour le moment.',
        ...$tiers,
        !empty($d['enabled']) ? sprintf('- Livraison gratuite dès %s d’achats (jusqu’à %s km)', $money($d['free_min_subtotal']), $d['free_radius_km']) : '',
        '- Cueillette gratuite en magasin, à une heure choisie selon les heures d’ouverture',
        '- Paiement à la livraison ou au retrait possible ; commande possible aussi par WhatsApp',
        '',
        '## Rayons',
        '',
        ...$cats,
        '',
        '## Pages utiles',
        '',
        '- [Boutique](' . $page('boutique') . ') : tous les produits',
        '- [Promotions](' . $page(get_option('chk_promotions_page') ? (string) get_post_field('post_name', (int) get_option('chk_promotions_page')) : 'promotions') . ') : produits en promotion et offres en cours',
        '- [Livraison et cueillette](' . $page('livraison') . ') : zones, prix et vérification d’adresse',
        '- [Contact](' . $page('contact') . ')',
        '- [À propos](' . $page('a-propos') . ')',
        '- [English version](' . $home . '/en/)',
        '',
    ];
    return implode("\n", array_filter($L, fn($l) => $l !== null)) . "\n";
}

add_action('init', function () {
    $path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (untrailingslashit($path) !== chk_home_path() . '/llms.txt' || !function_exists('wc_price')) {
        return;
    }
    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    header('X-Robots-Tag: noindex');
    echo chk_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput -- plain text
    exit;
}, 0);

// Hostinger Tools writes a static /llms.txt (only blog posts). Write ours in its place, and keep
// it current (hourly, and after settings or products change); the request handler above serves
// it on hosts without a static file.
function chk_llms_write(): void
{
    $file = ABSPATH . 'llms.txt';
    $content = chk_llms_txt();
    if ((!file_exists($file) && !is_writable(ABSPATH)) || (file_exists($file) && !is_writable($file))) {
        return;
    }
    if (!file_exists($file) || md5_file($file) !== md5($content)) {
        file_put_contents($file, $content); // phpcs:ignore WordPress.WP.AlternativeFunctions
    }
}
add_action('chk_llms_refresh', 'chk_llms_write');
add_action('init', function () {
    if (!wp_next_scheduled('chk_llms_refresh')) {
        wp_schedule_event(time() + 60, 'hourly', 'chk_llms_refresh');
    }
});
add_action('admin_init', function () {
    if (!get_transient('chk_llms_fresh') && current_user_can('manage_woocommerce')) {
        set_transient('chk_llms_fresh', 1, HOUR_IN_SECONDS);
        chk_llms_write();
    }
});
add_action('update_option_chk_store', 'chk_llms_write');
add_action('update_option_chk_hours', 'chk_llms_write');
add_action('update_option_chk_delivery', 'chk_llms_write');

// English image descriptions on /en/ pages.
add_filter('wp_get_attachment_image_attributes', function ($attr, $attachment) {
    if (function_exists('chk_is_en') && chk_is_en() && $attachment instanceof WP_Post) {
        $en = trim((string) get_post_meta($attachment->ID, '_chk_alt_en', true));
        if ($en !== '' && (!isset($attr['alt']) || $attr['alt'] !== '')) {
            $attr['alt'] = $en;
        }
    }
    return $attr;
}, 20, 2);

// English product name in the page title (browser tab, Google) on /en/.
add_filter('document_title_parts', function ($parts) {
    if (function_exists('chk_is_en') && chk_is_en() && function_exists('is_product') && is_product()) {
        $en = function_exists('chk_en_meta') ? chk_en_meta((int) get_queried_object_id(), 'title') : '';
        if ($en !== '') {
            $parts['title'] = $en;
        }
    }
    return $parts;
});

// ---------------------------------------------------------------- Sitemap for Google (/wp-sitemap.xml)

// Final addresses with the language (/fr/…), so Google never has to follow a redirect.
/** Address of a page in a language, including the homepage (/fr/, /en/). */
function chk_sitemap_url(string $url, string $lang): string
{
    $home = untrailingslashit((string) get_option('home'));
    return untrailingslashit($url) === $home ? $home . '/' . $lang . '/' : chk_prefix_url($url, $lang);
}
add_filter('wp_sitemaps_posts_entry', fn($e) => ['loc' => chk_sitemap_url($e['loc'], 'fr')] + $e, 20);
add_filter('wp_sitemaps_posts_show_on_front_entry', fn($e) => ['loc' => chk_sitemap_url($e['loc'], 'fr')] + $e, 20); // homepage: /fr/
add_filter('wp_sitemaps_taxonomies_entry', fn($e) => ['loc' => chk_prefix_url($e['loc'], 'fr')] + $e, 20);

// Only pages worth finding on Google.
add_filter('wp_sitemaps_add_provider', fn($provider, $name) => $name === 'users' ? false : $provider, 10, 2);
add_filter('wp_sitemaps_post_types', function ($types) {
    unset($types['post'], $types['attachment']);
    return $types;
});
add_filter('wp_sitemaps_taxonomies', function ($tax) {
    unset($tax['category'], $tax['post_tag'], $tax['post_format'], $tax['product_tag']); // tag pages: near-copies of categories
    return $tax;
});
function chk_sitemap_excluded_pages(): array
{
    $ids = [];
    foreach (['cart', 'checkout', 'myaccount'] as $p) {
        $ids[] = (int) wc_get_page_id($p);
    }
    $wish = get_page_by_path('ma-liste');
    if ($wish) {
        $ids[] = (int) $wish->ID;
    }
    return array_values(array_filter($ids, fn($i) => $i > 0));
}
add_filter('wp_sitemaps_posts_query_args', function ($args, $type) {
    if ($type === 'page') {
        $args['post__not_in'] = array_merge((array) ($args['post__not_in'] ?? []), chk_sitemap_excluded_pages());
    }
    if ($type === 'product') {
        $args['tax_query'] = [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => ['exclude-from-catalog', 'exclude-from-search'], 'operator' => 'NOT IN']];
    }
    return $args;
}, 10, 2);

// English versions (/en/…) in their own sitemap: products, categories and pages.
add_action('init', function () {
    if (!class_exists('WP_Sitemaps_Provider')) {
        return;
    }
    class CHK_Sitemap_English extends WP_Sitemaps_Provider
    {
        public function __construct()
        {
            $this->name = 'en';
            $this->object_type = 'en';
        }
        public function get_object_subtypes()
        {
            return ['product' => (object) ['name' => 'product'], 'page' => (object) ['name' => 'page'], 'product_cat' => (object) ['name' => 'product_cat']];
        }
        public function get_url_list($page_num, $subtype = '')
        {
            $per = wp_sitemaps_get_max_urls($this->object_type);
            $out = [];
            if ($subtype === 'product_cat') {
                $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => $per, 'offset' => ($page_num - 1) * $per]);
                foreach (is_array($terms) ? $terms : [] as $t) {
                    $out[] = ['loc' => chk_prefix_url(get_term_link($t), 'en')];
                }
                return $out;
            }
            $q = new WP_Query(['post_type' => $subtype === 'page' ? 'page' : 'product', 'post_status' => 'publish', 'posts_per_page' => $per, 'paged' => $page_num, 'fields' => 'ids', 'no_found_rows' => true, 'orderby' => 'ID', 'order' => 'ASC',
                'post__not_in' => $subtype === 'page' ? chk_sitemap_excluded_pages() : [],
                'tax_query' => $subtype === 'page' ? [] : [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => ['exclude-from-catalog', 'exclude-from-search'], 'operator' => 'NOT IN']]]);
            if ($subtype === 'page' && $page_num === 1) {
                $out[] = ['loc' => chk_sitemap_url((string) home_url('/'), 'en')]; // homepage: /en/
            }
            foreach ($q->posts as $id) {
                $out[] = ['loc' => chk_sitemap_url((string) get_permalink($id), 'en'), 'lastmod' => get_post_modified_time('c', true, $id)];
            }
            return $out;
        }
        public function get_max_num_pages($subtype = '')
        {
            $per = wp_sitemaps_get_max_urls($this->object_type);
            if ($subtype === 'product_cat') {
                return (int) ceil(wp_count_terms(['taxonomy' => 'product_cat', 'hide_empty' => true]) / $per);
            }
            return (int) ceil((int) wp_count_posts($subtype === 'page' ? 'page' : 'product')->publish / $per);
        }
    }
    wp_register_sitemap_provider('en', new CHK_Sitemap_English());
}, 20);

// Canonical address for the homepage, shop and category pages (sorting/filter parameters removed).
add_action('wp_head', function () {
    if (is_singular() || is_search() || is_404() || defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')) {
        return; // WordPress already prints it on single pages
    }
    $url = '';
    if (is_front_page()) {
        $url = home_url('/');
    } elseif (function_exists('is_product_taxonomy') && (is_product_taxonomy() || is_shop())) {
        $url = is_shop() ? get_permalink(wc_get_page_id('shop')) : get_term_link(get_queried_object());
        $paged = (int) get_query_var('paged');
        if ($paged > 1 && !is_wp_error($url)) {
            $url = trailingslashit($url) . 'page/' . $paged . '/';
        }
    }
    if ($url && !is_wp_error($url)) {
        echo '<link rel="canonical" href="' . esc_url(chk_sitemap_url((string) $url, chk_lang())) . '" />' . "\n";
    }
}, 2);

// Product tag pages (~800) repeat the categories: Google should follow their links but not list them.
add_filter('wp_robots', function ($robots) {
    if (function_exists('is_product_tag') && is_product_tag()) {
        $robots['noindex'] = true;
        $robots['follow'] = true;
        unset($robots['max-image-preview']);
    }
    return $robots;
});
