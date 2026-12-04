<?php
/**
 * SEO: meta description, Open Graph, schema.org Church and Event JSON-LD.
 * Skipped automatically when a dedicated SEO plugin is active (except the JSON-LD).
 */

defined( 'ABSPATH' ) || exit;

function mpej_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

function mpej_meta_description() {
	if ( is_front_page() ) {
		return mpej_setting_l( 'hero_text' );
	}
	if ( is_singular() ) {
		$p = get_queried_object();
		$d = has_excerpt( $p ) ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $p->post_content ) ), 30, '…' );
		return $d ? $d : mpej_setting_l( 'hero_text' );
	}
	if ( is_post_type_archive( 'mpej_sermon' ) ) {
		return mpej_t( 'sermons_sub_page' );
	}
	if ( is_post_type_archive( 'mpej_event' ) ) {
		return mpej_t( 'events_sub_page' );
	}
	if ( is_post_type_archive( 'mpej_ministry' ) ) {
		return mpej_t( 'ministries_sub_page' );
	}
	return get_bloginfo( 'description' );
}

add_action(
	'wp_head',
	function () {
		if ( mpej_has_seo_plugin() ) {
			return;
		}
		$desc  = trim( wp_strip_all_tags( (string) mpej_meta_description() ) );
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : ( is_front_page() ? mpej_home_url() : '' );
		$img   = '';
		if ( is_singular() && has_post_thumbnail() ) {
			$img = get_the_post_thumbnail_url( null, 'large' );
		}
		if ( ! $img ) {
			$img = mpej_image_url( mpej_setting( 'hero_image' ), 'large' );
		}
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		echo '<meta property="og:type" content="' . ( is_singular( array( 'post', 'mpej_sermon' ) ) ? 'article' : 'website' ) . '">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		echo '<meta property="og:locale" content="' . ( 'en' === mpej_lang() ? 'en_CA' : 'fr_CA' ) . '">' . "\n";
		if ( $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		if ( $url ) {
			echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		}
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		}
	},
	2
);

add_action(
	'wp_head',
	function () {
		$data = null;
		if ( is_front_page() ) {
			$same = array_values( array_filter( array( mpej_setting( 'facebook' ), mpej_setting( 'instagram' ), mpej_setting( 'youtube' ) ) ) );
			$data = array(
				'@context'  => 'https://schema.org',
				'@type'     => 'Church',
				'name'      => get_bloginfo( 'name' ),
				'url'       => mpej_home_url(),
				'telephone' => mpej_setting( 'phone' ),
				'email'     => mpej_setting( 'email' ),
				'address'   => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => '13 Rue Baby',
					'addressLocality' => 'Joliette',
					'addressRegion'   => 'QC',
					'postalCode'      => 'J6E 2V4',
					'addressCountry'  => 'CA',
				),
				'description' => mpej_setting_l( 'vision' ),
			);
			// Use the configured address when it differs from the default.
			if ( mpej_setting( 'address' ) !== mpej_settings_defaults()['address'] ) {
				$data['address'] = mpej_setting( 'address' );
			}
			if ( $same ) {
				$data['sameAs'] = $same;
			}
			$img = mpej_image_url( mpej_setting( 'hero_image' ), 'large' );
			if ( $img ) {
				$data['image'] = $img;
			}
		} elseif ( is_singular( 'mpej_event' ) ) {
			$id    = get_queried_object_id();
			$start = mpej_event_date( $id );
			$end   = mpej_event_date( $id, 'end' );
			if ( $start ) {
				$data = array(
					'@context'            => 'https://schema.org',
					'@type'               => 'Event',
					'name'                => get_the_title( $id ),
					'startDate'           => $start->format( 'c' ),
					'eventStatus'         => 'https://schema.org/EventScheduled',
					'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
					'url'                 => get_permalink( $id ),
					'description'         => wp_strip_all_tags( get_the_excerpt( $id ) ),
					'location'            => array(
						'@type'   => 'Place',
						'name'    => get_post_meta( $id, '_mpej_location', true ) ? get_post_meta( $id, '_mpej_location', true ) : get_bloginfo( 'name' ),
						'address' => get_post_meta( $id, '_mpej_map_query', true ) ? get_post_meta( $id, '_mpej_map_query', true ) : mpej_setting( 'address' ),
					),
					'organizer'           => array(
						'@type' => 'Church',
						'name'  => get_bloginfo( 'name' ),
						'url'   => mpej_home_url(),
					),
				);
				if ( $end ) {
					$data['endDate'] = $end->format( 'c' );
				}
				if ( has_post_thumbnail( $id ) ) {
					$data['image'] = get_the_post_thumbnail_url( $id, 'large' );
				}
			}
		}
		if ( $data ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
		}
	},
	3
);
