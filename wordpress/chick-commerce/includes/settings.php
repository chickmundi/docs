<?php
/**
 * Store settings (one option per group), with the store's real defaults.
 */
defined('ABSPATH') || exit;

function chk_default_settings(): array
{
    return [
        'store' => [
            // Store details: filled in by the owner (Chick Commerce > Paramètres > Commerce).
            'name' => '',
            'type' => 'grocery', // grocery | restaurant | retail | showcase (see chk_store_types())
            'tagline_fr' => '',  // e.g. « épicerie fine » (used in share and AI texts)
            'tagline_en' => '',
            'phone' => '',
            'email' => '',
            'whatsapp' => '',
            'whatsapp_display' => '',
            'street' => '',
            'city' => '',
            'region' => 'QC',
            'postal_code' => '',
            'lat' => 0,
            'lon' => 0,
            'facebook' => '',
            'instagram' => '',
            'live_domain' => '',
            'modules' => null, // null = the store type's modules; otherwise the owner's own list // the store's real address (e.g. mystore.com): search engines are allowed only there
            'coupons_enabled' => false,
            // WhatsApp orders not confirmed within this many hours are cancelled (0 = never).
            'wa_expire_hours' => 48,
        ],
        // Store opening hours (not delivery hours). 1 = Monday ... 7 = Sunday.
        'hours' => [
            1 => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            2 => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            3 => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            4 => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            5 => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            6 => ['open' => '10:00', 'close' => '17:00', 'closed' => false],
            7 => ['open' => '10:00', 'close' => '17:00', 'closed' => true],
        ],
        'delivery' => [
            'enabled' => false,
            'days' => [1, 2, 3, 4, 5, 6],
            'start' => '10:00',
            'end' => '18:00',
            'distance_method' => 'road', // road | straight_line | manual
            'straight_line_factor' => 1.3,
            'max_km' => 10,
            'tiers' => [
                ['from_km' => 0, 'to_km' => 5, 'fee' => 5],
                ['from_km' => 5, 'to_km' => 10, 'fee' => 8],
            ],
            'free_min_subtotal' => 0, // 0 = no free delivery
            'free_radius_km' => 0,
            'prep_minutes' => 60,
            'eta_fr' => '',
            'eta_en' => '',
            'instructions_fr' => '',
            'instructions_en' => '',
        ],
        'pickup' => [
            'enabled' => true,
            'prep_minutes' => 45,
            'use_store_hours' => true,
            'slots_enabled' => true,
            'slot_minutes' => 60,
            'days_ahead' => 4,
            'slot_capacity' => 0,
            'instructions_fr' => 'Présentez votre numéro de commande à la caisse.',
            'instructions_en' => 'Show your order number at the counter.',
        ],
        // Homepage: hero text, banners and the order of the sections (Chick Commerce > Paramètres > Page d'accueil).
        // Empty texts are replaced by the store-type preset (chk_store_types()).
        'home' => [
            'hero_eyebrow_fr' => '',
            'hero_eyebrow_en' => '',
            'hero_title_fr' => '',
            'hero_highlight_fr' => '',
            'hero_title_en' => '',
            'hero_highlight_en' => '',
            'hero_lead_fr' => '', // empty: automatic text with the number of products
            'hero_lead_en' => '',
            'hero_rotate_fr' => '',
            'hero_rotate_en' => '',
            'hero_slogan_fr' => '',
            'hero_slogan_en' => '',
            'newsletter_shortcode' => '', // e.g. the shortcode of a Hostinger Reach or Contact Form 7 form
            'banners' => [], // empty: three banners made from the three biggest categories
            'sections' => [
                ['type' => 'deals', 'on' => true],
                ['type' => 'categories', 'on' => true],
                ['type' => 'banners', 'on' => true],
                ['type' => 'popular', 'on' => true],
                ['type' => 'collections', 'on' => true],
                ['type' => 'community', 'on' => true],
                ['type' => 'trust', 'on' => true],
                ['type' => 'newsletter', 'on' => true],
            ],
            // "About us" texts (homepage block and À propos page).
            'about_fr' => '',
            'about_en' => '',
        ],
        'announcement' => [
            'enabled' => false,
            'text_fr' => '',
            'text_en' => '',
        ],
        // Brand: colours and fonts (Chick Commerce > Paramètres > Marque). Logo = Apparence > Personnaliser > Identité du site.
        'brand' => [
            'preset' => 'forest',
            'primary' => '',   // empty = the preset's colour
            'accent' => '',
            'gold' => '',
            'font_display' => 'fraunces',
            'font_body' => 'jakarta',
            'photos' => '',    // Media Library ids of store photos, comma separated
        ],
    ];
}

