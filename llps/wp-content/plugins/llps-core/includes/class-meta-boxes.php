<?php
/**
 * Plain-language custom fields for each content type. No ACF dependency.
 */

defined( 'ABSPATH' ) || exit;

class LLPS_Meta_Boxes {

	public static function schema(): array {
		$groups = array( '' => __( '— none —', 'llps-core' ) );
		foreach ( llps_service_groups() as $k => $g ) {
			$groups[ $k ] = $g['label'];
		}
		return array(
			'llps_service'     => array(
				'title'  => __( 'Service page details', 'llps-core' ),
				'fields' => array(
					'hero_heading'   => array( __( 'Hero headline', 'llps-core' ), 'text', __( 'Large heading at the top of the page. Defaults to the service name.', 'llps-core' ) ),
					'hero_kicker'    => array( __( 'Hero eyebrow text', 'llps-core' ), 'text', __( 'Small line above the headline, e.g. "Sherwood Park & Edmonton".', 'llps-core' ) ),
					'icon'           => array( __( 'Icon', 'llps-core' ), 'select', '', array( 'leaf' => 'Leaf', 'mower' => 'Mower', 'snow' => 'Snowflake', 'stone' => 'Stone', 'shovel' => 'Shovel', 'hammer' => 'Hammer', 'loader' => 'Skid steer', 'sprout' => 'Sprout', 'compass' => 'Compass' ) ),
					'quote_group'    => array( __( 'Quote form service type', 'llps-core' ), 'select', __( 'Pre-selects this service in the quote form.', 'llps-core' ), $groups ),
					'includes'       => array( __( 'What\'s included', 'llps-core' ), 'textarea', __( 'One per line: Title | short description', 'llps-core' ) ),
					'benefits'       => array( __( 'Customer benefits', 'llps-core' ), 'textarea', __( 'One per line.', 'llps-core' ) ),
					'property_types' => array( __( 'Properties served', 'llps-core' ), 'textarea', __( 'One per line, e.g. Homes, Acreages, Commercial lots.', 'llps-core' ) ),
					'process'        => array( __( 'Process steps', 'llps-core' ), 'textarea', __( 'One per line: Step name | description', 'llps-core' ) ),
					'local_seo'      => array( __( 'Local area paragraph', 'llps-core' ), 'textarea', __( 'Where this service is offered. Keep it natural, no keyword lists.', 'llps-core' ) ),
					'faq_topic'      => array( __( 'FAQ topic slug', 'llps-core' ), 'text', __( 'FAQs with this topic are shown on the page.', 'llps-core' ) ),
					'project_cat'    => array( __( 'Gallery category slug', 'llps-core' ), 'text', __( 'Projects in this category are shown on the page.', 'llps-core' ) ),
					'related'        => array( __( 'Related services', 'llps-core' ), 'text', __( 'Comma-separated service slugs.', 'llps-core' ) ),
				),
			),
			'llps_project'     => array(
				'title'  => __( 'Project details', 'llps-core' ),
				'fields' => array(
					'location'  => array( __( 'Community', 'llps-core' ), 'text', __( 'e.g. Sherwood Park. Leave empty if unknown.', 'llps-core' ) ),
					'before_id' => array( __( 'Before photo', 'llps-core' ), 'image', __( 'Add both photos to show a before/after slider.', 'llps-core' ) ),
					'after_id'  => array( __( 'After photo', 'llps-core' ), 'image' ),
					'gallery'   => array( __( 'Extra photos', 'llps-core' ), 'gallery', __( 'Comma-separated media IDs, or use the button.', 'llps-core' ) ),
				),
			),
			'llps_testimonial' => array(
				'title'  => __( 'Review details', 'llps-core' ),
				'fields' => array(
					'author'   => array( __( 'Customer name (as approved)', 'llps-core' ), 'text', __( 'e.g. "Jordan M."', 'llps-core' ) ),
					'location' => array( __( 'Community', 'llps-core' ), 'text' ),
					'source'   => array( __( 'Source', 'llps-core' ), 'select', '', array( 'google' => 'Google', 'facebook' => 'Facebook', 'homestars' => 'HomeStars', 'direct' => __( 'Direct (email/letter)', 'llps-core' ) ) ),
					'rating'   => array( __( 'Star rating', 'llps-core' ), 'select', '', array( '' => '—', '5' => '5', '4' => '4', '3' => '3' ) ),
					'approved' => array( __( 'Real review, customer approved publication', 'llps-core' ), 'checkbox', __( 'Reviews are only shown on the site when this is ticked.', 'llps-core' ) ),
				),
			),
			'llps_area'        => array(
				'title'  => __( 'Area details', 'llps-core' ),
				'fields' => array(
					'services' => array( __( 'Services offered here', 'llps-core' ), 'textarea', __( 'One service slug per line. Empty = all services.', 'llps-core' ) ),
				),
			),
		);
	}

	public static function seo_types(): array {
		return array( 'page', 'post', 'llps_service', 'llps_project' );
	}

