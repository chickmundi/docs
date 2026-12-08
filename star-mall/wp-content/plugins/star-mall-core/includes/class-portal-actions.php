<?php
/**
 * POST actions of the tenant portal. The store is always resolved from the
 * logged-in user by the services (Tenancy), never from the request.
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Portal_Actions {

	/** @return array{message?:string,redirect?:string} */
	public static function run( string $do, array $in, int $id ): array {
		switch ( $do ) {
			case 'profile_save':
				$pending = Stores::tenant_update_profile( $in );
				return array(
					'message' => $pending
						? sm_t( 'Fiche enregistrée. Le changement de nom ou d’emplacement sera visible après validation par le mall.', 'Profile saved. The name or location change will show once the mall approves it.' )
						: sm_t( 'Fiche enregistrée.', 'Profile saved.' ),
				);

			case 'gallery_add':
				$n = Stores::tenant_add_gallery();
				return array( 'message' => sprintf( sm_t( '%d photo(s) ajoutée(s).', '%d photo(s) added.' ), $n ) );

			case 'gallery_remove':
				Stores::tenant_remove_gallery( (int) ( $in['attachment_id'] ?? 0 ) );
				return array( 'message' => sm_t( 'Photo retirée.', 'Photo removed.' ) );

			case 'product_save':
				$pid = Products::tenant_save( $in, $id );
				return array(
					'message'  => sm_t( 'Produit enregistré.', 'Product saved.' ),
					'redirect' => Router::url( 'portal', 'product', $pid ),
				);

			case 'product_delete':
				Products::tenant_delete( $id );
				return array( 'message' => sm_t( 'Produit supprimé.', 'Product deleted.' ), 'redirect' => Router::url( 'portal', 'products' ) );

			case 'promotion_save':
				$submit = ! empty( $in['submit_review'] );
				$pid    = Promotions::tenant_save( $in, $id, $submit );
				return array(
					'message'  => $submit
						? sm_t( 'Promotion envoyée pour validation. Vous serez notifié(e) de la décision.', 'Promotion sent for review. You will be notified of the decision.' )
						: sm_t( 'Brouillon enregistré.', 'Draft saved.' ),
					'redirect' => Router::url( 'portal', 'promotion', $pid ),
				);

			case 'promotion_withdraw':
				Promotions::tenant_withdraw( $id );
				return array( 'message' => sm_t( 'Promotion retirée de la validation et remise en brouillon.', 'Promotion withdrawn and returned to draft.' ) );

			case 'event_save':
				$submit = ! empty( $in['submit_review'] );
				$eid    = Events::tenant_save( $in, $id, $submit );
				return array(
					'message'  => $submit ? sm_t( 'Animation envoyée pour validation.', 'Activity sent for review.' ) : sm_t( 'Brouillon enregistré.', 'Draft saved.' ),
					'redirect' => Router::url( 'portal', 'event', $eid ),
				);

			case 'enquiry_update':
				Enquiries::update( $id, (string) ( $in['status'] ?? '' ), (string) ( $in['note'] ?? '' ), false );
				return array( 'message' => sm_t( 'Demande mise à jour.', 'Enquiry updated.' ) );

			case 'team_invite':
				Accounts::tenant_invite( (string) ( $in['email'] ?? '' ), sanitize_text_field( $in['name'] ?? '' ) );
				return array( 'message' => sm_t( 'Invitation envoyée par e-mail.', 'Invitation emailed.' ) );

			case 'member_status':
				Accounts::tenant_set_member_status( (int) ( $in['user_id'] ?? 0 ), (string) ( $in['status'] ?? '' ) );
				return array( 'message' => sm_t( 'Accès mis à jour.', 'Access updated.' ) );

			case 'password_change':
				Account_Self::change_password( $in );
				return array( 'message' => sm_t( 'Mot de passe modifié.', 'Password changed.' ) );

			case 'notifications_read':
				Notifications::mark_all_read( 'store', Tenancy::current_store_id( 'sm_tenant_access' ) );
				return array( 'message' => sm_t( 'Notifications marquées comme lues.', 'Notifications marked as read.' ) );
		}
		throw new Access_Denied();
	}
}
