<?php
/**
 * Template Name: Contact & Quote
 */
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/page-hero', null, array( 'kicker' => __( 'Contact', 'llps' ), 'title' => __( 'Request a quote', 'llps' ), 'lead' => __( 'Tell us about your property and project. Photos help us understand the job. Prefer to talk? Give us a call.', 'llps' ) ) );
$pre = isset( $_GET['service'] ) ? sanitize_key( $_GET['service'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
?>
<section class="section section--tight">
	<div class="wrap contact-layout">
		<div class="contact-form-card" id="quote">
			<?php echo shortcode_exists( 'llps_quote_form' ) ? do_shortcode( '[llps_quote_form service="' . esc_attr( $pre ) . '"]' ) : ''; // phpcs:ignore ?>
		</div>
		<aside class="contact-aside">
			<div class="contact-block">
				<h2><?php esc_html_e( 'Talk to us', 'llps' ); ?></h2>
				<a class="contact-line contact-line--big" href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone' ) ); ?></a>
				<p class="contact-note"><?php esc_html_e( 'Operations — lawn, snow and scheduling', 'llps' ); ?></p>
				<a class="contact-line" href="<?php echo esc_url( 'mailto:' . llps_t( 'email_office' ) ); ?>"><?php echo llps_icon( 'mail' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'email_office' ) ); ?></a>
				<p class="contact-note"><?php esc_html_e( 'Property services accounts', 'llps' ); ?></p>
				<a class="contact-line" href="<?php echo esc_url( 'mailto:' . llps_t( 'email_sales' ) ); ?>"><?php echo llps_icon( 'mail' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'email_sales' ) ); ?></a>
				<p class="contact-note"><?php esc_html_e( 'Construction & landscaping sales', 'llps' ); ?></p>
				<?php if ( llps_t( 'phone_alt' ) ) : ?>
					<a class="contact-line" href="<?php echo esc_url( function_exists( 'llps_tel' ) ? llps_tel( llps_t( 'phone_alt' ) ) : '#' ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone_alt' ) ); ?></a>
					<p class="contact-note"><?php esc_html_e( 'Billing & bookkeeping', 'llps' ); ?></p>
				<?php endif; ?>
			</div>
			<?php $hours = function_exists( 'llps_hours' ) ? llps_hours() : array(); if ( $hours ) : ?>
				<div class="contact-block"><h2><?php esc_html_e( 'Hours', 'llps' ); ?></h2><dl class="hours"><?php foreach ( $hours as $h ) : ?><dt><?php echo esc_html( $h[0] ); ?></dt><dd><?php echo esc_html( $h[1] ); ?></dd><?php endforeach; ?></dl></div>
			<?php endif; ?>
			<div class="contact-block">
				<h2><?php esc_html_e( 'Service areas', 'llps' ); ?></h2>
				<p><?php echo esc_html( implode( ' · ', llps_t_areas() ) ); ?></p>
				<?php if ( llps_t( 'street' ) ) : ?><p><?php echo llps_icon( 'pin' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'street' ) . ', ' . llps_t( 'city' ) . ' ' . llps_t( 'region' ) . ' ' . llps_t( 'postal' ) ); ?></p><?php endif; ?>
			</div>
			<?php if ( llps_t( 'map_embed' ) ) : ?><iframe class="map-embed" src="<?php echo esc_url( llps_t( 'map_embed' ) ); ?>" title="<?php esc_attr_e( 'Map', 'llps' ); ?>" loading="lazy"></iframe><?php endif; ?>
			<div class="contact-block contact-block--plain">
				<h2><?php esc_html_e( 'Just a quick question?', 'llps' ); ?></h2>
				<?php echo shortcode_exists( 'llps_contact_form' ) ? do_shortcode( '[llps_contact_form]' ) : ''; // phpcs:ignore ?>
			</div>
		</aside>
	</div>
</section>
<?php get_footer(); ?>
