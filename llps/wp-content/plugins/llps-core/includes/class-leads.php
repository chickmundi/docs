<?php
/**
 * Lead storage and the admin lead manager (status, notes, follow-up, export).
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Leads {

	const TYPE = 'llps_lead';

	public static function statuses(): array {
		return array(
			'new'       => __( 'New', 'llps-core' ),
			'contacted' => __( 'Contacted', 'llps-core' ),
			'quoted'    => __( 'Quote sent', 'llps-core' ),
			'won'       => __( 'Won', 'llps-core' ),
			'lost'      => __( 'Not proceeding', 'llps-core' ),
			'spam'      => __( 'Spam', 'llps-core' ),
		);
	}

	public static function init(): void {
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'apply_filters' ) );
		add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ) );
		add_action( 'admin_post_llps_lead_file', array( __CLASS__, 'serve_file' ) );
		add_action( 'admin_post_llps_leads_csv', array( __CLASS__, 'export_csv' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'badge' ), 99 );
		add_filter( 'views_edit-' . self::TYPE, array( __CLASS__, 'export_link' ) );
	}

	/**
	 * Create a lead from sanitized data.
	 *
	 * @param array  $d      Keys: name,email,phone,address,property_type,group,service,description,contact_method,timeframe,consent,details(array),attachments(array of paths)
	 * @param string $source quote_form | contact_form | chatbot
	 */
	public static function create( array $d, string $source ): int {
		$groups = llps_service_groups();
		$what   = ! empty( $d['service'] ) ? $d['service'] : ( $groups[ $d['group'] ?? '' ]['label'] ?? __( 'Inquiry', 'llps-core' ) );
		$title  = trim( ( $d['name'] ?? '' ) . ' — ' . $what );
		$id    = wp_insert_post(
			array(
				'post_type'   => self::TYPE,
				'post_status' => 'private',
				'post_title'  => $title,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		$keys = array( 'name', 'email', 'phone', 'address', 'community', 'property_type', 'group', 'service', 'description', 'contact_method', 'timeframe', 'consent', 'chat_session' );
		foreach ( $keys as $k ) {
			if ( isset( $d[ $k ] ) ) {
				update_post_meta( $id, '_lead_' . $k, $d[ $k ] );
			}
		}
		update_post_meta( $id, '_lead_details', wp_json_encode( $d['details'] ?? array() ) );
		update_post_meta( $id, '_lead_files', wp_json_encode( $d['attachments'] ?? array() ) );
		update_post_meta( $id, '_lead_source', $source );
		update_post_meta( $id, '_lead_status', 'new' );
		self::notify( $id );
		if ( 'yes' === llps_get( 'lead_followup' ) && ! empty( $d['email'] ) ) {
			self::confirm_customer( $id );
		}
		do_action( 'llps_lead_created', $id, $d, $source );
		return (int) $id;
	}

	public static function get( int $id ): array {
		$out = array();
		foreach ( array( 'name', 'email', 'phone', 'address', 'community', 'property_type', 'group', 'service', 'description', 'contact_method', 'timeframe', 'consent', 'source', 'status', 'notes', 'followup', 'chat_session' ) as $k ) {
			$out[ $k ] = get_post_meta( $id, '_lead_' . $k, true );
		}
		$out['details'] = json_decode( (string) get_post_meta( $id, '_lead_details', true ), true ) ?: array();
		$out['files']   = json_decode( (string) get_post_meta( $id, '_lead_files', true ), true ) ?: array();
		return $out;
	}

	private static function summary_lines( int $id ): array {
		$l      = self::get( $id );
		$groups = llps_service_groups();
		$rows   = array(
			__( 'Name', 'llps-core' )              => $l['name'],
			__( 'Email', 'llps-core' )             => $l['email'],
			__( 'Phone', 'llps-core' )             => $l['phone'],
			__( 'Property address', 'llps-core' )  => $l['address'],
			__( 'Community', 'llps-core' )         => $l['community'],
			__( 'Property type', 'llps-core' )     => $l['property_type'],
			__( 'Service area', 'llps-core' )      => $groups[ $l['group'] ]['label'] ?? $l['group'],
			__( 'Service', 'llps-core' )           => $l['service'],
			__( 'Preferred contact', 'llps-core' ) => $l['contact_method'],
			__( 'Timeframe', 'llps-core' )         => $l['timeframe'],
		);
		foreach ( $l['details'] as $k => $v ) {
			$rows[ ucfirst( str_replace( '_', ' ', (string) $k ) ) ] = is_array( $v ) ? implode( ', ', $v ) : $v;
		}
		$rows[ __( 'Project description', 'llps-core' ) ] = $l['description'];
		$rows[ __( 'Photos attached', 'llps-core' ) ]     = (string) count( $l['files'] );
		$rows[ __( 'Source', 'llps-core' ) ]              = $l['source'];
		return array_filter( $rows, static fn( $v ) => '' !== (string) $v );
	}

	private static function notify( int $id ): void {
		$l    = self::get( $id );
		$to   = llps_route_email( (string) $l['group'] );
		$body = '';
		foreach ( self::summary_lines( $id ) as $k => $v ) {
			$body .= $k . ': ' . $v . "\n";
		}
		$body .= "\n" . __( 'Open in WordPress:', 'llps-core' ) . ' ' . admin_url( 'post.php?post=' . $id . '&action=edit' ) . "\n";
		$headers = array();
		if ( is_email( $l['email'] ) ) {
			$headers[] = 'Reply-To: ' . sanitize_text_field( $l['name'] ) . ' <' . $l['email'] . '>';
		}
		/* translators: 1: service, 2: name */
		$subject = sprintf( __( 'New website lead: %1$s — %2$s', 'llps-core' ), $l['service'] ?: $l['group'], $l['name'] );
		wp_mail( $to, $subject, $body, $headers );
	}

	private static function confirm_customer( int $id ): void {
		$l    = self::get( $id );
		$name = llps_get( 'business_name' );
		/* translators: %s business name */
		$subject = sprintf( __( 'We received your request — %s', 'llps-core' ), $name );
		$body    = sprintf( __( "Hi %s,\n\nThanks for contacting %s. We've received your request for: %s.\n\nA member of our team will review the details and get back to you. If anything changes in the meantime, just reply to this email or call %s.\n\n— The %s team", 'llps-core' ), $l['name'], $name, $l['service'] ?: $l['group'], llps_get( 'phone' ), llps_get( 'short_name' ) );
		wp_mail( $l['email'], $subject, $body, array( 'Reply-To: ' . llps_route_email( (string) $l['group'] ) ) );
	}

	public static function count_by_status( string $status ): int {
		$q = new WP_Query(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'private',
				'meta_key'       => '_lead_status', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $status, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => false,
			)
		);
		return (int) $q->found_posts;
	}

	public static function badge(): void {
		global $submenu;
		$new = self::count_by_status( 'new' );
		if ( ! $new || empty( $submenu[ LLPS_Settings::MENU ] ) ) {
			return;
		}
		foreach ( $submenu[ LLPS_Settings::MENU ] as &$item ) {
			if ( 'edit.php?post_type=' . self::TYPE === $item[2] ) {
				$item[0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $new . '</span></span>';
			}
		}
	}

	public static function columns( array $cols ): array {
		return array(
			'cb'           => $cols['cb'],
			'title'        => __( 'Lead', 'llps-core' ),
			'lead_status'  => __( 'Status', 'llps-core' ),
			'lead_contact' => __( 'Contact', 'llps-core' ),
			'lead_group'   => __( 'Service', 'llps-core' ),
			'lead_source'  => __( 'Source', 'llps-core' ),
			'lead_follow'  => __( 'Follow up', 'llps-core' ),
			'date'         => __( 'Received', 'llps-core' ),
		);
	}

	public static function column( string $col, int $id ): void {
		$l = self::get( $id );
		switch ( $col ) {
			case 'lead_status':
				$s      = $l['status'] ?: 'new';
				$colors = array( 'new' => '#1F3D2B', 'contacted' => '#2271b1', 'quoted' => '#996800', 'won' => '#008a20', 'lost' => '#646970', 'spam' => '#b32d2e' );
				echo '<span style="display:inline-block;padding:2px 8px;border-radius:10px;color:#fff;background:' . esc_attr( $colors[ $s ] ?? '#646970' ) . '">' . esc_html( self::statuses()[ $s ] ?? $s ) . '</span>';
				break;
			case 'lead_contact':
				echo esc_html( $l['phone'] ) . '<br><a href="mailto:' . esc_attr( $l['email'] ) . '">' . esc_html( $l['email'] ) . '</a>';
				break;
			case 'lead_group':
				echo esc_html( $l['service'] ?: ( llps_service_groups()[ $l['group'] ]['label'] ?? '' ) );
				break;
			case 'lead_source':
				$labels = array( 'quote_form' => __( 'Quote form', 'llps-core' ), 'contact_form' => __( 'Contact form', 'llps-core' ), 'chatbot' => __( 'AI assistant', 'llps-core' ) );
				echo esc_html( $labels[ $l['source'] ] ?? $l['source'] );
				break;
			case 'lead_follow':
				echo esc_html( $l['followup'] );
				break;
		}
	}

	public static function filters( string $post_type ): void {
		if ( self::TYPE !== $post_type ) {
			return;
		}
		$cur = isset( $_GET['lead_status'] ) ? sanitize_key( $_GET['lead_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="lead_status"><option value="">' . esc_html__( 'All statuses', 'llps-core' ) . '</option>';
		foreach ( self::statuses() as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select>';
	}

	public static function apply_filters( WP_Query $q ): void {
		if ( ! is_admin() || ! $q->is_main_query() || self::TYPE !== $q->get( 'post_type' ) ) {
			return;
		}
		$status = isset( $_GET['lead_status'] ) ? sanitize_key( $_GET['lead_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $status ) {
			$q->set( 'meta_key', '_lead_status' );
			$q->set( 'meta_value', $status );
		}
	}

	public static function row_actions( array $actions, WP_Post $post ): array {
		if ( self::TYPE === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
		}
		return $actions;
	}

	public static function export_link( array $views ): array {
		$url             = wp_nonce_url( admin_url( 'admin-post.php?action=llps_leads_csv' ), 'llps_leads_csv' );
		$views['export'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Export CSV', 'llps-core' ) . '</a>';
		return $views;
	}

	public static function boxes(): void {
		remove_meta_box( 'submitdiv', self::TYPE, 'side' );
		add_meta_box( 'llps_lead_info', __( 'Request details', 'llps-core' ), array( __CLASS__, 'render_info' ), self::TYPE, 'normal', 'high' );
		add_meta_box( 'llps_lead_manage', __( 'Manage lead', 'llps-core' ), array( __CLASS__, 'render_manage' ), self::TYPE, 'side', 'high' );
	}

	public static function render_info( WP_Post $post ): void {
		echo '<table class="widefat striped"><tbody>';
		foreach ( self::summary_lines( $post->ID ) as $k => $v ) {
			echo '<tr><th style="width:200px">' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		$files = self::get( $post->ID )['files'];
		if ( $files ) {
			echo '<h4>' . esc_html__( 'Photos', 'llps-core' ) . '</h4><p>';
			foreach ( array_keys( $files ) as $i ) {
				$url = wp_nonce_url( admin_url( 'admin-post.php?action=llps_lead_file&lead=' . $post->ID . '&i=' . $i ), 'llps_lead_file_' . $post->ID );
				echo '<a class="button" target="_blank" rel="noopener" href="' . esc_url( $url ) . '">' . esc_html( sprintf( __( 'Photo %d', 'llps-core' ), $i + 1 ) ) . '</a> ';
			}
			echo '</p>';
		}
		$session = get_post_meta( $post->ID, '_lead_chat_session', true );
		if ( $session ) {
			echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=llps-assistant&tab=conversations&session=' . rawurlencode( $session ) ) ) . '">' . esc_html__( 'View the AI assistant conversation', 'llps-core' ) . '</a></p>';
		}
	}

	public static function render_manage( WP_Post $post ): void {
		wp_nonce_field( 'llps_lead_save', 'llps_lead_nonce' );
		$l = self::get( $post->ID );
		echo '<p><label for="llps_lead_status"><strong>' . esc_html__( 'Status', 'llps-core' ) . '</strong></label><br><select style="width:100%" id="llps_lead_status" name="llps_lead_status">';
		foreach ( self::statuses() as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $l['status'] ?: 'new', $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select></p>';
		echo '<p><label for="llps_lead_followup"><strong>' . esc_html__( 'Follow-up date', 'llps-core' ) . '</strong></label><br><input style="width:100%" type="date" id="llps_lead_followup" name="llps_lead_followup" value="' . esc_attr( $l['followup'] ) . '"></p>';
		echo '<p><label for="llps_lead_notes"><strong>' . esc_html__( 'Internal notes', 'llps-core' ) . '</strong></label><br><textarea style="width:100%" rows="8" id="llps_lead_notes" name="llps_lead_notes">' . esc_textarea( $l['notes'] ) . '</textarea></p>';
		echo '<p>' . esc_html( sprintf( __( 'Received %s', 'llps-core' ), get_the_date( 'M j, Y g:i a', $post ) ) ) . '</p>';
		submit_button( __( 'Save lead', 'llps-core' ), 'primary', 'save', false );
		echo ' <a class="submitdelete" style="margin-left:8px" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to trash', 'llps-core' ) . '</a>';
	}

	public static function save( int $id ): void {
		if ( ! isset( $_POST['llps_lead_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['llps_lead_nonce'] ) ), 'llps_lead_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$status = sanitize_key( wp_unslash( $_POST['llps_lead_status'] ?? 'new' ) );
		if ( isset( self::statuses()[ $status ] ) ) {
			update_post_meta( $id, '_lead_status', $status );
		}
		update_post_meta( $id, '_lead_notes', sanitize_textarea_field( wp_unslash( $_POST['llps_lead_notes'] ?? '' ) ) );
		$date = sanitize_text_field( wp_unslash( $_POST['llps_lead_followup'] ?? '' ) );
		update_post_meta( $id, '_lead_followup', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '' );
		// Keep leads private whatever the edit screen posts.
		remove_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ) );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'private' ) );
	}

	/** Lead photos live outside public URLs; only editors can open them. */
	public static function serve_file(): void {
		$lead = absint( $_GET['lead'] ?? 0 );
		$i    = absint( $_GET['i'] ?? 0 );
		check_admin_referer( 'llps_lead_file_' . $lead );
		if ( ! current_user_can( 'edit_post', $lead ) ) {
			wp_die( esc_html__( 'Not allowed.', 'llps-core' ), 403 );
		}
		$files = self::get( $lead )['files'];
		$path  = $files[ $i ] ?? '';
		$base  = realpath( LLPS_Quote_Form::upload_dir() );
		$real  = $path ? realpath( $path ) : false;
		if ( ! $real || ! $base || 0 !== strpos( $real, $base ) ) {
			wp_die( esc_html__( 'File not found.', 'llps-core' ), 404 );
		}
		$type = wp_check_filetype( $real );
		nocache_headers();
		header( 'Content-Type: ' . ( $type['type'] ?: 'application/octet-stream' ) );
		header( 'Content-Length: ' . filesize( $real ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	public static function export_csv(): void {
		check_admin_referer( 'llps_leads_csv' );
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'llps-core' ), 403 );
		}
		$ids = get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids' ) );
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=llps-leads-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out  = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$cols = array( 'date', 'status', 'source', 'name', 'email', 'phone', 'address', 'community', 'property_type', 'group', 'service', 'timeframe', 'contact_method', 'description', 'followup', 'notes' );
		fputcsv( $out, $cols );
		foreach ( $ids as $id ) {
			$l   = self::get( $id );
			$row = array( get_the_date( 'Y-m-d H:i', $id ) );
			foreach ( array_slice( $cols, 1 ) as $c ) {
				// Neutralise spreadsheet formula injection.
				$v     = (string) ( $l[ $c ] ?? '' );
				$row[] = preg_match( '/^[=+\-@]/', $v ) ? "'" . $v : $v;
			}
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
