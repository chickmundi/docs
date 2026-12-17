<?php
/**
 * Sales page for Chick Commerce, inside the site theme's header and footer.
 * Uses the theme's own building blocks (page-hero, section, eyebrow, h2, btn, faq, cta-band)
 * and adds a few of its own in assets/shop.css (classes starting with cts-).
 */
defined('ABSPATH') || exit;

$fr = cts_lang() === 'fr';
$img = CTS_URL . 'assets/img/';
$arrow = '<i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg></i>';
$check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
$plus = '<i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></i>';
$eyebrow = fn(string $num, string $text, bool $dark = false) => '<p class="eyebrow' . ($dark ? ' eyebrow--dark' : '') . '"><span class="eyebrow__num">' . esc_html($num) . '</span><span class="eyebrow__line"></span><span>' . esc_html($text) . '</span></p>';
$plans = cts_plans();
$labels = cts_module_labels();
$days = cts_trial_days();
$case = home_url('/work/marche-chemin-du-roy/');

get_header();
?>
<main id="main" class="cts">

<section class="page-hero cts-hero">
	<div class="hero__bg" aria-hidden="true"><span class="blob blob--a"></span><span class="blob blob--b"></span><span class="grid-lines"></span></div>
	<div class="container page-hero__inner">
		<nav class="crumbs" aria-label="<?php echo esc_attr(cts_t('Breadcrumb', 'Fil d’Ariane')); ?>"><a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(cts_t('Home', 'Accueil')); ?></a><span>/</span><a href="<?php echo esc_url(home_url('/services/wordpress-themes-plugins/')); ?>"><?php echo esc_html(cts_t('WordPress themes and plugins', 'Thèmes et plugins WordPress')); ?></a><span>/</span><span aria-current="page">Chick Commerce</span></nav>
		<?php echo $eyebrow('05', cts_t('Ready-made WordPress store · theme + plugin', 'Boutique WordPress clé en main · thème + plugin'), true); // phpcs:ignore ?>
		<h1 class="page-hero__title reveal"><?php echo $fr ? 'Votre boutique en ligne, <span class="hl">prête à vendre.</span>' : 'Your online store, <span class="hl">ready to sell.</span>'; // phpcs:ignore ?></h1>
		<p class="page-hero__lead reveal"><?php echo esc_html(cts_t(
			'Chick Commerce is a WooCommerce theme and plugin built for local shops: French and English, delivery and pickup, WhatsApp orders, promotions and a phone app for your team. Add your logo, colours and products, and start selling.',
			'Chick Commerce est un thème et un plugin WooCommerce pensés pour les commerces de quartier : français et anglais, livraison et cueillette, commandes WhatsApp, promotions et app mobile pour votre équipe. Ajoutez votre logo, vos couleurs et vos produits, et commencez à vendre.'
		)); ?></p>
		<div class="hero__btns reveal">
			<a class="btn btn--lime" href="#start"><span><?php echo esc_html(sprintf(cts_t('Start your %d-day free trial', 'Essai gratuit de %d jours'), $days)); ?></span><?php echo $arrow; // phpcs:ignore ?></a>
			<a class="btn btn--ghost" href="#plans"><span><?php echo esc_html(cts_t('See the plans', 'Voir les forfaits')); ?></span><?php echo $arrow; // phpcs:ignore ?></a>
		</div>
		<ul class="cts-hero__facts reveal">
			<li><?php echo $check . esc_html(cts_t('WordPress + WooCommerce', 'WordPress + WooCommerce')); // phpcs:ignore ?></li>
			<li><?php echo $check . esc_html(cts_t('French and English built in', 'Français et anglais inclus')); // phpcs:ignore ?></li>
			<li><?php echo $check . esc_html(cts_t('No page builder', 'Sans constructeur de pages')); // phpcs:ignore ?></li>
		</ul>
	</div>
</section>