/** Store name: the setting, else the WordPress site title. */
function chk_store_name(): string
{
    $n = trim((string) chk_setting('store', 'name'));
    return $n !== '' ? $n : wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
}

/** Short description of the store in the visitor's language (e.g. « épicerie fine »), or ''. */
function chk_store_tagline(?bool $en = null): string
{
    $en ??= function_exists('chk_is_en') && chk_is_en();
    return trim((string) chk_setting('store', $en ? 'tagline_en' : 'tagline_fr'));
}

/** "Name, the African grocery in City" style label: name + tagline + city, whatever is filled in. */
function chk_store_label(?bool $en = null): string
{
    $en ??= function_exists('chk_is_en') && chk_is_en();
    $label = chk_store_name();
    $tag = chk_store_tagline($en);
    $city = trim((string) chk_setting('store', 'city'));
    if ($tag !== '') {
        $label .= $en ? ', the ' . $tag : ', ' . (preg_match('/^[aeiouéèêh]/iu', $tag) ? 'l’' : 'la ') . $tag;
        if ($city !== '') {
            $label .= ($en ? ' in ' : ' à ') . $city;
        }
    } elseif ($city !== '') {
        $label .= ($en ? ' in ' : ' à ') . $city;
    }
    return $label;
}

/** Street address on one line ("12 rue X, Ville"), or ''. */
function chk_store_address(bool $with_postal = false): string
{
    $s = chk_setting('store');
    $parts = array_filter([trim((string) $s['street']), trim((string) $s['city'])]);
    $line = implode(', ', $parts);
    if ($with_postal && $line !== '') {
        $line .= trim(' ' . ($s['region'] ?? '') . ' ' . ($s['postal_code'] ?? ''));
    }
    return $line;
}

/** Example phone number for form placeholders, from the store's area code when known. */
function chk_phone_example(): string
{
    $d = preg_replace('/\D/', '', (string) chk_setting('store', 'phone'));
    $area = strlen($d) >= 10 ? substr($d, -10, 3) : '514';
    return $area . ' 555-0123';
}

/** Store types: the homepage texts and modules a new store starts with. */
function chk_store_types(): array
{
    return [
        'grocery' => [
            'label' => 'Épicerie / marché',
            'modules' => ['promotions', 'flash', 'fbt', 'reminders', 'wagroup', 'rewards'],
            'eyebrow_fr' => 'Votre épicerie en ligne', 'eyebrow_en' => 'Your online grocery store',
            'title_fr' => 'Vos produits préférés,', 'highlight_fr' => 'livrés chez vous.',
            'title_en' => 'Your favourite products,', 'highlight_en' => 'delivered to your door.',
            'slogan_fr' => 'Commandez en ligne, livraison ou retrait en magasin.', 'slogan_en' => 'Order online, delivery or in-store pickup.',
        ],
        'restaurant' => [
            'label' => 'Restaurant / mets à emporter',
            'modules' => ['promotions', 'reminders', 'wagroup', 'rewards'],
            'eyebrow_fr' => 'Commandez en ligne', 'eyebrow_en' => 'Order online',
            'title_fr' => 'Vos plats préférés,', 'highlight_fr' => 'prêts quand vous l’êtes.',
            'title_en' => 'Your favourite dishes,', 'highlight_en' => 'ready when you are.',
            'slogan_fr' => 'Livraison ou à emporter, à l’heure de votre choix.', 'slogan_en' => 'Delivery or takeout, at the time you choose.',
        ],
        'retail' => [
            'label' => 'Boutique (autre commerce)',
            'modules' => ['promotions', 'flash', 'fbt', 'reminders', 'rewards'],
            'eyebrow_fr' => 'Boutique en ligne', 'eyebrow_en' => 'Online store',
            'title_fr' => 'Trouvez ce qu’il vous faut,', 'highlight_fr' => 'en quelques clics.',
            'title_en' => 'Find what you need,', 'highlight_en' => 'in a few clicks.',
            'slogan_fr' => 'Paiement sécurisé, livraison ou retrait.', 'slogan_en' => 'Secure payment, delivery or pickup.',
        ],
        'showcase' => [
            'label' => 'Site vitrine (sans boutique)',
            'modules' => [],
            'eyebrow_fr' => 'Bienvenue', 'eyebrow_en' => 'Welcome',
            'title_fr' => 'Votre partenaire,', 'highlight_fr' => 'près de chez vous.',
            'title_en' => 'Your partner,', 'highlight_en' => 'close to home.',
            'slogan_fr' => 'Contactez-nous pour en savoir plus.', 'slogan_en' => 'Contact us to learn more.',
        ],
    ];
}

