<?php
/**
 * Plugin Name: Chick Theme Shop
 * Description: Shop of CHICK Service WordPress themes and plugins, in English (/shop/) and French (/fr/boutique/). Each product has its own page with screenshots, features, price, a buy link and a request form. Products are added under "Produits du shop"; requests are listed under "Demandes du shop" and emailed. Drawn inside the site theme's own header and footer.
 * Version: 1.1.0
 * Author: CHICK Service
 * Author URI: https://chickservice.com
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * Text Domain: chick-theme-shop
 */
defined('ABSPATH') || exit;

const CTS_VERSION = '1.1.0';
const CTS_BASE_EN = 'shop';
const CTS_BASE_FR = 'fr/boutique';
define('CTS_DIR', plugin_dir_path(__FILE__));
define('CTS_URL', plugin_dir_url(__FILE__));

require_once CTS_DIR . 'includes/items.php';
require_once CTS_DIR . 'includes/requests.php';

// ---------------------------------------------------------------- Addresses

add_action('init', function () {
    add_rewrite_rule('^' . CTS_BASE_EN . '/?$', 'index.php?cts_lang=en', 'top');
    add_rewrite_rule('^' . CTS_BASE_EN . '/([a-z0-9-]+)/?$', 'index.php?cts_lang=en&cts_item=$matches[1]', 'top');
    add_rewrite_rule('^' . CTS_BASE_FR . '/?$', 'index.php?cts_lang=fr', 'top');
    add_rewrite_rule('^' . CTS_BASE_FR . '/([a-z0-9-]+)/?$', 'index.php?cts_lang=fr&cts_item=$matches[1]', 'top');
    // First version's address of the Chick Commerce page.
    add_rewrite_rule('^wordpress-store-theme/?$', 'index.php?cts_old=en', 'top');
    add_rewrite_rule('^fr/theme-boutique-wordpress/?$', 'index.php?cts_old=fr', 'top');
    if (get_option('cts_rewrite') !== CTS_VERSION) {
        flush_rewrite_rules(false);
        update_option('cts_rewrite', CTS_VERSION);
    }
}, 20);
add_filter('query_vars', fn($v) => array_merge($v, ['cts_lang', 'cts_item', 'cts_old']));
register_activation_hook(__FILE__, fn() => delete_option('cts_rewrite'));
register_deactivation_hook(__FILE__, fn() => flush_rewrite_rules(false));

/** 'en' or 'fr' on a shop page, '' elsewhere. */
function cts_lang(): string
{
    $l = (string) get_query_var('cts_lang');
    return in_array($l, ['en', 'fr'], true) ? $l : '';
}

/** English or French text, by the page's language. */
function cts_t(string $en, string $fr): string
{
    return cts_lang() === 'fr' ? $fr : $en;
}

/** Shop home, or a product page when $slug is given. */
function cts_url(string $lang, string $slug = ''): string
{
    $base = $lang === 'fr' ? CTS_BASE_FR : CTS_BASE_EN;
    return home_url('/' . $base . '/' . ($slug !== '' ? $slug . '/' : ''));
}

/** The product shown on this page, or null on the shop home. */
function cts_current_item(): ?WP_Post
{
    static $item = false;
    if ($item === false) {
        $slug = sanitize_title((string) get_query_var('cts_item'));
        $item = $slug !== '' ? cts_item_by_slug($slug) : null;
    }
    return $item;
}

// ---------------------------------------------------------------- Page

add_action('template_redirect', function () {
    $old = (string) get_query_var('cts_old');
    if (in_array($old, ['en', 'fr'], true)) {
        wp_safe_redirect(cts_url($old, 'chick-commerce'), 301);
        exit;
    }
    if (!cts_lang()) {
        return;
    }
    global $wp_query;
    if (get_query_var('cts_item') !== '' && !cts_current_item()) {
        $wp_query->set_404();
        status_header(404);
        return;
    }
    // A real page for WordPress (no 404 status, no "Nothing found" title).
    $wp_query->is_404 = false;
    $wp_query->is_home = false;
    $wp_query->is_page = true;
    status_header(200);
}, 0);

add_filter('template_include', function ($tpl) {
    if (!cts_lang() || is_404()) {
        return $tpl;
    }
    $item = cts_current_item();
    if (!$item) {
        return CTS_DIR . 'templates/catalog.php';
    }
    return cts_meta($item, 'layout') === 'commerce' ? CTS_DIR . 'templates/item-commerce.php' : CTS_DIR . 'templates/item.php';
}, 99);

