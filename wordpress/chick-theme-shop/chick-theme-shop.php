<?php
/**
 * Plugin Name: Chick Theme Shop
 * Description: Sales page for the Chick Commerce WordPress store (theme + plugin), in English (/wordpress-store-theme/) and French (/fr/theme-boutique-wordpress/), with a free-trial request form. Drawn inside the site's own theme header and footer. Trial requests are listed under "Demandes d'essai" and emailed.
 * Version: 1.0.0
 * Author: CHICK Service
 * Author URI: https://chickservice.com
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * Text Domain: chick-theme-shop
 */
defined('ABSPATH') || exit;

const CTS_VERSION = '1.0.0';
const CTS_SLUG_EN = 'wordpress-store-theme';
const CTS_SLUG_FR = 'theme-boutique-wordpress';
define('CTS_DIR', plugin_dir_path(__FILE__));
define('CTS_URL', plugin_dir_url(__FILE__));

// ---------------------------------------------------------------- Addresses

add_action('init', function () {
    add_rewrite_rule('^' . CTS_SLUG_EN . '/?$', 'index.php?cts_page=en', 'top');
    add_rewrite_rule('^fr/' . CTS_SLUG_FR . '/?$', 'index.php?cts_page=fr', 'top');
    if (get_option('cts_rewrite') !== CTS_VERSION) {
        flush_rewrite_rules(false);
        update_option('cts_rewrite', CTS_VERSION);
    }
});
add_filter('query_vars', fn($v) => array_merge($v, ['cts_page']));
register_activation_hook(__FILE__, fn() => delete_option('cts_rewrite'));
register_deactivation_hook(__FILE__, fn() => flush_rewrite_rules(false));

/** 'en' or 'fr' on the sales page, '' elsewhere. */
function cts_lang(): string
{
    $l = (string) get_query_var('cts_page');
    return in_array($l, ['en', 'fr'], true) ? $l : '';
}

function cts_url(string $lang): string
{
    return home_url($lang === 'fr' ? '/fr/' . CTS_SLUG_FR . '/' : '/' . CTS_SLUG_EN . '/');
}

/** English or French text, by the page's language. */
function cts_t(string $en, string $fr): string
{
    return cts_lang() === 'fr' ? $fr : $en;
}

// ---------------------------------------------------------------- Plans

/**
 * The plans, read from the Chick Licences plugin when it runs on this site (so the page always
 * shows the prices set there), else its default prices.
 */
function cts_plans(): array
{
    $plans = [
        'essentiel' => ['name' => 'Essentiel', 'price' => '29 $', 'modules' => []],
        'croissance' => ['name' => 'Croissance', 'price' => '69 $', 'modules' => ['promotions', 'flash', 'fbt', 'reminders', 'wagroup', 'app_manage']],
        'premium' => ['name' => 'Premium', 'price' => '99 $', 'modules' => ['promotions', 'flash', 'fbt', 'reminders', 'wagroup', 'rewards', 'ai', 'app_manage', 'app_insights']],
    ];
    if (function_exists('chick_lic_settings')) {
        foreach ((array) (chick_lic_settings()['plans'] ?? []) as $id => $p) {
            if (isset($plans[$id])) {
                $plans[$id] = ['name' => (string) $p['name'], 'price' => (string) $p['price'], 'modules' => array_values((array) $p['modules'])];
            }
        }
    }
    return $plans;
}

function cts_trial_days(): int
{
    return function_exists('chick_lic_settings') ? max(0, (int) (chick_lic_settings()['trial_days'] ?? 30)) : 30;
}

/** What each module does, as shown on the plan cards. */
function cts_module_labels(): array
{
    return [
        'promotions' => [cts_t('Promotions page, printable flyer and promo pop-up', 'Page promotions, affiche à imprimer et fenêtre promo')],
        'flash' => [cts_t('Flash sales with countdown and stock badges', 'Ventes éclair avec compte à rebours et badges de stock')],
        'fbt' => [cts_t('“Frequently bought together”, from your real orders', '« Souvent achetés ensemble », à partir de vos vraies commandes')],
        'reminders' => [cts_t('Automatic cart and back-in-stock reminders', 'Relances automatiques de panier et de retour en stock')],
        'wagroup' => [cts_t('WhatsApp group sign-up', 'Inscription au groupe WhatsApp')],
        'rewards' => [cts_t('Welcome wheel and referral rewards', 'Roue de bienvenue et récompenses de parrainage')],
        'ai' => [cts_t('AI product titles and descriptions, French and English', 'Titres et descriptions de produits par IA, français et anglais')],
        'app_manage' => [cts_t('Phone app: products, promotions and store settings', 'App mobile : produits, promotions et réglages de la boutique')],
        'app_insights' => [cts_t('Phone app: sales dashboard, best sellers, stock alerts', 'App mobile : ventes, meilleurs vendeurs, alertes de stock')],
    ];
}

// ---------------------------------------------------------------- Page

