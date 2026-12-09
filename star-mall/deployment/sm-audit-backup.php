<?php
/**
 * One-shot environment audit + backup for the STAR Mall subdomain.
 * Runs only when requested with ?sm_audit=<token>, then deletes itself.
 * - Writes a JSON report (no secrets) to wp-content/sm-audit-report-<token>.json
 * - Creates a backup OUTSIDE the web root: ~/starmall-backups/<timestamp>/
 *   files.zip (the subdomain folder) + database.sql.gz (this site's tables only),
 *   then re-opens both to verify they are readable.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		$token = '__TOKEN__';
		if ( ! isset( $_GET['sm_audit'] ) || ! hash_equals( $token, (string) $_GET['sm_audit'] ) ) { // phpcs:ignore
			return;
		}
		@set_time_limit( 600 ); // phpcs:ignore
		@ini_set( 'memory_limit', '512M' ); // phpcs:ignore
		global $wpdb;
		$r = array( 'generated_at' => gmdate( 'c' ) );

		// ---- Environment
		$r['php'] = array(
			'version'             => PHP_VERSION,
			'sapi'                => PHP_SAPI,
			'memory_limit'        => ini_get( 'memory_limit' ),
			'upload_max_filesize' => ini_get( 'upload_max_filesize' ),
			'post_max_size'       => ini_get( 'post_max_size' ),
			'max_execution_time'  => ini_get( 'max_execution_time' ),
			'max_input_vars'      => ini_get( 'max_input_vars' ),
			'extensions'          => array_values( array_intersect( array( 'mysqli', 'pdo_mysql', 'curl', 'gd', 'imagick', 'intl', 'mbstring', 'zip', 'openssl', 'sodium', 'exif', 'fileinfo', 'xml', 'dom', 'json', 'bcmath', 'redis', 'memcached', 'opcache', 'Zend OPcache' ), get_loaded_extensions() ) ),
			'mail_function'       => function_exists( 'mail' ),
			'disabled_functions'  => ini_get( 'disable_functions' ),
		);
		$r['database'] = array(
			'server_version' => $wpdb->get_var( 'SELECT VERSION()' ),
			'charset'        => $wpdb->charset,
			'collate'        => $wpdb->collate,
			'prefix'         => $wpdb->prefix,
			'tables'         => array(),
		);
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT TABLE_NAME n, TABLE_ROWS r, ROUND((DATA_LENGTH+INDEX_LENGTH)/1024) kb, ENGINE e FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) ) as $t ) {
			$r['database']['tables'][ $t->n ] = array( 'rows' => (int) $t->r, 'kb' => (int) $t->kb, 'engine' => $t->e );
		}
		$roles = count_users();
		$r['wordpress'] = array(
			'version'            => get_bloginfo( 'version' ),
			'home'               => home_url(),
			'siteurl'            => site_url(),
			'locale'             => get_locale(),
			'timezone'           => wp_timezone_string(),
			'permalink'          => get_option( 'permalink_structure' ),
			'blog_public'        => get_option( 'blog_public' ),
			'active_theme'       => get_stylesheet(),
			'active_plugins'     => get_option( 'active_plugins' ),
			'users_by_role'      => $roles['avail_roles'],
			'users_total'        => $roles['total_users'],
			'admin_email_domain' => substr( strrchr( (string) get_option( 'admin_email' ), '@' ), 1 ),
			'wp_debug'           => defined( 'WP_DEBUG' ) && WP_DEBUG,
			'disable_wp_cron'    => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
			'wp_memory_limit'    => WP_MEMORY_LIMIT,
			'wp_max_memory'      => WP_MAX_MEMORY_LIMIT,
			'disallow_file_edit' => defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT,
			'wp_environment'     => wp_get_environment_type(),
			'multisite'          => is_multisite(),
			'object_cache'       => wp_using_ext_object_cache(),
			'cron_events'        => count( (array) _get_cron_array() ),
			'smtp_hint'          => has_action( 'phpmailer_init' ) ? 'phpmailer_init hooked' : 'none',
			'abspath'            => ABSPATH,
		);
		$size = static function ( string $dir ): int {
			$s = 0;
			foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $f ) {
				$s += $f->getSize();
			}
			return $s;
		};
		$r['disk'] = array(
			'site_mb'    => round( $size( ABSPATH ) / 1048576, 1 ),
			'uploads_mb' => round( $size( WP_CONTENT_DIR . '/uploads' ) / 1048576, 1 ),
		);

		// ---- Backup outside the web root
		$home = dirname( ABSPATH, 4 ); // /home/<user>/domains/chickservice.com/public_html/starmall/ -> /home/<user>
		if ( ! is_dir( $home . '/domains' ) ) {
			$home = (string) getenv( 'HOME' );
		}
		$dir  = $home . '/starmall-backups/' . gmdate( 'Ymd-His' );
		$b    = array( 'dir' => $dir );
		if ( wp_mkdir_p( $dir ) ) {
			// Database: this site's tables only.
			$sql = $dir . '/database.sql.gz';
			$gz  = gzopen( $sql, 'w6' );
			gzwrite( $gz, "-- STAR Mall subdomain database export\n-- " . gmdate( 'c' ) . "\nSET NAMES utf8mb4;\nSET foreign_key_checks = 0;\n" );
			$rows = 0;
			foreach ( array_keys( $r['database']['tables'] ) as $table ) {
				$create = $wpdb->get_row( "SHOW CREATE TABLE `$table`", ARRAY_N ); // phpcs:ignore
				gzwrite( $gz, "\nDROP TABLE IF EXISTS `$table`;\n" . $create[1] . ";\n" );
				$offset = 0;
				do {
					$batch = $wpdb->get_results( "SELECT * FROM `$table` LIMIT $offset, 500", ARRAY_A ); // phpcs:ignore
					foreach ( $batch as $row ) {
						$vals = array_map( static fn( $v ) => null === $v ? 'NULL' : "'" . esc_sql( $v ) . "'", array_values( $row ) );
						gzwrite( $gz, "INSERT INTO `$table` VALUES (" . implode( ',', $vals ) . ");\n" );
						++$rows;
					}
					$offset += 500;
				} while ( count( $batch ) === 500 );
			}
			gzwrite( $gz, "\nSET foreign_key_checks = 1;\n" );
			gzclose( $gz );
			$b['database'] = array( 'file' => 'database.sql.gz', 'bytes' => filesize( $sql ), 'sha256' => hash_file( 'sha256', $sql ), 'rows' => $rows );
			// Verify: decompress fully, count INSERT lines.
			$check = 0;
			$fh    = gzopen( $sql, 'r' );
			while ( ! gzeof( $fh ) ) {
				if ( 0 === strpos( (string) gzgets( $fh ), 'INSERT INTO' ) ) {
					++$check;
				}
			}
			gzclose( $fh );
			$b['database']['verified_inserts'] = $check;
			$b['database']['verified']         = $check === $rows;

			// Files: the whole subdomain folder.
			if ( class_exists( 'ZipArchive' ) ) {
				$zip_path = $dir . '/files.zip';
				$zip      = new ZipArchive();
				$zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
				$base = rtrim( ABSPATH, '/' );
				$n    = 0;
				foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY ) as $f ) {
					if ( $f->isFile() && false === strpos( $f->getPathname(), '/sm-audit-' ) ) {
						$zip->addFile( $f->getPathname(), substr( $f->getPathname(), strlen( $base ) + 1 ) );
						++$n;
					}
				}
				$zip->close();
				$z2 = new ZipArchive();
				$ok = true === $z2->open( $zip_path, ZipArchive::CHECKCONS );
				$b['files'] = array( 'file' => 'files.zip', 'bytes' => filesize( $zip_path ), 'sha256' => hash_file( 'sha256', $zip_path ), 'added' => $n, 'entries' => $ok ? $z2->numFiles : 0, 'verified' => $ok && $z2->numFiles === $n, 'has_wp_config' => $ok && false !== $z2->locateName( 'wp-config.php' ) );
				if ( $ok ) {
					$z2->close();
				}
			} else {
				$b['files'] = array( 'error' => 'ZipArchive unavailable' );
			}
			file_put_contents( $dir . '/README.txt', "STAR Mall subdomain backup (" . gmdate( 'c' ) . ")\nfiles.zip = contents of " . ABSPATH . "\ndatabase.sql.gz = tables with prefix {$wpdb->prefix} from database " . DB_NAME . "\nRestore: unzip files.zip into the subdomain folder, import database.sql.gz into a database and set its credentials in wp-config.php.\n" ); // phpcs:ignore
		} else {
			$b['error'] = 'could not create backup folder';
		}
		$r['backup'] = $b;

		file_put_contents( WP_CONTENT_DIR . '/sm-audit-report-' . $token . '.json', wp_json_encode( $r, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); // phpcs:ignore
		@unlink( __FILE__ ); // phpcs:ignore
		wp_die( 'audit done', 'ok', array( 'response' => 200 ) );
	},
	1
);
