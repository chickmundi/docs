<?php
/**
 * Retrieval layer for the AI assistant.
 *
 * Builds an index of approved business content (business info, services,
 * FAQs, service areas, pages and admin-written knowledge entries) and ranks
 * passages with BM25. The corpus for a local service business is small
 * (hundreds of passages), so lexical retrieval in PHP is fast, needs no
 * vector database and keeps answers traceable to an editable source.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Knowledge_Base {

	const OPTION = 'llps_kb_index';
	const SOURCE_TYPES = array( 'llps_service', 'llps_faq', 'llps_area', 'llps_knowledge', 'page' );

	public static function init(): void {
		add_action( 'save_post', array( __CLASS__, 'maybe_flag' ), 20, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'flag' ) );
		add_action( 'update_option_' . LLPS_Settings::OPTION, array( __CLASS__, 'flag' ) );
	}

	public static function maybe_flag( $post_id, $post ): void {
		if ( $post instanceof WP_Post && in_array( $post->post_type, self::SOURCE_TYPES, true ) ) {
			self::flag();
		}
	}

	public static function flag(): void {
		update_option( 'llps_kb_stale', 1, false );
	}

	/** @return array{docs: array, df: array, avgdl: float, built: int} */
	public static function index(): array {
		$idx = get_option( self::OPTION );
		if ( ! is_array( $idx ) || get_option( 'llps_kb_stale' ) ) {
			$idx = self::build();
		}
		return $idx;
	}

	public static function build(): array {
		$docs = array();
		foreach ( self::collect() as $src ) {
			// Business facts are indexed one per passage so each fact is found precisely.
			$chunks = 'business' === $src['type'] ? array_filter( array_map( 'trim', preg_split( "/\n\s*\n/", $src['text'] ) ) ) : self::chunk( $src['text'] );
			foreach ( $chunks as $chunk ) {
				$tokens = self::tokens( $src['title'] . ' ' . $src['title'] . ' ' . $chunk );
				$docs[] = array(
					'title' => $src['title'],
					'url'   => $src['url'],
					'type'  => $src['type'],
					'text'  => $chunk,
					'tf'    => array_count_values( $tokens ),
					'len'   => count( $tokens ),
				);
			}
		}
		$df    = array();
		$total = 0;
		foreach ( $docs as $d ) {
			$total += $d['len'];
			foreach ( array_keys( $d['tf'] ) as $term ) {
				$df[ $term ] = ( $df[ $term ] ?? 0 ) + 1;
			}
		}
		$idx = array(
			'docs'  => $docs,
			'df'    => $df,
			'avgdl' => $docs ? $total / count( $docs ) : 1,
			'built' => time(),
		);
		update_option( self::OPTION, $idx, false );
		delete_option( 'llps_kb_stale' );
		return $idx;
	}

	/** Gather approved sources as plain text. */
	public static function collect(): array {
		$out   = array();
		$areas = llps_areas();
		$hours = llps_hours();
		$biz   = array(
			sprintf( '%s (%s) is a family-owned landscaping and property services company based in %s, Alberta.', llps_get( 'business_name' ), llps_get( 'short_name' ), llps_get( 'city' ) ),
			'Main phone: ' . llps_get( 'phone' ) . '. Office / billing phone: ' . llps_get( 'phone_alt' ) . '.',
			'Email for lawn, snow and property services: ' . llps_get( 'email_office' ) . '. Email for construction and landscaping sales: ' . llps_get( 'email_sales' ) . '.',
			'Service areas: ' . implode( ', ', $areas ) . '.',
			$hours ? 'Business hours: ' . implode( '; ', array_map( static fn( $r ) => trim( $r[0] . ' ' . $r[1] ), $hours ) ) . '.' : 'Business hours are not published; customers can call or send a quote request any time.',
			llps_get( 'street' ) ? 'Address: ' . llps_get( 'street' ) . ', ' . llps_get( 'city' ) . ' ' . llps_get( 'region' ) . ' ' . llps_get( 'postal' ) . '.' : 'No public street address is published.',
			llps_get( 'founded' ) ? 'Founded in ' . llps_get( 'founded' ) . '.' : '',
			'yes' === llps_get( 'free_quotes' ) ? 'Quotes and estimates are free. Pricing depends on the property and the job, so LLPS provides a quote after reviewing the details.' : 'Pricing depends on the property and the job, so LLPS provides a quote after reviewing the details.',
			'To request a quote, use the quote form at ' . home_url( '/contact/' ) . ' (photos can be attached), call ' . llps_get( 'phone' ) . ', or ask the website assistant to send a request.',
		);
		$out[] = array( 'title' => __( 'Company & contact information', 'llps-core' ), 'url' => home_url( '/contact/' ), 'type' => 'business', 'text' => implode( "\n\n", array_filter( $biz ) ) );

		$posts = get_posts(
			array(
				'post_type'   => self::SOURCE_TYPES,
				'post_status' => 'publish',
				'numberposts' => 500,
				'orderby'     => 'menu_order title',
				'order'       => 'ASC',
			)
		);
		foreach ( $posts as $p ) {
			if ( 'page' === $p->post_type && in_array( $p->post_name, array( 'sample-page' ), true ) ) {
				continue; // WordPress default content, not LLPS information.
			}
			$text = self::plain( $p->post_content );
			$url  = in_array( $p->post_type, array( 'llps_service', 'page' ), true ) ? get_permalink( $p ) : '';
			if ( 'llps_service' === $p->post_type ) {
				$parts = array( self::plain( $p->post_excerpt ), $text );
				foreach ( LLPS_Meta_Boxes::pairs( (string) llps_meta( 'includes', $p->ID ) ) as $pair ) {
					$parts[] = 'Included: ' . $pair[0] . ( $pair[1] ? ' — ' . $pair[1] : '' ) . '.';
				}
				$b = LLPS_Meta_Boxes::lines( (string) llps_meta( 'benefits', $p->ID ) );
				if ( $b ) {
					$parts[] = 'Benefits: ' . implode( '; ', $b ) . '.';
				}
				$pt = LLPS_Meta_Boxes::lines( (string) llps_meta( 'property_types', $p->ID ) );
				if ( $pt ) {
					$parts[] = 'Properties served: ' . implode( ', ', $pt ) . '.';
				}
				foreach ( LLPS_Meta_Boxes::pairs( (string) llps_meta( 'process', $p->ID ) ) as $i => $pair ) {
					$parts[] = 'Process step ' . ( $i + 1 ) . ': ' . $pair[0] . ( $pair[1] ? ' — ' . $pair[1] : '' ) . '.';
				}
				$parts[] = self::plain( (string) llps_meta( 'local_seo', $p->ID ) );
				$text    = implode( "\n\n", array_filter( $parts ) );
				$title   = 'Service: ' . $p->post_title;
			} elseif ( 'llps_faq' === $p->post_type ) {
				$title = 'FAQ: ' . $p->post_title;
			} elseif ( 'llps_area' === $p->post_type ) {
				$title = 'Service area: ' . $p->post_title;
				$url   = home_url( '/service-areas/#' . $p->post_name );
			} else {
				$title = $p->post_title;
			}
			if ( '' !== trim( $text ) ) {
				$out[] = array( 'title' => $title, 'url' => $url, 'type' => $p->post_type, 'text' => $text );
			}
		}
		return $out;
	}

	private static function plain( string $html ): string {
		$html = strip_shortcodes( $html );
		$html = preg_replace( '/<!--.*?-->/s', '', $html );
		$html = preg_replace( '#</(p|h[1-6]|li|div)>#i', "\n\n", $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( "/\n{3,}/", "\n\n", preg_replace( '/[ \t]+/', ' ', $text ) ) );
	}

	/** Split into ~800 character passages on paragraph boundaries. */
	private static function chunk( string $text, int $max = 800 ): array {
		$paras  = array_filter( array_map( 'trim', preg_split( "/\n\s*\n/", $text ) ) );
		$chunks = array();
		$buf    = '';
		foreach ( $paras as $p ) {
			if ( '' !== $buf && strlen( $buf ) + strlen( $p ) > $max ) {
				$chunks[] = $buf;
				$buf      = '';
			}
			$buf .= ( '' === $buf ? '' : "\n" ) . $p;
		}
		if ( '' !== $buf ) {
			$chunks[] = $buf;
		}
		return $chunks;
	}

	private static function synonyms(): array {
		return array(
			'plow'      => 'snow', 'plough' => 'snow', 'shovel' => 'snow', 'shoveling' => 'snow', 'ice' => 'snow', 'salt' => 'snow', 'sanding' => 'snow', 'winter' => 'snow',
			'grass'     => 'lawn', 'mow' => 'lawn', 'mowing' => 'lawn', 'yard' => 'lawn', 'turf' => 'sod',
			'weeds'     => 'weed', 'dandelion' => 'weed', 'dandelions' => 'weed', 'fertilizing' => 'fertilizer', 'fertilization' => 'fertilizer',
			'patio'     => 'hardscaping', 'walkway' => 'hardscaping', 'pavers' => 'hardscaping', 'stone' => 'hardscaping', 'wall' => 'retaining',
			'cement'    => 'concrete', 'pad' => 'concrete', 'driveway' => 'driveway', 'deck' => 'carpentry', 'fence' => 'carpentry', 'fencing' => 'carpentry', 'gate' => 'carpentry',
			'bobcat'    => 'skid', 'grading' => 'grading', 'excavation' => 'earthwork', 'dig' => 'earthwork', 'trench' => 'trenching',
			'price'     => 'quote', 'pricing' => 'quote', 'cost' => 'quote', 'estimate' => 'quote', 'much' => 'quote', 'rates' => 'quote',
			'business'  => 'commercial', 'condo' => 'commercial', 'apartment' => 'commercial', 'lot' => 'commercial',
			'spring'    => 'cleanup', 'fall' => 'cleanup', 'clean' => 'cleanup', 'leaves' => 'cleanup',
			'phone'     => 'contact', 'call' => 'contact', 'email' => 'contact', 'reach' => 'contact',
			'area'      => 'areas', 'serve' => 'areas', 'cover' => 'areas', 'neighbourhood' => 'areas', 'neighborhood' => 'areas', 'located' => 'areas',
			'hours'     => 'hours', 'open' => 'hours',
		);
	}

	public static function tokens( string $text ): array {
		static $stop = null;
		if ( null === $stop ) {
			$stop = array_flip( explode( ' ', 'a an and are as at be but by can do does for from have how i if in into is it me my of on or our so that the their there this to us we what when where which who will with you your yes no please want need get any also just llps labrecque' ) );
		}
		$syn  = self::synonyms();
		$text = strtolower( remove_accents( $text ) );
		$raw  = preg_split( '/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY );
		$out  = array();
		foreach ( $raw as $w ) {
			if ( isset( $stop[ $w ] ) || strlen( $w ) < 2 ) {
				continue;
			}
			$alias = $syn[ $w ] ?? null;
			// Light stemming.
			if ( strlen( $w ) > 4 ) {
				$w = preg_replace( '/(ing|ies|es|s)$/', '', $w );
			}
			$out[] = $w;
			$alias = $alias ?? ( $syn[ $w ] ?? null );
			if ( $alias && $alias !== $w ) {
				$out[] = $alias;
			}
		}
		return $out;
	}

	/**
	 * Top passages for a query.
	 *
	 * @return array<int, array{title:string,url:string,type:string,text:string,score:float}>
	 */
	public static function search( string $query, int $k = 5 ): array {
		$idx = self::index();
		$q   = array_unique( self::tokens( $query ) );
		$n   = count( $idx['docs'] );
		if ( ! $n || ! $q ) {
			return array();
		}
		$k1     = 1.4;
		$b      = 0.75;
		$scored = array();
		foreach ( $idx['docs'] as $i => $d ) {
			$s = 0.0;
			foreach ( $q as $term ) {
				if ( empty( $d['tf'][ $term ] ) ) {
					continue;
				}
				$df  = $idx['df'][ $term ] ?? 0;
				$idf = log( 1 + ( $n - $df + 0.5 ) / ( $df + 0.5 ) );
				$tf  = $d['tf'][ $term ];
				$s  += $idf * ( $tf * ( $k1 + 1 ) ) / ( $tf + $k1 * ( 1 - $b + $b * $d['len'] / $idx['avgdl'] ) );
			}
			if ( $s > 0 ) {
				$scored[ $i ] = $s;
			}
		}
		arsort( $scored );
		$out = array();
		foreach ( array_slice( $scored, 0, $k, true ) as $i => $s ) {
			$d     = $idx['docs'][ $i ];
			$hits  = count( array_filter( $q, static fn( $t ) => ! empty( $d['tf'][ $t ] ) ) );
			$out[] = array( 'title' => $d['title'], 'url' => $d['url'], 'type' => $d['type'], 'text' => $d['text'], 'score' => round( $s, 3 ), 'coverage' => round( $hits / count( $q ), 2 ) );
		}
		return $out;
	}

	/** Always-included compact overview so the model knows the full service list. */
	public static function overview(): string {
		$services = get_posts( array( 'post_type' => 'llps_service', 'post_status' => 'publish', 'numberposts' => 50, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		$lines    = array();
		foreach ( $services as $s ) {
			$lines[] = '- ' . $s->post_title . ': ' . wp_strip_all_tags( $s->post_excerpt ) . ' (' . get_permalink( $s ) . ')';
		}
		return 'Services offered (complete list; anything not here is not offered unless an approved passage says so):' . "\n" . implode( "\n", $lines ) .
			"\nService areas: " . implode( ', ', llps_areas() ) . '.' .
			"\nPhone: " . llps_get( 'phone' ) . '. Email: ' . llps_get( 'email_public' ) . '.';
	}
}