<section class="section section--tight cts-show" aria-label="<?php echo esc_attr(cts_t('Screenshots', 'Captures d’écran')); ?>">
	<div class="container">
		<div class="cts-show__grid">
			<figure class="cts-shot cts-shot--main reveal">
				<div class="browser browser--lg"><div class="browser__bar"><i></i><i></i><i></i><span>votre-boutique.com</span></div>
					<img src="<?php echo esc_url($img . 'demo-grocery.webp'); ?>" srcset="<?php echo esc_url($img . 'demo-grocery-800.webp'); ?> 800w, <?php echo esc_url($img . 'demo-grocery.webp'); ?> 1280w" sizes="(max-width: 900px) 100vw, 60vw" width="1280" height="800" alt="<?php echo esc_attr(cts_t('Chick Commerce home page, grocery preset, green palette', 'Accueil Chick Commerce, épicerie, palette verte')); ?>" fetchpriority="high">
				</div>
				<figcaption><?php echo esc_html(cts_t('Grocery · Forest palette', 'Épicerie · palette Forêt')); ?></figcaption>
			</figure>
			<figure class="cts-shot cts-shot--phone reveal">
				<div class="cts-phone"><img src="<?php echo esc_url($img . 'demo-mobile.webp'); ?>" width="390" height="760" loading="lazy" alt="<?php echo esc_attr(cts_t('The same store on a phone', 'La même boutique sur téléphone')); ?>"></div>
				<figcaption><?php echo esc_html(cts_t('On a phone', 'Sur téléphone')); ?></figcaption>
			</figure>
			<figure class="cts-shot reveal">
				<div class="browser"><div class="browser__bar"><i></i><i></i><i></i><span>resto.com</span></div>
					<img src="<?php echo esc_url($img . 'demo-restaurant-800.webp'); ?>" width="800" height="500" loading="lazy" alt="<?php echo esc_attr(cts_t('Restaurant preset, blue palette and sans-serif font', 'Restaurant, palette bleue et police sans empattement')); ?>">
				</div>
				<figcaption><?php echo esc_html(cts_t('Restaurant · Ocean palette', 'Restaurant · palette Océan')); ?></figcaption>
			</figure>
			<figure class="cts-shot reveal">
				<div class="browser"><div class="browser__bar"><i></i><i></i><i></i><span>boutique.com</span></div>
					<img src="<?php echo esc_url($img . 'demo-retail-800.webp'); ?>" width="800" height="500" loading="lazy" alt="<?php echo esc_attr(cts_t('Retail preset, wine palette and classic font', 'Boutique, palette bordeaux et police classique')); ?>">
				</div>
				<figcaption><?php echo esc_html(cts_t('Retail · Wine palette', 'Boutique · palette Bordeaux')); ?></figcaption>
			</figure>
		</div>
		<p class="cts-show__note"><?php echo esc_html(cts_t('One theme, three settings. Screenshots of our demo store with test products.', 'Un seul thème, trois réglages. Captures de notre boutique de démonstration, avec des produits de test.')); ?></p>
	</div>
</section>

<section class="section section--tight">
	<div class="container cts-proof reveal">
		<div>
			<?php echo $eyebrow('→', cts_t('Proven in a real store', 'Éprouvé dans une vraie boutique')); // phpcs:ignore ?>
			<p class="cts-proof__text"><?php echo esc_html(cts_t(
				'Chick Commerce comes from the store we built and run for Marché Chemin-du-Roy, a grocery store with more than 1,100 products, delivery, pickup and WhatsApp orders. We took out everything specific to them and made it yours to brand.',
				'Chick Commerce vient de la boutique que nous avons construite et que nous gérons pour le Marché Chemin-du-Roy, une épicerie de plus de 1 100 produits, avec livraison, cueillette et commandes WhatsApp. Nous en avons retiré tout ce qui leur était propre pour que vous puissiez y mettre votre marque.'
			)); ?></p>
		</div>
		<a class="btn btn--outline" href="<?php echo esc_url($case); ?>"><span><?php echo esc_html(cts_t('Read the case study', 'Lire l’étude de cas')); ?></span><?php echo $arrow; // phpcs:ignore ?></a>
	</div>
</section>

