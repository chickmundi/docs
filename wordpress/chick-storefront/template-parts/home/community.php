<?php
/** About the store: its text (Chick Commerce > Page d’accueil), address and hours. */
defined('ABSPATH') || exit;
$en = chk_is_en();
?>
<section class="community has-pbg" aria-labelledby="h-comm">
  <?php echo chst_photo_bg(0); ?>
  <?php $c_art = chst_top_cat_image(0, 'medium'); ?>
  <div class="container community__grid<?php echo $c_art ? '' : ' community__grid--text'; ?>">
    <div class="community__copy" data-reveal>
      <p class="eyebrow eyebrow--gold"><?php echo esc_html($en ? 'About us' : 'Qui sommes-nous'); ?></p>
      <h2 id="h-comm" class="display"><?php echo esc_html(chst_store_name()); ?></h2>
      <?php $about = function_exists('chk_setting') ? chk_l((array) chk_setting('home'), 'about') : ''; ?>
      <p><?php echo esc_html($about !== '' ? wp_trim_words(preg_split('/\R{2,}/', $about)[0], 60) : ($en ? sprintf('Welcome to %s: order online and choose delivery or in-store pickup.', chst_store_name()) : sprintf('Bienvenue chez %s : commandez en ligne et choisissez la livraison ou la cueillette en magasin.', chst_store_name()))); ?></p>
      <div class="community__info">
        <?php if (chst_store('street')) : ?><div><?php echo chk_icon('map-pin', 20); ?><p><strong><?php echo esc_html(chst_store('street')); ?></strong><span><?php echo esc_html(chst_store('city') . ', ' . chst_store('region') . ' ' . chst_store('postal_code')); ?></span></p></div><?php endif; ?>
        <div><?php echo chk_icon('clock', 20); ?><p><?php foreach (chst_hours_lines() as [$days, $time]) : ?><span><strong><?php echo esc_html($days); ?></strong> <?php echo esc_html($time); ?></span><?php endforeach; ?></p></div>
      </div>
      <div class="hero__cta">
        <a class="btn btn--gold" href="<?php echo esc_url(chk_shop_url()); ?>"><?php echo esc_html($en ? 'Explore the store' : 'Explorer la boutique'); ?> <?php echo chk_icon('arrow-right', 16); ?></a>
        <a class="btn btn--line" href="<?php echo esc_url(chst_map_url()); ?>" target="_blank" rel="noopener"><?php echo chk_icon('navigation', 17); ?> <?php chk_e('Itinéraire'); ?></a>
        <a class="btn btn--line" href="<?php echo esc_url(home_url('/a-propos/')); ?>"><?php echo esc_html($en ? 'Our story' : 'Notre histoire'); ?></a>
      </div>
    </div>
    <?php if ($c_art) : ?>
    <div class="community__art" aria-hidden="true">
      <span class="community__ring"></span>
      <span class="community__img community__img--a"><?php echo chst_top_cat_image(0, 'medium'); ?></span>
      <span class="community__img community__img--b"><?php echo chst_top_cat_image(1, 'medium'); ?></span>
      <span class="community__img community__img--c"><?php echo chst_top_cat_image(2, 'medium'); ?></span>
    </div>
    <?php endif; ?>
  </div>
</section>
