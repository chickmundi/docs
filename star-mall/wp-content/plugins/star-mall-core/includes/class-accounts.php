<?php
/**
 * Tenant applications and user accounts.
 *
 * Public registration only creates an *application* row: no WordPress user,
 * no store, no publishing rights. A mall manager approves it, which creates
 * (or links) the store and a tenant-owner account in "set your password"
 * state. Staff accounts can only be created by platform administrators, and
 * roles can never be chosen by the person registering.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Accounts {

	/* ------------------------------------------------------- Applications */

	public static function apply( array $in ): int {
		$errors   = array();
		$business = sanitize_text_field( $in['business_name'] ?? '' );
		$contact  = sanitize_text_field( $in['contact_name'] ?? '' );
		$email    = sanitize_email( $in['email'] ?? '' );
		$phone    = sm_normalize_phone( sanitize_text_field( $in['phone'] ?? '' ) );
		$desc     = sanitize_textarea_field( $in['description'] ?? '' );
		if ( '' === $business ) {
			$errors['business_name'] = sm_t( "Indiquez le nom de l'enseigne.", 'Enter the business name.' );
		}
		if ( '' === $contact ) {
			$errors['contact_name'] = sm_t( 'Indiquez une personne à contacter.', 'Enter a contact person.' );
		}
		if ( ! is_email( $email ) ) {
			$errors['email'] = sm_t( 'Adresse e-mail professionnelle invalide.', 'Invalid business email.' );
		}
		if ( ! $phone ) {
			$errors['phone'] = sm_t( 'Numéro camerounais attendu, ex. +237 6 XX XX XX XX.', 'Cameroon number expected, e.g. +237 6 XX XX XX XX.' );
		}
		$cat = Content_Form::term( $in, 'category_id', 'sm_store_cat', $errors );
		if ( mb_strlen( $desc ) < 20 ) {
			$errors['description'] = sm_t( 'Décrivez votre activité en quelques phrases.', 'Describe your business in a few sentences.' );
		}
		if ( empty( $in['consent'] ) ) {
			$errors['consent'] = sm_t( 'Votre accord est nécessaire.', 'Your consent is required.' );
		}
		global $wpdb;
		if ( ! $errors && $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . sm_table( 'applications' ) . " WHERE email = %s AND status = 'pending'", $email ) ) ) { // phpcs:ignore
			$errors['email'] = sm_t( 'Une demande est déjà en cours pour cette adresse.', 'An application is already pending for this address.' );
		}
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		$logo = Uploads::handle( 'logo', 0, 'application-logo' );
		$wpdb->insert(
			sm_table( 'applications' ),
			array(
				'business_name' => $business,
				'contact_name'  => $contact,
				'email'         => $email,
				'phone'         => $phone,
				'category_id'   => $cat,
				'description'   => $desc,
				'logo_id'       => $logo,
				'info'          => sanitize_textarea_field( $in['info'] ?? '' ),
				'locale'        => sm_lang(),
				'status'        => 'pending',
				'created_at'    => current_time( 'mysql', true ),
			)
		);
		$id = (int) $wpdb->insert_id;
		Activity_Log::add( 'application.submitted', 'application', $id, 0, array( 'business' => $business ) );
		Notifications::to_mall(
			array(
				'type'     => 'application.submitted',
				'title_fr' => 'Nouvelle demande de compte boutique : ' . $business,
				'title_en' => 'New store account application: ' . $business,
				'link'     => home_url( '/mall-management/applications/' ),
			)
		);
		Notifications::to_email(
			$email,
			sm_lang(),
			array(
				'title_fr' => 'Nous avons bien reçu votre demande',
				'title_en' => 'We received your application',
				'body_fr'  => "Bonjour {$contact},\n\nLa demande de « {$business} » a été transmise à l'équipe STAR Mall. Vous recevrez un e-mail dès qu'elle aura été étudiée.",
				'body_en'  => "Hello {$contact},\n\nThe application for \"{$business}\" has been sent to the STAR Mall team. You will receive an email once it has been reviewed.",
			)
		);
		return $id;
	}

	public static function applications( string $status = 'pending' ): array {
		Stores::require_cap( 'sm_manage_tenants' );
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'applications' ) . ' WHERE status = %s ORDER BY id DESC LIMIT 200', $status ) ); // phpcs:ignore
	}

	/**
	 * Approve: link to an existing store or create one (inactive until the
	 * mall activates it), then create the owner account.
	 *
	 * @return string One-time password-setup link (also emailed).
	 */
	public static function approve_application( int $id, int $existing_store_id = 0 ): string {
		Stores::require_cap( 'sm_manage_tenants' );
		global $wpdb;
		$app = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'applications' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore
		if ( ! $app || 'pending' !== $app->status ) {
			throw new Access_Denied();
		}
		if ( $existing_store_id ) {
			if ( Post_Types::STORE !== get_post_type( $existing_store_id ) ) {
				throw new Access_Denied();
			}
			$store_id = $existing_store_id;
		} else {
			$store_id = (int) wp_insert_post(
				array(
					'post_type'    => Post_Types::STORE,
					'post_status'  => 'draft',
					'post_title'   => $app->business_name,
					'post_excerpt' => '',
					'post_content' => '',
					'post_name'    => sanitize_title( $app->business_name ),
				)
			);
			if ( $app->category_id ) {
				wp_set_object_terms( $store_id, array( (int) $app->category_id ), 'sm_store_cat' );
			}
			if ( $app->logo_id ) {
				update_post_meta( $app->logo_id, '_sm_store_id', $store_id );
				update_post_meta( $store_id, '_sm_logo_id', (int) $app->logo_id );
			}
			update_post_meta( $store_id, '_sm_catalogue', 1 );
			Activity_Log::add( 'store.created', 'store', $store_id, $store_id, array( 'from_application' => $id ) );
		}
		list( $user_id, $link ) = self::create_tenant_user( $app->email, $app->contact_name, 'sm_tenant_owner', $store_id, $app->locale );
		$wpdb->update(
			sm_table( 'applications' ),
			array(
				'status'      => 'approved',
				'store_id'    => $store_id,
				'user_id'     => $user_id,
				'reviewed_at' => current_time( 'mysql', true ),
				'reviewed_by' => get_current_user_id(),
			),
			array( 'id' => $id )
		);
		Activity_Log::add( 'application.approved', 'application', $id, $store_id );
		Notifications::to_email(
			$app->email,
			$app->locale,
			array(
				'title_fr' => 'Votre espace boutique STAR Mall est prêt',
				'title_en' => 'Your STAR Mall store space is ready',
				'body_fr'  => "Bonjour {$app->contact_name},\n\nVotre demande pour « {$app->business_name} » a été approuvée. Choisissez votre mot de passe avec ce lien (valable 7 jours) :\n{$link}\n\nVous pourrez ensuite compléter votre fiche et soumettre vos promotions.",
				'body_en'  => "Hello {$app->contact_name},\n\nYour application for \"{$app->business_name}\" was approved. Choose your password with this link (valid for 7 days):\n{$link}\n\nYou can then complete your profile and submit promotions.",
			)
		);
		return $link;
	}

	public static function reject_application( int $id, string $note ): void {
		Stores::require_cap( 'sm_manage_tenants' );
		global $wpdb;
		$app = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'applications' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore
		if ( ! $app || 'pending' !== $app->status ) {
			throw new Access_Denied();
		}
		$note = sanitize_textarea_field( $note );
		$wpdb->update(
			sm_table( 'applications' ),
			array(
				'status'      => 'rejected',
				'note'        => $note,
				'reviewed_at' => current_time( 'mysql', true ),
				'reviewed_by' => get_current_user_id(),
			),
			array( 'id' => $id )
		);
		Activity_Log::add( 'application.rejected', 'application', $id );
		Notifications::to_email(
			$app->email,
			$app->locale,
			array(
				'title_fr' => 'Votre demande STAR Mall',
				'title_en' => 'Your STAR Mall application',
				'body_fr'  => "Bonjour {$app->contact_name},\n\nNous ne pouvons pas donner suite à la demande pour « {$app->business_name} » pour le moment." . ( $note ? "\n\n{$note}" : '' ),
				'body_en'  => "Hello {$app->contact_name},\n\nWe cannot proceed with the application for \"{$app->business_name}\" at this time." . ( $note ? "\n\n{$note}" : '' ),
			)
		);
	}

	/* --------------------------------------------------------------- Users */

	/**
	 * Create a tenant account bound to a store. Returns [user_id, set-password link].
	 * The role is always a tenant role chosen by the caller's code, never input.
	 */
	public static function create_tenant_user( string $email, string $name, string $role, int $store_id, string $locale = 'fr' ): array {
		if ( ! in_array( $role, array( 'sm_tenant_owner', 'sm_tenant_staff' ), true ) ) {
			throw new Access_Denied();
		}
		// Mall staff can create any tenant account; an owner only staff of their own store.
		$own_team = sm_is_tenant_user() && current_user_can( 'sm_tenant_team' ) && sm_user_store_id() === $store_id && 'sm_tenant_staff' === $role;
		if ( ! current_user_can( 'sm_manage_tenants' ) && ! $own_team ) {
			throw new Access_Denied();
		}
		if ( Post_Types::STORE !== get_post_type( $store_id ) ) {
			throw new Access_Denied();
		}
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			throw new Validation_Error( array( 'email' => sm_t( 'Adresse e-mail invalide.', 'Invalid email address.' ) ) );
		}
		$existing = get_user_by( 'email', $email );
		if ( $existing ) {
			// Never re-bind a staff account or another store's account.
			if ( ! sm_is_tenant_user( $existing ) || ( sm_user_store_id( $existing->ID ) && sm_user_store_id( $existing->ID ) !== $store_id ) ) {
				throw new Validation_Error( array( 'email' => sm_t( 'Cette adresse est déjà utilisée par un autre compte.', 'This address is already used by another account.' ) ) );
			}
			$user_id = $existing->ID;
		} else {
			$login   = self::unique_login( $email );
			$user_id = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_email'   => $email,
					'display_name' => sanitize_text_field( $name ),
					'first_name'   => sanitize_text_field( $name ),
					'user_pass'    => wp_generate_password( 32, true, true ),
					'role'         => $role,
				)
			);
			if ( is_wp_error( $user_id ) ) {
				throw new Validation_Error( array( 'email' => $user_id->get_error_message() ) );
			}
		}
		$user = new \WP_User( $user_id );
		$user->set_role( $role );
		update_user_meta( $user_id, 'sm_store_id', $store_id );
		update_user_meta( $user_id, 'sm_status', 'active' );
		update_user_meta( $user_id, 'sm_locale', 'en' === $locale ? 'en' : 'fr' );
		update_user_meta( $user_id, 'show_admin_bar_front', 'false' );
		Activity_Log::add( 'user.invited', 'user', $user_id, $store_id, array( 'role' => $role ) );
		return array( $user_id, self::password_link( $user ) );
	}

	/** Staff account (platform administrators only). */
	public static function create_staff_user( string $email, string $name, string $role ): array {
		Stores::require_cap( 'sm_manage_platform' );
		if ( ! in_array( $role, Roles::assignable_mall_roles(), true ) ) {
			throw new Access_Denied();
		}
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) || get_user_by( 'email', $email ) ) {
			throw new Validation_Error( array( 'email' => sm_t( 'Adresse invalide ou déjà utilisée.', 'Invalid or already used address.' ) ) );
		}
		$user_id = wp_insert_user(
			array(
				'user_login'   => self::unique_login( $email ),
				'user_email'   => $email,
				'display_name' => sanitize_text_field( $name ),
				'user_pass'    => wp_generate_password( 32, true, true ),
				'role'         => $role,
			)
		);
		if ( is_wp_error( $user_id ) ) {
			throw new Validation_Error( array( 'email' => $user_id->get_error_message() ) );
		}
		update_user_meta( $user_id, 'sm_status', 'active' );
		Activity_Log::add( 'user.invited', 'user', $user_id, 0, array( 'role' => $role ) );
		$link = self::password_link( new \WP_User( $user_id ) );
		Notifications::to_email(
			$email,
			'fr',
			array(
				'title_fr' => 'Votre accès à la gestion STAR Mall',
				'title_en' => 'Your STAR Mall management access',
				'body_fr'  => "Bonjour,\n\nUn compte a été créé pour vous. Choisissez votre mot de passe (lien valable 7 jours) :\n{$link}",
				'body_en'  => "Hello,\n\nAn account was created for you. Choose your password (link valid for 7 days):\n{$link}",
			)
		);
		return array( $user_id, $link );
	}

	/** Owner invites staff to their own store. */
	public static function tenant_invite( string $email, string $name ): string {
		$store_id               = Tenancy::current_store_id( 'sm_tenant_team' );
		list( $user_id, $link ) = self::create_tenant_user( $email, $name, 'sm_tenant_staff', $store_id, sm_lang() );
		Notifications::to_email(
			$email,
			sm_lang(),
			array(
				'title_fr' => 'Invitation à gérer ' . get_the_title( $store_id ) . ' sur STAR Mall',
				'title_en' => 'Invitation to manage ' . get_the_title( $store_id ) . ' on STAR Mall',
				'body_fr'  => "Bonjour {$name},\n\nChoisissez votre mot de passe (lien valable 7 jours) :\n{$link}",
				'body_en'  => "Hello {$name},\n\nChoose your password (link valid for 7 days):\n{$link}",
			)
		);
		return $link;
	}

	/** Owner suspends/reactivates staff of their own store (never themselves or another owner). */
	public static function tenant_set_member_status( int $user_id, string $status ): void {
		$store_id = Tenancy::current_store_id( 'sm_tenant_team' );
		$user     = get_user_by( 'id', $user_id );
		if ( ! $user || sm_user_store_id( $user_id ) !== $store_id || ! in_array( 'sm_tenant_staff', (array) $user->roles, true ) || get_current_user_id() === $user_id ) {
			Activity_Log::add( 'security.denied', 'user', $user_id, $store_id );
			throw new Access_Denied();
		}
		self::apply_status( $user_id, $status, $store_id );
	}

	/** Mall sets any non-administrator account status. */
	public static function admin_set_status( int $user_id, string $status ): void {
		Stores::require_cap( 'sm_manage_tenants' );
		$user = get_user_by( 'id', $user_id );
		if ( ! $user || user_can( $user, 'manage_options' ) || get_current_user_id() === $user_id ) {
			throw new Access_Denied();
		}
		if ( ! sm_is_tenant_user( $user ) && ! current_user_can( 'sm_manage_platform' ) ) {
			throw new Access_Denied();
		}
		self::apply_status( $user_id, $status, sm_user_store_id( $user_id ) );
	}

	private static function apply_status( int $user_id, string $status, int $store_id ): void {
		if ( ! in_array( $status, array( 'active', 'suspended' ), true ) ) {
			throw new Access_Denied();
		}
		update_user_meta( $user_id, 'sm_status', $status );
		if ( 'suspended' === $status ) {
			\WP_Session_Tokens::get_instance( $user_id )->destroy_all();
		}
		Activity_Log::add( 'user.status', 'user', $user_id, $store_id, array( 'status' => $status ) );
	}

	/** Change a staff member's role (platform administrators only). */
	public static function admin_set_role( int $user_id, string $role ): void {
		Stores::require_cap( 'sm_manage_platform' );
		$user = get_user_by( 'id', $user_id );
		if ( ! $user || user_can( $user, 'manage_options' ) || get_current_user_id() === $user_id ) {
			throw new Access_Denied();
		}
		$tenant = sm_is_tenant_user( $user );
		$allowed = $tenant ? array( 'sm_tenant_owner', 'sm_tenant_staff' ) : Roles::assignable_mall_roles();
		if ( ! in_array( $role, $allowed, true ) ) {
			throw new Access_Denied();
		}
		$user->set_role( $role );
		Activity_Log::add( 'user.role', 'user', $user_id, sm_user_store_id( $user_id ), array( 'role' => $role ) );
	}

	/** New set-password link for an account (invalidates the old password flow). */
	public static function admin_reset_link( int $user_id ): string {
		Stores::require_cap( 'sm_manage_tenants' );
		$user = get_user_by( 'id', $user_id );
		if ( ! $user || user_can( $user, 'manage_options' ) || ( ! sm_is_tenant_user( $user ) && ! current_user_can( 'sm_manage_platform' ) ) ) {
			throw new Access_Denied();
		}
		return self::password_link( $user );
	}

	public static function password_link( \WP_User $user ): string {
		$key = get_password_reset_key( $user );
		if ( is_wp_error( $key ) ) {
			throw new Validation_Error( array( 'email' => $key->get_error_message() ) );
		}
		return network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ), 'login' );
	}

	private static function unique_login( string $email ): string {
		$base  = sanitize_user( strstr( $email, '@', true ), true );
		$base  = $base ? $base : 'user';
		$login = $base;
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = $base . ( ++$i );
		}
		return $login;
	}
}