add_filter('template_include', function ($tpl) {
    return cts_lang() ? CTS_DIR . 'templates/page.php' : $tpl;
}, 99);

// A real page for WordPress (no 404 status, no "Nothing found" title).
add_action('template_redirect', function () {
    if (!cts_lang()) {
        return;
    }
    global $wp_query;
    $wp_query->is_404 = false;
    $wp_query->is_home = false;
    $wp_query->is_page = true;
    status_header(200);
}, 0);

add_filter('body_class', fn($c) => cts_lang() ? array_merge(array_diff($c, ['error404', 'home', 'blog']), ['page', 'cts-page']) : $c);

add_filter('pre_get_document_title', function ($title) {
    if (!cts_lang()) {
        return $title;
    }
    return cts_t('Chick Commerce: WordPress store theme and plugin | Chick', 'Chick Commerce : thème et plugin de boutique WordPress | Chick');
}, 99);

function cts_description(): string
{
    return cts_t(
        'A complete WooCommerce store for WordPress: theme and plugin, French and English, delivery and pickup, WhatsApp orders, promotions and a phone app. Your logo, colours and fonts. Free trial.',
        'Une boutique WooCommerce complète pour WordPress : thème et plugin, français et anglais, livraison et cueillette, commandes WhatsApp, promotions et app mobile. Votre logo, vos couleurs, vos polices. Essai gratuit.'
    );
}

