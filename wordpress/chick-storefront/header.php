<?php
defined('ABSPATH') || exit;
$en = chk_is_en();
$ann = function_exists('chk_setting') ? chk_setting('announcement') : ['enabled' => false];
$delivery = function_exists('chk_setting') ? chk_setting('delivery') : ['start' => '09:00', 'end' => '18:00'];
$fmt = fn($t) => $en ? date('g a', strtotime($t)) : (int) substr($t, 0, 2) . ' h' . (substr($t, 3, 2) !== '00' ? ' ' . substr($t, 3, 2) : '');

// Navigation from the store's own categories: the six biggest top-level ones, with their sub-categories.
$menu = [];
foreach (chst_top_cats(6) as $t) {
    $menu[] = ['term' => $t, 'kids' => array_values(array_filter(chk_child_categories($t->term_id), fn($k) => $k->count > 0)), 'feature' => $t];
}
$current = is_product_category() ? get_queried_object() : null;
$is_current = function (WP_Term $top, array $kids) use ($current): bool {
    if (!$current) {
        return false;
    }
    foreach (array_merge([$top], $kids) as $t) {
        if ($t && $t->term_id === $current->term_id) {
            return true;
        }
    }
    return false;
};
$account_url = wc_get_page_permalink('myaccount');
$logged = is_user_logged_in();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="<?php echo esc_attr(function_exists('chk_brand') ? chk_brand()['dark'] : '#123d2b'); ?>">
<script>document.documentElement.classList.add('js');</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php chk_e('Aller au contenu'); ?></a>

<?php if (!empty($ann['enabled']) && chk_l($ann, 'text') !== '') : ?>
<div class="announce">
  <div class="container announce__inner"><?php echo chk_icon('truck', 16); ?><p><?php echo esc_html(chk_l($ann, 'text')); ?></p><a href="<?php echo esc_url(home_url('/livraison/')); ?>"><?php echo esc_html($en ? 'Details' : 'Détails'); ?></a></div>
</div>
<?php endif; ?>

<div class="topbar">
  <div class="container topbar__inner">
    <ul class="topbar__info">
      <?php if (!empty($delivery['enabled'])) : ?><li><?php echo chk_icon('clock', 15); ?> <?php echo esc_html(count((array) ($delivery['days'] ?? [])) >= 7 ? chk_t('Nous vous livrons tous les jours de') : ($en ? 'We deliver from' : 'Nous livrons de')); ?> <strong><?php echo esc_html($fmt($delivery['start']) . ($en ? ' to ' : ' à ') . $fmt($delivery['end'])); ?></strong></li><?php endif; ?>
      <?php if (function_exists('chk_setting') && ($topnote = chk_l((array) chk_setting('store'), 'topbar_note')) !== '') : ?><li><?php echo chk_icon('info', 15); ?> <?php echo esc_html($topnote); ?></li><?php endif; ?>
    </ul>
    <ul class="topbar__links">
      <?php foreach (['a-propos' => 'À propos', 'livraison' => 'Livraison', 'contact' => 'Contact'] as $slug => $label) : ?>
        <li><a href="<?php echo esc_url(home_url("/{$slug}/")); ?>"><?php chk_e($label); ?></a></li>
      <?php endforeach; ?>
      <?php if (chst_store('phone')) : ?><li><a href="<?php echo esc_url(chst_phone_href()); ?>"><?php echo chk_icon('phone', 14); ?> <?php echo esc_html(chst_store('phone')); ?></a></li><?php endif; ?>
      <li class="lang" aria-label="<?php echo esc_attr($en ? 'Language' : 'Langue'); ?>"><a href="<?php echo esc_url(chk_switch_url('fr')); ?>" lang="fr" hreflang="fr" <?php echo $en ? '' : 'aria-current="true"'; ?>>FR</a><a href="<?php echo esc_url(chk_switch_url('en')); ?>" lang="en" hreflang="en" <?php echo $en ? 'aria-current="true"' : ''; ?>>EN</a></li>
    </ul>
  </div>
</div>

