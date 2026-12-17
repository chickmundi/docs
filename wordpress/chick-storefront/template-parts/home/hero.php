<?php
/** Hero: main banner (headline, two buttons, quick facts) and two side banners. */
defined('ABSPATH') || exit;
$home = $args['home'] ?? [];
$en = chk_is_en();
$l = $en ? 'en' : 'fr';
$count = (int) wp_count_posts('product')->publish;
$delivery = function_exists('chk_setting') ? chk_setting('delivery') : ['enabled' => false];
$free = (float) ($delivery['free_min_subtotal'] ?? 0);
$pickup_on = function_exists('chk_setting') && !empty(chk_setting('pickup', 'enabled'));
$side = chst_top_cats(4)[3] ?? (chst_top_cats(4)[0] ?? null); // the side card shows a real category
$lead = trim((string) ($home['hero_lead_' . $l] ?? '')); // custom text from Chick Commerce, used as is
$rounded = $count >= 100 ? (int) (floor($count / 100) * 100) : $count;
$rotate = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($home['hero_rotate_' . $l] ?? '')))));
$slogan = preg_replace('/ +([!?:;»])/u', "\u{00A0}$1", trim((string) ($home['hero_slogan_' . $l] ?? '')));
// Title words appear one after the other.
$wi = 0;
$words = function (string $text) use (&$wi): string {
    $out = [];
    $text = preg_replace('/ +([!?:;»])/u', "\u{00A0}$1", trim($text)); // French spacing: "vous !" stays together
    foreach (preg_split('/[ \t\r\n]+/', $text) as $w) {
        if ($w !== '') {
            $out[] = '<span class="hw"><span style="--i:' . $wi++ . '">' . esc_html($w) . '</span></span>';
        }
    }
    return implode(' ', $out);
};
// Largest real discount right now, for the side banner.
$sale_ids = array_values(array_filter(wc_get_product_ids_on_sale(), fn($id) => get_post_type($id) === 'product' && get_post_status($id) === 'publish'));
$best = 0;
foreach (array_slice($sale_ids, 0, 80) as $id) {
    if (($p = wc_get_product($id)) && $p->is_in_stock()) {
        $best = max($best, chst_discount($p));
    }
}
$shop = chk_shop_url();
// The gold card shows the promotions only when products are really on sale and no promotion
// section (Black Friday…) is already shown just below; otherwise it shows the new arrivals.
$has_event = function_exists('chk_promo_events') && chk_promo_events();
$show_deals = $sale_ids && !$has_event;
?>
<section class="hero">
  <div class="container hero__grid">
    <?php $art = [chst_top_cat_image(0, 'large', ['loading' => 'eager', 'fetchpriority' => 'high']), chst_top_cat_image(1, 'medium', ['loading' => 'eager']), chst_top_cat_image(2, 'medium', ['loading' => 'eager'])]; $has_art = $art[0] !== ''; ?>
    <div class="hero__main<?php echo $has_art ? '' : ' hero__main--text'; ?>">
      <div class="hero__copy">
        <p class="eyebrow eyebrow--light"><?php echo chk_icon('map-pin', 15); ?> <?php echo esc_html($home['hero_eyebrow_' . $l] ?? ''); ?></p>
        <h1 class="hero__title"><?php echo $words((string) ($home['hero_title_' . $l] ?? '')); // phpcs:ignore ?> <em><?php echo $words((string) ($home['hero_highlight_' . $l] ?? '')); // phpcs:ignore ?></em></h1>
        <?php if ($lead !== '') : ?>
          <p class="hero__lead"><?php echo esc_html($lead); ?></p>
        <?php else : ?>
          <?php if ($rotate) : ?>
            <p class="hero__rot">
              <span class="hero__rot-intro"><?php echo esc_html($en ? 'Find here:' : 'Vous trouverez ici :'); ?></span>
              <span class="rot" data-rotate aria-hidden="true"><?php foreach ($rotate as $i => $w) : ?><span class="rot__w<?php echo $i ? '' : ' is-on'; ?>"><?php echo esc_html($w); ?></span><?php endforeach; ?></span>
              <span class="rot__all"><?php echo esc_html(implode(', ', $rotate)); ?></span>
            </p>
          <?php endif; ?>
          <?php if ($count >= 10) : ?><p class="hero__lead"><?php echo wp_kses_post(sprintf($en ? 'Over %s products to discover.' : 'Plus de %s produits à découvrir.', '<b class="hero__num" data-countup="' . $rounded . '">' . esc_html(number_format_i18n($rounded)) . '</b>')); ?></p><?php endif; ?>
        <?php endif; ?>
        <?php if ($slogan !== '') : ?><p class="hero__slogan"><span><?php echo esc_html($slogan); ?></span></p><?php endif; ?>
        <div class="hero__cta">
          <a class="btn btn--gold btn--lg" href="<?php echo esc_url($shop); ?>"><?php echo chk_icon('shopping-basket', 19); ?> <?php echo esc_html($en ? 'Start shopping' : 'Faire mes achats'); ?></a>
          <a class="btn btn--line btn--lg" href="<?php echo esc_url(add_query_arg('orderby', 'date', $shop)); ?>"><?php echo esc_html($en ? 'New arrivals' : 'Explorer les nouveautés'); ?></a>
        </div>
        <ul class="hero__facts">
          <?php if (!empty($delivery['enabled'])) : $all_week = count((array) ($delivery['days'] ?? [])) >= 7; ?>
          <li><?php echo chk_icon('truck', 18); ?><span><?php echo esc_html(($en ? ($all_week ? 'Delivery 7 days a week' : 'Home delivery') : ($all_week ? 'Livraison 7 jours sur 7' : 'Livraison à domicile')) . ($free > 0 ? sprintf($en ? ', free from %s' : ', gratuite dès %s', chst_money($free)) : '')); ?></span></li>
          <?php endif; ?>
          <?php if ($pickup_on) : ?><li><?php echo chk_icon('store', 18); ?><span><?php echo esc_html($en ? 'Free in-store pickup' : 'Cueillette gratuite en magasin'); ?></span></li><?php endif; ?>
        </ul>
      </div>
      <?php if ($has_art) : ?>
      <div class="hero__art" aria-hidden="true">
        <span class="hero__disc"></span>
        <span class="hero__img hero__img--a"><?php echo $art[0]; ?></span>
        <span class="hero__img hero__img--b"><?php echo $art[1]; ?></span>
        <span class="hero__img hero__img--c"><?php echo $art[2]; ?></span>
        <span class="hero__tag"><strong><?php echo esc_html(number_format_i18n($rounded)); ?>+</strong><small><?php echo esc_html($en ? 'products' : 'produits'); ?></small></span>
      </div>
      <?php endif; ?>
    </div>
    <div class="hero__side">
      <?php if ($side) : ?>
      <a class="hside hside--terra" href="<?php echo esc_url(get_term_link($side)); ?>">
        <span class="hside__txt">
          <span class="eyebrow eyebrow--light"><?php echo esc_html($en ? 'Featured' : 'À découvrir'); ?></span>
          <strong><?php echo esc_html($side->name); ?></strong>
          <span class="link-arrow"><?php echo esc_html($en ? 'Shop the collection' : 'Voir la collection'); ?> <?php echo chk_icon('arrow-right', 16); ?></span>
        </span>
        <span class="hside__img"><?php echo chst_cat_image($side, 'medium', ['loading' => 'eager']); ?></span>
      </a>
      <?php endif; ?>
      <?php if ($show_deals) : ?>
      <a class="hside hside--gold" href="<?php echo esc_url(chst_promos_url()); ?>">
        <span class="hside__txt">
          <span class="eyebrow"><?php echo esc_html($en ? 'Deals' : 'Promotions'); ?></span>
          <strong><?php echo $best > 0 ? esc_html(($en ? 'Up to ' : 'Jusqu’à ') . '-' . $best . ' %') : esc_html($en ? 'Our deals' : 'Nos promotions'); ?></strong>
          <span class="link-arrow"><?php echo esc_html(sprintf($en ? '%d products on sale' : '%d produits en promotion', count($sale_ids))); ?> <?php echo chk_icon('arrow-right', 16); ?></span>
        </span>
      <?php else : ?>
      <a class="hside hside--gold" href="<?php echo esc_url(add_query_arg('orderby', 'date', $shop)); ?>">
        <span class="hside__txt">
          <span class="eyebrow"><?php echo esc_html($en ? 'Just arrived' : 'Fraîchement arrivés'); ?></span>
          <strong><?php echo esc_html($en ? 'New arrivals' : 'Nos nouveautés'); ?></strong>
          <span class="link-arrow"><?php echo esc_html($en ? 'Discover' : 'Découvrir'); ?> <?php echo chk_icon('arrow-right', 16); ?></span>
        </span>
      <?php endif; ?>
        <span class="hside__img"><?php echo chst_top_cat_image(4, 'medium', ['loading' => 'eager']); ?></span>
      </a>
    </div>
  </div>
</section>
