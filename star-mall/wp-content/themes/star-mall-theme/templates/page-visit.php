<?php
/**
 * Template Name: Infos pratiques / Plan your visit
 */

use StarMall\Settings;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
$smt_dir     = Settings::localized( 'directions' );
$smt_parking = Settings::localized( 'parking' );
$smt_body    = sm_field( get_the_ID(), 'content' );
?>
<main id="main">
	<div class="wrap">
		<header class="page-head">
			<?php smt_breadcrumbs( array( array( smt_page_title(), '' ) ) ); ?>
			<h1><?php sm_e( 'Comment venir ?', 'How to get here' ); ?></h1>
			<p class="lede"><?php echo esc_html( 'en' === sm_lang() ? Settings::get( 'address_en' ) : Settings::get( 'address' ) ); ?></p>
			<p class="store-actions">
				<a class="btn btn--primary" href="<?php echo esc_url( smt_maps_url() ); ?>" target="_blank" rel="noopener" data-track="directions_click" data-type="mall"><?php echo smt_icon( 'pin' ); // phpcs:ignore ?><?php sm_e( 'Ouvrir dans Google Maps', 'Open in Google Maps' ); ?></a>
				<?php if ( Settings::get( 'whatsapp' ) ) : ?>
					<a class="btn" href="<?php echo esc_url( sm_whatsapp_url( (string) Settings::get( 'whatsapp' ) ) ); ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-type="mall"><?php echo smt_icon( 'whatsapp' ); // phpcs:ignore ?>WhatsApp</a>
				<?php endif; ?>
				<?php if ( Settings::get( 'phone' ) ) : ?>
					<a class="btn" href="tel:<?php echo esc_attr( Settings::get( 'phone' ) ); ?>" data-track="phone_click" data-type="mall"><?php echo smt_icon( 'phone' ); // phpcs:ignore ?><?php echo esc_html( sm_format_phone( Settings::get( 'phone' ) ) ); ?></a>
				<?php endif; ?>
			</p>
		</header>
		<div class="two-col page-body">
			<div>
				<div class="info-block" style="margin-bottom:2rem">
					<h2><?php echo smt_icon( 'clock' ); // phpcs:ignore ?><?php sm_e( 'Horaires du centre', 'Mall opening hours' ); ?></h2>
					<?php smt_mall_hours(); ?>
					<p class="muted"><?php sm_e( 'Les horaires de chaque boutique figurent sur sa page.', 'Each store lists its own hours on its page.' ); ?></p>
				</div>
				<?php if ( $smt_dir ) : ?>
					<div class="info-block" style="margin-bottom:2rem"><h2><?php sm_e( 'Accès', 'Getting here' ); ?></h2><p><?php echo esc_html( $smt_dir ); ?></p></div>
				<?php endif; ?>
				<?php if ( $smt_parking ) : ?>
					<div class="info-block"><h2><?php sm_e( 'Stationnement', 'Parking' ); ?></h2><p><?php echo esc_html( $smt_parking ); ?></p></div>
				<?php endif; ?>
			</div>
			<div class="prose">
				<?php if ( '' !== trim( wp_strip_all_tags( $smt_body ) ) ) : ?>
					<?php echo wp_kses_post( apply_filters( 'the_content', $smt_body ) ); ?>
				<?php else : ?>
					<p><?php sm_e( 'Une question avant de venir ? Appelez-nous ou écrivez-nous sur WhatsApp, ou utilisez le formulaire de contact.', 'Any question before you come? Call us, message us on WhatsApp, or use the contact form.' ); ?></p>
					<p><a class="link-more" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php sm_e( 'Nous contacter', 'Contact us' ); ?><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</main>
<?php
get_footer();