/** The current store type's preset. */
function chk_store_type(): array
{
    $types = chk_store_types();
    $t = (string) chk_setting('store', 'type');
    return $types[$t] ?? $types['grocery'];
}

/** Get one settings group (merged over defaults), or one key in it: chk_setting('delivery', 'max_km'). */
if (!function_exists('chk_setting')) { // the theme may have declared a fallback (plugin activation)
    function chk_setting(string $group, ?string $key = null)
    {
        static $cache = [];
        if (!isset($cache[$group])) {
            $defaults = chk_default_settings()[$group] ?? [];
            $saved = get_option("chk_{$group}", []);
            $cache[$group] = is_array($saved) ? array_replace($defaults, $saved) : $defaults;
        }
        $values = $cache[$group];
        // Homepage texts left empty: the store type's preset.
        if ($group === 'home') {
            $t = chk_store_type();
            foreach (['eyebrow', 'title', 'highlight', 'slogan'] as $k) {
                foreach (['fr', 'en'] as $l) {
                    if (trim((string) ($values["hero_{$k}_{$l}"] ?? '')) === '') {
                        $values["hero_{$k}_{$l}"] = $t["{$k}_{$l}"] ?? '';
                    }
                }
            }
        }
        // The store's WhatsApp number is only shown to visitors in Canada (fewer spam messages).
        if ($group === 'store' && !chk_wa_allowed()) {
            $values['whatsapp'] = '';
            $values['whatsapp_display'] = '';
        }
        return $key === null ? $values : ($values[$key] ?? null);
    }
}

/** Country of the visitor ('CA', 'US'… or '' if unknown), from WooCommerce's geolocation. */
function chk_visitor_country(): string
{
    static $cc = null;
    if ($cc !== null) {
        return $cc;
    }
    $cc = '';
    // Staging only: ?chk_geo_test=CA lets us test both cases.
    if (!empty($_GET['chk_geo_test']) && str_contains((string) home_url(), 'staging.')) { // phpcs:ignore WordPress.Security.NonceVerification
        return $cc = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $_GET['chk_geo_test']), 0, 2)); // phpcs:ignore
    }
    // Remembered for 30 days in a signed cookie, so the lookup happens once per visitor.
    $c = (string) ($_COOKIE['chk_cc'] ?? '');
    if (preg_match('/^([A-Z]{2})\.([a-f0-9]{12})$/', $c, $m) && hash_equals(substr(hash_hmac('sha256', $m[1], wp_salt('nonce')), 0, 12), $m[2])) {
        return $cc = $m[1];
    }
    if (class_exists('WC_Geolocation')) {
        // Local MaxMind database when installed, otherwise WooCommerce's online lookup (cached a week per address).
        $geo = WC_Geolocation::geolocate_ip('', true, true);
        $cc = strtoupper((string) ($geo['country'] ?? ''));
    }
    if ($cc !== '' && !headers_sent()) {
        setcookie('chk_cc', $cc . '.' . substr(hash_hmac('sha256', $cc, wp_salt('nonce')), 0, 12), ['expires' => time() + 30 * DAY_IN_SECONDS, 'path' => COOKIEPATH ?: '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax']);
    }
    return $cc;
}

// Look the country up before the page starts (so the cookie can be set).
add_action('template_redirect', function () {
    if (!is_admin() && !(is_user_logged_in() && current_user_can('edit_shop_orders'))) {
        chk_visitor_country();
    }
}, 0);

/**
 * May this visitor see the store's WhatsApp number? Visitors in Canada, staff, background tasks,
 * and visitors whose country is unknown (so real customers are never blocked by mistake).
 */
function chk_wa_allowed(): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    if ((defined('WP_CLI') && WP_CLI) || wp_doing_cron() || !did_action('init') || (is_admin() && !wp_doing_ajax())) {
        return true; // not cached: too early to know who is visiting
    }
    if (is_user_logged_in() && current_user_can('edit_shop_orders')) {
        return $ok = true;
    }
    $cc = chk_visitor_country();
    return $ok = (bool) apply_filters('chk_wa_allowed', $cc === '' || in_array($cc, ['CA'], true), $cc);
}

