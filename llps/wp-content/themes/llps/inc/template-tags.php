<?php
/**
 * Template helpers. Degrade gracefully if LLPS Core is inactive.
 */

defined( 'ABSPATH' ) || exit;

/** Business setting with fallback when the plugin is off. */
function llps_t( string $key, string $fallback = '' ): string {
	return function_exists( 'llps_get' ) ? (string) llps_get( $key, $fallback ) : $fallback;
}

function llps_t_is_winter(): bool {
	return function_exists( 'llps_is_winter' ) && llps_is_winter();
}

function llps_t_tel(): string {
	$p = llps_t( 'phone', '587-988-8266' );
	return function_exists( 'llps_tel' ) ? llps_tel( $p ) : 'tel:' . preg_replace( '/\D/', '', $p );
}

function llps_t_quote_label(): string {
	return function_exists( 'llps_quote_label' ) ? llps_quote_label() : __( 'Request a Quote', 'llps' );
}

function llps_t_quote_url( string $group = '' ): string {
	$url = home_url( '/contact/' );
	return ( $group ? add_query_arg( 'service', $group, $url ) : $url ) . '#quote';
}

function llps_t_areas(): array {
	return function_exists( 'llps_areas' ) ? llps_areas() : array( 'Sherwood Park', 'Edmonton', 'Fort Saskatchewan', 'Beaumont', 'Ardrossan' );
}

function llps_t_meta( string $key, ?int $id = null ) {
	return function_exists( 'llps_meta' ) ? llps_meta( $key, $id ) : '';
}

function llps_t_pairs( $raw ): array {
	return class_exists( 'LLPS_Meta_Boxes' ) ? LLPS_Meta_Boxes::pairs( (string) $raw ) : array();
}

function llps_t_lines( $raw ): array {
	return class_exists( 'LLPS_Meta_Boxes' ) ? LLPS_Meta_Boxes::lines( (string) $raw ) : array();
}

/** Inline SVG icon set (stroke icons, 24px grid). */
function llps_icon( string $name, string $class = '' ): string {
	$p = array(
		'leaf'    => '<path d="M5 19c8 0 14-6 14-15-9 0-15 6-15 14"/><path d="M5 19c3-5 6-8 10-10"/>',
		'mower'   => '<path d="M3 14h13l3-6"/><circle cx="7" cy="18" r="2"/><circle cx="16" cy="18" r="2"/><path d="M19 8h2"/>',
		'snow'    => '<path d="M12 2v20M4 6.5l16 11M20 6.5l-16 11"/><path d="M9 3l3 3 3-3M9 21l3-3 3 3"/>',
		'stone'   => '<path d="M3 17l3-7 5-3 6 2 4 6-2 4H5z"/><path d="M8 13h8"/>',
		'shovel'  => '<path d="M14 4l6 6M17 7l-8 8"/><path d="M9 15l-4 1-2 4 4-2 1-4"/>',
		'hammer'  => '<path d="M14 6l4 4M4 20l9-9"/><path d="M12 4l4-1 5 5-1 4-3-3-3 1-2-2 1-3z"/>',
		'loader'  => '<path d="M3 17h10V9H7l-4 4z"/><circle cx="6" cy="18" r="2"/><circle cx="11" cy="18" r="2"/><path d="M13 12l5-4 3 1v6h-4"/>',
		'sprout'  => '<path d="M12 20v-8"/><path d="M12 12c0-4-3-6-7-6 0 4 3 6 7 6zM12 10c0-3 2-5 6-5 0 3-2 5-6 5z"/>',
		'compass' => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
		'check'   => '<path d="M4 12l5 5L20 6"/>',
		'phone'   => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 005 5L15 12l5 2v4a2 2 0 01-2 2A16 16 0 013 5a2 2 0 012-2"/>',
		'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'pin'     => '<path d="M12 21s7-6 7-12a7 7 0 10-14 0c0 6 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
		'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'shield'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
		'home'    => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/>',
		'building'=> '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2"/>',
		'family'  => '<circle cx="8" cy="7" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2 20c0-4 3-7 6-7s6 3 6 7M14 20c0-3 1.5-5 3-5s4 2 4 5"/>',
		'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'doc'     => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h6"/>',
		'chat'    => '<path d="M4 5h16v11H9l-5 4z"/>',
		'plus'    => '<path d="M12 5v14M5 12h14"/>',
		'close'   => '<path d="M6 6l12 12M18 6L6 18"/>',
		'chevron' => '<path d="M9 6l6 6-6 6"/>',
		'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'facebook'  => '<path d="M14 8h3V4h-3a4 4 0 00-4 4v2H7v4h3v7h4v-7h3l1-4h-4V8z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".5"/>',
		'linkedin'  => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 014 0v4M12 10v7"/>',
		'twitter'   => '<path d="M4 4l16 16M20 4L4 20"/>',
		'youtube'   => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="M10 9l5 3-5 3z"/>',
	);
	$path = $p[ $name ] ?? $p['leaf'];
	return '<svg class="icon ' . esc_attr( $class ) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
}

