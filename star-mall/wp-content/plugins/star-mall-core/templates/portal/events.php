<?php
/**
 * Tenant: in-store activities and events.
 */

use StarMall\Events;
use StarMall\Post_Types;
use StarMall\Router;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$items = Events::tenant_list();
?>
<div class="sm-head">
	<h1><?php sm_e( 'Animations & événements', 'Activities & events' ); ?></h1>
	<a class="sm-btn sm-btn--primary" href="<?php echo View::link( 'event' ); // phpcs:ignore ?>"><?php sm_e( 'Proposer une animation', 'Propose an activity' ); ?></a>
</div>
<p class="sm-lede"><?php sm_e( 'Dégustations, lancements, ateliers, rencontres : proposez-les ici. Ils sont publiés dans l’agenda du mall après validation.', 'Tastings, launches, workshops, meet-ups: propose them here. They are published in the mall calendar after approval.' ); ?></p>
<?php if ( ! $items ) : ?>
	<?php echo View::empty_state( sm_t( 'Aucune animation pour l’instant.', 'No activities yet.' ), sm_t( 'Proposer une animation', 'Propose an activity' ), Router::url( 'portal', 'event' ) ); // phpcs:ignore ?>
<?php else : ?>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Titre', 'Title' ); ?></th><th><?php sm_e( 'Date', 'Date' ); ?></th><th><?php sm_e( 'Statut', 'Status' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( $items as $e ) : ?>
		<tr>
			<td><a href="<?php echo View::link( 'event', $e->ID ); // phpcs:ignore ?>"><?php echo esc_html( $e->post_title ); ?></a></td>
			<td><?php echo View::date( get_post_meta( $e->ID, '_sm_start', true ), true ); // phpcs:ignore ?></td>
			<td><?php echo View::badge( $e->post_status, Post_Types::EVENT ); // phpcs:ignore ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php endif; ?>