<section class="section section--dark" id="included">
	<div class="container">
		<div class="section-head"><div><?php echo $eyebrow('01', cts_t('What’s in the box', 'Ce qui est inclus'), true); // phpcs:ignore ?><h2 class="h2"><?php echo $fr ? 'Tout pour <span class="hl">vendre</span> en ligne.' : 'Everything to <span class="hl">sell</span> online.'; // phpcs:ignore ?></h2></div><p class="section-head__text"><?php echo esc_html(cts_t('In every plan: the theme, the plugin and these features.', 'Dans tous les forfaits : le thème, le plugin et ces fonctions.')); ?></p></div>
		<div class="solutions">
			<?php
			$items = [
				[cts_t('Your brand', 'Votre marque'), cts_t('Your logo, six ready palettes or your own colours, a choice of fonts and your store photos, set from one screen.', 'Votre logo, six palettes prêtes ou vos propres couleurs, un choix de polices et vos photos, réglés depuis un seul écran.')],
				[cts_t('French and English', 'Français et anglais'), cts_t('Every page, email and button in both languages, with a language switch for your customers.', 'Chaque page, courriel et bouton dans les deux langues, avec un sélecteur de langue pour vos clients.')],
				[cts_t('Delivery and pickup', 'Livraison et cueillette'), cts_t('Delivery price by distance from your store, a free-delivery threshold, and in-store pickup.', 'Prix de livraison selon la distance du magasin, seuil de livraison gratuite et cueillette en magasin.')],
				[cts_t('WhatsApp orders', 'Commandes WhatsApp'), cts_t('Customers can send their cart to your WhatsApp in one tap, as well as order online.', 'Vos clients peuvent envoyer leur panier sur votre WhatsApp en un geste, en plus de commander en ligne.')],
				[cts_t('Phone app for your team', 'App mobile pour l’équipe'), cts_t('New orders and notifications on your phone, installed from the browser.', 'Les nouvelles commandes et les notifications sur votre téléphone, installée depuis le navigateur.')],
				[cts_t('Search engines', 'Moteurs de recherche'), cts_t('Store details, product data and page descriptions that Google and AI assistants can read.', 'Infos du commerce, données produits et descriptions de pages lisibles par Google et les assistants IA.')],
				[cts_t('Privacy (Law 25)', 'Vie privée (Loi 25)'), cts_t('A cookie consent banner and the standard pages, including the privacy policy draft.', 'Une bannière de consentement aux témoins et les pages de base, dont un brouillon de politique de confidentialité.')],
				[cts_t('Fast pages', 'Pages rapides'), cts_t('No page builder: light code, only the fonts you use, and pages that load quickly on phones.', 'Sans constructeur de pages : code léger, seulement les polices utilisées, et des pages rapides sur téléphone.')],
			];
			foreach ($items as $i => [$h, $p]) {
				echo '<article class="solution reveal"><small>' . esc_html(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) . '</small><h3>' . esc_html($h) . '</h3><p>' . esc_html($p) . '</p></article>';
			}
			?>
		</div>
	</div>
</section>