<header class="mast">
  <div class="container mast__inner">
    <button class="mast__menu" type="button" data-drawer-open aria-controls="drawer" aria-expanded="false" aria-label="<?php echo esc_attr(chk_t('Menu')); ?>"><?php echo chk_icon('menu', 24); ?></button>
    <a href="<?php echo esc_url(home_url('/')); ?>" class="mast__logo" aria-label="<?php echo esc_attr(chst_store_name() . ($en ? ', home' : ', accueil')); ?>">
      <?php echo chst_logo(375, 117, chst_store_name()); // phpcs:ignore ?>
    </a>
    <form class="hsearch" action="<?php echo esc_url(home_url('/')); ?>" role="search" data-search>
      <label for="q" class="sr-only"><?php chk_e('Rechercher un produit'); ?></label>
      <span class="search__ic" aria-hidden="true"><?php echo chk_icon('search', 20); ?></span>
      <input id="q" name="s" type="search" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="<?php echo esc_attr(($en ? 'Search for a product…' : 'Rechercher un produit…')); ?>" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="search-results" aria-autocomplete="list">
      <input type="hidden" name="post_type" value="product">
      <button class="search__go" type="submit"><?php chk_e('Rechercher'); ?></button>
      <div class="search__panel" id="search-results" role="listbox" hidden></div>
    </form>
    <nav class="mast__actions" aria-label="<?php echo esc_attr(chk_t('Raccourcis')); ?>">
      <a href="<?php echo esc_url($account_url); ?>" class="act act--account"><?php echo chk_icon('user', 22); ?><span class="act__txt"><small><?php echo esc_html($logged ? ($en ? 'Hello' : 'Bonjour') : ($en ? 'Sign in' : 'Se connecter')); ?></small><?php chk_e('Mon compte'); ?></span></a>
      <a href="<?php echo esc_url(home_url('/ma-liste/')); ?>" class="act act--wish" aria-label="<?php echo esc_attr(chk_t('Ma liste')); ?>"><span class="act__ic"><?php echo chk_icon('heart', 22); ?><span class="count" data-wish-count hidden>0</span></span><span class="act__txt"><small><?php echo esc_html($en ? 'Saved' : 'Mes favoris'); ?></small><?php chk_e('Ma liste'); ?></span></a>
      <a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="act act--cart" aria-label="<?php echo esc_attr(chk_t('Panier')); ?>"><span class="act__ic"><?php echo chk_icon('shopping-cart', 22); ?><span class="count" data-cart-count <?php echo chk_cart_count() ? '' : 'hidden'; ?>><?php echo (int) chk_cart_count(); ?></span></span><span class="act__txt"><small><?php echo esc_html($en ? 'My' : 'Mon'); ?></small><?php chk_e('Panier'); ?></span></a>
    </nav>
  </div>
</header>

<nav class="nav" aria-label="<?php echo esc_attr(chk_t('Menu principal')); ?>">
  <div class="container nav__inner">
    <button class="nav__all" type="button" data-drawer-open aria-controls="drawer" aria-expanded="false"><?php echo chk_icon('layout-grid', 18); ?> <?php chk_e('Toutes les catégories'); ?></button>
    <ul class="nav__list">
      <?php foreach ($menu as $m) : $t = $m['term']; $kids = $m['kids']; ?>
        <li class="<?php echo $kids ? 'has-mega' : ''; ?>">
          <a href="<?php echo esc_url(get_term_link($t)); ?>" <?php echo $is_current($t, $kids) ? 'aria-current="page"' : ''; ?> <?php echo $kids ? 'aria-haspopup="true"' : ''; ?>><?php echo esc_html($t->name); ?><?php echo $kids ? chk_icon('chevron-down', 15, 'nav__chev') : ''; ?></a>
          <?php if ($kids) : ?>
            <div class="mega">
              <div class="mega__cols">
                <p class="mega__title"><?php echo esc_html($t->name); ?></p>
                <ul>
                  <?php foreach ($kids as $k) : ?>
                    <li><a href="<?php echo esc_url(get_term_link($k)); ?>"><span class="mega__ic"><?php echo chk_icon(chk_category_icon($k), 18); ?></span><span><?php echo esc_html($k->name); ?></span><small><?php echo (int) chk_category_count($k); ?></small></a></li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <a class="mega__feature" href="<?php echo esc_url(get_term_link($t)); ?>">
                <span class="mega__img"><?php echo chst_cat_image($m['feature'], 'medium'); ?></span>
                <strong><?php echo esc_html(($en ? 'All of ' : 'Tout le rayon ') . $t->name); ?></strong>
                <span class="link-arrow"><?php echo esc_html((int) chk_category_count($t) . ' ' . ($en ? 'products' : 'produits')); ?> <?php echo chk_icon('arrow-right', 15); ?></span>
              </a>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <ul class="nav__end">
      <li><a class="nav__promo" href="<?php echo esc_url(chst_promos_url()); ?>"><?php echo chk_icon('badge-percent', 17); ?> <?php chk_e('Promotions'); ?></a></li>
      <li><a href="<?php echo esc_url(add_query_arg('orderby', 'date', chk_shop_url())); ?>"><?php echo chk_icon('sparkles', 17); ?> <?php chk_e('Nouveautés'); ?></a></li>
    </ul>
  </div>
