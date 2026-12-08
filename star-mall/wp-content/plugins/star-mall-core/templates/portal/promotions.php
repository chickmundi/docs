<?php
/**
 * Tenant: promotions list with workflow status.
 */

use StarMall\Post_Types;
use StarMall\Promotions;
use StarMall\Router;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$items = Promotions::tenant_list();
?>
<div class="sm-head">
	<h1><?php sm_e( 'Promotions', 'Promotions' ); ?></h1>
	<a class="sm-btn sm-btn--primary" href="<?php echo View::link( 'promotion' ); // phpcs:ignore ?>"><?php sm_e( 'Créer une promotion', 'Create a promotion' ); ?></a>
</div>
<p class="sm-lede"><?php sm_e( 'Chaque promotion est vérifiée par l’équipe STAR Mall avant publication. Elle est publiée à sa date de début et retirée automatiquement à sa date de fin.', 'Every promotion is checked by the STAR Mall team before it goes live. It is published on its start date and removed automatically on its end date.' ); ?></p>
<?php if ( ! $items ) : ?>
	<?php echo View::empty_state( sm_t( 'Aucune promotion pour l’instant.', 'No promotions yet.' ), sm_t( 'Créer une promotion', 'Create a promotion' ), Router::url( 'portal', 'promotion' ) ); // phpcs:ignore ?>
<?php else : ?>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Titre', 'Title' ); ?></th><th><?php sm_e( 'Période', 'Period' ); ?></th><th><?php sm_e( 'Statut', 'Status' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( $items as $p ) : ?>
		<tr>
			<td><a href="<?php echo View::link( 'promotion', $p->ID ); // phpcs:ignore ?>"><?php echo esc_html( $p->post_title ); ?></a></td>
			<td><?php echo View::date( get_post_meta( $p->ID, '_sm_start', true ) ); // phpcs:ignore ?> – <?php echo View::date( get_post_meta( $p->ID, '_sm_end', true ) ); // phpcs:ignore ?></td>
			<td><?php echo View::badge( $p->post_status, Post_Types::PROMOTION ); // phpcs:ignore ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php endif; ?>