/** Image or branded placeholder (never a stock photo posing as LLPS work). */
function llps_image( $attachment_id, string $size = 'large', array $attr = array(), string $label = '' ): string {
	if ( $attachment_id ) {
		$html = wp_get_attachment_image( (int) $attachment_id, $size, false, $attr );
		if ( $html ) {
			return $html;
		}
	}
	$class = 'llps-placeholder ' . ( $attr['class'] ?? '' );
	return '<div class="' . esc_attr( trim( $class ) ) . '" role="img" aria-label="' . esc_attr( $label ?: __( 'Photo coming soon', 'llps' ) ) . '"><span>' . llps_icon( 'leaf' ) . '</span></div>';
}

function llps_logo( bool $light = false ): string {
	$id = $light ? get_theme_mod( 'llps_logo_light' ) : get_theme_mod( 'custom_logo' );
	$id = $id ?: get_theme_mod( 'custom_logo' );
	$name = llps_t( 'business_name', get_bloginfo( 'name' ) );
	if ( $id ) {
		return wp_get_attachment_image( (int) $id, 'medium', false, array( 'class' => 'site-logo__img', 'alt' => $name ) );
	}
	return '<span class="site-logo__mark" aria-hidden="true">LLPS</span><span class="site-logo__text"><strong>Labrecque</strong> Landscaping &amp; Property Services</span>';
}

function llps_breadcrumb_html(): void {
	if ( ! function_exists( 'llps_breadcrumbs' ) || is_front_page() ) {
		return;
	}
	$crumbs = llps_breadcrumbs();
	$last   = count( $crumbs ) - 1;
	echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'llps' ) . '"><ol>';
	foreach ( $crumbs as $i => $c ) {
		echo '<li>' . ( $i === $last ? '<span aria-current="page">' . esc_html( $c[0] ) . '</span>' : '<a href="' . esc_url( $c[1] ) . '">' . esc_html( $c[0] ) . '</a>' ) . '</li>';
	}
	echo '</ol></nav>';
}

/** FAQs by topic slug (or all), registered for FAQPage schema. */
function llps_faqs( string $topic = '', int $limit = 8 ): array {
	$args = array( 'post_type' => 'llps_faq', 'post_status' => 'publish', 'numberposts' => $limit, 'orderby' => 'menu_order', 'order' => 'ASC' );
	if ( $topic ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'llps_faq_topic', 'field' => 'slug', 'terms' => array_map( 'trim', explode( ',', $topic ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return get_posts( $args );
}

/** Approved testimonials only. */
function llps_testimonials( int $limit = 6 ): array {
	return get_posts(
		array(
			'post_type'   => 'llps_testimonial',
			'post_status' => 'publish',
			'numberposts' => $limit,
			'meta_key'    => '_llps_approved', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

function llps_projects( string $cat = '', int $limit = 12, bool $before_after = false ): array {
	$args = array( 'post_type' => 'llps_project', 'post_status' => 'publish', 'numberposts' => $limit );
	if ( $cat ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'llps_project_cat', 'field' => 'slug', 'terms' => $cat ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( $before_after ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array( 'key' => '_llps_before_id', 'value' => '', 'compare' => '!=' ),
			array( 'key' => '_llps_after_id', 'value' => '', 'compare' => '!=' ),
		);
	}
	return get_posts( $args );
}

function llps_services( string $cat = '' ): array {
	$args = array( 'post_type' => 'llps_service', 'post_status' => 'publish', 'numberposts' => 30, 'orderby' => 'menu_order', 'order' => 'ASC' );
	if ( $cat ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'llps_service_cat', 'field' => 'slug', 'terms' => $cat ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return get_posts( $args );
}

/** Rendered body of a FAQ (plain text for schema, HTML for page). */
function llps_render_faqs( array $faqs, string $heading = '' ): void {
	if ( ! $faqs ) {
		return;
	}
	get_template_part( 'template-parts/faq', null, array( 'faqs' => $faqs, 'heading' => $heading ) );
}
