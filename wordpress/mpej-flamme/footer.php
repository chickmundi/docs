<?php
/**
 * Site footer.
 */
?>
</main>

<footer class="site-footer">
	<div class="site-footer__glow" aria-hidden="true"></div>
	<div class="container site-footer__grid">
		<div class="site-footer__brand">
			<a class="brand brand--light" href="<?php echo esc_url( mpej_home_url() ); ?>">
				<?php echo mpej_logo_mark(); // phpcs:ignore ?>
				<span class="brand__text">
					<span class="brand__short"><?php echo esc_html( mpej_setting( 'short_name', 'MPEJ' ) ); ?></span>
					<span class="brand__long"><?php bloginfo( 'name' ); ?></span>
				</span>
			</a>
			<p class="site-footer__tagline"><?php mpej_e( 'footer_tagline' ); ?></p>
			<?php echo mpej_socials(); // phpcs:ignore ?>
		</div>

		<div>
			<h2 class="site-footer__title"><?php mpej_e( 'quick_links' ); ?></h2>
			<ul class="site-footer__links">
				<li><a href="<?php echo esc_url( mpej_page_url( 'about' ) ); ?>"><?php mpej_e( 'about' ); ?></a></li>
				<li><a href="<?php echo esc_url( mpej_archive_url( 'mpej_sermon' ) ); ?>"><?php mpej_e( 'sermons' ); ?></a></li>
				<li><a href="<?php echo esc_url( mpej_archive_url( 'mpej_event' ) ); ?>"><?php mpej_e( 'events' ); ?></a></li>
				<li><a href="<?php echo esc_url( mpej_archive_url( 'mpej_ministry' ) ); ?>"><?php mpej_e( 'ministries' ); ?></a></li>
				<li><a href="<?php echo esc_url( mpej_page_url( 'blog' ) ); ?>"><?php mpej_e( 'blog' ); ?></a></li>
				<li><a href="<?php echo esc_url( mpej_page_url( 'visit' ) ); ?>"><?php mpej_e( 'visit' ); ?></a></li>
				<li><a href="<?php echo esc_url( mpej_page_url( 'give' ) ); ?>"><?php mpej_e( 'give' ); ?></a></li>
				<li><a href="<?php echo esc_url( mpej_page_url( 'contact' ) ); ?>"><?php mpej_e( 'contact' ); ?></a></li>
			</ul>
		</div>

		<div>
			<h2 class="site-footer__title"><?php mpej_e( 'services_title' ); ?></h2>
			<ul class="site-footer__services">
				<?php foreach ( mpej_services() as $s ) : ?>
					<li><span><?php echo esc_html( mpej_day_name( $s['day'] ) ); ?> · <?php echo esc_html( mpej_format_time( $s['time'] ) ); ?></span><?php echo esc_html( $s['title'] ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>

		<div>
			<h2 class="site-footer__title"><?php mpej_e( 'contact_title' ); ?></h2>
			<ul class="site-footer__contact">
				<li><?php echo mpej_icon( 'pin' ); // phpcs:ignore ?><a href="<?php echo esc_url( mpej_directions_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( mpej_setting( 'address' ) ); ?></a></li>
				<?php if ( mpej_setting( 'phone' ) ) : ?>
					<li><?php echo mpej_icon( 'phone' ); // phpcs:ignore ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', mpej_setting( 'phone' ) ) ); ?>"><?php echo esc_html( mpej_setting( 'phone' ) ); ?></a></li>
				<?php endif; ?>
				<?php if ( mpej_setting( 'email' ) ) : ?>
					<li><?php echo mpej_icon( 'mail' ); // phpcs:ignore ?><a href="mailto:<?php echo esc_attr( antispambot( mpej_setting( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( mpej_setting( 'email' ) ) ); ?></a></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>
	<div class="container site-footer__bottom">
		<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php mpej_e( 'rights' ); ?></p>
		<?php mpej_lang_switch( 'lang-switch--footer' ); ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
