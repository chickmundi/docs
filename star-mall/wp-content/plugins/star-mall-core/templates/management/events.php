<?php
/**
 * Mall: events and tenant activities.
 */

use StarMall\Events;
use StarMall\Post_Types;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$rows    = Events::admin_list();
$pending = array_filter( $rows, static fn( $e ) => 'pending' === $e->post_status );
?>
<div class="sm-head">
	<h1><?php sm_e( 'Événements', 'Events' ); ?></h1>
	<?php if ( current_user_can( 'sm_manage_campaigns' ) ) : ?><a class="sm-btn sm-btn--primary" href="<?php echo View::link( 'event' ); // phpcs:ignore ?>"><?php sm_e( 'Créer un événement', 'Create an event' ); ?></a><?php endif; ?>
</div>
<?php if ( $pending ) : ?><p class="sm-notice sm-notice--warn"><?php echo esc_html( sprintf( sm_t( '%d animation(s) de boutique en attente de validation.', '%d store activity(ies) awaiting review.' ), count( $pending ) ) ); ?></p><?php endif; ?>
<?php if ( ! $rows ) : ?><?php echo View::empty_state( sm_t( 'Aucun événement.', 'No events.' ) ); // phpcs:ignore ?><?php else : ?>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Titre', 'Title' ); ?></th><th><?php sm_e( 'Organisateur', 'Organiser' ); ?></th><th><?php sm_e( 'Date', 'Date' ); ?></th><th><?php sm_e( 'Statut', 'Status' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( $rows as $e ) : $sid = Tenancy::store_of( $e ); ?>
		<tr>
			<td><a href="<?php echo View::link( 'event', $e->ID ); // phpcs:ignore ?>"><?php echo esc_html( $e->post_title ); ?></a></td>
			<td><?php echo esc_html( $sid ? get_the_title( $sid ) : 'STAR Mall' ); ?></td>
			<td><?php echo View::date( get_post_meta( $e->ID, '_sm_start', true ), true ); // phpcs:ignore ?></td>
			<td><?php echo View::badge( $e->post_status, Post_Types::EVENT ); // phpcs:ignore ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php endif; ?>
