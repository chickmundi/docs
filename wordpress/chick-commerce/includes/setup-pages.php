<?php
/**
 * First setup on a new site: the pages the theme links to, with French addresses.
 *  - creates À propos, Contact, Livraison and Ma liste (their layout comes from the theme);
 *  - gives the WooCommerce pages French addresses (boutique, panier, caisse, mon-compte);
 *  - renames the WordPress privacy page and the WooCommerce returns page to French addresses.
 * Existing pages are never overwritten: a page whose address is already taken is left alone.
 */
defined('ABSPATH') || exit;

function chk_setup_pages(): void
{
    $make = function (string $slug, string $title, string $content = '') {
        if (get_page_by_path($slug)) {
            return;
        }
        wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content, 'comment_status' => 'closed']);
    };
    $make('a-propos', 'À propos');
    $make('contact', 'Contact');
    $make('livraison', 'Livraison');
    $make('ma-liste', 'Ma liste');

    // WooCommerce and WordPress pages: French address and title, only if they still have the defaults.
    $rename = [
        'woocommerce_shop_page_id' => ['shop', 'boutique', 'Boutique'],
        'woocommerce_cart_page_id' => ['cart', 'panier', 'Panier'],
        'woocommerce_checkout_page_id' => ['checkout', 'caisse', 'Caisse'],
        'woocommerce_myaccount_page_id' => ['my-account', 'mon-compte', 'Mon compte'],
        'wp_page_for_privacy_policy' => ['privacy-policy', 'politique-de-confidentialite', 'Politique de confidentialité'],
        'woocommerce_refund_returns_page_id' => ['refund_returns', 'politique-de-remboursement-et-de-retour', 'Retours et remboursements'],
    ];
    foreach ($rename as $option => [$old, $new, $title]) {
        $id = (int) get_option($option);
        $p = $id ? get_post($id) : null;
        if ($p && $p->post_name === $old && !get_page_by_path($new)) {
            wp_update_post(['ID' => $id, 'post_name' => $new, 'post_title' => $title]);
        }
    }
    // The privacy page must be public for the footer link and the cookie banner.
    $privacy = (int) get_option('wp_page_for_privacy_policy');
    if ($privacy && get_post_status($privacy) === 'draft') {
        wp_update_post(['ID' => $privacy, 'post_status' => 'publish']);
    }
    // The WordPress sample page is not needed.
    $sample = get_page_by_path('sample-page');
    if ($sample && strtotime($sample->post_modified_gmt) - strtotime($sample->post_date_gmt) < 60) {
        wp_trash_post($sample->ID);
    }
    flush_rewrite_rules(false);
}

// Once, after activation (WooCommerce creates its pages on its own first run).
add_action('admin_init', function () {
    if (get_option('chk_pages_v1') || !current_user_can('manage_options') || !class_exists('WooCommerce') || !get_option('woocommerce_shop_page_id')) {
        return;
    }
    chk_setup_pages();
    update_option('chk_pages_v1', time(), false);
});
