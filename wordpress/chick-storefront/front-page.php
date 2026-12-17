<?php
/**
 * Homepage: hero, then the sections chosen in Chick Commerce > Paramètres > Page d'accueil.
 * Every product, price and discount comes from WooCommerce.
 */
defined('ABSPATH') || exit;
get_header();

$home = function_exists('chk_setting') ? chk_setting('home') : [];
get_template_part('template-parts/home/hero', null, ['home' => $home]);
get_template_part('template-parts/home/flash'); // live: not cached
get_template_part('template-parts/home/promo-event'); // upcoming or running promotion, live countdown: not cached

chst_cached('home-sections-' . chst_home_variant(), function () use ($home) { // 8 shuffled versions
    foreach (chst_home_sections() as $i => $sec) {
        if (empty($sec['on'])) {
            continue;
        }
        $type = sanitize_key($sec['type'] ?? '');
        if ($type === 'promos') {
            $type = 'deals';
        } elseif ($type === 'visit') {
            $type = 'community';
        } elseif ($type === 'split') {
            $type = 'banners';
        }
        if (locate_template("template-parts/home/{$type}.php")) {
            get_template_part("template-parts/home/{$type}", null, ['home' => $home, 'section' => $sec, 'index' => $i]);
        }
    }
});

get_footer();