	public static function init(): void {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function assets( $hook ): void {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'llps-admin', LLPS_CORE_URL . 'assets/js/admin.js', array( 'jquery' ), LLPS_CORE_VERSION, true );
		}
	}

	public static function add(): void {
		foreach ( self::schema() as $type => $box ) {
			add_meta_box( 'llps_' . $type, $box['title'], array( __CLASS__, 'render' ), $type, 'normal', 'high', array( 'type' => $type ) );
		}
		foreach ( self::seo_types() as $type ) {
			add_meta_box( 'llps_seo', __( 'Search engine listing', 'llps-core' ), array( __CLASS__, 'render_seo' ), $type, 'normal', 'low' );
		}
	}

	public static function render( WP_Post $post, array $box ): void {
		wp_nonce_field( 'llps_meta', 'llps_meta_nonce' );
		$schema = self::schema()[ $box['args']['type'] ];
		echo '<table class="form-table" role="presentation">';
		foreach ( $schema['fields'] as $key => $f ) {
			self::field( $post->ID, $key, $f );
		}
		echo '</table>';
	}

	public static function render_seo( WP_Post $post ): void {
		wp_nonce_field( 'llps_meta', 'llps_meta_nonce' );
		if ( LLPS_SEO::external_seo_plugin() ) {
			echo '<p>' . esc_html__( 'An SEO plugin is active, so titles and descriptions are managed there.', 'llps-core' ) . '</p>';
			return;
		}
		echo '<table class="form-table" role="presentation">';
		self::field( $post->ID, 'seo_title', array( __( 'SEO title', 'llps-core' ), 'text', __( 'About 50–60 characters. Defaults to the page title.', 'llps-core' ) ) );
		self::field( $post->ID, 'seo_desc', array( __( 'Meta description', 'llps-core' ), 'textarea', __( 'About 140–160 characters. Shown under the title in Google.', 'llps-core' ) ) );
		echo '</table>';
	}

	private static function field( int $post_id, string $key, array $f ): void {
		[ $label, $type ] = $f;
		$help             = $f[2] ?? '';
		$opts             = $f[3] ?? array();
		$name             = 'llps_' . $key;
		$val              = get_post_meta( $post_id, '_llps_' . $key, true );
		echo '<tr><th scope="row"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td>';
		switch ( $type ) {
			case 'textarea':
				echo '<textarea class="large-text" rows="4" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $opts as $k => $l ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( $val, $k, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
				break;
			case 'checkbox':
				echo '<input type="checkbox" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $val, '1', false ) . '>';
				break;
			case 'image':
			case 'gallery':
				$multi = 'gallery' === $type ? '1' : '0';
				echo '<input type="text" class="regular-text llps-media-ids" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '"> ';
				echo '<button type="button" class="button llps-media-pick" data-target="' . esc_attr( $name ) . '" data-multiple="' . esc_attr( $multi ) . '">' . esc_html__( 'Choose', 'llps-core' ) . '</button>';
				echo '<div class="llps-media-preview" data-for="' . esc_attr( $name ) . '">';
				foreach ( array_filter( array_map( 'absint', explode( ',', (string) $val ) ) ) as $id ) {
					echo wp_get_attachment_image( $id, 'thumbnail', false, array( 'style' => 'margin:6px 6px 0 0;max-width:80px;height:auto' ) );
				}
				echo '</div>';
				break;
			default:
				echo '<input type="text" class="large-text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	public static function save( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['llps_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['llps_meta_nonce'] ) ), 'llps_meta' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$fields = array();
		$schema = self::schema();
		if ( isset( $schema[ $post->post_type ] ) ) {
			$fields = $schema[ $post->post_type ]['fields'];
		}
		if ( in_array( $post->post_type, self::seo_types(), true ) ) {
			$fields['seo_title'] = array( '', 'text' );
			$fields['seo_desc']  = array( '', 'textarea' );
		}
		foreach ( $fields as $key => $f ) {
			$raw = isset( $_POST[ 'llps_' . $key ] ) ? wp_unslash( $_POST[ 'llps_' . $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			switch ( $f[1] ) {
				case 'textarea':
					$val = sanitize_textarea_field( $raw );
					break;
				case 'checkbox':
					$val = $raw ? '1' : '';
					break;
				case 'image':
				case 'gallery':
					$val = implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $raw ) ) ) );
					break;
				default:
					$val = sanitize_text_field( $raw );
			}
			update_post_meta( $post_id, '_llps_' . $key, $val );
		}
	}

	/** Parse "Title | description" lines into pairs. */
	public static function pairs( string $raw ): array {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			$out[] = array( $parts[0], $parts[1] ?? '' );
		}
		return $out;
	}

	/** Parse one-per-line text into a list. */
	public static function lines( string $raw ): array {
		return array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
	}
}

/** Template helper: read an LLPS field. */
function llps_meta( string $key, ?int $post_id = null ) {
	return get_post_meta( $post_id ?? get_the_ID(), '_llps_' . $key, true );
}