</nav>

<div class="drawer" id="drawer" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr(chk_t('Menu')); ?>" hidden>
  <div class="drawer__backdrop" data-drawer-close></div>
  <div class="drawer__panel">
    <div class="drawer__head">
      <?php echo chst_logo(120, 37); // phpcs:ignore ?>
      <button class="drawer__x" type="button" aria-label="<?php echo esc_attr(chk_t('Fermer')); ?>" data-drawer-close><?php echo chk_icon('x', 22); ?></button>
    </div>
    <div class="drawer__body">
      <ul class="drawer__quick">
        <li><a href="<?php echo esc_url(chst_promos_url()); ?>"><?php echo chk_icon('badge-percent', 20); ?> <?php chk_e('Promotions'); ?></a></li>
        <li><a href="<?php echo esc_url(add_query_arg('orderby', 'date', chk_shop_url())); ?>"><?php echo chk_icon('sparkles', 20); ?> <?php chk_e('Nouveautés'); ?></a></li>
        <li><a href="<?php echo esc_url($account_url); ?>"><?php echo chk_icon('user', 20); ?> <?php chk_e('Mon compte'); ?></a></li>
      </ul>
      <p class="drawer__label"><?php chk_e('Nos catégories'); ?></p>
      <ul class="drawer__list">
        <?php foreach (chk_top_categories() as $c) : $kids = chk_child_categories($c->term_id); ?>
          <li>
            <?php if ($kids) : ?>
              <details><summary><span class="drawer__ic"><?php echo chk_icon(chk_category_icon($c), 20); ?></span><span class="drawer__name"><?php echo esc_html($c->name); ?></span><?php echo chk_icon('chevron-down', 18, 'drawer__chev'); ?></summary>
                <ul><li><a href="<?php echo esc_url(get_term_link($c)); ?>"><?php chk_e('Tout voir'); ?></a></li>
                  <?php foreach ($kids as $k) : ?><li><a href="<?php echo esc_url(get_term_link($k)); ?>"><?php echo esc_html($k->name); ?></a></li><?php endforeach; ?>
                </ul>
              </details>
            <?php else : ?>
              <a href="<?php echo esc_url(get_term_link($c)); ?>"><span class="drawer__ic"><?php echo chk_icon(chk_category_icon($c), 20); ?></span><span class="drawer__name"><?php echo esc_html($c->name); ?></span></a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="drawer__label"><?php chk_e('Informations'); ?></p>
      <ul class="drawer__links">
        <?php foreach (['a-propos' => 'À propos', 'livraison' => 'Livraison', 'contact' => 'Contact'] as $slug => $label) : ?>
          <li><a href="<?php echo esc_url(home_url("/{$slug}/")); ?>"><?php chk_e($label); ?></a></li>
        <?php endforeach; ?>
        <?php if (chst_store('phone')) : ?><li><a href="<?php echo esc_url(chst_phone_href()); ?>"><?php echo chk_icon('phone', 16); ?> <?php echo esc_html(chst_store('phone')); ?></a></li><?php endif; ?>
      </ul>
      <p class="drawer__lang"><a href="<?php echo esc_url(chk_switch_url('fr')); ?>" <?php echo $en ? '' : 'aria-current="true"'; ?>>Français</a><a href="<?php echo esc_url(chk_switch_url('en')); ?>" <?php echo $en ? 'aria-current="true"' : ''; ?>>English</a></p>
    </div>
  </div>
</div>

<main id="main">
