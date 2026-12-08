<?php
/**
 * Mall: site content and settings.
 */

use StarMall\Settings;
use StarMall\Settings_Form;
use StarMall\Stores;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_manage_content' );
$s        = Settings::all();
$platform = current_user_can( 'sm_manage_platform' );
$hours    = implode( "\n", array_map( static fn( $r ) => implode( ' | ', $r ), (array) $s['hours'] ) );
$sections = array(
	'discover'   => sm_t( 'Découvrir STAR Mall', 'Discover STAR Mall' ),
	'stores'     => sm_t( 'Boutiques', 'Stores' ),
	'promotions' => sm_t( 'Promotions', 'Promotions' ),
	'events'     => sm_t( 'Événements', 'Events' ),
	'dining'     => sm_t( 'Restauration', 'Dining' ),
	'brands'     => sm_t( 'Marques', 'Brands' ),
	'visit'      => sm_t( 'Préparer sa visite', 'Plan your visit' ),
	'social'     => sm_t( 'Galerie sociale', 'Social gallery' ),
	'newsletter' => sm_t( 'Newsletter', 'Newsletter' ),
);
?>
<h1><?php sm_e( 'Contenu & réglages', 'Content & settings' ); ?></h1>
<?php echo View::form( 'settings_save', 0, true ); // phpcs:ignore ?>
	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Coordonnées du mall', 'Mall details' ); ?></legend>
		<div class="sm-pair">
			<?php echo View::input( 'mall_name', sm_t( 'Nom', 'Name' ), $s['mall_name'] ); // phpcs:ignore ?>
			<?php echo View::input( 'operator', sm_t( 'Exploitant', 'Operator' ), $s['operator'] ); // phpcs:ignore ?>
			<?php echo View::input( 'address', sm_t( 'Adresse (FR)', 'Address (FR)' ), $s['address'] ); // phpcs:ignore ?>
			<?php echo View::input( 'address_en', sm_t( 'Adresse (EN)', 'Address (EN)' ), $s['address_en'] ); // phpcs:ignore ?>
			<?php echo View::input( 'phone', sm_t( 'Téléphone', 'Phone' ), $s['phone'], array( 'type' => 'tel' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'whatsapp', 'WhatsApp', $s['whatsapp'], array( 'type' => 'tel' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'email', sm_t( 'E-mail public', 'Public email' ), $s['email'], array( 'type' => 'email' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'map_query', sm_t( 'Recherche Google Maps', 'Google Maps query' ), $s['map_query'] ); // phpcs:ignore ?>
			<?php echo View::input( 'latitude', 'Latitude', $s['latitude'], array( 'hint' => sm_t( 'À relever sur place ; laissez vide si inconnu.', 'Take it on site; leave empty if unknown.' ) ) ); // phpcs:ignore ?>
			<?php echo View::input( 'longitude', 'Longitude', $s['longitude'] ); // phpcs:ignore ?>
		</div>
		<?php echo View::pair( 'textarea', 'tagline_fr', sm_t( 'Phrase de présentation', 'Tagline' ), $s['tagline_fr'], $s['tagline_en'], array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'directions_fr', sm_t( 'Comment venir', 'Getting here' ), $s['directions_fr'], $s['directions_en'], array( 'rows' => 3 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'parking_fr', sm_t( 'Parking', 'Parking' ), $s['parking_fr'], $s['parking_en'], array( 'rows' => 2 ) ); // phpcs:ignore ?>
	</fieldset>

	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Horaires du mall', 'Mall opening hours' ); ?></legend>
		<?php echo View::textarea( 'hours_rows', sm_t( 'Une ligne par plage : Jours FR | Days EN | ouverture | fermeture', 'One line per range: Jours FR | Days EN | open | close' ), $hours, array( 'rows' => 4, 'hint' => 'Lundi – Samedi | Monday – Saturday | 09:00 | 21:00' ) ); // phpcs:ignore ?>
		<?php echo View::check( 'hours_confirmed', sm_t( 'Horaires confirmés par la direction : les afficher sur le site et dans Google', 'Hours confirmed by management: show them on the site and to Google' ), (bool) $s['hours_confirmed'] ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'hours_note_fr', sm_t( 'Note (jours fériés…)', 'Note (public holidays…)' ), $s['hours_note_fr'], $s['hours_note_en'], array( 'rows' => 2 ) ); // phpcs:ignore ?>
	</fieldset>

	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Page d’accueil', 'Homepage' ); ?></legend>
		<?php echo View::pair( 'textarea', 'hero_title_fr', sm_t( 'Titre principal', 'Main headline' ), $s['hero_title_fr'], $s['hero_title_en'], array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'hero_text_fr', sm_t( 'Texte d’accroche', 'Intro text' ), $s['hero_text_fr'], $s['hero_text_en'], array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<?php echo View::file( 'hero_image', sm_t( 'Image principale', 'Main image' ), sm_t( 'Large (1600 px minimum conseillé). Une image par défaut est fournie avec le thème.', 'Wide (1600 px minimum advised). A default image ships with the theme.' ), false, (int) $s['hero_image_id'] ); // phpcs:ignore ?>
		<?php echo View::check( 'hero_image_is_render', sm_t( 'L’image principale est une illustration (pas une photo) : afficher la mention « Illustration »', 'The main image is an illustration (not a photo): show the "Illustration" label' ), (bool) $s['hero_image_is_render'] ); // phpcs:ignore ?>
		<?php echo View::pair( 'input', 'about_title_fr', sm_t( 'Titre « Découvrir »', '"Discover" title' ), $s['about_title_fr'], $s['about_title_en'] ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'about_text_fr', sm_t( 'Texte « Découvrir »', '"Discover" text' ), $s['about_text_fr'], $s['about_text_en'], array( 'rows' => 3 ) ); // phpcs:ignore ?>
		<fieldset class="sm-field">
			<legend><?php sm_e( 'Sections affichées', 'Sections shown' ); ?></legend>
			<div class="sm-checks sm-checks--cols">
			<?php foreach ( $sections as $k => $l ) : ?>
				<label><input type="checkbox" name="home_sections[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s['home_sections'][ $k ] ) ); ?>> <?php echo esc_html( $l ); ?></label>
			<?php endforeach; ?>
			</div>
		</fieldset>
	</fieldset>

	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Réseaux sociaux', 'Social media' ); ?></legend>
		<div class="sm-pair">
			<?php foreach ( (array) $s['social'] as $net => $url ) : ?>
				<div class="sm-field"><label for="f-social-<?php echo esc_attr( $net ); ?>"><?php echo esc_html( ucfirst( $net ) ); ?></label><input id="f-social-<?php echo esc_attr( $net ); ?>" type="url" name="social[<?php echo esc_attr( $net ); ?>]" value="<?php echo esc_attr( $url ); ?>" placeholder="https://"><?php echo View::error( 'social_' . $net ); // phpcs:ignore ?></div>
			<?php endforeach; ?>
		</div>
		<p class="sm-field__hint"><?php sm_e( 'Galerie sociale : uniquement des photos appartenant à STAR Mall ou publiées avec autorisation.', 'Social gallery: only photos owned by STAR Mall or published with permission.' ); ?></p>
		<?php if ( $s['social_gallery'] ) : ?>
			<ul class="sm-gallery">
				<?php foreach ( (array) $s['social_gallery'] as $att ) : ?>
					<li><img src="<?php echo esc_url( sm_img_url( $att, 'thumbnail' ) ); ?>" alt=""><label><input type="checkbox" name="social_remove[]" value="<?php echo (int) $att; ?>"> <?php sm_e( 'Retirer', 'Remove' ); ?></label></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php echo View::file( 'social_images', sm_t( 'Ajouter des photos', 'Add photos' ), '', true ); // phpcs:ignore ?>
	</fieldset>

	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Mentions légales & confidentialité', 'Legal notice & privacy' ); ?></legend>
		<?php echo View::pair( 'textarea', 'legal_fr', sm_t( 'Mentions légales', 'Legal notice' ), $s['legal_fr'], $s['legal_en'], array( 'rows' => 6, 'hint' => sm_t( 'À faire valider par le conseil juridique du mall.', 'To be validated by the mall’s legal counsel.' ) ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'privacy_fr', sm_t( 'Politique de confidentialité', 'Privacy policy' ), $s['privacy_fr'], $s['privacy_en'], array( 'rows' => 6 ) ); // phpcs:ignore ?>
	</fieldset>

	<?php if ( $platform ) : ?>
	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Notifications, mesure & workflow (administrateurs)', 'Notifications, tracking & workflow (administrators)' ); ?></legend>
		<?php echo View::textarea( 'notify_emails', sm_t( 'Adresses qui reçoivent les notifications du mall', 'Addresses that receive mall notifications' ), implode( ', ', (array) $s['notify_emails'] ), array( 'rows' => 2, 'hint' => sm_t( 'Séparées par des virgules. Vide : les super administrateurs et gestionnaires reçoivent les notifications.', 'Comma-separated. Empty: super administrators and managers receive them.' ) ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'ga4_id', sm_t( 'Identifiant GA4', 'GA4 ID' ), $s['ga4_id'], array( 'placeholder' => 'G-XXXXXXX' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'meta_pixel_id', sm_t( 'Identifiant Meta Pixel', 'Meta Pixel ID' ), $s['meta_pixel_id'] ); // phpcs:ignore ?>
			<?php echo View::input( 'gsc_verification', sm_t( 'Code Google Search Console', 'Google Search Console code' ), $s['gsc_verification'] ); // phpcs:ignore ?>
			<?php echo View::input( 'expiry_warning_days', sm_t( 'Prévenir les boutiques X jours avant la fin d’une offre', 'Warn stores X days before an offer ends' ), (string) $s['expiry_warning_days'], array( 'type' => 'number', 'min' => 1, 'max' => 14 ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::check( 'consent_required', sm_t( 'Ne charger GA4 / Pixel qu’après consentement (recommandé)', 'Load GA4 / Pixel only after consent (recommended)' ), (bool) $s['consent_required'] ); // phpcs:ignore ?>
		<?php echo View::check( 'tenant_products_need_review', sm_t( 'Les produits des boutiques sont validés avant publication', 'Store products are approved before publication' ), (bool) $s['tenant_products_need_review'] ); // phpcs:ignore ?>
	</fieldset>
	<?php endif; ?>
	<p class="sm-actions sm-actions--sticky"><button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Enregistrer les réglages', 'Save settings' ); ?></button></p>
</form>
