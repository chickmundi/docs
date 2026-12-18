<?php
/**
 * SEO: meta tags (when no SEO plugin is active), JSON-LD structured data,
 * breadcrumbs, sitemap tweaks and llms.txt.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_SEO {

	/** FAQs printed on the current page, collected for FAQPage schema. */
	private static array $faqs = array();

	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'meta' ), 2 );
		add_action( 'wp_head', array( __CLASS__, 'schema' ), 30 );
		add_action( 'wp_footer', array( __CLASS__, 'faq_schema' ), 5 );
		add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'sitemap_providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'sitemap_types' ) );
		add_action( 'init', array( __CLASS__, 'llms_rewrite' ) );
		add_filter( 'query_vars', static fn( $v ) => array_merge( $v, array( 'llps_llms' ) ) );
		add_action( 'template_redirect', array( __CLASS__, 'llms_txt' ), 0 );
		add_filter( 'redirect_canonical', static fn( $url ) => get_query_var( 'llps_llms' ) ? false : $url );
	}

	public static function external_seo_plugin(): bool {
		return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'AIOSEO_VERSION' );
	}

	public static function title( array $parts ): array {
		if ( self::external_seo_plugin() ) {
			return $parts;
		}
		if ( is_singular() ) {
			$custom = get_post_meta( get_queried_object_id(), '_llps_seo_title', true );
			if ( $custom ) {
				return array( 'title' => $custom );
			}
		}
		if ( is_post_type_archive( 'llps_service' ) ) {
			$parts['title'] = __( 'Landscaping, Lawn Care & Snow Removal Services', 'llps-core' );
		} elseif ( is_post_type_archive( 'llps_project' ) ) {
			$parts['title'] = __( 'Project Gallery', 'llps-core' );
		}
		return $parts;
	}

	public static function description(): string {
		if ( is_singular() ) {
			$id   = get_queried_object_id();
			$desc = get_post_meta( $id, '_llps_seo_desc', true );
			if ( ! $desc ) {
				$desc = has_excerpt( $id ) ? get_the_excerpt( $id ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) ), 28, '…' );
			}
			if ( is_front_page() && ! get_post_meta( $id, '_llps_seo_desc', true ) ) {
				$desc = llps_get( 'tagline' ) . '. ' . sprintf( __( 'Family-owned, serving %s.', 'llps-core' ), implode( ', ', llps_areas() ) );
			}
			return trim( $desc );
		}
		if ( is_post_type_archive( 'llps_service' ) ) {
			return sprintf( __( 'Lawn care, snow removal, landscaping, hardscaping, concrete and skid steer services for homes, acreages and businesses in %s.', 'llps-core' ), implode( ', ', llps_areas() ) );
		}
		if ( is_post_type_archive( 'llps_project' ) ) {
			return __( 'Browse completed LLPS landscaping, lawn, snow removal and construction projects in Sherwood Park and the Edmonton area.', 'llps-core' );
		}
		if ( is_home() ) {
			return __( 'Seasonal lawn, landscaping and snow removal tips for Sherwood Park and Edmonton property owners from the LLPS team.', 'llps-core' );
		}
		return (string) llps_get( 'tagline' );
	}

	public static function meta(): void {
		if ( self::external_seo_plugin() ) {
			return;
		}
		$desc  = self::description();
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$img   = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : get_theme_mod( 'llps_og_image', '' );
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $desc, 160, '' ) ) . "\">\n";
		}
		echo '<meta property="og:site_name" content="' . esc_attr( llps_get( 'business_name' ) ) . "\">\n";
		echo '<meta property="og:locale" content="en_CA">' . "\n";
		echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . "\">\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . "\">\n";
		echo '<meta property="og:description" content="' . esc_attr( wp_html_excerpt( $desc, 200, '' ) ) . "\">\n";
		echo '<meta property="og:url" content="' . esc_url( $url ) . "\">\n";
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img ) . "\">\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	}

	/** Breadcrumb trail: [ [label, url], ... ] */
	public static function breadcrumbs(): array {
		$trail = array( array( __( 'Home', 'llps-core' ), home_url( '/' ) ) );
		if ( is_front_page() ) {
			return $trail;
		}
		if ( is_singular( 'llps_service' ) ) {
			$trail[] = array( __( 'Services', 'llps-core' ), get_post_type_archive_link( 'llps_service' ) );
			$trail[] = array( get_the_title(), get_permalink() );
		} elseif ( is_singular( 'llps_project' ) ) {
			$trail[] = array( __( 'Gallery', 'llps-core' ), get_post_type_archive_link( 'llps_project' ) );
			$trail[] = array( get_the_title(), get_permalink() );
		} elseif ( is_singular( 'post' ) ) {
			$blog    = get_option( 'page_for_posts' );
			$trail[] = array( $blog ? get_the_title( $blog ) : __( 'Blog', 'llps-core' ), $blog ? get_permalink( $blog ) : home_url( '/blog/' ) );
			$trail[] = array( get_the_title(), get_permalink() );
		} elseif ( is_page() ) {
			foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $a ) {
				$trail[] = array( get_the_title( $a ), get_permalink( $a ) );
			}
			$trail[] = array( get_the_title(), get_permalink() );
		} elseif ( is_post_type_archive( 'llps_service' ) ) {
			$trail[] = array( __( 'Services', 'llps-core' ), get_post_type_archive_link( 'llps_service' ) );
		} elseif ( is_post_type_archive( 'llps_project' ) ) {
			$trail[] = array( __( 'Gallery', 'llps-core' ), get_post_type_archive_link( 'llps_project' ) );
		} elseif ( is_home() ) {
			$blog    = get_option( 'page_for_posts' );
			$trail[] = array( $blog ? get_the_title( $blog ) : __( 'Blog', 'llps-core' ), $blog ? get_permalink( $blog ) : home_url( '/' ) );
		} elseif ( is_category() || is_tag() ) {
			$trail[] = array( single_term_title( '', false ), get_term_link( get_queried_object() ) );
		}
		return $trail;
	}

	public static function business_node(): array {
		$id      = home_url( '/#business' );
		$address = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => llps_get( 'street' ),
				'addressLocality' => llps_get( 'city' ),
				'addressRegion'   => llps_get( 'region' ),
				'postalCode'      => llps_get( 'postal' ),
				'addressCountry'  => llps_get( 'country' ),
			)
		);
		$same    = array_values( array_filter( array( llps_get( 'gbp_url' ), llps_get( 'facebook' ), llps_get( 'instagram' ), llps_get( 'linkedin' ), llps_get( 'twitter' ), llps_get( 'youtube' ) ) ) );
		$logo    = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : '';
		$node    = array(
			'@type'       => array( 'HomeAndConstructionBusiness', 'LocalBusiness' ),
			'@id'         => $id,
			'name'        => llps_get( 'business_name' ),
			'alternateName' => llps_get( 'short_name' ),
			'description' => llps_get( 'tagline' ),
			'url'         => home_url( '/' ),
			'telephone'   => '+1-' . llps_get( 'phone' ),
			'email'       => llps_get( 'email_public' ),
			'address'     => $address,
			'areaServed'  => array_map( static fn( $a ) => array( '@type' => 'City', 'name' => $a . ', AB' ), llps_areas() ),
			'sameAs'      => $same,
		);
		if ( $logo ) {
			$node['logo']  = $logo;
			$node['image'] = $logo;
		}
		if ( llps_get( 'founded' ) ) {
			$node['foundingDate'] = llps_get( 'founded' );
		}
		$services = get_posts( array( 'post_type' => 'llps_service', 'post_status' => 'publish', 'numberposts' => 30, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		if ( $services ) {
			$node['hasOfferCatalog'] = array(
				'@type'           => 'OfferCatalog',
				'name'            => __( 'Services', 'llps-core' ),
				'itemListElement' => array_map(
					static fn( $s ) => array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => $s->post_title, 'url' => get_permalink( $s ) ) ),
					$services
				),
			);
		}
		// Opening hours are added only when published in Business Info.
		$hours = llps_hours();
		if ( $hours ) {
			$node['openingHours'] = array_map( static fn( $r ) => trim( $r[0] . ' ' . $r[1] ), $hours );
		}
		return array_filter( $node );
	}

	public static function schema(): void {
		if ( function_exists( 'llps_concept' ) && llps_concept() ) {
			return; // A concept site must not describe itself to search engines as the real business.
		}
		$graph   = array();
		$graph[] = self::business_node();
		$graph[] = array(
			'@type'     => 'WebSite',
			'@id'       => home_url( '/#website' ),
			'url'       => home_url( '/' ),
			'name'      => llps_get( 'business_name' ),
			'publisher' => array( '@id' => home_url( '/#business' ) ),
			'inLanguage' => 'en-CA',
		);
		$crumbs = self::breadcrumbs();
		if ( count( $crumbs ) > 1 ) {
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array_map(
					static fn( $c, $i ) => array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags( $c[0] ), 'item' => $c[1] ),
					$crumbs,
					array_keys( $crumbs )
				),
			);
		}
		if ( is_singular( 'llps_service' ) ) {
			$graph[] = array(
				'@type'       => 'Service',
				'name'        => get_the_title(),
				'serviceType' => get_the_title(),
				'description' => self::description(),
				'url'         => get_permalink(),
				'provider'    => array( '@id' => home_url( '/#business' ) ),
				'areaServed'  => array_map( static fn( $a ) => array( '@type' => 'City', 'name' => $a . ', AB' ), llps_areas() ),
				'image'       => has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : null,
			);
		}
		if ( is_singular( 'post' ) ) {
			$graph[] = array_filter(
				array(
					'@type'         => 'BlogPosting',
					'headline'      => get_the_title(),
					'datePublished' => get_the_date( 'c' ),
					'dateModified'  => get_the_modified_date( 'c' ),
					'author'        => array( '@type' => 'Organization', 'name' => llps_get( 'business_name' ) ),
					'publisher'     => array( '@id' => home_url( '/#business' ) ),
					'mainEntityOfPage' => get_permalink(),
					'image'         => has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : null,
				)
			);
		}
		$graph = array_map( static fn( $n ) => array_filter( $n, static fn( $v ) => null !== $v && '' !== $v && array() !== $v ), $graph );
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}

	public static function add_faq( string $q, string $a ): void {
		self::$faqs[ $q ] = $a;
	}

	public static function faq_schema(): void {
		if ( ! self::$faqs || ( function_exists( 'llps_concept' ) && llps_concept() ) ) {
			return;
		}
		$items = array();
		foreach ( self::$faqs as $q => $a ) {
			$items[] = array( '@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $a ) ) );
		}
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}

	public static function sitemap_providers( $provider, string $name ) {
		return 'users' === $name ? false : $provider;
	}

	public static function sitemap_types( array $types ): array {
		unset( $types['attachment'] );
		return $types;
	}

	public static function llms_rewrite(): void {
		add_rewrite_rule( '^llms\.txt$', 'index.php?llps_llms=1', 'top' );
	}

	/** Plain summary for AI search engines (llms.txt convention). */
	public static function llms_txt(): void { // phpcs:disable WordPress.Security.EscapeOutput -- text/plain response.
		if ( ! get_query_var( 'llps_llms' ) ) {
			return;
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo '# ' . wp_strip_all_tags( llps_get( 'business_name' ) ) . "\n\n> " . wp_strip_all_tags( llps_get( 'tagline' ) ) . "\n\n";
		echo 'Family-owned landscaping and property services company based in ' . wp_strip_all_tags( llps_get( 'city' ) ) . ', Alberta. Serves: ' . wp_strip_all_tags( implode( ', ', llps_areas() ) ) . '. Phone: ' . wp_strip_all_tags( llps_get( 'phone' ) ) . "\n\n## Services\n\n";
		foreach ( get_posts( array( 'post_type' => 'llps_service', 'post_status' => 'publish', 'numberposts' => 50, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $s ) {
			echo '- [' . wp_strip_all_tags( $s->post_title ) . '](' . esc_url_raw( get_permalink( $s ) ) . '): ' . wp_strip_all_tags( wp_strip_all_tags( $s->post_excerpt ) ) . "\n";
		}
		echo "\n## Key pages\n\n";
		foreach ( array( 'about', 'service-areas', 'contact' ) as $slug ) {
			$p = get_page_by_path( $slug );
			if ( $p ) {
				echo '- [' . wp_strip_all_tags( $p->post_title ) . '](' . esc_url_raw( get_permalink( $p ) ) . ")\n";
			}
		}
		echo '- [Project gallery](' . esc_url_raw( (string) get_post_type_archive_link( 'llps_project' ) ) . ")\n";
		exit;
	}
}

/** Template helper. */
function llps_breadcrumbs(): array {
	return LLPS_SEO::breadcrumbs();
}