/** Canadian mobile/landline numbers only (+1 with a Canadian area code). */
function chk_phone_canadian(string $digits): bool
{
    static $areas = [204, 226, 236, 249, 250, 257, 263, 289, 306, 343, 354, 365, 367, 368, 382, 387, 403, 416, 418, 428, 431, 437, 438, 450, 460, 468, 474, 506, 514, 519, 548, 579, 581, 584, 587, 604, 613, 639, 647, 672, 683, 705, 709, 742, 753, 778, 780, 782, 807, 819, 825, 867, 873, 879, 902, 905, 942];
    return strlen($digits) === 11 && $digits[0] === '1' && in_array((int) substr($digits, 1, 3), $areas, true);
}

function chk_settings_install_defaults(): void
{
    foreach (chk_default_settings() as $group => $values) {
        if (get_option("chk_{$group}", null) === null) {
            add_option("chk_{$group}", $values, '', true);
        }
    }
}

/** URL of the store logo (Apparence > Personnaliser > Identité du site), else the site icon, else ''. */
function chk_logo_url(): string
{
    $id = (int) get_theme_mod('custom_logo');
    $url = $id ? wp_get_attachment_image_url($id, 'full') : '';
    return (string) ($url ?: get_site_icon_url(512));
}

/** "Delivery in City (free from 99 $) or free in-store pickup" from the settings ('' when neither is on). */
function chk_service_line(bool $en): string
{
    $city = trim((string) chk_setting('store', 'city'));
    $deliv = chk_setting('delivery');
    $parts = [];
    if (!empty($deliv['enabled'])) {
        $free = (float) $deliv['free_min_subtotal'];
        $money = $free > 0 ? html_entity_decode(wp_strip_all_tags(function_exists('wc_price') ? wc_price($free) : $free . ' $')) : '';
        $parts[] = ($en ? 'delivery' : 'livraison') . ($city !== '' ? ($en ? ' in ' : ' à ') . $city : '') . ($money !== '' ? ($en ? ' (free from ' . $money . ')' : ' (gratuite dès ' . $money . ')') : '');
    }
    if (!empty(chk_setting('pickup', 'enabled'))) {
        $parts[] = $en ? 'free in-store pickup' : 'cueillette gratuite en magasin';
    }
    return implode($en ? ' or ' : ' ou ', $parts);
}

/** One-sentence description of the store for search engines and AI tools. */
function chk_store_summary(bool $en): string
{
    $blurb = trim((string) chk_setting('store', $en ? 'blurb_en' : 'blurb_fr'));
    $first = $blurb !== '' ? rtrim($blurb, '. ') . '.' : chk_store_label($en) . '.';
    $svc = chk_service_line($en);
    return $first . ($svc !== '' ? ' ' . ($en ? 'Order online: ' : 'Commandez en ligne : ') . $svc . '.' : '');
}

/** Colour palettes a store can start from. */
function chk_brand_presets(): array
{
    return [
        'forest' => ['label' => 'Forêt', 'primary' => '#174b35', 'accent' => '#c96b43', 'gold' => '#e6b74f'],
        'ocean' => ['label' => 'Océan', 'primary' => '#14406b', 'accent' => '#e2574c', 'gold' => '#f2b544'],
        'wine' => ['label' => 'Bordeaux', 'primary' => '#5a1e33', 'accent' => '#d9822b', 'gold' => '#e9c46a'],
        'night' => ['label' => 'Nuit', 'primary' => '#1f2430', 'accent' => '#e4572e', 'gold' => '#f4c95d'],
        'sun' => ['label' => 'Soleil', 'primary' => '#7a3b0c', 'accent' => '#d9741c', 'gold' => '#f2b33d'],
        'plum' => ['label' => 'Prune', 'primary' => '#3d2a5c', 'accent' => '#d6466f', 'gold' => '#f0b84d'],
    ];
}

