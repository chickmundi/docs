<?php
/** Product page for any theme or plugin added under "Produits du shop". */
defined('ABSPATH') || exit;

$item = cts_current_item();
$fr = cts_lang() === 'fr';
$kind = cts_meta($item, 'kind') ?: 'theme';
$kind_l = cts_kinds()[$kind] ?? cts_kinds()['theme'];
$price = cts_item_price($item);
$images = cts_item_images($item, 'large');
$features = cts_item_features($item);
$trial = cts_item_trial_days($item);
$req = cts_request_kind($item);
$buy = cts_meta($item, 'buy_url');
$demo = cts_meta($item, 'demo_url');
$version = cts_meta($item, 'version');
$requires = cts_meta($item, 'requires');
$others = array_slice(array_values(array_filter(cts_items(), fn($i) => $i->ID !== $item->ID)), 0, 3);

if ($req === 'notify') {
    $main = [cts_t('Notify me when it’s out', 'Me prévenir à la sortie'), '#request', false];
} elseif ($buy !== '') {
    $main = [cts_t('Buy now', 'Acheter'), $buy, true];
} elseif ($trial) {
    $main = [sprintf(cts_t('Start your %d-day free trial', 'Essai gratuit de %d jours'), $trial), '#request', false];
} else {
    $main = [cts_t('Get it', 'Le demander'), '#request', false];
}
$form_title = [
    'notify' => cts_t('Be the first to know.', 'Soyez prévenu en premier.'),
    'trial' => sprintf(cts_t('Try it free for %d days.', 'Essayez-le %d jours gratuitement.'), $trial),
    'get' => $buy !== '' ? cts_t('A question before buying?', 'Une question avant d’acheter ?') : cts_t('Request it.', 'Demandez-le.'),
][$req];

get_header();
?>
<main id="main" class="cts">

<section class="page-hero cts-hero">
	<div class="hero__bg" aria-hidden="true"><span class="blob blob--a"></span><span class="blob blob--b"></span><span class="grid-lines"></span></div>
	<div class="container page-hero__inner">
		<?php echo cts_crumbs($item); // phpcs:ignore ?>
		<?php echo cts_eyebrow('05', cts_t($kind_l[0], $kind_l[1]) . ($req === 'notify' ? ' · ' . cts_t('Coming soon', 'Bientôt disponible') : ''), true); // phpcs:ignore ?>
		<h1 class="page-hero__title reveal"><?php echo esc_html(cts_item_name($item)); ?></h1>
		<p class="page-hero__lead reveal"><?php echo esc_html(cts_item_text($item, 'tagline')); ?></p>
		<p class="cts-hero__price reveal"><?php echo $price['from'] ? '<small>' . esc_html(cts_t('from', 'à partir de')) . '</small> ' : ''; ?><strong><?php echo esc_html($price['amount']); ?></strong><?php echo $price['period'] ? ' <small>' . esc_html($price['period']) . '</small>' : ''; ?></p>
		<div class="hero__btns reveal">
			<a class="btn btn--lime" href="<?php echo esc_url($main[1]); ?>"<?php echo $main[2] ? ' rel="noopener"' : ''; ?>><span><?php echo esc_html($main[0]); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a>
			<?php if ($demo !== '') : ?>
				<a class="btn btn--ghost" href="<?php echo esc_url($demo); ?>" target="_blank" rel="noopener"><span><?php echo esc_html(cts_t('Live demo', 'Démo en ligne')); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a>
			<?php elseif ($buy !== '' && $req !== 'notify') : ?>
				<a class="btn btn--ghost" href="#request"><span><?php echo esc_html(cts_t('Ask a question', 'Poser une question')); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a>
			<?php endif; ?>
		</div>
		<?php if ($version !== '' || $requires !== '') : ?>
			<ul class="cts-hero__facts reveal">
				<?php if ($version !== '') : ?><li><?php echo cts_check() . esc_html(cts_t('Version', 'Version') . ' ' . $version); // phpcs:ignore ?></li><?php endif; ?>
				<?php if ($requires !== '') : ?><li><?php echo cts_check() . esc_html($requires); // phpcs:ignore ?></li><?php endif; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>

