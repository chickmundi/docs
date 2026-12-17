<?php
/** Shop home: every published product, with filters by kind. */
defined('ABSPATH') || exit;

$fr = cts_lang() === 'fr';
$items = cts_items();
$kinds = cts_kinds();
$present = array_values(array_unique(array_map(fn($i) => cts_meta($i, 'kind') ?: 'theme', $items)));
$custom = home_url('/services/wordpress-themes-plugins/');

get_header();
?>
<main id="main" class="cts">

<section class="page-hero cts-hero">
	<div class="hero__bg" aria-hidden="true"><span class="blob blob--a"></span><span class="blob blob--b"></span><span class="grid-lines"></span></div>
	<div class="container page-hero__inner">
		<?php echo cts_crumbs(); // phpcs:ignore ?>
		<?php echo cts_eyebrow('05', cts_t('Shop · WordPress themes and plugins', 'Boutique · thèmes et plugins WordPress'), true); // phpcs:ignore ?>
		<h1 class="page-hero__title reveal"><?php echo $fr ? 'Thèmes et plugins, <span class="hl">prêts à servir.</span>' : 'Themes and plugins, <span class="hl">ready to use.</span>'; // phpcs:ignore ?></h1>
		<p class="page-hero__lead reveal"><?php echo esc_html(cts_t(
			'WordPress themes and plugins we build from real client projects: fast, in French and English, with no page builder, and with help from the people who wrote them.',
			'Des thèmes et plugins WordPress tirés de vrais projets clients : rapides, en français et en anglais, sans constructeur de pages, avec l’aide de ceux qui les ont écrits.'
		)); ?></p>
		<div class="hero__btns reveal">
			<a class="btn btn--lime" href="#catalog"><span><?php echo esc_html(cts_t('Browse the shop', 'Voir les produits')); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a>
			<a class="btn btn--ghost" href="<?php echo esc_url($custom); ?>"><span><?php echo esc_html(cts_t('Need something custom?', 'Besoin de sur-mesure ?')); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a>
		</div>
		<p class="cts-hero__switch reveal"><?php echo cts_lang_switch(); // phpcs:ignore ?></p>
	</div>
</section>

<section class="section" id="catalog">
	<div class="container">
		<div class="section-head"><div><?php echo cts_eyebrow('01', cts_t('Catalog', 'Catalogue')); // phpcs:ignore ?><h2 class="h2"><?php echo esc_html(cts_t('All products.', 'Tous les produits.')); ?></h2></div>
			<?php if (count($present) > 1) : ?>
				<div class="cts-filters" role="group" aria-label="<?php echo esc_attr(cts_t('Filter by type', 'Filtrer par type')); ?>">
					<button type="button" class="cts-filter is-on" data-filter="" aria-pressed="true"><?php echo esc_html(cts_t('All', 'Tout')); ?></button>
					<?php foreach ($kinds as $k => $l) : ?>
						<?php if (in_array($k, $present, true)) : ?>
							<button type="button" class="cts-filter" data-filter="<?php echo esc_attr($k); ?>" aria-pressed="false"><?php echo esc_html($fr ? $l[1] : $l[0]); ?></button>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<div class="cts-grid">
			<?php
			foreach ($items as $card) {
				include CTS_DIR . 'templates/parts/card.php';
			}
			?>
			<article class="cts-card cts-card--more reveal">
				<div class="cts-card__body">
					<p class="cts-card__tags"><span class="cts-tag"><?php echo esc_html(cts_t('More on the way', 'D’autres arrivent')); ?></span></p>
					<h3><?php echo esc_html(cts_t('Need a theme or plugin that isn’t here?', 'Besoin d’un thème ou d’un plugin qui n’est pas ici ?')); ?></h3>
					<p class="cts-card__tagline"><?php echo esc_html(cts_t('New themes and plugins are added regularly. We also build them to order, for your brand and your workflows.', 'De nouveaux thèmes et plugins s’ajoutent régulièrement. Nous en construisons aussi sur mesure, pour votre marque et votre façon de travailler.')); ?></p>
					<div class="cts-card__foot"><a class="btn btn--dark btn--sm" href="<?php echo esc_url($custom); ?>"><span><?php echo esc_html(cts_t('Custom WordPress work', 'WordPress sur mesure')); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></a></div>
				</div>
			</article>
		</div>
	</div>
