<?php
/** Promotional banners, edited in Chick Commerce > Paramètres > Page d'accueil. */
defined('ABSPATH') || exit;
$home = $args['home'] ?? [];
$l = chk_is_en() ? 'en' : 'fr';
$banners = array_values(array_filter((array) ($home['banners'] ?? []), fn($b) => !empty($b['on']) && trim((string) ($b['title_fr'] ?? '')) !== ''));
if (!$banners && empty($home['banners'])) {
    // Nothing set yet: one banner per big category (its name, its picture).
    $tones = ['green', 'terracotta', 'gold'];
    foreach (array_slice(chst_top_cats(3), 0, 3) as $i => $t) {
        $n = chk_category_count($t);
        $banners[] = ['on' => true, 'tone' => $tones[$i], 'cat' => $t->slug, 'url' => '', 'image' => '',
            'eyebrow_fr' => 'À découvrir', 'eyebrow_en' => 'Discover', 'title_fr' => $t->name, 'title_en' => $t->name,
            'text_fr' => sprintf('%d produits', $n), 'text_en' => sprintf('%d products', $n), 'cta_fr' => 'Voir la sélection', 'cta_en' => 'Shop now'];
    }
}
if (!$banners) {
    return;
}
?>
<section class="section section--tight" aria-label="<?php echo esc_attr($l === 'en' ? 'Featured' : 'À la une'); ?>">
  <div class="container">
    <div class="banners banners--<?php echo count($banners); ?>">
      <?php foreach ($banners as $i => $b) :
          $term = !empty($b['cat']) ? get_term_by('slug', $b['cat'], 'product_cat') : null;
          $url = $b['url'] ?: ($term ? get_term_link($term) : chk_shop_url());
          $txt = fn($k) => trim((string) ($b["{$k}_{$l}"] ?? '')) ?: trim((string) ($b["{$k}_fr"] ?? ''));
          $img = $b['image'] ? sprintf('<img src="%s" alt="" loading="lazy" decoding="async">', esc_url($b['image'])) : ($term ? chst_cat_image($term, 'medium') : '');
          ?>
        <a class="banner banner--<?php echo esc_attr($b['tone'] ?: 'green'); ?><?php echo $i === 0 ? ' banner--wide' : ''; ?>" href="<?php echo esc_url(is_wp_error($url) ? chk_shop_url() : $url); ?>" data-reveal>
          <span class="banner__txt">
            <?php if ($txt('eyebrow')) : ?><span class="eyebrow"><?php echo esc_html($txt('eyebrow')); ?></span><?php endif; ?>
            <strong class="banner__title"><?php echo esc_html($txt('title')); ?></strong>
            <?php if ($txt('text')) : ?><span class="banner__text"><?php echo esc_html($txt('text')); ?></span><?php endif; ?>
            <span class="banner__cta"><?php echo esc_html($txt('cta') ?: ($l === 'en' ? 'Discover' : 'Découvrir')); ?> <?php echo chk_icon('arrow-right', 16); ?></span>
          </span>
          <?php if ($img) : ?><span class="banner__img"><?php echo $img; // phpcs:ignore ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
