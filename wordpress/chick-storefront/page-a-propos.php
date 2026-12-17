<?php
/**
 * About page (/a-propos/): the store's story (text from its existing page), values,
 * what it sells (linked to the real aisles), key figures and a visit section.
 */
defined('ABSPATH') || exit;
get_header();
$en = chk_is_en();
$count = (int) wp_count_posts('product')->publish;
$cats = array_values(array_filter(chk_top_categories(), fn($c) => !in_array($c->slug, ['autres', 'tout'], true)));
$about = function_exists('chk_setting') ? chk_l((array) chk_setting('home'), 'about') : '';
if ($about === '') {
    $about = $en
        ? sprintf('Welcome to %s. Browse our products online and choose delivery or in-store pickup: our team is here to help.', chst_store_name())
        : sprintf('Bienvenue chez %s. Parcourez nos produits en ligne et choisissez la livraison ou la cueillette en magasin : notre équipe est là pour vous aider.', chst_store_name());
}
$market = chst_top_cats(4);
$deliv = function_exists('chk_setting') ? chk_setting('delivery') : ['enabled' => false];
$open_days = count(array_filter((array) (function_exists('chk_setting') ? chk_setting('hours') : []), fn($h) => empty($h['closed'])));
?>
<section class="ab-hero has-pbg">
  <?php echo chst_photo_bg(0, 'dark', true); ?>
  <div class="container ab-hero__grid">
    <div class="ab-hero__copy" data-reveal>
      <nav class="breadcrumbs breadcrumbs--light" aria-label="<?php echo esc_attr(chk_t('Fil d’Ariane')); ?>"><a href="<?php echo esc_url(home_url('/')); ?>"><?php chk_e('Accueil'); ?></a> <?php echo chk_icon('chevron-right', 14); ?> <span><?php the_title(); ?></span></nav>
      <p class="eyebrow eyebrow--light"><?php echo esc_html($en ? 'About us' : 'À propos'); ?></p>
      <h1 class="display"><?php echo esc_html(chst_store_name()); ?></h1>
      <?php foreach (preg_split('/\R{2,}/', $about) as $para) : ?><p class="ab-hero__lead"><?php echo esc_html(trim($para)); ?></p><?php endforeach; ?>
      <div class="hero__cta">
        <a class="btn btn--gold btn--lg" href="<?php echo esc_url(chk_shop_url()); ?>"><?php echo chk_icon('shopping-basket', 18); ?> <?php echo esc_html($en ? 'Shop online' : 'Magasiner en ligne'); ?></a>
        <a class="btn btn--line btn--lg" href="<?php echo esc_url(chst_map_url()); ?>" target="_blank" rel="noopener"><?php echo chk_icon('navigation', 18); ?> <?php echo esc_html($en ? 'Visit the store' : 'Visiter le magasin'); ?></a>
      </div>
    </div>
    <?php if (chst_top_cat_image(0)) : ?>
    <div class="ab-hero__art" aria-hidden="true">
      <span class="ab-hero__tile ab-hero__tile--a"><?php echo chst_top_cat_image(0, 'medium', ['loading' => 'eager']); ?></span>
      <span class="ab-hero__tile ab-hero__tile--b"><?php echo chst_top_cat_image(1, 'medium', ['loading' => 'eager']); ?></span>
      <span class="ab-hero__tile ab-hero__tile--c"><?php echo chst_top_cat_image(2, 'medium', ['loading' => 'eager']); ?></span>
      <span class="ab-hero__tile ab-hero__tile--d"><?php echo chst_top_cat_image(3, 'medium', ['loading' => 'eager']); ?></span>
    </div>
    <?php endif; ?>
  </div>
</section>

