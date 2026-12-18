<?php
/**
 * WP-CLI commands.
 *
 *   wp llps seed           Create/update launch pages, services, FAQs, areas, menus and settings.
 *   wp llps import-media   Download authentic LLPS photos from the old site into the media library.
 *   wp llps kb-rebuild     Rebuild the AI knowledge index.
 *   wp llps ask "<q>"      Ask the assistant a question from the command line.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_CLI {

	private function content(): array {
		return require LLPS_CORE_DIR . 'data/content.php';
	}

	/** Convert the simple text format into block markup. */
	public static function blocks( string $text ): string {
		$out  = '';
		$list = array();
		$flush = static function () use ( &$list, &$out ) {
			if ( $list ) {
				$out .= "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( static fn( $li ) => '<!-- wp:list-item --><li>' . $li . '</li><!-- /wp:list-item -->', $list ) ) . "</ul>\n<!-- /wp:list -->\n\n";
				$list = array();
			}
		};
		foreach ( preg_split( "/\n/", $text ) as $line ) {
			$line = trim( $line );
			$html = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', esc_html( $line ) );
			if ( str_starts_with( $line, '- ' ) ) {
				$list[] = substr( $html, 2 );
				continue;
			}
			$flush();
			if ( '' === $line ) {
				continue;
			}
			if ( str_starts_with( $line, '## ' ) ) {
				$out .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . substr( $html, 3 ) . "</h2>\n<!-- /wp:heading -->\n\n";
			} else {
				$out .= "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->\n\n";
			}
		}
		$flush();
		return $out;
	}

	private function upsert( string $type, string $slug, array $args ): int {
		$existing = get_page_by_path( $slug, OBJECT, $type );
		$args     = array_merge( array( 'post_type' => $type, 'post_name' => $slug, 'post_status' => 'publish' ), $args );
		if ( $existing ) {
			$args['ID'] = $existing->ID;
			return (int) wp_update_post( $args );
		}
		return (int) wp_insert_post( $args );
	}

	private function term( string $tax, string $slug, string $name ): int {
		$t = get_term_by( 'slug', $slug, $tax );
		if ( $t ) {
			return (int) $t->term_id;
		}
		$r = wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
		return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
	}

	/**
	 * Seed launch content. Safe to re-run: items are matched by slug and updated.
	 *
	 * ## OPTIONS
	 * [--skip-pages]
	 * : Only seed services, FAQs and areas.
	 */
	public function seed( $args, $assoc ): void {
		$c = $this->content();

		foreach ( $c['service_cats'] as $slug => $name ) {
			$this->term( 'llps_service_cat', $slug, $name );
		}
		foreach ( $c['services'] as $i => $s ) {
			$id = $this->upsert(
				'llps_service',
				$s['slug'],
				array(
					'post_title'   => $s['title'],
					'post_excerpt' => $s['excerpt'],
					'post_content' => self::blocks( $s['body'] ),
					'menu_order'   => $i,
				)
			);
			wp_set_object_terms( $id, array( $s['cat'] ), 'llps_service_cat' );
			$meta = array(
				'hero_heading'   => $s['hero'],
				'hero_kicker'    => $s['kicker'],
				'icon'           => $s['icon'],
				'quote_group'    => $s['group'],
				'includes'       => $s['includes'],
				'benefits'       => $s['benefits'],
				'property_types' => $s['ptypes'],
				'process'        => $s['process'],
				'local_seo'      => $s['local'],
				'faq_topic'      => $s['faq'],
				'related'        => $s['related'],
				'project_cat'    => $s['gallery'],
				'seo_title'      => $s['seo'][0],
				'seo_desc'       => $s['seo'][1],
			);
			foreach ( $meta as $k => $v ) {
				update_post_meta( $id, '_llps_' . $k, $v );
			}
			WP_CLI::log( "Service: {$s['title']} (#{$id})" );
		}

		foreach ( $c['faq_topics'] as $slug => $name ) {
			$this->term( 'llps_faq_topic', $slug, $name );
		}
		foreach ( $c['faqs'] as $i => $f ) {
			$id = $this->upsert( 'llps_faq', sanitize_title( $f[1] ), array( 'post_title' => $f[1], 'post_content' => self::blocks( $f[2] ), 'menu_order' => $i ) );
			wp_set_object_terms( $id, array( $f[0] ), 'llps_faq_topic' );
		}
		WP_CLI::log( count( $c['faqs'] ) . ' FAQs' );

		foreach ( $c['areas'] as $i => $a ) {
			$this->upsert( 'llps_area', $a[0], array( 'post_title' => $a[1], 'post_content' => self::blocks( $a[2] ), 'menu_order' => $i ) );
		}
		WP_CLI::log( count( $c['areas'] ) . ' service areas' );

		foreach ( array( 'lawn' => 'Lawn & Clean-Ups', 'snow' => 'Snow Removal', 'landscaping' => 'Landscaping', 'construction' => 'Construction & Earthwork' ) as $slug => $name ) {
			$this->term( 'llps_project_cat', $slug, $name );
		}

		if ( empty( $assoc['skip-pages'] ) ) {
			$this->seed_pages( $c );
		}

		LLPS_Knowledge_Base::build();
		flush_rewrite_rules();
		WP_CLI::success( 'LLPS content seeded.' );
	}

	private function seed_pages( array $c ): void {
		$home = $this->upsert( 'page', 'home', array( 'post_title' => 'Home', 'post_content' => '' ) );
		update_post_meta( $home, '_llps_seo_title', 'Landscaping, Lawn Care & Snow Removal in Sherwood Park | LLPS' );
		update_post_meta( $home, '_llps_seo_desc', 'Family-owned LLPS provides lawn care, snow removal, landscaping, hardscaping and concrete work in Sherwood Park, Edmonton and area. Request a free quote.' );
		$ids = array( 'home' => $home );
		foreach ( $c['pages'] as $slug => $p ) {
			if ( ! $p ) {
				continue;
			}
			$body = '';
			if ( 'about' === $slug ) {
				$body = self::blocks( $c['about_body'] );
			} elseif ( 'privacy-policy' === $slug ) {
				$body = self::blocks( $c['privacy_body'] );
			}
			$id = $this->upsert( 'page', $slug, array( 'post_title' => $p['title'], 'post_content' => $body ) );
			if ( ! empty( $p['template'] ) ) {
				update_post_meta( $id, '_wp_page_template', $p['template'] );
			}
			if ( ! empty( $p['seo'] ) ) {
				update_post_meta( $id, '_llps_seo_title', $p['seo'][0] );
				update_post_meta( $id, '_llps_seo_desc', $p['seo'][1] );
			}
			$ids[ $slug ] = $id;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
		update_option( 'page_for_posts', $ids['blog'] );
		update_option( 'wp_page_for_privacy_policy', $ids['privacy-policy'] );
		update_option( 'permalink_structure', '/blog/%postname%/' );
		update_option( 'blogdescription', 'Landscaping, lawn care, snow removal & outdoor construction in Sherwood Park' );
		update_option( 'timezone_string', 'America/Edmonton' );

		$settings                 = get_option( LLPS_Settings::OPTION, array() );
		$settings['privacy_page'] = get_permalink( $ids['privacy-policy'] );
		update_option( LLPS_Settings::OPTION, $settings );

		foreach ( array( 'Landscaping Ideas', 'Lawn Care', 'Seasonal Maintenance', 'Snow Removal', 'Outdoor Construction', 'Property Management' ) as $cat ) {
			if ( ! term_exists( $cat, 'category' ) ) {
				wp_insert_term( $cat, 'category' );
			}
		}

		$this->menus( $ids );
		WP_CLI::log( 'Pages, reading settings, blog categories and menus configured.' );
	}

	private function menus( array $ids ): void {
		$primary = $this->menu( 'Primary' );
		$this->clear_menu( $primary );
		$services = wp_update_nav_menu_item( $primary, 0, array( 'menu-item-title' => 'Services', 'menu-item-url' => home_url( '/services/' ), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom' ) );
		foreach ( get_posts( array( 'post_type' => 'llps_service', 'numberposts' => 20, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $s ) {
			wp_update_nav_menu_item( $primary, 0, array( 'menu-item-object-id' => $s->ID, 'menu-item-object' => 'llps_service', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-parent-id' => $services ) );
		}
		wp_update_nav_menu_item( $primary, 0, array( 'menu-item-title' => 'Gallery', 'menu-item-url' => home_url( '/gallery/' ), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom' ) );
		foreach ( array( 'service-areas', 'about', 'blog' ) as $slug ) {
			wp_update_nav_menu_item( $primary, 0, array( 'menu-item-object-id' => $ids[ $slug ], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}
		wp_update_nav_menu_item( $primary, 0, array( 'menu-item-object-id' => $ids['contact'], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-title' => 'Contact', 'menu-item-status' => 'publish' ) );

		$footer = $this->menu( 'Footer' );
		$this->clear_menu( $footer );
		foreach ( array( 'about', 'service-areas', 'blog', 'contact', 'privacy-policy' ) as $slug ) {
			wp_update_nav_menu_item( $footer, 0, array( 'menu-item-object-id' => $ids[ $slug ], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}
		set_theme_mod( 'nav_menu_locations', array( 'primary' => $primary, 'footer' => $footer ) );
	}

	private function menu( string $name ): int {
		$m = wp_get_nav_menu_object( $name );
		return $m ? (int) $m->term_id : (int) wp_create_nav_menu( $name );
	}

	private function clear_menu( int $menu ): void {
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $item ) {
			wp_delete_post( $item->ID, true );
		}
	}

	/**
	 * Download authentic LLPS photos from the old Wix site into the media library,
	 * set alt text, featured images and gallery projects. Run on the new server.
	 *
	 * ## OPTIONS
	 * [--include-unverified]
	 * : Also import photos from other Wix accounts that LLPS must confirm it owns.
	 *
	 * @subcommand import-media
	 */
	public function import_media( $args, $assoc ): void {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$c   = $this->content();
		$map = get_option( 'llps_media_map', array() );
		foreach ( $c['media'] as $m ) {
			if ( ! empty( $m['verify'] ) && empty( $assoc['include-unverified'] ) ) {
				WP_CLI::log( "Skipped (needs ownership confirmation): {$m['id']}" );
				continue;
			}
			if ( empty( $map[ $m['id'] ] ) || ! get_post( $map[ $m['id'] ] ) ) {
				$tmp = download_url( $m['url'], 60 );
				if ( is_wp_error( $tmp ) ) {
					WP_CLI::warning( "{$m['id']}: " . $tmp->get_error_message() );
					continue;
				}
				$ext = pathinfo( wp_parse_url( $m['url'], PHP_URL_PATH ), PATHINFO_EXTENSION ) ?: 'jpg';
				$id  = media_handle_sideload( array( 'name' => 'llps-' . $m['id'] . '.' . $ext, 'tmp_name' => $tmp ), 0, $m['alt'] );
				if ( is_wp_error( $id ) ) {
					@unlink( $tmp ); // phpcs:ignore
					WP_CLI::warning( "{$m['id']}: " . $id->get_error_message() );
					continue;
				}
				update_post_meta( $id, '_wp_attachment_image_alt', $m['alt'] );
				$map[ $m['id'] ] = $id;
				WP_CLI::log( "Imported {$m['id']} (#{$id})" );
			}
			$id = (int) $map[ $m['id'] ];
			foreach ( $m['services'] ?? array() as $slug ) {
				$svc = get_page_by_path( $slug, OBJECT, 'llps_service' );
				if ( $svc && ! has_post_thumbnail( $svc ) ) {
					set_post_thumbnail( $svc, $id );
				}
			}
			$role = $m['role'] ?? '';
			if ( 'logo' === $role ) {
				set_theme_mod( 'custom_logo', $id );
			} elseif ( 'logo-light' === $role ) {
				set_theme_mod( 'llps_logo_light', $id );
			} elseif ( 'icon' === $role && ! get_option( 'site_icon' ) ) {
				update_option( 'site_icon', $id );
			} elseif ( 'home-hero' === $role || 'hero' === $role ) {
				if ( ! get_theme_mod( 'llps_hero_image' ) || 'home-hero' === $role ) {
					set_theme_mod( 'llps_hero_image', $id );
				}
			}
			if ( ! empty( $m['gallery'] ) ) {
				$slug = 'photo-' . $m['id'];
				$pid  = $this->upsert( 'llps_project', $slug, array( 'post_title' => $m['alt'] ) );
				set_post_thumbnail( $pid, $id );
				wp_set_object_terms( $pid, array( $m['gallery'] ), 'llps_project_cat' );
			}
		}
		update_option( 'llps_media_map', $map, false );
		WP_CLI::success( 'Media import finished. Review alt text in Media › Library.' );
	}

	/**
	 * Rebuild the AI knowledge index.
	 *
	 * @subcommand kb-rebuild
	 */
	public function kb_rebuild(): void {
		$idx = LLPS_Knowledge_Base::build();
		WP_CLI::success( count( $idx['docs'] ) . ' passages indexed.' );
	}

	/**
	 * Ask the assistant (uses AI if a key is configured, otherwise knowledge-base mode).
	 *
	 * <question>
	 * : The question.
	 */
	public function ask( $args ): void {
		$r = LLPS_Chatbot::respond( 'admin-test-cli', $args[0], array(), true );
		WP_CLI::log( '[' . $r['mode'] . '] ' . $r['reply'] );
		foreach ( $r['passages'] ?? array() as $p ) {
			WP_CLI::log( '  · ' . $p['title'] . ' (' . $p['score'] . ')' );
		}
	}
}

WP_CLI::add_command( 'llps', 'LLPS_CLI' );
