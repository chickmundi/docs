<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<footer class="site-footer">
	<div class="wrap site-footer__grid">
		<div class="site-footer__brand">
			<a class="site-logo site-logo--light" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo llps_logo( true ); // phpcs:ignore ?></a>
			<p><?php echo esc_html( llps_t( 'tagline' ) ); ?>.</p>
			<p class="site-footer__family"><?php echo llps_icon( 'family' ); // phpcs:ignore ?> <?php esc_html_e( 'Family-owned & community-focused', 'llps' ); ?></p>
			<ul class="social">
				<?php foreach ( array( 'facebook', 'instagram', 'linkedin', 'youtube', 'twitter' ) as $s ) : ?>
					<?php $url = llps_t( $s ); if ( ! $url ) { continue; } ?>
					<li><a href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank"><?php echo llps_icon( $s ); // phpcs:ignore ?><span class="screen-reader-text"><?php echo esc_html( ucfirst( 'twitter' === $s ? 'X (Twitter)' : $s ) ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div>
			<h2 class="site-footer__title"><?php esc_html_e( 'Services', 'llps' ); ?></h2>
			<ul class="site-footer__links">
				<?php foreach ( llps_services() as $s ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><?php echo esc_html( $s->post_title ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div>
			<h2 class="site-footer__title"><?php esc_html_e( 'Company', 'llps' ); ?></h2>
			<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'site-footer__links', 'fallback_cb' => false, 'depth' => 1 ) ); ?>
			<h2 class="site-footer__title"><?php esc_html_e( 'Service areas', 'llps' ); ?></h2>
			<p class="site-footer__areas"><?php echo esc_html( implode( ' · ', llps_t_areas() ) ); ?></p>
		</div>
		<div>
			<h2 class="site-footer__title"><?php esc_html_e( 'Contact', 'llps' ); ?></h2>
			<ul class="site-footer__contact">
				<li><a href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( 'mailto:' . llps_t( 'email_public' ) ); ?>"><?php echo llps_icon( 'mail' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'email_public' ) ); ?></a></li>
				<li><?php echo llps_icon( 'pin' ); // phpcs:ignore ?> <?php echo esc_html( trim( llps_t( 'street' ) . ' ' . llps_t( 'city' ) . ', ' . llps_t( 'region' ) ) ); ?></li>
				<?php foreach ( function_exists( 'llps_hours' ) ? llps_hours() : array() as $h ) : ?>
					<li><?php echo llps_icon( 'clock' ); // phpcs:ignore ?> <?php echo esc_html( $h[0] . ' ' . $h[1] ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="btn btn--sand" href="<?php echo esc_url( llps_t_quote_url() ); ?>"><?php echo esc_html( llps_t_quote_label() ); ?></a>
		</div>
	</div>
	<div class="wrap site-footer__legal">
		<?php $llps_concept = llps_t_concept(); if ( $llps_concept ) : ?>
			<p class="site-footer__concept"><?php echo esc_html( sprintf( __( 'Unofficial website redesign concept by %s, for demonstration only. Not an official LLPS website and no partnership or endorsement is implied. Company names, trademarks, content and photographs belong to their respective owners.', 'llps' ), $llps_concept['by'] ) ); ?><?php if ( $llps_concept['url'] ) : ?> <a href="<?php echo esc_url( $llps_concept['url'] ); ?>"><?php esc_html_e( 'Full disclaimer', 'llps' ); ?></a><?php endif; ?></p>
		<?php else : ?>
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . llps_t( 'business_name', get_bloginfo( 'name' ) ) ); ?>. <?php esc_html_e( 'All rights reserved.', 'llps' ); ?></p>
		<?php endif; ?>
		<?php if ( get_privacy_policy_url() ) : ?><p><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Privacy policy', 'llps' ); ?></a></p><?php endif; ?>
	</div>
</footer>
<div class="mobile-bar" aria-label="<?php esc_attr_e( 'Quick contact', 'llps' ); ?>">
	<a href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php esc_html_e( 'Call', 'llps' ); ?></a>
	<a class="is-primary" href="<?php echo esc_url( llps_t_quote_url() ); ?>"><?php esc_html_e( 'Get a quote', 'llps' ); ?></a>
</div>
<?php
$llps_s         = llps_season_data();
$llps_snow_skip = is_page( 'contact' ) || ( is_singular( 'llps_service' ) && in_array( get_post_field( 'post_name' ), $llps_s['skip'], true ) );
if ( 'yes' === llps_t( 'snow_popup', 'yes' ) && ! $llps_snow_skip ) {
	get_template_part( 'template-parts/snow-popup' );
}
?>
<?php wp_footer(); ?>
</body>
</html>
