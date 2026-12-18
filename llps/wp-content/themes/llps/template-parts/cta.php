<?php
/** Final conversion band. */
defined( 'ABSPATH' ) || exit;
$title = $args['title'] ?? __( 'Ready to transform or maintain your property?', 'llps' );
$text  = $args['text'] ?? __( 'Tell us about your project. Send photos, ask questions, and get a clear quote from a local, family-owned team.', 'llps' );
$group = $args['group'] ?? '';
?>
<section class="cta-band" aria-labelledby="cta-title-<?php echo esc_attr( md5( $title ) ); ?>">
	<div class="wrap cta-band__inner reveal">
		<div>
			<p class="eyebrow eyebrow--light"><?php esc_html_e( 'Start your project', 'llps' ); ?></p>
			<h2 id="cta-title-<?php echo esc_attr( md5( $title ) ); ?>"><?php echo esc_html( $title ); ?></h2>
			<p><?php echo esc_html( $text ); ?></p>
		</div>
		<div class="cta-band__actions">
			<a class="btn btn--sand btn--lg" href="<?php echo esc_url( llps_t_quote_url( $group ) ); ?>"><?php echo esc_html( llps_t_quote_label() ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a>
			<a class="btn btn--outline-light btn--lg" href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone' ) ); ?></a>
			<button type="button" class="link-light" data-llps-open-chat=""><?php echo llps_icon( 'chat' ); // phpcs:ignore ?> <?php esc_html_e( 'Or ask our assistant', 'llps' ); ?></button>
		</div>
	</div>
</section>
