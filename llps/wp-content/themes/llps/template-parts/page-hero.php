<?php
/** Interior page header. */
defined( 'ABSPATH' ) || exit;
?>
<header class="page-hero">
	<div class="wrap">
		<?php llps_breadcrumb_html(); ?>
		<?php if ( ! empty( $args['kicker'] ) ) : ?><p class="eyebrow"><?php echo esc_html( $args['kicker'] ); ?></p><?php endif; ?>
		<h1 class="page-hero__title"><?php echo esc_html( $args['title'] ?? get_the_title() ); ?></h1>
		<?php if ( ! empty( $args['lead'] ) ) : ?><p class="page-hero__lead"><?php echo esc_html( $args['lead'] ); ?></p><?php endif; ?>
	</div>
</header>
