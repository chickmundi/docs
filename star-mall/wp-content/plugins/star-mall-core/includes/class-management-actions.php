<?php
/**
 * POST actions of /mall-management/. Each service re-checks its own capability.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Management_Actions {

	/** @return array{message?:string,redirect?:string} */
	public static function run( string $do, array $in, int $id ): array {
		$note = sanitize_textarea_field( (string) ( $in['note'] ?? '' ) );
		switch ( $do ) {
			case 'application_approve':
				Accounts::approve_application( $id, (int) ( $in['existing_store_id'] ?? 0 ) );
				return array( 'message' => sm_t( 'Candidature approuvée : la boutique (inactive) et le compte propriétaire ont été créés, un lien de mot de passe a été envoyé.', 'Application approved: the (inactive) store and owner account were created and a password link was emailed.' ) );

			case 'application_reject':
				Accounts::reject_application( $id, $note );
				return array( 'message' => sm_t( 'Candidature refusée.', 'Application rejected.' ) );

			case 'store_save':
				$sid = Stores::admin_save( $in, $id );
				return array( 'message' => sm_t( 'Boutique enregistrée.', 'Store saved.' ), 'redirect' => Router::url( 'management', 'tenant', $sid ) );

			case 'store_status':
				Stores::set_status( $id, (string) ( $in['status'] ?? '' ) );
				return array( 'message' => sm_t( 'Statut de la boutique mis à jour.', 'Store status updated.' ) );

			case 'store_delete':
				if ( 'SUPPRIMER' !== ( $in['confirm'] ?? '' ) && 'DELETE' !== ( $in['confirm'] ?? '' ) ) {
					throw new Validation_Error( array( 'confirm' => sm_t( 'Tapez SUPPRIMER pour confirmer.', 'Type DELETE to confirm.' ) ) );
				}
				Stores::delete( $id );
				return array( 'message' => sm_t( 'Boutique supprimée (corbeille).', 'Store deleted (trash).' ), 'redirect' => Router::url( 'management', 'tenants' ) );

			case 'stores_featured':
				Stores::set_featured( array_map( 'intval', (array) ( $in['featured'] ?? array() ) ) );
				return array( 'message' => sm_t( 'Boutiques à la une mises à jour.', 'Featured stores updated.' ) );

			case 'tenant_user_add':
				Stores::require_cap( 'sm_manage_tenants' );
				$role = 'owner' === ( $in['role'] ?? '' ) ? 'sm_tenant_owner' : 'sm_tenant_staff';
				list( , $link ) = Accounts::create_tenant_user( (string) ( $in['email'] ?? '' ), sanitize_text_field( $in['name'] ?? '' ), $role, $id, 'en' === ( $in['locale'] ?? '' ) ? 'en' : 'fr' );
				Notifications::to_email(
					sanitize_email( $in['email'] ?? '' ),
					'en' === ( $in['locale'] ?? '' ) ? 'en' : 'fr',
					array(
						'title_fr' => 'Votre accès à l’espace boutique STAR Mall',
						'title_en' => 'Your STAR Mall store space access',
						'body_fr'  => "Bonjour,\n\nUn accès à l’espace boutique de « " . get_the_title( $id ) . " » a été créé pour vous. Choisissez votre mot de passe (lien valable 7 jours) :\n{$link}",
						'body_en'  => "Hello,\n\nAccess to the \"" . get_the_title( $id ) . "\" store space was created for you. Choose your password (link valid for 7 days):\n{$link}",
					)
				);
				return array( 'message' => sm_t( 'Compte créé, lien de mot de passe envoyé.', 'Account created, password link sent.' ) );

			case 'change_review':
				Stores::review_change( (int) ( $in['change_id'] ?? 0 ), 'approve' === ( $in['decision'] ?? '' ), $note );
				return array( 'message' => sm_t( 'Demande de modification traitée.', 'Change request processed.' ) );

			case 'promotion_review':
				Promotions::review( $id, (string) ( $in['decision'] ?? '' ), $note );
				return array( 'message' => sm_t( 'Décision enregistrée et boutique notifiée.', 'Decision saved and store notified.' ) );

			case 'promotion_save':
				$pid = Promotions::admin_save( $in, $id, ! empty( $in['publish'] ) );
				return array( 'message' => sm_t( 'Promotion enregistrée.', 'Promotion saved.' ), 'redirect' => Router::url( 'management', 'promotion', $pid ) );

			case 'promotion_archive':
				Promotions::archive( $id );
				return array( 'message' => sm_t( 'Promotion archivée.', 'Promotion archived.' ) );

			case 'promotion_feature':
				Promotions::set_featured( $id, ! empty( $in['featured'] ) );
				return array( 'message' => sm_t( 'Mise en avant mise à jour.', 'Featured flag updated.' ) );

			case 'event_save':
				$eid = Events::admin_save( $in, $id, ! empty( $in['publish'] ) );
				return array( 'message' => sm_t( 'Événement enregistré.', 'Event saved.' ), 'redirect' => Router::url( 'management', 'event', $eid ) );

			case 'event_review':
				Events::review( $id, (string) ( $in['decision'] ?? '' ), $note );
				return array( 'message' => sm_t( 'Décision enregistrée.', 'Decision saved.' ) );

			case 'event_archive':
				Events::archive( $id );
				return array( 'message' => sm_t( 'Événement archivé.', 'Event archived.' ) );

			case 'product_moderate':
				Products::moderate( $id, 'publish' === ( $in['decision'] ?? '' ) ? 'publish' : 'hide', $note );
				return array( 'message' => sm_t( 'Produit mis à jour.', 'Product updated.' ) );

			case 'enquiry_update':
				Enquiries::update( $id, (string) ( $in['status'] ?? '' ), $note, true );
				return array( 'message' => sm_t( 'Demande mise à jour.', 'Enquiry updated.' ) );

			case 'placement_save':
				Placements::save( $in );
				return array( 'message' => sm_t( 'Mise en avant programmée.', 'Placement scheduled.' ) );

			case 'placement_delete':
				Placements::delete( $id );
				return array( 'message' => sm_t( 'Mise en avant supprimée.', 'Placement deleted.' ) );

			case 'staff_create':
				Accounts::create_staff_user( (string) ( $in['email'] ?? '' ), (string) ( $in['name'] ?? '' ), sanitize_key( $in['role'] ?? '' ) );
				return array( 'message' => sm_t( 'Compte créé, lien de mot de passe envoyé.', 'Account created, password link sent.' ) );

			case 'user_status':
				Accounts::admin_set_status( (int) ( $in['user_id'] ?? 0 ), (string) ( $in['status'] ?? '' ) );
				return array( 'message' => sm_t( 'Statut du compte mis à jour.', 'Account status updated.' ) );

			case 'user_role':
				Accounts::admin_set_role( (int) ( $in['user_id'] ?? 0 ), sanitize_key( $in['role'] ?? '' ) );
				return array( 'message' => sm_t( 'Rôle mis à jour.', 'Role updated.' ) );

			case 'user_reset':
				$uid  = (int) ( $in['user_id'] ?? 0 );
				$link = Accounts::admin_reset_link( $uid );
				$user = get_user_by( 'id', $uid );
				Notifications::to_email(
					$user->user_email,
					(string) get_user_meta( $uid, 'sm_locale', true ) ?: 'fr',
					array(
						'title_fr' => 'Réinitialisation de votre mot de passe STAR Mall',
						'title_en' => 'Reset your STAR Mall password',
						'body_fr'  => "Bonjour,\n\nChoisissez un nouveau mot de passe (lien valable 7 jours) :\n{$link}",
						'body_en'  => "Hello,\n\nChoose a new password (link valid for 7 days):\n{$link}",
					)
				);
				return array( 'message' => sm_t( 'Lien de réinitialisation envoyé à l’utilisateur.', 'Reset link emailed to the user.' ) );

			case 'settings_save':
				Settings_Form::save( $in );
				return array( 'message' => sm_t( 'Réglages enregistrés.', 'Settings saved.' ) );

			case 'newsletter_export':
				Newsletter::export_csv(); // Streams the file and exits.
				exit;

			case 'password_change':
				Account_Self::change_password( $in );
				return array( 'message' => sm_t( 'Mot de passe modifié.', 'Password changed.' ) );

			case 'notifications_read':
				Notifications::mark_all_read( 'mall', 0 );
				return array( 'message' => sm_t( 'Notifications marquées comme lues.', 'Notifications marked as read.' ) );
		}
		throw new Access_Denied();
	}
}