<div class="container ab">
  <ul class="ab-stats" aria-label="<?php echo esc_attr($en ? 'Key figures' : 'En chiffres'); ?>">
    <?php if ($count >= 10) : ?><li data-reveal><strong><?php echo esc_html(number_format_i18n($count >= 100 ? floor($count / 100) * 100 : $count)); ?>+</strong><span><?php echo esc_html($en ? 'products in store and online' : 'produits en magasin et en ligne'); ?></span></li><?php endif; ?>
    <?php if (count($cats) > 1) : ?><li data-reveal style="--d:.05s"><strong><?php echo (int) count($cats); ?></strong><span><?php echo esc_html($en ? 'product categories' : 'catégories de produits'); ?></span></li><?php endif; ?>
    <?php if ($open_days) : ?><li data-reveal style="--d:.1s"><strong><?php echo (int) $open_days; ?>/7</strong><span><?php echo esc_html($en ? 'days open each week' : 'jours d’ouverture par semaine'); ?></span></li><?php endif; ?>
    <?php if (!empty($deliv['enabled'])) : ?><li data-reveal style="--d:.15s"><strong><?php echo esc_html((float) $deliv['max_km']); ?> km</strong><span><?php echo esc_html($en ? 'delivery area around the store' : 'de zone de livraison autour du magasin'); ?></span></li><?php endif; ?>
  </ul>

  <section class="ab-values" aria-labelledby="h-values">
    <?php chst_section_head($en ? 'What drives us' : 'Ce qui nous anime', $en ? 'Our commitments' : 'Nos engagements', '', '', 'h-values'); ?>
    <ul>
      <li data-reveal><span class="ab-values__ic"><?php echo chk_icon('users', 26); ?></span><h3><?php echo esc_html($en ? 'Personal service' : 'Un service personnalisé'); ?></h3><p><?php echo esc_html($en ? 'Our passionate, knowledgeable team welcomes you with a smile and guides you, with service tailored to each customer for a unique, attentive, quality experience.' : 'Notre équipe passionnée et experte vous accueille avec le sourire et vous guide. Nous offrons un service adapté aux besoins de chaque client, pour une expérience unique, attentive et de qualité.'); ?></p></li>
      <li data-reveal style="--d:.06s"><span class="ab-values__ic"><?php echo chk_icon('award', 26); ?></span><h3><?php echo esc_html($en ? 'Quality guaranteed' : 'Qualité garantie'); ?></h3><p><?php echo esc_html($en ? 'Because you deserve the best, we offer products carefully chosen for their quality and excellence.' : 'Parce que vous méritez le meilleur, nous proposons des produits soigneusement choisis pour leur qualité et leur excellence.'); ?></p></li>
      <li data-reveal style="--d:.12s"><span class="ab-values__ic"><?php echo chk_icon('hand-heart', 26); ?></span><h3><?php echo esc_html($en ? 'Community and sharing' : 'Communauté et partage'); ?></h3><p><?php echo esc_html($en ? 'A local business, close to its customers: we listen to your requests and support our community.' : 'Un commerce de proximité, proche de ses clients : nous écoutons vos demandes et soutenons notre communauté.'); ?></p></li>
    </ul>
  </section>

  <?php if (chst_store_photos()) : ?>
  <section class="shopgal" aria-labelledby="h-shopgal">
    <div class="container">
      <?php chst_section_head($en ? 'In store' : 'En magasin', $en ? 'Step inside our store' : 'Entrez dans notre magasin', '', '', 'h-shopgal'); ?>
      <ul class="shopgal__grid">
        <?php $gi = 0; foreach (chst_store_photos() as $name => $cap) : ?>
          <li class="shopgal__item shopgal__item--<?php echo (int) $gi; ?>" data-reveal style="--d:<?php echo esc_attr((string) ($gi * 0.06)); ?>s">
            <?php echo chst_photo_img($name, '(min-width: 900px) 40vw, 90vw', false, $cap); ?>
            <span class="shopgal__cap"><?php echo esc_html($cap); ?></span>
          </li>
        <?php $gi++; endforeach; ?>
      </ul>
    </div>
  </section>
  <?php endif; ?>
  <?php if ($market) : ?>
  <section class="ab-offer" aria-labelledby="h-offer">
    <?php chst_section_head($en ? 'What we offer' : 'Notre offre', $en ? 'Our main categories' : 'Nos principales catégories', chk_shop_url(), $en ? 'Browse every aisle' : 'Voir tous les rayons', 'h-offer'); ?>
    <div class="ab-offer__grid ab-offer__grid--full">
      <ul class="ab-market">
        <?php foreach ($market as $i => $t) : ?>
          <li data-reveal style="--d:<?php echo esc_attr($i * .05); ?>s">
            <a href="<?php echo esc_url(get_term_link($t)); ?>">
              <span class="ab-market__img"><?php echo chst_cat_image($t, 'medium') ?: chk_icon(chk_category_icon($t), 40); ?></span>
              <span class="ab-market__txt"><strong><?php echo esc_html($t->name); ?></strong><span><?php echo esc_html(wp_trim_words(wp_strip_all_tags(term_description($t)), 16) ?: sprintf($en ? '%d products' : '%d produits', chk_category_count($t))); ?></span></span>
              <?php echo chk_icon('arrow-right', 18, 'ab-market__go'); ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
  <?php endif; ?>
</div>

<section class="community has-pbg" aria-labelledby="h-visit">
  <?php echo chst_photo_bg(1); ?>
  <div class="container community__grid">
    <div class="community__copy" data-reveal>
      <p class="eyebrow eyebrow--gold"><?php echo esc_html($en ? 'Come and see us' : 'Venez nous voir'); ?></p>
      <h2 id="h-visit" class="display"><?php echo esc_html(function_exists('chk_store_label') ? chk_store_label($en) : chst_store_name()); ?></h2>
      <div class="community__info">
        <div><?php echo chk_icon('map-pin', 20); ?><p><strong><?php echo esc_html(chst_store('street')); ?></strong><span><?php echo esc_html(chst_store('city') . ', ' . chst_store('region') . ' ' . chst_store('postal_code')); ?></span></p></div>
        <div><?php echo chk_icon('clock', 20); ?><p><?php foreach (chst_hours_lines() as [$dd, $tt]) : ?><span><strong><?php echo esc_html($dd); ?></strong> <?php echo esc_html($tt); ?></span><?php endforeach; ?></p></div>
      </div>
      <div class="hero__cta">
        <a class="btn btn--gold" href="<?php echo esc_url(chst_map_url()); ?>" target="_blank" rel="noopener"><?php echo chk_icon('navigation', 17); ?> <?php chk_e('Itinéraire'); ?></a>
        <a class="btn btn--line" href="<?php echo esc_url(home_url('/contact/')); ?>"><?php echo esc_html($en ? 'Contact us' : 'Nous joindre'); ?></a>
      </div>
    </div>
    <figure class="ab-map" data-reveal>
      <?php echo chst_area_map(3.2, (array) apply_filters('chst_area_map_places', []), 'abmap'); // phpcs:ignore ?>
    </figure>
  </div>
</section>
<?php
get_footer();
