<?php
/**
 * Audit trail of important actions (registrations, approvals, profile changes,
 * submissions, publications, suspensions, role changes, deletions).
 */

namespace StarMall;

defined( 'ABSPATH' ) || exit;

final class Activity_Log {

	public static function add( string $action, string $object_type = '', int $object_id = 0, int $store_id = 0, array $details = array() ): void {
		global $wpdb;
		$user = wp_get_current_user();
		$wpdb->insert(
			sm_table( 'activity' ),
			array(
				'user_id'     => $user->exists() ? $user->ID : 0,
				'user_label'  => $user->exists() ? $user->display_name . ' <' . $user->user_email . '>' : ( defined( 'DOING_CRON' ) && DOING_CRON ? 'cron' : 'visitor' ),
				'action'      => $action,
				'object_type' => $object_type,
				'object_id'   => $object_id,
				'store_id'    => $store_id,
				'details'     => $details ? wp_json_encode( $details ) : null,
				'created_at'  => current_time( 'mysql', true ),
			)
		);
	}

	public static function query( array $args = array() ): array {
		global $wpdb;
		$where  = array( '1=1' );
		$params = array();
		if ( ! empty( $args['action'] ) ) {
			$where[]  = 'action LIKE %s';
			$params[] = $wpdb->esc_like( $args['action'] ) . '%';
		}
		if ( ! empty( $args['store_id'] ) ) {
			$where[]  = 'store_id = %d';
			$params[] = (int) $args['store_id'];
		}
		$limit    = isset( $args['limit'] ) ? max( 1, min( 500, (int) $args['limit'] ) ) : 100;
		$offset   = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		$sql      = 'SELECT * FROM ' . sm_table( 'activity' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d OFFSET %d';
		$params[] = $limit;
		$params[] = $offset;
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore
	}

	/** Keep two years of history. */
	public static function prune(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . sm_table( 'activity' ) . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', time() - 2 * YEAR_IN_SECONDS ) ) ); // phpcs:ignore
	}

	/** Readable label for an action key. */
	public static function label( string $action ): string {
		$labels = array(
			'application.submitted' => array( 'Demande de compte boutique', 'Store account application' ),
			'application.approved'  => array( 'Demande approuvée', 'Application approved' ),
			'application.rejected'  => array( 'Demande refusée', 'Application rejected' ),
			'store.created'         => array( 'Boutique créée', 'Store created' ),
			'store.updated'         => array( 'Fiche boutique modifiée', 'Store profile updated' ),
			'store.profile_updated' => array( 'Profil modifié par la boutique', 'Profile updated by tenant' ),
			'store.change_requested'=> array( 'Modification soumise à validation', 'Change submitted for approval' ),
			'store.change_approved' => array( 'Modification approuvée', 'Change approved' ),
			'store.change_rejected' => array( 'Modification refusée', 'Change rejected' ),
			'store.status'          => array( 'Statut de boutique modifié', 'Store status changed' ),
			'store.featured'        => array( 'Mise en avant de boutique', 'Store featuring changed' ),
			'store.deleted'         => array( 'Boutique supprimée', 'Store deleted' ),
			'user.invited'          => array( 'Utilisateur créé', 'User created' ),
			'user.status'           => array( 'Statut utilisateur modifié', 'User status changed' ),
			'user.role'             => array( 'Rôle modifié', 'Role changed' ),
			'user.password'         => array( 'Mot de passe modifié', 'Password changed' ),
			'newsletter.exported'   => array( 'Export des abonnés newsletter', 'Newsletter subscribers exported' ),
			'promotion.saved'       => array( 'Promotion enregistrée', 'Promotion saved' ),
			'promotion.submitted'   => array( 'Promotion soumise', 'Promotion submitted' ),
			'promotion.approved'    => array( 'Promotion approuvée', 'Promotion approved' ),
			'promotion.rejected'    => array( 'Promotion refusée', 'Promotion rejected' ),
			'promotion.changes'     => array( 'Modifications demandées', 'Changes requested' ),
			'promotion.published'   => array( 'Promotion publiée', 'Promotion published' ),
			'promotion.expired'     => array( 'Promotion expirée', 'Promotion expired' ),
			'promotion.archived'    => array( 'Promotion archivée', 'Promotion archived' ),
			'promotion.withdrawn'   => array( 'Promotion retirée', 'Promotion withdrawn' ),
			'event.saved'           => array( 'Événement enregistré', 'Event saved' ),
			'event.submitted'       => array( 'Événement soumis', 'Event submitted' ),
			'event.approved'        => array( 'Événement publié', 'Event published' ),
			'event.rejected'        => array( 'Événement refusé', 'Event rejected' ),
			'event.archived'        => array( 'Événement archivé', 'Event archived' ),
			'product.saved'         => array( 'Produit enregistré', 'Product saved' ),
			'product.deleted'       => array( 'Produit supprimé', 'Product deleted' ),
			'product.moderated'     => array( 'Produit modéré', 'Product moderated' ),
			'placement.saved'       => array( 'Mise en avant programmée', 'Placement scheduled' ),
			'placement.deleted'     => array( 'Mise en avant supprimée', 'Placement removed' ),
			'enquiry.received'      => array( 'Demande reçue', 'Enquiry received' ),
			'enquiry.updated'       => array( 'Demande mise à jour', 'Enquiry updated' ),
			'settings.updated'      => array( 'Paramètres modifiés', 'Settings updated' ),
			'category.saved'        => array( 'Catégorie enregistrée', 'Category saved' ),
			'category.deleted'      => array( 'Catégorie supprimée', 'Category deleted' ),
			'social.saved'          => array( 'Galerie sociale modifiée', 'Social gallery updated' ),
			'security.denied'       => array( 'Accès refusé', 'Access denied' ),
			'auth.login'            => array( 'Connexion', 'Sign-in' ),
		);
		return isset( $labels[ $action ] ) ? sm_t( $labels[ $action ][0], $labels[ $action ][1] ) : $action;
	}
}
