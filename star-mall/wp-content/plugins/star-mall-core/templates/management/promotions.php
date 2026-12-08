<?php
/**
 * Mall: promotions, review queue first.
 */

use StarMall\Post_Types;
use StarMall\Promotions;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$tabs   = array( 'pending' => sm_t( 'À valider', 'To review' ), 'sm_changes' => sm_t( 'Corrections demandées', 'Changes requested' ), 'sm_approved' => sm_t( 'Programmées', 'Scheduled' ), 'publish' => sm_t( 'Publiées', 'Published' ), 'sm_expired' => sm_t( 'Expirées', 'Expired' ), 'sm_rejected' => sm_t( 'Refusées', 'Rejected' ), 'sm_archived' => sm_t( 'Archivées', 'Archived' ), 'draft' => sm_t( 'Brouillons', 'Drafts' ) );
$tab    = isset( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? sanitize_key( $_GET['tab'] ) : 'pending'; // phpcs:ignore
$counts = Promotions::counts();
$rows   = Promotions::admin_list( $tab );
?>
<div class="sm-head">
	<h1><?php sm_e( 'Promotions', 'Promotions' ); ?></h1>
	<?php if ( current_user_can( 'sm_manage_campaigns' ) ) : ?><a class="sm-btn sm-btn--primary" href="<?php echo View::link( 'promotion' ); // phpcs:ignore ?>"><?php sm_e( 'Créer une campagne', 'Create a campaign' ); ?></a><?php endif; ?>
</div>
<nav class="sm-tabs">
	<?php foreach ( $tabs as $k => $l ) : ?>
		<a href="<?php echo View::link( 'promotions', 0, array( 'tab' => $k ) ); // phpcs:ignore ?>"<?php echo $k === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $l ); ?> <span class="sm-count"><?php echo (int) ( $counts[ $k ] ?? 0 ); ?></span></a>
	<?php endforeach; ?>
</nav>
<?php if ( ! $rows ) : ?><?php echo View::empty_state( sm_t( 'Rien dans cette liste.', 'Nothing in this list.' ) ); // phpcs:ignore ?><?php else : ?>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Titre', 'Title' ); ?></th><th><?php sm_e( 'Boutique', 'Store' ); ?></th><th><?php sm_e( 'Période', 'Period' ); ?></th><th><?php sm_e( 'Statut', 'Status' ); ?></th><th><?php sm_e( 'À la une', 'Featured' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( $rows as $p ) : $sid = Tenancy::store_of( $p ); ?>
		<tr>
			<td><a href="<?php echo View::link( 'promotion', $p->ID ); // phpcs:ignore ?>"><?php echo esc_html( $p->post_title ); ?></a></td>
			<td><?php echo esc_html( $sid ? get_the_title( $sid ) : 'STAR Mall' ); ?></td>
			<td><?php echo View::date( get_post_meta( $p->ID, '_sm_start', true ) ); // phpcs:ignore ?> – <?php echo View::date( get_post_meta( $p->ID, '_sm_end', true ) ); // phpcs:ignore ?></td>
			<td><?php echo View::badge( $p->post_status, Post_Types::PROMOTION ); // phpcs:ignore ?></td>
			<td><?php echo get_post_meta( $p->ID, '_sm_featured', true ) ? '★' : ''; ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php endif; ?>
