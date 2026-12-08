<?php
/**
 * The logged-in user's own account (password, language).
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Account_Self {

	public static function change_password( array $in ): void {
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			throw new Access_Denied();
		}
		$errors  = array();
		$current = (string) ( $in['current_password'] ?? '' );
		$pass1   = (string) ( $in['pass1'] ?? '' );
		$pass2   = (string) ( $in['pass2'] ?? '' );
		if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
			$errors['current_password'] = sm_t( 'Mot de passe actuel incorrect.', 'Current password is incorrect.' );
		}
		if ( strlen( $pass1 ) < 12 ) {
			$errors['pass1'] = sm_t( '12 caractères minimum.', 'At least 12 characters.' );
		} elseif ( $pass1 !== $pass2 ) {
			$errors['pass2'] = sm_t( 'Les deux mots de passe diffèrent.', 'The passwords do not match.' );
		}
		if ( $errors ) {
			throw new Validation_Error( $errors );
		}
		wp_set_password( $pass1, $user->ID );
		// wp_set_password logs the user out; sign them back in on this device only.
		wp_set_auth_cookie( $user->ID, false, is_ssl() );
		wp_set_current_user( $user->ID );
		Activity_Log::add( 'user.password', 'user', $user->ID, sm_user_store_id( $user->ID ) );
	}
}