<section class="section">
	<div class="container">
		<div class="section-head"><div><?php echo $eyebrow('02', cts_t('Made for your business', 'Fait pour votre commerce')); // phpcs:ignore ?><h2 class="h2"><?php echo esc_html(cts_t('Pick your type of store.', 'Choisissez votre type de commerce.')); ?></h2></div><p class="section-head__text cts-muted"><?php echo esc_html(cts_t('Each type sets the home page wording and switches on the features that fit. You can change both later.', 'Chaque type règle les textes de l’accueil et active les fonctions qui conviennent. Vous pouvez changer les deux ensuite.')); ?></p></div>
		<div class="cts-types">
			<?php
			$types = [
				['basket', cts_t('Grocery or market', 'Épicerie ou marché'), cts_t('Departments, delivery and pickup, flash sales, “bought together” and restock reminders.', 'Rayons, livraison et cueillette, ventes éclair, « souvent achetés ensemble » et relances de retour en stock.')],
				['bowl', cts_t('Restaurant or take-out', 'Restaurant ou plats à emporter'), cts_t('Home page made for dishes, delivery or take-out, promotions and WhatsApp orders.', 'Accueil pensé pour les plats, livraison ou à emporter, promotions et commandes WhatsApp.')],
				['bag', cts_t('Retail shop', 'Boutique de détail'), cts_t('Product variations, secure payment, promotions and reminders.', 'Variations de produits, paiement sécurisé, promotions et relances.')],
				['store', cts_t('Showcase site', 'Site vitrine'), cts_t('Your business, hours, address and contact, with no online shop.', 'Votre commerce, vos heures, votre adresse et vos coordonnées, sans boutique en ligne.')],
			];
			$icons = [
				'basket' => '<path d="m5 11 4-7M19 11l-4-7M2 11h20M3.5 11l1.6 7.4A2 2 0 0 0 7 20h10a2 2 0 0 0 1.9-1.6l1.6-7.4M9 15v1M15 15v1"/>',
				'bowl' => '<path d="M3 11h18a9 9 0 0 1-18 0ZM12 3v3M8 4.5 9 6M16 4.5 15 6"/>',
				'bag' => '<path d="M6 7h12l1 13H5L6 7ZM9 7a3 3 0 0 1 6 0"/>',
				'store' => '<path d="M3 9 4.5 4h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6"/>',
			];
			foreach ($types as [$ico, $h, $p]) {
				echo '<article class="cts-type reveal"><span class="cts-type__ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$ico] . '</svg></span><h3>' . esc_html($h) . '</h3><p>' . esc_html($p) . '</p></article>'; // phpcs:ignore
			}
			?>
		</div>
	</div>
</section>

<section class="section section--cream" id="plans">
	<div class="container">
		<div class="section-head"><div><?php echo $eyebrow('03', cts_t('Plans', 'Forfaits')); // phpcs:ignore ?><h2 class="h2"><?php echo $fr ? 'Un prix par mois, <span class="hl">sans engagement.</span>' : 'One monthly price, <span class="hl">no contract.</span>'; // phpcs:ignore ?></h2></div><p class="section-head__text cts-muted"><?php echo esc_html(sprintf(cts_t('Every plan starts with a %d-day free trial of all the features. No card needed to start.', 'Chaque forfait commence par un essai gratuit de %d jours, avec toutes les fonctions. Aucune carte requise pour commencer.'), $days)); ?></p></div>
		<div class="cts-plans">
			<?php
			$blurbs = [
				'essentiel' => cts_t('The complete store: theme, plugin and every feature listed above.', 'La boutique complète : thème, plugin et toutes les fonctions ci-dessus.'),
				'croissance' => cts_t('Everything in Essentiel, plus the tools to sell more each week.', 'Tout Essentiel, plus les outils pour vendre davantage chaque semaine.'),
				'premium' => cts_t('Everything, including rewards, AI product texts and sales figures.', 'Tout, y compris les récompenses, les textes produits par IA et les chiffres de ventes.'),
			];
			$prev = [];
			$prev_name = '';
			foreach ($plans as $id => $p) {
				$new = array_values(array_diff($p['modules'], $prev));
				$featured = $id === 'croissance';
				echo '<article class="cts-plan' . ($featured ? ' cts-plan--featured' : '') . ' reveal">';
				if ($featured) {
					echo '<span class="cts-plan__badge">' . esc_html(cts_t('Recommended for stores', 'Recommandé pour les boutiques')) . '</span>';
				}
				echo '<h3>' . esc_html($p['name']) . '</h3>';
				echo '<p class="cts-plan__price"><strong>' . esc_html($p['price']) . '</strong><span>' . esc_html(cts_t('CAD / month', 'CAD / mois')) . '</span></p>';
				echo '<p class="cts-plan__blurb">' . esc_html($blurbs[$id] ?? '') . '</p>';
				echo '<ul class="cts-plan__list">';
				if ($prev_name === '') {
					foreach ([cts_t('Theme and plugin, your brand', 'Thème et plugin, à votre marque'), cts_t('French and English', 'Français et anglais'), cts_t('Delivery, pickup and WhatsApp orders', 'Livraison, cueillette et commandes WhatsApp'), cts_t('Phone app: orders and notifications', 'App mobile : commandes et notifications')] as $li) {
						echo '<li>' . $check . esc_html($li) . '</li>'; // phpcs:ignore
					}
				} else {
					echo '<li class="cts-plan__prev">' . esc_html(sprintf(cts_t('Everything in %s, plus:', 'Tout %s, plus :'), $prev_name)) . '</li>';
				}
				foreach ($new as $m) {
					if (isset($labels[$m])) {
						echo '<li>' . $check . esc_html($labels[$m][0]) . '</li>'; // phpcs:ignore
					}
				}
				echo '</ul>';
				echo '<a class="btn ' . ($featured ? 'btn--lime' : 'btn--dark') . '" href="#start" data-plan="' . esc_attr($id) . '"><span>' . esc_html(sprintf(cts_t('Try %s free', 'Essayer %s'), $p['name'])) . '</span>' . $arrow . '</a>'; // phpcs:ignore
				echo '</article>';
				$prev = array_unique(array_merge($prev, $p['modules']));
				$prev_name = $p['name'];
			}
			?>
		</div>
		<p class="cts-plans__note"><?php echo esc_html(cts_t(
			'If you stop paying, your store keeps working: only the extra features of your plan pause. Need it installed, or a feature built for you? We do that too.',
			'Si vous arrêtez de payer, votre boutique continue de fonctionner : seules les fonctions en plus de votre forfait se mettent en pause. Besoin d’une installation ou d’une fonction sur mesure ? Nous le faisons aussi.'
		)); ?></p>
	</div>
