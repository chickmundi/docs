<?php
/** Accessible before/after comparison (range input drives a clip). */
defined( 'ABSPATH' ) || exit;
$p      = $args['post'];
$before = (int) llps_t_meta( 'before_id', $p->ID );
$after  = (int) llps_t_meta( 'after_id', $p->ID );
if ( ! $before || ! $after ) {
	return;
}
?>
<figure class="ba reveal" data-ba>
	<div class="ba__frame">
		<?php echo wp_get_attachment_image( $after, 'llps-card', false, array( 'class' => 'ba__after', 'alt' => sprintf( __( 'After: %s', 'llps' ), get_the_title( $p ) ) ) ); // phpcs:ignore ?>
		<div class="ba__before-wrap"><?php echo wp_get_attachment_image( $before, 'llps-card', false, array( 'class' => 'ba__before', 'alt' => sprintf( __( 'Before: %s', 'llps' ), get_the_title( $p ) ) ) ); // phpcs:ignore ?></div>
		<span class="ba__tag ba__tag--before"><?php esc_html_e( 'Before', 'llps' ); ?></span>
		<span class="ba__tag ba__tag--after"><?php esc_html_e( 'After', 'llps' ); ?></span>
		<span class="ba__handle" aria-hidden="true"><span class="ba__knob"><svg viewBox="0 0 24 24"><path d="M9 6 3 12l6 6M15 6l6 6-6 6"/></svg></span></span>
		<span class="ba__hint" aria-hidden="true"><?php esc_html_e( 'Drag to compare', 'llps' ); ?></span>
		<input class="ba__range" type="range" min="0" max="100" value="50" aria-label="<?php esc_attr_e( 'Drag to compare before and after', 'llps' ); ?>">
	</div>
	<figcaption><strong><?php echo esc_html( get_the_title( $p ) ); ?></strong><?php $loc = llps_t_meta( 'location', $p->ID ); echo $loc ? ' · ' . esc_html( $loc ) : ''; ?></figcaption>
</figure>
