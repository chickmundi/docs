<?php
/**
 * SEO: titles, meta description, canonical + hreflang, Open Graph, JSON-LD,
 * robots directives, robots.txt and the core XML sitemap.
 * Structured data only states facts held in the platform (no invented hours or ratings).
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Seo {

	public static function init(): void {
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'wp_generator' );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 1 );
		add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
		add_filter( 'document_title_separator', static fn() => '|' );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 10, 2 );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'sitemap_providers' ), 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'sitemap_types' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap_query' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies', static fn( $t ) => array_intersect_key( $t, array_flip( array( 'sm_store_cat' ) ) ) );
	}

	/* ----------------------------------------------------------- Title */

	public static function title( array $parts ): array {
		if ( is_singular() ) {
			$parts['title'] = sm_field( get_queried_object(), 'title' );
			if ( is_singular( Post_Types::STORE ) ) {
				$parts['title'] .= ' – ' . sm_t( 'Boutique à STAR Mall Yaoundé', 'Store at STAR Mall Yaoundé' );
			}
		} elseif ( is_post_type_archive( Post_Types::STORE ) ) {
			$parts['title'] = sm_t( 'Boutiques & restaurants', 'Stores & restaurants' );
		} elseif ( is_post_type_archive( Post_Types::PROMOTION ) ) {
			$parts['title'] = sm_t( 'Promotions en cours', 'Current offers' );
		} elseif ( is_post_type_archive( Post_Types::EVENT ) ) {
			$parts['title'] = sm_t( 'Événements & animations', 'Events & activities' );
		} elseif ( is_tax() ) {
			$parts['title'] = sm_term_name( get_queried_object() );
		}
		if ( is_front_page() ) {
			$parts = array( 'title' => 'STAR Mall Yaoundé', 'tagline' => sm_t( 'Shopping, restaurants & loisirs', 'Shopping, dining & leisure' ) );
		} else {
			$parts['site'] = 'STAR Mall Yaoundé';
		}
		return $parts;
	}

	/* --------------------------------------------------------- Robots */

	public static function robots( array $robots ): array {
		if ( get_query_var( 'sm_app' ) || is_search() || is_404() || Settings::get( 'demo_mode' ) || ! get_option( 'blog_public' ) ) {
			$robots['noindex'] = true;
			$robots['nofollow'] = true;
			unset( $robots['max-image-preview'] );
		} else {
			$robots['max-image-preview'] = 'large';
		}
		return $robots;
	}

	public static function robots_txt( $output, $public ) {
		if ( ! $public || Settings::get( 'demo_mode' ) ) {
			return "User-agent: *\nDisallow: /\n";
		}
		$output  = "User-agent: *\n";
		$output .= "Disallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n";
		$output .= "Disallow: /tenant-portal/\nDisallow: /mall-management/\nDisallow: /en/tenant-portal/\nDisallow: /en/mall-management/\n";
		$output .= "Disallow: /newsletter/\nDisallow: /?s=\nDisallow: /en/?s=\n\n";
		$output .= 'Sitemap: ' . home_url( '/wp-sitemap.xml' ) . "\n";
		return $output;
	}

	/* -------------------------------------------------------- Sitemap */

	public static function sitemap_providers( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	public static function sitemap_types( array $types ): array {
		unset( $types['attachment'], $types[ Post_Types::PRODUCT ] );
		return $types;
	}

	public static function sitemap_query( array $args, string $type ): array {
		if ( Post_Types::PROMOTION === $type ) {
			$args['meta_query'] = array( array( 'key' => '_sm_end', 'value' => time(), 'compare' => '>=', 'type' => 'NUMERIC' ) ); // phpcs:ignore
		}
		return $args;
	}

	/* ----------------------------------------------------------- Head */

	private static function description(): string {
		$text = '';
		if ( is_singular() ) {
			$text = sm_field( get_queried_object(), 'excerpt' );
			if ( '' === trim( $text ) ) {
				$text = wp_trim_words( wp_strip_all_tags( sm_field( get_queried_object(), 'content' ) ), 30, '…' );
			}
		} elseif ( is_post_type_archive( Post_Types::STORE ) ) {
			$text = sm_t( 'Annuaire des boutiques, restaurants et services de STAR Mall, Nouvelle Route Bastos à Yaoundé : mode, électronique, supermarché, cafés et desserts.', 'Directory of STAR Mall stores, restaurants and services on Nouvelle Route Bastos, Yaoundé: fashion, electronics, supermarket, cafés and desserts.' );
		} elseif ( is_post_type_archive( Post_Types::PROMOTION ) ) {
			$text = sm_t( 'Les promotions en cours dans les boutiques de STAR Mall Yaoundé, validées par l’équipe du mall.', 'Current offers from STAR Mall Yaoundé stores, approved by the mall team.' );
		} elseif ( is_post_type_archive( Post_Types::EVENT ) ) {
			$text = sm_t( 'Événements, animations et activités à venir à STAR Mall Yaoundé.', 'Upcoming events and activities at STAR Mall Yaoundé.' );
		} elseif ( is_tax() ) {
			$text = sprintf( sm_t( '%s à STAR Mall Yaoundé.', '%s at STAR Mall Yaoundé.' ), sm_term_name( get_queried_object() ) );
		}
		if ( '' === trim( $text ) ) {
			$text = Settings::localized( 'tagline' );
		}
		return wp_html_excerpt( wp_strip_all_tags( $text ), 160, '…' );
	}

	private static function canonical( string $lang ): string {
		$url = I18n::switch_url( $lang );
		$url = remove_query_arg( array( 'sm_flash', 'utm_source', 'utm_medium', 'utm_campaign', 'fbclid', 'gclid' ), $url );
		return $url;
	}

	private static function image(): string {
		if ( is_singular() ) {
			$id = get_post_thumbnail_id( get_queried_object_id() );
			if ( ! $id && is_singular( Post_Types::STORE ) ) {
				$id = (int) get_post_meta( get_queried_object_id(), '_sm_logo_id', true );
			}
			if ( $id ) {
				return sm_img_url( $id, 'large' );
			}
		}
		$hero = (int) Settings::get( 'hero_image_id' );
		if ( $hero ) {
			return sm_img_url( $hero, 'large' );
		}
		return (string) apply_filters( 'sm_default_share_image', '' );
	}

	public static function head(): void {
		if ( get_query_var( 'sm_app' ) ) {
			return;
		}
		$desc = self::description();
		$lang = sm_lang();
		echo '<meta name="description" content="' . esc_attr( $desc ) . "\">\n";
		echo '<link rel="canonical" href="' . esc_url( self::canonical( $lang ) ) . "\">\n";
		if ( ! is_search() && ! is_404() ) {
			echo '<link rel="alternate" hreflang="fr" href="' . esc_url( self::canonical( 'fr' ) ) . "\">\n";
			echo '<link rel="alternate" hreflang="en" href="' . esc_url( self::canonical( 'en' ) ) . "\">\n";
			echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( self::canonical( 'fr' ) ) . "\">\n";
		}
		$gsc = (string) Settings::get( 'gsc_verification' );
		if ( $gsc ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $gsc ) . "\">\n";
		}
		$og = array(
			'og:site_name'   => 'STAR Mall Yaoundé',
			'og:locale'      => 'en' === $lang ? 'en_GB' : 'fr_FR',
			'og:type'        => is_singular( array( Post_Types::PROMOTION, Post_Types::EVENT ) ) ? 'article' : 'website',
			'og:title'       => wp_get_document_title(),
			'og:description' => $desc,
			'og:url'         => self::canonical( $lang ),
			'og:image'       => self::image(),
		);
		foreach ( $og as $k => $v ) {
			if ( '' !== $v ) {
				echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . "\">\n";
			}
		}
		echo '<meta name="twitter:card" content="' . ( $og['og:image'] ? 'summary_large_image' : 'summary' ) . "\">\n";

		$graph = self::graph();
		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
		}
	}

	/* -------------------------------------------------------- JSON-LD */

	private static function mall_node(): array {
		$node = array(
			'@type'   => 'ShoppingCenter',
			'@id'     => home_url( '/#mall' ),
			'name'    => (string) Settings::get( 'mall_name' ),
			'url'     => home_url( '/' ),
			'address' => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => 'Nouvelle Route Bastos',
				'addressLocality' => 'Yaoundé',
				'addressCountry'  => 'CM',
			),
		);
		if ( Settings::get( 'phone' ) ) {
			$node['telephone'] = (string) Settings::get( 'phone' );
		}
		$lat = (string) Settings::get( 'latitude' );
		$lng = (string) Settings::get( 'longitude' );
		if ( is_numeric( $lat ) && is_numeric( $lng ) ) {
			$node['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng );
		}
		// Opening hours are published only once the mall has confirmed them.
		if ( Settings::get( 'hours_confirmed' ) && Settings::get( 'hours' ) ) {
			$node['openingHours'] = array_map( static fn( $r ) => $r[1] . ' ' . $r[2] . '-' . $r[3], (array) Settings::get( 'hours' ) );
		}
		$same = array_values( array_filter( (array) Settings::get( 'social', array() ) ) );
		if ( $same ) {
			$node['sameAs'] = $same;
		}
		$img = self::image();
		if ( $img ) {
			$node['image'] = $img;
		}
		return $node;
	}

	private static function crumbs( array $items ): array {
		$list = array();
		foreach ( $items as $i => $item ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1] );
		}
		return array( '@type' => 'BreadcrumbList', 'itemListElement' => $list );
	}

	private static function graph(): array {
		$home  = array( sm_t( 'Accueil', 'Home' ), home_url( '/' ) );
		$graph = array();
		if ( is_front_page() ) {
			$graph[] = self::mall_node();
			$graph[] = array( '@type' => 'WebSite', '@id' => home_url( '/#website' ), 'url' => home_url( '/' ), 'name' => 'STAR Mall Yaoundé', 'inLanguage' => sm_lang() );
			return $graph;
		}
		if ( is_singular( Post_Types::STORE ) ) {
			$id    = get_queried_object_id();
			$cat   = Stores::category( $id );
			$type  = $cat && in_array( $cat->slug, array( 'restaurants', 'coffee-desserts' ), true ) ? ( 'restaurants' === $cat->slug ? 'Restaurant' : 'CafeOrCoffeeShop' ) : 'Store';
			$store = array(
				'@type'              => $type,
				'@id'                => get_permalink( $id ) . '#store',
				'name'               => sm_field( $id, 'title' ),
				'url'                => get_permalink( $id ),
				'containedInPlace'   => array( '@id' => home_url( '/#mall' ), '@type' => 'ShoppingCenter', 'name' => (string) Settings::get( 'mall_name' ) ),
				'address'            => array( '@type' => 'PostalAddress', 'streetAddress' => 'STAR Mall, Nouvelle Route Bastos', 'addressLocality' => 'Yaoundé', 'addressCountry' => 'CM' ),
			);
			$desc = wp_strip_all_tags( sm_field( $id, 'excerpt' ) );
			if ( $desc ) {
				$store['description'] = $desc;
			}
			if ( Stores::meta( $id, 'phone' ) ) {
				$store['telephone'] = Stores::meta( $id, 'phone' );
			}
			$logo = (int) get_post_meta( $id, '_sm_logo_id', true );
			if ( $logo ) {
				$store['logo'] = sm_img_url( $logo, 'medium' );
			}
			if ( has_post_thumbnail( $id ) ) {
				$store['image'] = sm_img_url( get_post_thumbnail_id( $id ), 'large' );
			}
			$same = array_values( array_filter( array_merge( array( Stores::meta( $id, 'website' ) ), Stores::socials( $id ) ) ) );
			if ( $same ) {
				$store['sameAs'] = $same;
			}
			$graph[] = $store;
			$graph[] = self::crumbs( array( $home, array( sm_t( 'Boutiques', 'Stores' ), get_post_type_archive_link( Post_Types::STORE ) ), array( sm_field( $id, 'title' ), get_permalink( $id ) ) ) );
		} elseif ( is_singular( Post_Types::PROMOTION ) ) {
			$id   = get_queried_object_id();
			$sid  = Tenancy::store_of( $id );
			$node = array(
				'@type'       => 'Offer',
				'name'        => sm_field( $id, 'title' ),
				'description' => wp_strip_all_tags( sm_field( $id, 'excerpt' ) ),
				'url'         => get_permalink( $id ),
				'validFrom'   => gmdate( 'c', (int) get_post_meta( $id, '_sm_start', true ) ),
				'validThrough' => gmdate( 'c', (int) get_post_meta( $id, '_sm_end', true ) ),
			);
			if ( $sid ) {
				$node['offeredBy'] = array( '@type' => 'Store', 'name' => sm_field( $sid, 'title' ), 'url' => get_permalink( $sid ) );
			}
			$graph[] = $node;
			$graph[] = self::crumbs( array( $home, array( sm_t( 'Promotions', 'Offers' ), get_post_type_archive_link( Post_Types::PROMOTION ) ), array( sm_field( $id, 'title' ), get_permalink( $id ) ) ) );
		} elseif ( is_singular( Post_Types::EVENT ) ) {
			$id   = get_queried_object_id();
			$sid  = Tenancy::store_of( $id );
			$node = array(
				'@type'               => 'Event',
				'name'                => sm_field( $id, 'title' ),
				'description'         => wp_strip_all_tags( sm_field( $id, 'excerpt' ) ),
				'url'                 => get_permalink( $id ),
				'startDate'           => gmdate( 'c', (int) get_post_meta( $id, '_sm_start', true ) ),
				'endDate'             => gmdate( 'c', (int) get_post_meta( $id, '_sm_end', true ) ),
				'eventStatus'         => 'https://schema.org/EventScheduled',
				'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
				'location'            => array( '@type' => 'ShoppingCenter', 'name' => (string) Settings::get( 'mall_name' ), 'address' => array( '@type' => 'PostalAddress', 'streetAddress' => 'Nouvelle Route Bastos', 'addressLocality' => 'Yaoundé', 'addressCountry' => 'CM' ) ),
				'organizer'           => $sid ? array( '@type' => 'Organization', 'name' => sm_field( $sid, 'title' ), 'url' => get_permalink( $sid ) ) : array( '@type' => 'Organization', 'name' => (string) Settings::get( 'mall_name' ), 'url' => home_url( '/' ) ),
			);
			if ( has_post_thumbnail( $id ) ) {
				$node['image'] = sm_img_url( get_post_thumbnail_id( $id ), 'large' );
			}
			$graph[] = $node;
			$graph[] = self::crumbs( array( $home, array( sm_t( 'Événements', 'Events' ), get_post_type_archive_link( Post_Types::EVENT ) ), array( sm_field( $id, 'title' ), get_permalink( $id ) ) ) );
		} elseif ( is_post_type_archive( Post_Types::STORE ) ) {
			$graph[] = self::crumbs( array( $home, array( sm_t( 'Boutiques', 'Stores' ), get_post_type_archive_link( Post_Types::STORE ) ) ) );
		}
		return $graph;
	}
}