</section>

<section class="section">
	<div class="container">
		<div class="section-head"><div><?php echo $eyebrow('04', cts_t('How it works', 'Comment ça marche')); // phpcs:ignore ?><h2 class="h2"><?php echo esc_html(cts_t('From request to first order.', 'De la demande à la première commande.')); ?></h2></div></div>
		<ol class="cts-steps">
			<?php
			$steps = [
				[cts_t('Ask for your trial', 'Demandez votre essai'), cts_t('Fill in the form below. We reply with your licence key and the theme and plugin files.', 'Remplissez le formulaire ci-dessous. Nous vous répondons avec votre clé de licence, le thème et le plugin.')],
				[cts_t('Install on WordPress', 'Installez sur WordPress'), cts_t('Upload the theme and plugin to a WordPress site with WooCommerce, or let us install them for you.', 'Téléversez le thème et le plugin sur un site WordPress avec WooCommerce, ou laissez-nous les installer.')],
				[cts_t('Make it yours', 'Mettez votre marque'), cts_t('Choose your store type, logo, colours and fonts, then add your products, hours and delivery area.', 'Choisissez votre type de commerce, votre logo, vos couleurs et vos polices, puis ajoutez vos produits, heures et zone de livraison.')],
				[cts_t('Start selling', 'Vendez'), cts_t('Connect your own payment account, publish the store, and choose your plan before the trial ends.', 'Branchez votre propre compte de paiement, publiez la boutique et choisissez votre forfait avant la fin de l’essai.')],
			];
			foreach ($steps as $i => [$h, $p]) {
				echo '<li class="cts-step reveal"><span>' . esc_html((string) ($i + 1)) . '</span><h3>' . esc_html($h) . '</h3><p>' . esc_html($p) . '</p></li>';
			}
			?>
		</ol>
	</div>
</section>