/** Fonts: [label, CSS stack, file in the theme's fonts.css or '' for system fonts]. */
function chk_brand_fonts(): array
{
    return [
        'display' => [
            'fraunces' => ['Fraunces (élégante, avec empattements)', "'Fraunces', Georgia, 'Times New Roman', serif"],
            'jakarta' => ['Plus Jakarta Sans (moderne)', "'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif"],
            'serif' => ['Georgia (classique, police de l’appareil)', "Georgia, 'Times New Roman', serif"],
            'system' => ['Police de l’appareil (la plus rapide)', "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"],
        ],
        'body' => [
            'jakarta' => ['Plus Jakarta Sans', "'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif"],
            'system' => ['Police de l’appareil (la plus rapide)', "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"],
        ],
    ];
}

/** Mix two #rrggbb colours: $t = 0 gives $a, 1 gives $b. */
function chk_color_mix(string $a, string $b, float $t): string
{
    $ca = sscanf(ltrim($a, '#'), '%02x%02x%02x');
    $cb = sscanf(ltrim($b, '#'), '%02x%02x%02x');
    $out = '#';
    for ($i = 0; $i < 3; $i++) {
        $out .= sprintf('%02x', (int) round($ca[$i] + ($cb[$i] - $ca[$i]) * $t));
    }
    return $out;
}

/** The store's colours and fonts, with every shade the theme uses. */
function chk_brand(): array
{
    static $b = null;
    if ($b !== null) {
        return $b;
    }
    $s = chk_setting('brand');
    $presets = chk_brand_presets();
    $p = $presets[$s['preset'] ?? ''] ?? $presets['forest'];
    $pick = fn(string $k) => (string) (sanitize_hex_color((string) ($s[$k] ?? '')) ?: $p[$k]);
    $pr = $pick('primary');
    $ac = $pick('accent');
    $go = $pick('gold');
    $fonts = chk_brand_fonts();
    $b = [
        'primary' => $pr, 'accent' => $ac, 'gold' => $go,
        'dark' => chk_color_mix($pr, '#000000', .22),
        'font_display' => $fonts['display'][$s['font_display'] ?? ''][1] ?? $fonts['display']['fraunces'][1],
        'font_body' => $fonts['body'][$s['font_body'] ?? ''][1] ?? $fonts['body']['jakarta'][1],
        'uses_fraunces' => ($s['font_display'] ?? 'fraunces') === 'fraunces',
        'uses_jakarta' => ($s['font_display'] ?? '') === 'jakarta' || ($s['font_body'] ?? 'jakarta') === 'jakarta',
        'vars' => [
            '--green-950' => chk_color_mix($pr, '#000000', .45),
            '--green-900' => chk_color_mix($pr, '#000000', .22),
            '--green-800' => chk_color_mix($pr, '#000000', .08),
            '--green-700' => $pr,
            '--green-600' => chk_color_mix($pr, '#ffffff', .12),
            '--green-500' => chk_color_mix($pr, '#ffffff', .25),
            '--green-300' => chk_color_mix($pr, '#ffffff', .6),
            '--green-200' => chk_color_mix($pr, '#ffffff', .78),
            '--sage' => chk_color_mix($pr, '#ffffff', .89),
            '--sage-50' => chk_color_mix($pr, '#ffffff', .94),
            '--terra-700' => chk_color_mix($ac, '#000000', .22),
            '--terra-600' => chk_color_mix($ac, '#000000', .1),
            '--terra-500' => $ac,
            '--terra-100' => chk_color_mix($ac, '#ffffff', .84),
            '--gold-600' => chk_color_mix($go, '#000000', .14),
            '--gold-500' => $go,
            '--gold-300' => chk_color_mix($go, '#ffffff', .4),
            '--gold-100' => chk_color_mix($go, '#ffffff', .82),
        ],
    ];
    return $b;
}

/** Optional modules, with their admin labels. */
function chk_module_labels(): array
{
    return [
        'promotions' => 'Promotions, page Promotions, affiche et publications Facebook',
        'flash' => 'Ventes éclair',
        'fbt' => 'Souvent achetés ensemble',
        'reminders' => 'Rappels de panier et de retour en stock',
        'wagroup' => 'Inscription à la liste WhatsApp',
        'rewards' => 'Roue de bienvenue et parrainage',
        'ai' => 'Titres et descriptions par IA',
    ];
}

/** Modules switched on for this store: the owner's choice, else the store type's. */
function chk_store_modules(): array
{
    $own = chk_setting('store', 'modules');
    $list = is_array($own) ? $own : array_merge(chk_store_type()['modules'] ?? [], ['ai']);
    return array_values(array_intersect(array_keys(chk_module_labels()), $list));
}