add_filter('body_class', fn($c) => cts_lang() && !is_404() ? array_merge(array_diff($c, ['error404', 'home', 'blog']), ['page', 'cts-page']) : $c);

add_filter('pre_get_document_title', function ($title) {
    if (!cts_lang() || is_404()) {
        return $title;
    }
    $item = cts_current_item();
    if (!$item) {
        return cts_t('Shop: WordPress themes and plugins | Chick', 'Boutique : thèmes et plugins WordPress | Chick');
    }
    $kind = cts_kinds()[cts_meta($item, 'kind')] ?? null;
    return cts_item_name($item) . ($kind ? ': ' . mb_strtolower(cts_t($kind[0], $kind[1])) : '') . ' | Chick';
}, 99);

function cts_description(): string
{
    $item = cts_current_item();
    if ($item) {
        return cts_item_text($item, 'tagline');
    }
    return cts_t(
        'WordPress themes and plugins by CHICK Service: fast, bilingual (French and English) and built for real businesses. Free trials, monthly plans, help included.',
        'Thèmes et plugins WordPress de CHICK Service : rapides, bilingues (français et anglais) et faits pour de vrais commerces. Essais gratuits, forfaits mensuels, accompagnement inclus.'
    );
}

add_action('wp_head', function () {
    $l = cts_lang();
    if (!$l || is_404()) {
        return;
    }
    $item = cts_current_item();
    $slug = $item ? $item->post_name : '';
    $url = cts_url($l, $slug);
    $desc = cts_description();
    $img = $item ? cts_item_image_url($item, 'large') : (($first = cts_items()) ? cts_item_image_url($first[0], 'large') : '');
    $title = wp_get_document_title();
    echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
    echo '<link rel="alternate" hreflang="en" href="' . esc_url(cts_url('en', $slug)) . '">' . "\n";
    echo '<link rel="alternate" hreflang="fr" href="' . esc_url(cts_url('fr', $slug)) . '">' . "\n";
    echo '<meta property="og:type" content="' . ($item ? 'product' : 'website') . '"><meta property="og:title" content="' . esc_attr($title) . '"><meta property="og:description" content="' . esc_attr($desc) . '"><meta property="og:url" content="' . esc_url($url) . '">' . ($img ? '<meta property="og:image" content="' . esc_url($img) . '">' : '') . '<meta name="twitter:card" content="summary_large_image">' . "\n";
    if ($item) {
        $data = cts_item_schema($item, $url);
    } else {
        $list = [];
        foreach (cts_items() as $i => $it) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => cts_url($l, $it->post_name), 'name' => cts_item_name($it)];
        }
        $data = ['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $title, 'url' => $url, 'description' => $desc, 'inLanguage' => $l, 'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $list]];
    }
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 2);

add_action('wp_enqueue_scripts', function () {
    if (!cts_lang() || is_404()) {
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

// ---------------------------------------------------------------- Shared bits for the templates

function cts_arrow(): string
{
    return '<i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg></i>';
}

function cts_check(): string
{
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
}

function cts_plus(): string
{
    return '<i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></i>';
}

function cts_eyebrow(string $num, string $text, bool $dark = false): string
{
    return '<p class="eyebrow' . ($dark ? ' eyebrow--dark' : '') . '"><span class="eyebrow__num">' . esc_html($num) . '</span><span class="eyebrow__line"></span><span>' . esc_html($text) . '</span></p>';
}

/** Breadcrumb: Home / Shop (/ product). */
function cts_crumbs(?WP_Post $item = null): string
{
    $out = '<nav class="crumbs" aria-label="' . esc_attr(cts_t('Breadcrumb', 'Fil d’Ariane')) . '"><a href="' . esc_url(home_url('/')) . '">' . esc_html(cts_t('Home', 'Accueil')) . '</a><span>/</span>';
    if ($item) {
        $out .= '<a href="' . esc_url(cts_url(cts_lang())) . '">' . esc_html(cts_t('Shop', 'Boutique')) . '</a><span>/</span><span aria-current="page">' . esc_html(cts_item_name($item)) . '</span>';
    } else {
        $out .= '<span aria-current="page">' . esc_html(cts_t('Shop', 'Boutique')) . '</span>';
    }
    return $out . '</nav>';
}

/** Link to the same page in the other language. */
function cts_lang_switch(): string
{
    $item = cts_current_item();
    $other = cts_lang() === 'fr' ? 'en' : 'fr';
    return '<a class="cts-lang" href="' . esc_url(cts_url($other, $item ? $item->post_name : '')) . '" hreflang="' . $other . '" lang="' . $other . '">' . ($other === 'fr' ? 'Français' : 'English') . '</a>';
}
