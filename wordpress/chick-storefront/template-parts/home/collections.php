<?php
/** "Selon vos besoins": the biggest categories, each with a few of its best sellers. */
defined('ABSPATH') || exit;
$en = chk_is_en();
$needs = [];
foreach (chst_top_cats(4) as $t) {
    $desc = wp_trim_words(wp_strip_all_tags(term_description($t)), 14);
    $needs[] = [$t->slug, chk_category_icon($t), $t->name, $desc !== '' ? $desc : sprintf($en ? '%d products to discover.' : '%d produits à découvrir.', chk_category_count($t))];
}
$cards = [];
foreach ($needs as [$slug, $icon, $title, $text]) {
    $term = get_term_by('slug', $slug, 'product_cat');
    if (!$term) {
        continue;
    }
    $products = chst_pick(chst_products(['category' => [$slug], 'limit' => 12, 'orderby' => 'popularity']), 3, 'need-' . $slug);
    if (count($products) < 1) {
        continue;
    }
    $cards[] = [$term, $icon, $title, $text, $products];
}
if (!$cards) {
    return;
}
?>
<section class="section" aria-labelledby="h-needs">
  <div class="container">
    <?php chst_section_head($en ? 'Shop by need' : 'Selon vos besoins', $en ? 'What are you shopping for today?' : 'Que cherchez-vous aujourd’hui ?', '', '', 'h-needs'); ?>
    <ul class="needs">
      <?php foreach ($cards as [$term, $icon, $title, $text, $products]) : ?>
        <li data-reveal>
          <a class="need" href="<?php echo esc_url(get_term_link($term)); ?>">
            <span class="need__ic"><?php echo chk_icon($icon, 22); ?></span>
            <strong class="need__title"><?php echo esc_html($title); ?></strong>
            <span class="need__text"><?php echo esc_html($text); ?></span>
            <span class="need__thumbs" aria-hidden="true">
              <?php foreach ($products as $p) : ?><span><?php echo $p->get_image('woocommerce_gallery_thumbnail', ['alt' => '', 'loading' => 'lazy']); ?></span><?php endforeach; ?>
            </span>
            <span class="link-arrow"><?php echo esc_html(sprintf($en ? '%d products' : '%d produits', chk_category_count($term))); ?> <?php echo chk_icon('arrow-right', 15); ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