<?php if ($images) : ?>
<section class="section section--tight" aria-label="<?php echo esc_attr(cts_t('Screenshots', 'Captures d’écran')); ?>">
	<div class="container">
		<div class="cts-gallery">
			<?php foreach ($images as $i => $im) : ?>
				<figure class="cts-shot<?php echo $i === 0 ? ' cts-shot--main' : ''; ?> reveal">
					<div class="browser<?php echo $i === 0 ? ' browser--lg' : ''; ?>"><div class="browser__bar"><i></i><i></i><i></i></div>
						<img src="<?php echo esc_url($im['src']); ?>" <?php echo $im['srcset'] ? 'srcset="' . esc_attr($im['srcset']) . '" sizes="(max-width: 900px) 100vw, ' . ($i === 0 ? '80vw' : '40vw') . '"' : ''; ?> width="<?php echo (int) $im['w']; ?>" height="<?php echo (int) $im['h']; ?>" alt="<?php echo esc_attr($im['alt']); ?>"<?php echo $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"'; ?>>
					</div>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section">
	<div class="container cts-detail">
		<div class="cts-detail__text">
			<?php echo cts_eyebrow('01', cts_t('About it', 'Présentation')); // phpcs:ignore ?>
			<div class="prose cts-prose"><?php echo wp_kses_post(cts_item_description($item)); ?></div>
		</div>
		<?php if ($features) : ?>
			<div class="cts-detail__features">
				<h2 class="cts-h3"><?php echo esc_html(cts_t('What it does', 'Ce qu’il fait')); ?></h2>
				<ul class="cts-checks">
					<?php foreach ($features as $f) : ?><li><?php echo cts_check() . esc_html($f); // phpcs:ignore ?></li><?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
</section>

<section class="section section--cream" id="request">
	<div class="container cts-start">
		<div class="cts-start__intro">
			<?php echo cts_eyebrow('02', $req === 'notify' ? cts_t('Coming soon', 'Bientôt') : cts_t('Get it', 'Obtenir'), false); // phpcs:ignore ?>
			<h2 class="h2"><?php echo esc_html($form_title); ?></h2>
			<p class="cts-muted"><?php echo esc_html($req === 'notify' ? cts_t('Leave your email and we will write to you once when it is available.', 'Laissez votre courriel : nous vous écrirons une fois, à sa sortie.') : cts_t('Tell us about your project. We reply by email with the next steps.', 'Parlez-nous de votre projet. Nous vous répondons par courriel avec la suite.')); ?></p>
			<?php if ($buy !== '' && $req !== 'notify') : ?>
				<p><a class="btn btn--lime" href="<?php echo esc_url($buy); ?>" rel="noopener"><span><?php echo esc_html(cts_t('Or buy it now', 'Ou achetez-le maintenant')); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a></p>
			<?php endif; ?>
		</div>
		<?php include CTS_DIR . 'templates/parts/request-form.php'; ?>
	</div>
</section>

<?php if ($others) : ?>
<section class="section">
	<div class="container">
		<div class="section-head"><div><?php echo cts_eyebrow('03', cts_t('Also in the shop', 'Aussi dans la boutique')); // phpcs:ignore ?><h2 class="h2"><?php echo esc_html(cts_t('You may also like.', 'À voir aussi.')); ?></h2></div><a class="btn btn--outline" href="<?php echo esc_url(cts_url(cts_lang())); ?>"><span><?php echo esc_html(cts_t('All products', 'Tous les produits')); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a></div>
		<div class="cts-grid">
			<?php
			foreach ($others as $card) {
				include CTS_DIR . 'templates/parts/card.php';
			}
			?>
		</div>
	</div>
</section>
<?php endif; ?>

</main>
<?php
get_footer();
