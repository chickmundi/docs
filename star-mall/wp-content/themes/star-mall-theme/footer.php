<?php
/**
 * Site footer.
 */

use StarMall\Settings;

defined( 'ABSPATH' ) || exit;

$smt_phone = (string) Settings::get( 'phone' );
$smt_wa    = (string) Settings::get( 'whatsapp' );
?>
<footer class="site-footer">
	<div class="wrap site-footer__grid">
		<div class="site-footer__brand">
			<a class="brand brand--footer" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="brand__star">STAR</span><span class="brand__mall">Mall</span></a>
			<p><?php echo esc_html( Settings::localized( 'tagline' ) ); ?></p>
			<?php smt_social_links( 'social social--footer' ); ?>
		</div>
		<div>
			<h2 class="site-footer__title"><?php sm_e( 'Nous trouver', 'Find us' ); ?></h2>
			<address>
				<?php echo esc_html( 'en' === sm_lang() ? Settings::get( 'address_en' ) : Settings::get( 'address' ) ); ?><br>
				<?php if ( $smt_phone ) : ?><a href="tel:<?php echo esc_attr( $smt_phone ); ?>" data-track="phone_click" data-type="mall"><?php echo esc_html( sm_format_phone( $smt_phone ) ); ?></a><br><?php endif; ?>
				<?php if ( $smt_wa ) : ?><a href="<?php echo esc_url( sm_whatsapp_url( $smt_wa ) ); ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-type="mall">WhatsApp</a><?php endif; ?>
			</address>
			<a class="link-more" href="<?php echo esc_url( smt_maps_url() ); ?>" target="_blank" rel="noopener" data-track="directions_click" data-type="mall"><?php sm_e( 'Itinéraire', 'Directions' ); ?><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div>
			<h2 class="site-footer__title"><?php sm_e( 'Explorer', 'Explore' ); ?></h2>
			<ul class="site-footer__links">
				<li><a href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><?php sm_e( 'Boutiques', 'Stores' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/dining/' ) ); ?>"><?php sm_e( 'Restaurants & cafés', 'Dining' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/offers/' ) ); ?>"><?php sm_e( 'Offres', 'Offers' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php sm_e( 'Événements', 'Events' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php sm_e( 'À propos', 'About' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php sm_e( 'Contact', 'Contact' ); ?></a></li>
			</ul>
		</div>
		<div>
			<h2 class="site-footer__title"><?php sm_e( 'Professionnels', 'Business' ); ?></h2>
			<ul class="site-footer__links">
				<li><a href="<?php echo esc_url( home_url( '/tenant-portal/' ) ); ?>"><?php sm_e( 'Espace boutique', 'Store portal' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/tenant-portal/#apply' ) ); ?>"><?php sm_e( 'Demander un accès boutique', 'Request store access' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php sm_e( 'Louer un espace', 'Lease a space' ); ?></a></li>
			</ul>
		</div>
	</div>
	<div class="wrap site-footer__legal">
		<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( Settings::get( 'mall_name' ) ); ?> · <?php echo esc_html( Settings::get( 'operator' ) ); ?></p>
		<ul>
			<li><a href="<?php echo esc_url( home_url( '/legal-notice/' ) ); ?>"><?php sm_e( 'Mentions légales', 'Legal notice' ); ?></a></li>
			<li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php sm_e( 'Confidentialité', 'Privacy' ); ?></a></li>
			<li><button class="linklike" type="button" data-consent-open><?php sm_e( 'Préférences de mesure', 'Tracking preferences' ); ?></button></li>
		</ul>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