</section>

<section class="section section--dark">
	<div class="container">
		<div class="section-head"><div><?php echo cts_eyebrow('02', cts_t('Why Chick', 'Pourquoi Chick'), true); // phpcs:ignore ?><h2 class="h2"><?php echo $fr ? 'Faits pour <span class="hl">durer.</span>' : 'Built to <span class="hl">last.</span>'; // phpcs:ignore ?></h2></div></div>
		<div class="solutions">
			<?php
			$why = [
				[cts_t('Proven on real sites', 'Éprouvés sur de vrais sites'), cts_t('Built from what we learn building and running sites for our clients, then made ready for your own brand.', 'Construits à partir de ce que nous apprenons en créant et en gérant les sites de nos clients, puis prêts à recevoir votre marque.')],
				[cts_t('No page builder', 'Sans constructeur de pages'), cts_t('Plain, light WordPress code: fast pages, fewer things to break, easy updates.', 'Du code WordPress simple et léger : pages rapides, moins de pannes, mises à jour faciles.')],
				[cts_t('French and English', 'Français et anglais'), cts_t('Bilingual from the start, for Canada, Cameroon and everywhere in between.', 'Bilingue dès le départ, pour le Canada, le Cameroun et partout ailleurs.')],
				[cts_t('Help from the authors', 'L’aide des auteurs'), cts_t('Questions go to the people who wrote the code, by email, in French or English.', 'Vos questions vont à ceux qui ont écrit le code, par courriel, en français ou en anglais.')],
			];
			foreach ($why as $i => [$h, $p]) {
				echo '<article class="solution reveal"><small>' . esc_html(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) . '</small><h3>' . esc_html($h) . '</h3><p>' . esc_html($p) . '</p></article>';
			}
			?>
		</div>
	</div>
</section>

<section class="section">
	<div class="container cts-faq-wrap">
		<div><?php echo cts_eyebrow('03', cts_t('Questions', 'Questions')); // phpcs:ignore ?><h2 class="h2"><?php echo esc_html(cts_t('Good to know.', 'Bon à savoir.')); ?></h2></div>
		<div class="faq">
			<?php
			$faq = [
				[cts_t('How do I buy?', 'Comment acheter ?'), cts_t('Open a product and use its main button: a free trial, a purchase, or a request form. We reply by email with the files and, if needed, your licence key.', 'Ouvrez un produit et utilisez son bouton principal : essai gratuit, achat ou formulaire de demande. Nous vous répondons par courriel avec les fichiers et, s’il le faut, votre clé de licence.')],
				[cts_t('Can you install it for me?', 'Pouvez-vous l’installer pour moi ?'), cts_t('Yes. We can install and set it up on your hosting, or host the site for you. Mention it in your request.', 'Oui. Nous pouvons l’installer et le régler chez votre hébergeur, ou héberger le site pour vous. Précisez-le dans votre demande.')],
				[cts_t('What licence are they under?', 'Sous quelle licence sont-ils ?'), cts_t('Our themes and plugins are released under the GPL licence, like WordPress itself. Paid plans give you the licence key, the features of your plan and our help.', 'Nos thèmes et plugins sont publiés sous la licence GPL, comme WordPress. Les forfaits payants donnent la clé de licence, les fonctions du forfait et notre aide.')],
				[cts_t('Can you change one to fit my business?', 'Pouvez-vous en adapter un à mon entreprise ?'), cts_t('Yes. Tell us what you need in the request form, or start a custom project with us.', 'Oui. Dites-nous ce qu’il vous faut dans le formulaire de demande, ou lancez un projet sur mesure avec nous.')],
			];
			foreach ($faq as [$q, $a]) {
				echo '<details class="faq__item"><summary>' . esc_html($q) . cts_plus() . '</summary><p>' . esc_html($a) . '</p></details>'; // phpcs:ignore
			}
			?>
		</div>
	</div>
</section>

</main>
<?php
get_footer();
