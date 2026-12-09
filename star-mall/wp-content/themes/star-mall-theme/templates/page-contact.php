<?php
/**
 * Template Name: Contact
 */

use StarMall\Settings;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
?>
<main id="main">
	<div class="wrap">
		<header class="page-head">
			<?php smt_breadcrumbs( array( array( smt_page_title(), '' ) ) ); ?>
			<h1><?php sm_e( 'Contacter STAR Mall', 'Contact STAR Mall' ); ?></h1>
			<p class="lede"><?php sm_e( 'Pour une boutique en particulier, écrivez-lui directement depuis sa page.', 'For a specific store, write to it directly from its page.' ); ?></p>
		</header>
		<div class="two-col page-body">
			<div class="store-info">
				<div class="info-block"><h2><?php echo smt_icon( 'pin' ); // phpcs:ignore ?><?php sm_e( 'Adresse', 'Address' ); ?></h2><p><?php echo esc_html( 'en' === sm_lang() ? Settings::get( 'address_en' ) : Settings::get( 'address' ) ); ?></p></div>
				<?php if ( Settings::get( 'phone' ) ) : ?>
					<div class="info-block"><h2><?php echo smt_icon( 'phone' ); // phpcs:ignore ?><?php sm_e( 'Téléphone', 'Phone' ); ?></h2><p><a href="tel:<?php echo esc_attr( Settings::get( 'phone' ) ); ?>" data-track="phone_click" data-type="mall"><?php echo esc_html( sm_format_phone( Settings::get( 'phone' ) ) ); ?></a></p></div>
				<?php endif; ?>
				<?php if ( Settings::get( 'whatsapp' ) ) : ?>
					<div class="info-block"><h2><?php echo smt_icon( 'whatsapp' ); // phpcs:ignore ?>WhatsApp</h2><p><a href="<?php echo esc_url( sm_whatsapp_url( (string) Settings::get( 'whatsapp' ) ) ); ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-type="mall"><?php sm_e( 'Écrire sur WhatsApp', 'Message on WhatsApp' ); ?></a></p></div>
				<?php endif; ?>
				<?php if ( Settings::get( 'email' ) ) : ?>
					<div class="info-block"><h2><?php echo smt_icon( 'mail' ); // phpcs:ignore ?><?php sm_e( 'E-mail', 'Email' ); ?></h2><p><a href="mailto:<?php echo esc_attr( Settings::get( 'email' ) ); ?>"><?php echo esc_html( Settings::get( 'email' ) ); ?></a></p></div>
				<?php endif; ?>
				<?php smt_social_links(); ?>
				<a class="lease-cta" href="<?php echo esc_url( home_url( '/leasing/' ) ); ?>"><strong><?php sm_e( 'Ouvrir votre boutique à STAR Mall ?', 'Open your store at STAR Mall?' ); ?></strong><span><?php sm_e( 'Configurez votre projet en 3 minutes', 'Set up your project in 3 minutes' ); ?></span><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a>
				<div class="info-block"><h2><?php sm_e( 'Vous êtes une enseigne ?', 'Are you a tenant?' ); ?></h2><p><a href="<?php echo esc_url( home_url( '/tenant-portal/' ) ); ?>"><?php sm_e( 'Accéder à l’espace enseignes', 'Go to the tenant portal' ); ?></a></p></div>
			</div>
			<div class="form-card" id="contact">
				<h2><?php sm_e( 'Envoyer un message', 'Send a message' ); ?></h2>
				<?php smt_enquiry_form( '', 'contact' ); ?>
			</div>
		</div>
	</div>
</main>
<?php
get_footer();