<section class="section section--cream" id="start">
	<div class="container cts-start">
		<div class="cts-start__intro">
			<?php echo $eyebrow('05', cts_t('Free trial', 'Essai gratuit')); // phpcs:ignore ?>
			<h2 class="h2"><?php echo esc_html(sprintf(cts_t('Try it free for %d days.', 'Essayez-le %d jours gratuitement.'), $days)); ?></h2>
			<p class="cts-muted"><?php echo esc_html(cts_t('Tell us about your business. We reply by email with your licence key and the files.', 'Parlez-nous de votre commerce. Nous vous répondons par courriel avec votre clé de licence et les fichiers.')); ?></p>
			<ul class="cts-start__list">
				<li><?php echo $check . esc_html(cts_t('All features during the trial', 'Toutes les fonctions pendant l’essai')); // phpcs:ignore ?></li>
				<li><?php echo $check . esc_html(cts_t('No card needed to start', 'Aucune carte pour commencer')); // phpcs:ignore ?></li>
				<li><?php echo $check . esc_html(cts_t('Help in French and English', 'Accompagnement en français et en anglais')); // phpcs:ignore ?></li>
			</ul>
		</div>
		<form class="cts-form" id="cts-form" novalidate>
			<div class="cts-form__grid">
				<label class="cts-field"><span><?php echo esc_html(cts_t('Your name', 'Votre nom')); ?> *</span><input name="name" autocomplete="name" required></label>
				<label class="cts-field"><span><?php echo esc_html(cts_t('Email', 'Courriel')); ?> *</span><input name="email" type="email" autocomplete="email" required></label>
				<label class="cts-field"><span><?php echo esc_html(cts_t('Business name', 'Nom du commerce')); ?> *</span><input name="business" autocomplete="organization" required></label>
				<label class="cts-field"><span><?php echo esc_html(cts_t('Phone or WhatsApp', 'Téléphone ou WhatsApp')); ?></span><input name="phone" type="tel" autocomplete="tel"></label>
				<label class="cts-field cts-field--wide"><span><?php echo esc_html(cts_t('Current website, if any', 'Site actuel, s’il y en a un')); ?></span><input name="site" type="url" inputmode="url" placeholder="https://"></label>
			</div>
			<fieldset class="cts-choice" data-field="type">
				<legend><?php echo esc_html(cts_t('Type of business', 'Type de commerce')); ?> *</legend>
				<?php foreach (cts_store_types() as $k => $l) : ?>
					<label class="cts-pill"><input type="radio" name="type" value="<?php echo esc_attr($k); ?>"><span><?php echo esc_html($fr ? $l[1] : $l[0]); ?></span></label>
				<?php endforeach; ?>
			</fieldset>
			<fieldset class="cts-choice">
				<legend><?php echo esc_html(cts_t('Plan you are thinking of', 'Forfait envisagé')); ?></legend>
				<?php foreach ($plans as $k => $p) : ?>
					<label class="cts-pill"><input type="radio" name="plan" value="<?php echo esc_attr($k); ?>"><span><?php echo esc_html($p['name'] . ' · ' . $p['price']); ?></span></label>
				<?php endforeach; ?>
				<label class="cts-pill"><input type="radio" name="plan" value="" checked><span><?php echo esc_html(cts_t('Not sure yet', 'Je ne sais pas encore')); ?></span></label>
			</fieldset>
			<label class="cts-field cts-field--wide"><span><?php echo esc_html(cts_t('Anything we should know?', 'Quelque chose à nous dire ?')); ?></span><textarea name="note" rows="4" placeholder="<?php echo esc_attr(cts_t('Number of products, delivery area, a feature you need…', 'Nombre de produits, zone de livraison, une fonction dont vous avez besoin…')); ?>"></textarea></label>
			<label class="cts-consent" data-field="consent"><input type="checkbox" name="consent" value="1"><span><?php echo esc_html(cts_t('I agree that Chick uses these details to reply to my request. They are not shared or used for anything else.', 'J’accepte que Chick utilise ces renseignements pour répondre à ma demande. Ils ne sont ni partagés ni utilisés à d’autres fins.')); ?> *</span></label>
			<p class="cts-hp" aria-hidden="true"><label>Company URL <input name="company_url_confirm" tabindex="-1" autocomplete="off"></label></p>
			<input type="hidden" name="t" value="<?php echo esc_attr((string) time()); ?>">
			<p class="cts-form__msg" role="status" aria-live="polite"></p>
			<button class="btn btn--dark" type="submit"><span><?php echo esc_html(cts_t('Send my trial request', 'Envoyer ma demande d’essai')); ?></span><?php echo $arrow; // phpcs:ignore ?></button>
			<div class="cts-form__ok" hidden>
				<strong><?php echo esc_html(cts_t('Thank you, your request is in.', 'Merci, votre demande est bien reçue.')); ?></strong>
				<p><?php echo esc_html(cts_t('We will reply by email with your licence key and the files. Check your spam folder if you don’t see us.', 'Nous vous répondrons par courriel avec votre clé de licence et les fichiers. Vérifiez vos indésirables si vous ne nous voyez pas.')); ?></p>
			</div>
		</form>
	</div>