add_action('wp_head', function () {
    $l = cts_lang();
    if (!$l) {
        return;
    }
    $desc = cts_description();
    $url = cts_url($l);
    $img = CTS_URL . 'assets/img/demo-grocery.webp';
    echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
    echo '<link rel="alternate" hreflang="en" href="' . esc_url(cts_url('en')) . '">' . "\n";
    echo '<link rel="alternate" hreflang="fr" href="' . esc_url(cts_url('fr')) . '">' . "\n";
    echo '<meta property="og:type" content="product"><meta property="og:title" content="' . esc_attr(cts_t('Chick Commerce: your WordPress store, ready to sell', 'Chick Commerce : votre boutique WordPress, prête à vendre')) . '"><meta property="og:description" content="' . esc_attr($desc) . '"><meta property="og:url" content="' . esc_url($url) . '"><meta property="og:image" content="' . esc_url($img) . '"><meta name="twitter:card" content="summary_large_image">' . "\n";
    $offers = [];
    foreach (cts_plans() as $p) {
        $n = (float) str_replace(',', '.', preg_replace('/[^0-9.,]/', '', $p['price']));
        if ($n > 0) {
            $offers[] = ['@type' => 'Offer', 'name' => $p['name'], 'price' => $n, 'priceCurrency' => 'CAD', 'url' => $url . '#plans'];
        }
    }
    echo '<script type="application/ld+json">' . wp_json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'Chick Commerce',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'WordPress, WooCommerce',
        'description' => $desc,
        'url' => $url,
        'image' => $img,
        'inLanguage' => $l,
        'publisher' => ['@type' => 'Organization', 'name' => 'CHICK Service', 'url' => home_url('/')],
        'offers' => $offers,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 2);

add_action('wp_enqueue_scripts', function () {
    if (!cts_lang()) {
        return;
    }
    wp_enqueue_style('chick-theme-shop', CTS_URL . 'assets/shop.css', [], CTS_VERSION);
    wp_enqueue_script('chick-theme-shop', CTS_URL . 'assets/shop.js', [], CTS_VERSION, ['strategy' => 'defer', 'in_footer' => true]);
    wp_localize_script('chick-theme-shop', 'CTS', [
        'endpoint' => esc_url_raw(rest_url('chick/v1/trial')),
        'lang' => cts_lang(),
        'err' => cts_t('Please check the highlighted fields.', 'Vérifiez les champs en rouge.'),
        'busy' => cts_t('Too many requests from this connection. Please write to contact@chickservice.com.', 'Trop de demandes depuis cette connexion. Écrivez-nous à contact@chickservice.com.'),
        'fail' => cts_t('The request could not be sent. Please try again or write to contact@chickservice.com.', 'La demande n’a pas pu être envoyée. Réessayez ou écrivez-nous à contact@chickservice.com.'),
    ]);
}, 20);

// ---------------------------------------------------------------- Trial requests

add_action('init', function () {
    register_post_type('chick_trial', [
        'labels' => ['name' => 'Demandes d’essai', 'singular_name' => 'Demande d’essai', 'menu_name' => 'Demandes d’essai', 'edit_item' => 'Demande d’essai', 'all_items' => 'Toutes les demandes'],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_icon' => 'dashicons-store',
        'menu_position' => 4,
        'supports' => ['title', 'editor'],
        'capability_type' => 'post',
        'capabilities' => ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => true,
    ]);
});

add_filter('manage_chick_trial_posts_columns', fn($c) => ['cb' => $c['cb'], 'title' => 'Commerce', 'trial_name' => 'Nom', 'trial_email' => 'Courriel', 'trial_type' => 'Type', 'trial_plan' => 'Forfait', 'date' => 'Reçue']);
add_action('manage_chick_trial_posts_custom_column', function ($col, $id) {
    $v = (string) get_post_meta($id, '_' . $col, true);
    if ($col === 'trial_email' && $v) {
        echo '<a href="mailto:' . esc_attr($v) . '">' . esc_html($v) . '</a>';
    } else {
        echo esc_html($v);
    }
}, 10, 2);

// The details of a request, shown under its message in the admin.
add_action('edit_form_after_editor', function ($post) {
    if ($post->post_type !== 'chick_trial') {
        return;
    }
    echo '<table class="widefat striped" style="margin-top:16px;max-width:720px"><tbody>';
    foreach (['trial_name' => 'Nom', 'trial_email' => 'Courriel', 'trial_phone' => 'Téléphone', 'trial_site' => 'Site actuel', 'trial_type' => 'Type de commerce', 'trial_plan' => 'Forfait', 'trial_lang' => 'Langue'] as $k => $label) {
        echo '<tr><th style="width:180px">' . esc_html($label) . '</th><td>' . esc_html((string) get_post_meta($post->ID, '_' . $k, true)) . '</td></tr>';
    }
    echo '</tbody></table><p>Pour lui donner son essai : Licences › Clients › Nouveau client.</p>';
});

function cts_notify_email(): string
{
    $s = function_exists('chick_lic_settings') ? chick_lic_settings() : [];
    return !empty($s['notify_email']) ? (string) $s['notify_email'] : (string) get_option('admin_email');
}

function cts_store_types(): array
{
    return [
        'grocery' => ['Grocery or market', 'Épicerie ou marché'],
        'restaurant' => ['Restaurant or take-out', 'Restaurant ou plats à emporter'],
        'retail' => ['Retail shop', 'Boutique de détail'],
        'showcase' => ['Showcase site, no shop', 'Site vitrine, sans boutique'],
    ];
}

add_action('rest_api_init', function () {
    register_rest_route('chick/v1', '/trial', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            // Bots: hidden field filled, or sent faster than a person can type.
            if (trim((string) $r->get_param('company_url_confirm')) !== '' || (time() - (int) $r->get_param('t')) < 3) {
                return ['ok' => true];
            }
            $ip = substr(md5((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 12);
            $n = (int) get_transient('cts_trial_' . $ip);
            if ($n >= 5) {
                return new WP_REST_Response(['code' => 'too_many'], 429);
            }
            $name = sanitize_text_field((string) $r->get_param('name'));
            $email = sanitize_email((string) $r->get_param('email'));
            $phone = sanitize_text_field((string) $r->get_param('phone'));
            $business = sanitize_text_field((string) $r->get_param('business'));
            $site = esc_url_raw(trim((string) $r->get_param('site')));
            $type = sanitize_key((string) $r->get_param('type'));
            $plan = sanitize_key((string) $r->get_param('plan'));
            $note = sanitize_textarea_field((string) $r->get_param('note'));
            $consent = (string) $r->get_param('consent') === '1';
            $lang = $r->get_param('lang') === 'fr' ? 'fr' : 'en';
            $types = cts_store_types();
            $plans = cts_plans();
            $bad = array_values(array_filter([
                $name === '' ? 'name' : '',
                !is_email($email) ? 'email' : '',
                $business === '' ? 'business' : '',
                !isset($types[$type]) ? 'type' : '',
                !$consent ? 'consent' : '',
            ]));
            if ($bad) {
                return new WP_REST_Response(['code' => 'invalid', 'fields' => $bad], 400);
            }
            $type_label = $types[$type][1];
            $plan_label = isset($plans[$plan]) ? $plans[$plan]['name'] : 'Pas encore choisi';
            $id = wp_insert_post([
                'post_type' => 'chick_trial',
                'post_status' => 'private',
                'post_title' => $business,
                'post_content' => $note,
            ]);
            if (!$id || is_wp_error($id)) {
                return new WP_REST_Response(['code' => 'save_failed'], 500);
            }
            foreach (['trial_name' => $name, 'trial_email' => $email, 'trial_phone' => $phone, 'trial_site' => $site, 'trial_type' => $type_label, 'trial_plan' => $plan_label, 'trial_lang' => $lang] as $k => $v) {
                update_post_meta($id, '_' . $k, $v);
            }
            set_transient('cts_trial_' . $ip, $n + 1, HOUR_IN_SECONDS);
            wp_mail(
                cts_notify_email(),
                'Demande d’essai Chick Commerce : ' . $business,
                "Commerce : {$business}\nType : {$type_label}\nForfait : {$plan_label}\nNom : {$name}\nCourriel : {$email}\nTéléphone : {$phone}\nSite actuel : {$site}\nLangue : {$lang}\n\nMessage :\n{$note}\n\nToutes les demandes : " . admin_url('edit.php?post_type=chick_trial'),
                ['Reply-To: ' . $name . ' <' . $email . '>']
            );
            return ['ok' => true];
        },
    ]);
});
