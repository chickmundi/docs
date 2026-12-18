<?php
/** FAQ accordion (native <details>) + FAQPage schema registration. */
defined( 'ABSPATH' ) || exit;
$faqs    = $args['faqs'] ?? array();
$heading = $args['heading'] ?? __( 'Frequently asked questions', 'llps' );
?>
<div class="faq">
	<?php if ( $heading ) : ?><h2 class="section-title"><?php echo esc_html( $heading ); ?></h2><?php endif; ?>
	<div class="faq__list">
		<?php foreach ( $faqs as $f ) : ?>
			<?php
			$answer = apply_filters( 'the_content', $f->post_content );
			if ( class_exists( 'LLPS_SEO' ) ) {
				LLPS_SEO::add_faq( $f->post_title, $answer );
			}
			?>
			<details class="faq__item">
				<summary><span><?php echo esc_html( $f->post_title ); ?></span><?php echo llps_icon( 'plus', 'faq__icon' ); // phpcs:ignore ?></summary>
				<div class="faq__answer"><?php echo wp_kses_post( $answer ); ?></div>
			</details>
		<?php endforeach; ?>
	</div>
</div>