</section>

<section class="section">
	<div class="container cts-faq-wrap">
		<div><?php echo $eyebrow('06', cts_t('Questions', 'Questions')); // phpcs:ignore ?><h2 class="h2"><?php echo esc_html(cts_t('Good to know.', 'Bon à savoir.')); ?></h2></div>
		<div class="faq">
			<?php
			$faq = [
				[cts_t('What do I need to run it?', 'De quoi ai-je besoin pour l’utiliser ?'), cts_t('A WordPress site with WooCommerce, on hosting with PHP 8.1 or newer. Most hosts offer this. If you don’t have a site yet, we can set one up for you.', 'Un site WordPress avec WooCommerce, chez un hébergeur avec PHP 8.1 ou plus récent. La plupart des hébergeurs l’offrent. Si vous n’avez pas encore de site, nous pouvons le mettre en place pour vous.')],
				[cts_t('Can I use my own colours, fonts and logo?', 'Puis-je utiliser mes couleurs, mes polices et mon logo ?'), cts_t('Yes. Choose one of six palettes or enter your own colours, pick the fonts, and add your logo and photos. The whole store follows.', 'Oui. Choisissez une des six palettes ou entrez vos couleurs, choisissez les polices, et ajoutez votre logo et vos photos. Toute la boutique suit.')],
				[cts_t('How do customers pay?', 'Comment les clients paient-ils ?'), cts_t('Through WooCommerce payment providers such as WooPayments, Stripe or Square, with your own account, so the money goes straight to you.', 'Par les fournisseurs de paiement de WooCommerce comme WooPayments, Stripe ou Square, avec votre propre compte : l’argent va directement chez vous.')],
				[cts_t('What happens after the trial?', 'Que se passe-t-il après l’essai ?'), cts_t('You choose a plan and pay monthly. If you don’t, your store and orders keep working; only the extra features pause until you subscribe.', 'Vous choisissez un forfait et payez au mois. Sinon, votre boutique et vos commandes continuent de fonctionner ; seules les fonctions en plus se mettent en pause jusqu’à l’abonnement.')],
				[cts_t('Can I change plans or stop?', 'Puis-je changer de forfait ou arrêter ?'), cts_t('Yes, at any time. There is no contract.', 'Oui, à tout moment. Il n’y a pas de contrat.')],
				[cts_t('Is the code mine?', 'Le code m’appartient-il ?'), cts_t('The theme and plugin are released under the GPL licence, like WordPress. Your plan gives you the licence key that switches on its features.', 'Le thème et le plugin sont publiés sous la licence GPL, comme WordPress. Votre forfait vous donne la clé de licence qui active ses fonctions.')],
			];
			foreach ($faq as [$q, $a]) {
				echo '<details class="faq__item"><summary>' . esc_html($q) . $plus . '</summary><p>' . esc_html($a) . '</p></details>'; // phpcs:ignore
			}
			?>
		</div>
	</div>
</section>

<section class="cta-band">
	<div class="container cta-band__inner">
		<div>
			<?php echo $eyebrow('→', cts_t('Ready when you are', 'Prêt quand vous l’êtes')); // phpcs:ignore ?>
			<h2><?php echo esc_html(cts_t('Open your online store this month.', 'Ouvrez votre boutique en ligne ce mois-ci.')); ?></h2>
			<p><?php echo esc_html(sprintf(cts_t('%d days free, all features, no card needed.', '%d jours gratuits, toutes les fonctions, sans carte.'), $days)); ?></p>
		</div>
		<a class="btn btn--dark" href="#start"><span><?php echo esc_html(cts_t('Start my free trial', 'Commencer mon essai')); ?></span><?php echo $arrow; // phpcs:ignore ?></a>
	</div>
</section>

</main>
<?php
get_footer();
