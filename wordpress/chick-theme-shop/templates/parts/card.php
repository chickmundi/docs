<?php
/** One product card of the catalog. Expects $card (WP_Post). */
defined('ABSPATH') || exit;

$c_img = cts_item_images($card, 'large');
$c_kind = cts_meta($card, 'kind') ?: 'theme';
$c_kinds = cts_kinds();
$c_price = cts_item_price($card);
$c_url = cts_url(cts_lang(), $card->post_name);
$c_soon = cts_meta($card, 'soon') === '1';
$c_trial = cts_item_trial_days($card);
?>
<article class="cts-card reveal" data-kind="<?php echo esc_attr($c_kind); ?>">
	<a class="cts-card__shot" href="<?php echo esc_url($c_url); ?>" tabindex="-1" aria-hidden="true">
		<span class="browser"><span class="browser__bar"><i></i><i></i><i></i></span>
			<?php if ($c_img) : ?>
				<img src="<?php echo esc_url($c_img[0]['src']); ?>" <?php echo $c_img[0]['srcset'] ? 'srcset="' . esc_attr($c_img[0]['srcset']) . '" sizes="(max-width: 700px) 100vw, 33vw"' : ''; ?> width="<?php echo (int) $c_img[0]['w']; ?>" height="<?php echo (int) $c_img[0]['h']; ?>" loading="lazy" alt="">
			<?php else : ?>
				<span class="cts-card__blank"><?php echo esc_html(cts_item_name($card)); ?></span>
			<?php endif; ?>
		</span>
	</a>
	<div class="cts-card__body">
		<p class="cts-card__tags">
			<span class="cts-tag"><?php echo esc_html(cts_t($c_kinds[$c_kind][0] ?? '', $c_kinds[$c_kind][1] ?? '')); ?></span>
			<?php if ($c_soon) : ?><span class="cts-tag cts-tag--soon"><?php echo esc_html(cts_t('Coming soon', 'Bientôt')); ?></span>
			<?php elseif ($c_trial) : ?><span class="cts-tag cts-tag--trial"><?php echo esc_html(sprintf(cts_t('%d-day free trial', 'Essai gratuit %d jours'), $c_trial)); ?></span><?php endif; ?>
		</p>
		<h3><a href="<?php echo esc_url($c_url); ?>"><?php echo esc_html(cts_item_name($card)); ?></a></h3>
		<p class="cts-card__tagline"><?php echo esc_html(cts_item_text($card, 'tagline')); ?></p>
		<div class="cts-card__foot">
			<p class="cts-card__price"><?php echo $c_price['from'] ? '<small>' . esc_html(cts_t('from', 'à partir de')) . '</small> ' : ''; ?><strong><?php echo esc_html($c_price['amount']); ?></strong> <?php echo $c_price['period'] ? '<small>' . esc_html($c_price['period']) . '</small>' : ''; ?></p>
			<a class="btn btn--outline btn--sm" href="<?php echo esc_url($c_url); ?>"><span><?php echo esc_html(cts_t('View', 'Voir')); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a>
		</div>
	</div>
</article>
