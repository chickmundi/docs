<?php
/**
 * Services mega menu.
 *
 * The top-level "Services" item in the Primary menu (the one that links to
 * /services/) gets a full-width panel built from the service categories, so new
 * services appear automatically. Its child menu items are hidden on the front end.
 */

defined( 'ABSPATH' ) || exit;

function llps_mega_is_services_item( $item ): bool {
	if ( (int) $item->menu_item_parent ) {
		return false;
	}
	if ( in_array( 'mega', (array) $item->classes, true ) ) {
		return true;
	}
	$archive = get_post_type_archive_link( 'llps_service' );
	return $archive && untrailingslashit( (string) $item->url ) === untrailingslashit( $archive );
}

/** Mark the Services item and drop its children (the panel replaces them). */
add_filter(
	'wp_nav_menu_objects',
	static function ( array $items, $args ) {
		if ( 'primary' !== ( $args->theme_location ?? '' ) || ! post_type_exists( 'llps_service' ) ) {
			return $items;
		}
		$mega_id = 0;
		foreach ( $items as $item ) {
			if ( llps_mega_is_services_item( $item ) ) {
				$mega_id         = (int) $item->ID;
				$item->classes[] = 'has-mega';
				if ( ! in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
					$item->classes[] = 'menu-item-has-children';
				}
				break;
			}
		}
		if ( ! $mega_id ) {
			return $items;
		}
		return array_values( array_filter( $items, static fn( $i ) => (int) $i->menu_item_parent !== $mega_id ) );
	},
	10,
	2
);

add_filter(
	'walker_nav_menu_start_el',
	static function ( $output, $item, $depth, $args ) {
		if ( 0 !== $depth || 'primary' !== ( $args->theme_location ?? '' ) || ! in_array( 'has-mega', (array) $item->classes, true ) ) {
			return $output;
		}
		return $output . llps_mega_panel();
	},
	10,
	4
);

function llps_mega_panel(): string {
	static $html = null;
	if ( null !== $html ) {
		return $html;
	}
	$icons  = array( 'lawn-property' => 'mower', 'snow-ice' => 'snow', 'landscaping' => 'stone', 'construction' => 'hammer' );
	$cats   = get_terms( array( 'taxonomy' => 'llps_service_cat', 'hide_empty' => true, 'orderby' => 'term_id', 'order' => 'ASC' ) );
	$winter = function_exists( 'llps_is_winter' ) && llps_is_winter();
	if ( is_wp_error( $cats ) || ! $cats ) {
		return $html = '';
	}
	if ( $winter ) {
		usort( $cats, static fn( $a, $b ) => ( 'snow-ice' === $b->slug ) <=> ( 'snow-ice' === $a->slug ) );
	}
	$feature_slug = $winter ? 'snow-removal' : 'lawn-care';
	$feature      = get_page_by_path( $feature_slug, OBJECT, 'llps_service' );

	ob_start();
	?>
	<div class="mega" data-mega>
		<div class="mega__inner wrap">
			<div class="mega__cols">
				<?php foreach ( $cats as $i => $cat ) : ?>
					<div class="mega__col<?php echo ( $winter && 'snow-ice' === $cat->slug ) ? ' is-season' : ''; ?>" style="--i:<?php echo (int) $i; ?>">
						<a class="mega__cat" href="<?php echo esc_url( home_url( '/services/#' . $cat->slug ) ); ?>">
							<span class="mega__icon"><?php echo llps_icon( $icons[ $cat->slug ] ?? 'leaf' ); // phpcs:ignore ?></span>
							<span><?php echo esc_html( $cat->name ); ?></span>
						</a>
						<ul>
							<?php foreach ( llps_services( $cat->slug ) as $s ) : ?>
								<li><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><span class="mega__link-title"><?php echo esc_html( $s->post_title ); ?></span><?php echo llps_icon( 'arrow', 'mega__arrow' ); // phpcs:ignore ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( $feature ) : ?>
				<a class="mega__feature<?php echo $winter ? ' mega__feature--winter' : ''; ?>" href="<?php echo esc_url( get_permalink( $feature ) ); ?>">
					<span class="mega__feature-media"><?php echo llps_image( get_post_thumbnail_id( $feature ), 'llps-card', array( 'alt' => '', 'loading' => 'lazy' ), $feature->post_title ); // phpcs:ignore ?></span>
					<?php if ( $winter ) : ?><span class="mega__flakes" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span><?php endif; ?>
					<span class="mega__feature-body">
						<span class="mega__badge"><?php echo $winter ? esc_html__( 'Snow season', 'llps' ) : esc_html__( 'Most requested', 'llps' ); ?></span>
						<strong><?php echo $winter ? esc_html__( 'Cleared within 24 hours. Guaranteed.', 'llps' ) : esc_html( $feature->post_title ); ?></strong>
						<span class="mega__feature-text"><?php echo $winter ? esc_html__( 'Or your next clearing is free. Seasonal, monthly and on-call plans.', 'llps' ) : esc_html( wp_trim_words( wp_strip_all_tags( $feature->post_excerpt ), 14 ) ); ?></span>
						<span class="mega__feature-cta"><?php esc_html_e( 'Learn more', 'llps' ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></span>
					</span>
				</a>
			<?php endif; ?>
		</div>
		<div class="mega__foot">
			<div class="wrap mega__foot-inner">
				<p><?php echo llps_icon( 'chat' ); // phpcs:ignore ?> <?php esc_html_e( 'Not sure what you need? Tell us about the property and we will point you in the right direction.', 'llps' ); ?></p>
				<div class="mega__foot-actions">
					<a class="mega__all" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php esc_html_e( 'All services', 'llps' ); ?></a>
					<a class="btn btn--primary btn--sm" href="<?php echo esc_url( llps_t_quote_url() ); ?>"><?php echo esc_html( llps_t_quote_label() ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a>
				</div>
			</div>
		</div>
	</div>
	<?php
	return $html = (string) ob_get_clean();
}
