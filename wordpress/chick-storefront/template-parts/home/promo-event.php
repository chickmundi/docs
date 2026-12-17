<?php
/**
 * Homepage: the next promotion event (about to start, or running with an end date), with a live countdown
 * and a few of its products. Only real campaigns from Chick Commerce > Promotions (with "bannière" on).
 */
defined('ABSPATH') || exit;
$events = function_exists('chk_promo_events') ? chk_promo_events() : [];
if (!$events) {
    return;
}
$e = $events[0];
$en = chk_is_en();
$soon = $e['state'] === 'scheduled';
$at = $soon ? $e['starts'] : $e['ends'];
// A mix of the offers (one beauty item, one grocery item…), a different mix on each visit.
$byPart = [];
foreach (array_filter(chk_promo_event_items($e), fn($x) => $x['stock']) as $x) {
    $byPart[$x['part']][] = $x;
}
foreach ($byPart as &$list) {
    $list = array_slice($list, 0, 24);
    shuffle($list);
}
unset($list);
$items = [];
for ($r = 0; count($items) < 12 && $r < 24; $r++) {
    foreach ($byPart as $list) {
        if (isset($list[$r]) && count($items) < 12) {
            $items[] = $list[$r];
        }
    }
}
$url = chst_promos_url() . ($soon ? '#bientot' : '#produits');
$when = chst_event_when($e);
?>
<section class="section evt<?php echo $soon ? ' is-soon' : ' is-live'; ?>" aria-labelledby="h-evt">
  <div class="container">
    <div class="evt__box" data-reveal>
      <div class="evt__intro">
        <p class="evt__eyebrow"><?php echo chk_icon($soon ? 'clock' : 'badge-percent', 16); ?> <?php echo esc_html($soon ? ($en ? 'Coming soon' : 'Bientôt') : ($en ? 'On now' : 'En cours')); ?><?php if ($e['where_label']) : ?> · <?php echo esc_html($e['where_label']); ?><?php endif; ?></p>
        <h2 id="h-evt"><?php echo esc_html($e['title']); ?></h2>
        <ul class="evt__deals"><?php foreach ($e['parts'] as $pt) : ?><li><?php echo esc_html($pt); ?></li><?php endforeach; ?></ul>
        <p class="evt__count"><span><?php echo esc_html($soon ? ($en ? 'Starts in' : 'Commence dans') : ($en ? 'Ends in' : 'Se termine dans')); ?></span> <strong data-countdown="<?php echo (int) $at; ?>" data-countdown-reload><?php echo esc_html(chst_end_label($at)); ?></strong></p>
        <p class="evt__when"><?php echo esc_html($when); ?></p>
        <a class="btn btn--gold" href="<?php echo esc_url($url); ?>"><?php echo esc_html($soon ? ($en ? 'Preview the deals' : 'Voir les produits en promo') : ($en ? 'Shop the deals' : 'Profiter des promos')); ?> <?php echo chk_icon('arrow-right', 16); ?></a>
      </div>
      <?php if ($items) : ?>
        <div class="prow-wrap evt__row" data-carousel data-autoplay>
          <ul class="prow prow--scroll">
            <?php foreach ($items as $it) : $p = wc_get_product($it['id']); if (!$p) { continue; } ?>
              <li><?php get_template_part('template-parts/card', null, $soon ? ['product' => $p, 'compact' => true, 'soon' => $it + ['when' => $when, 'starts' => $e['starts']]] : ['product' => $p, 'compact' => true]); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
