<?php
/**
 * Public forms (enquiry, newsletter, tenant application, unsubscribe) and the
 * flash messages shared with the portals.
 *
 * Every POST: nonce check → honeypot → rate limit → service validation →
 * redirect (Post/Redirect/Get) carrying a short-lived flash token.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Forms {

	public static function init(): void {
		foreach ( array( 'sm_enquiry', 'sm_newsletter', 'sm_apply', 'sm_unsubscribe' ) as $action ) {
			add_action( 'admin_post_nopriv_' . $action, array( __CLASS__, 'handle' ) );
			add_action( 'admin_post_' . $action, array( __CLASS__, 'handle' ) );
		}
	}

	public static function handle(): void {
		$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ''; // phpcs:ignore
		$lang   = isset( $_POST['lang'] ) && 'en' === $_POST['lang'] ? 'en' : 'fr'; // phpcs:ignore
		I18n::set( $lang );
		$back   = self::safe_back();
		$anchor = isset( $_POST['anchor'] ) ? '#' . sanitize_html_class( wp_unslash( $_POST['anchor'] ) ) : ''; // phpcs:ignore

		if ( ! isset( $_POST['_sm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_sm_nonce'] ) ), $action ) ) {
			self::redirect_flash( $back, $anchor, $action, array( 'error' => sm_t( 'La session a expiré. Rechargez la page et réessayez.', 'Your session expired. Reload the page and try again.' ) ) );
		}
		// Honeypot: bots fill every field.
		if ( ! empty( $_POST['company_website'] ) ) { // phpcs:ignore
			self::redirect_flash( $back, $anchor, $action, array( 'ok' => true ) );
		}
		$limits = array( 'sm_enquiry' => array( 8, HOUR_IN_SECONDS ), 'sm_newsletter' => array( 10, HOUR_IN_SECONDS ), 'sm_apply' => array( 3, DAY_IN_SECONDS ), 'sm_unsubscribe' => array( 20, HOUR_IN_SECONDS ) );
		if ( isset( $limits[ $action ] ) && ! sm_rate_limit( $action, $limits[ $action ][0], $limits[ $action ][1] ) ) {
			self::redirect_flash( $back, $anchor, $action, array( 'error' => sm_t( 'Trop de tentatives. Réessayez plus tard.', 'Too many attempts. Please try again later.' ) ) );
		}

		$in = wp_unslash( $_POST ); // phpcs:ignore
		try {
			switch ( $action ) {
				case 'sm_enquiry':
					Enquiries::submit( $in );
					$msg = sm_t( 'Merci, votre message a été transmis. Vous serez recontacté(e) rapidement.', 'Thank you, your message has been sent. You will be contacted soon.' );
					break;
				case 'sm_newsletter':
					Newsletter::subscribe( $in );
					$msg = sm_t( 'Merci ! Vous êtes inscrit(e) à la newsletter STAR Mall.', "Thank you! You're subscribed to the STAR Mall newsletter." );
					break;
				case 'sm_apply':
					Accounts::apply( $in );
					Stats::hit( 'registration', 'mall', 0 );
					$msg = sm_t( "Merci ! Votre demande a été transmise à l'équipe STAR Mall. Vous recevrez un e-mail après son examen.", 'Thank you! Your application was sent to the STAR Mall team. You will receive an email once it has been reviewed.' );
					break;
				case 'sm_unsubscribe':
					$ok  = Newsletter::unsubscribe( (string) ( $in['token'] ?? '' ) );
					$msg = $ok ? sm_t( 'Vous êtes désabonné(e). Vous ne recevrez plus la newsletter.', 'You are unsubscribed. You will no longer receive the newsletter.' ) : sm_t( 'Ce lien de désabonnement est invalide.', 'This unsubscribe link is invalid.' );
					self::redirect_flash( $back, $anchor, $action, $ok ? array( 'ok' => $msg ) : array( 'error' => $msg ) );
					break;
				default:
					wp_die( '', 400 );
			}
			self::redirect_flash( $back, $anchor, $action, array( 'ok' => $msg ) );
		} catch ( Validation_Error $e ) {
			self::redirect_flash( $back, $anchor, $action, array( 'error' => $e->getMessage(), 'fields' => $e->fields, 'old' => self::old_input( $in ) ) );
		}
	}

	/** Same-site return URL only. */
	private static function safe_back(): string {
		$ref = isset( $_POST['_back'] ) ? esc_url_raw( wp_unslash( $_POST['_back'] ) ) : wp_get_referer(); // phpcs:ignore
		$ref = wp_validate_redirect( (string) $ref, home_url( '/' ) );
		return remove_query_arg( array( 'sm_flash' ), $ref );
	}

	private static function old_input( array $in ): array {
		$keep = array(
			'name', 'email', 'phone', 'subject', 'message', 'business_name', 'contact_name', 'description', 'info', 'category_id',
			// Store order / booking form.
			'type', 'ref_id', 'qty', 'date', 'time', 'guests',
			// Leasing wizard.
			'business', 'brand', 'company', 'activity', 'website', 'stores_count', 'unit', 'level', 'opening', 'duration', 'budget', 'role', 'needs', 'marketing',
		);
		return array_map(
			static fn( $v ) => is_array( $v ) ? implode( ',', array_map( 'sanitize_key', array_filter( $v, 'is_string' ) ) ) : ( is_string( $v ) ? mb_substr( $v, 0, 2000 ) : '' ),
			array_intersect_key( $in, array_flip( $keep ) )
		);
	}

	private static function redirect_flash( string $back, string $anchor, string $form, array $data ): void {
		$token = Flash::set( $form, $data );
		wp_safe_redirect( add_query_arg( 'sm_flash', $token, $back ) . $anchor, 303 );
		exit;
	}

	/** Hidden fields every public form needs. */
	public static function fields( string $action, string $anchor = '' ): string {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/'; // phpcs:ignore
		$out = wp_nonce_field( $action, '_sm_nonce', false, false );
		$out .= '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		$out .= '<input type="hidden" name="lang" value="' . esc_attr( sm_lang() ) . '">';
		$out .= '<input type="hidden" name="_back" value="' . esc_attr( home_url( remove_query_arg( 'sm_flash', $uri ) ) ) . '">';
		if ( $anchor ) {
			$out .= '<input type="hidden" name="anchor" value="' . esc_attr( $anchor ) . '">';
		}
		$out .= '<div class="sm-hp" aria-hidden="true"><label>Website <input type="text" name="company_website" tabindex="-1" autocomplete="off"></label></div>';
		return $out;
	}

	public static function action_url(): string {
		return admin_url( 'admin-post.php' );
	}
}

/** Short-lived messages carried across a redirect. */
final class Flash {

	private static array $read = array();

	public static function set( string $form, array $data ): string {
		$token = wp_generate_password( 16, false, false );
		set_transient( 'sm_flash_' . $token, array( 'form' => $form ) + $data, 10 * MINUTE_IN_SECONDS );
		return $token;
	}

	/** Flash for a form (or any form when $form is ''), read once per request. */
	public static function get( string $form = '' ): ?array {
		$token = isset( $_GET['sm_flash'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['sm_flash'] ) ) : ''; // phpcs:ignore
		if ( '' === $token ) {
			return null;
		}
		if ( ! array_key_exists( $token, self::$read ) ) {
			self::$read[ $token ] = get_transient( 'sm_flash_' . $token ) ?: null;
		}
		$data = self::$read[ $token ];
		if ( ! $data || ( $form && $data['form'] !== $form ) ) {
			return null;
		}
		return $data;
	}

	public static function field_error( string $form, string $field ): string {
		$f = self::get( $form );
		return $f['fields'][ $field ] ?? '';
	}

	public static function old( string $form, string $field ): string {
		$f = self::get( $form );
		return (string) ( $f['old'][ $field ] ?? '' );
	}
}
