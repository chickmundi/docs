<?php
/**
 * Mall: audit log.
 */

use StarMall\Activity_Log;
use StarMall\Stores;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_view_audit' );
$filter = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore
$page   = max( 1, (int) ( $_GET['pg'] ?? 1 ) ); // phpcs:ignore
$rows   = Activity_Log::query( array( 'action' => $filter, 'limit' => 100, 'offset' => ( $page - 1 ) * 100 ) );
$groups = array( '' => sm_t( 'Tout', 'All' ), 'promotion' => sm_t( 'Promotions', 'Promotions' ), 'event' => sm_t( 'Événements', 'Events' ), 'store' => sm_t( 'Boutiques', 'Stores' ), 'user' => sm_t( 'Utilisateurs', 'Users' ), 'application' => sm_t( 'Candidatures', 'Applications' ), 'security' => sm_t( 'Sécurité', 'Security' ), 'auth' => sm_t( 'Connexions', 'Sign-ins' ), 'settings' => sm_t( 'Réglages', 'Settings' ) );
?>
<h1><?php sm_e( 'Journal d’activité', 'Activity log' ); ?></h1>
<nav class="sm-tabs"><?php foreach ( $groups as $k => $l ) : ?><a href="<?php echo View::link( 'activity', 0, $k ? array( 'action' => $k ) : array() ); // phpcs:ignore ?>"<?php echo $k === $filter ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $l ); ?></a><?php endforeach; ?></nav>
<table class="sm-table sm-table--dense">
	<thead><tr><th><?php sm_e( 'Date', 'Date' ); ?></th><th><?php sm_e( 'Action', 'Action' ); ?></th><th><?php sm_e( 'Par', 'By' ); ?></th><th><?php sm_e( 'Boutique', 'Store' ); ?></th><th><?php sm_e( 'Élément', 'Item' ); ?></th><th><?php sm_e( 'Détails', 'Details' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( $rows as $a ) : ?>
		<tr class="<?php echo str_starts_with( $a->action, 'security.' ) ? 'is-alert' : ''; ?>">
			<td><?php echo View::mysql_date( $a->created_at ); // phpcs:ignore ?></td>
			<td><?php echo esc_html( Activity_Log::label( $a->action ) ); ?></td>
			<td><?php echo esc_html( $a->user_label ); ?></td>
			<td><?php echo $a->store_id ? esc_html( get_the_title( (int) $a->store_id ) ) : '—'; ?></td>
			<td><?php echo esc_html( $a->object_type . ( $a->object_id ? ' #' . $a->object_id : '' ) ); ?></td>
			<td><code><?php echo esc_html( mb_substr( (string) $a->details, 0, 120 ) ); ?></code></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<p class="sm-row">
	<?php if ( $page > 1 ) : ?><a class="sm-btn" href="<?php echo View::link( 'activity', 0, array_filter( array( 'action' => $filter, 'pg' => $page - 1 ) ) ); // phpcs:ignore ?>">← <?php sm_e( 'Plus récent', 'Newer' ); ?></a><?php endif; ?>
	<?php if ( 100 === count( $rows ) ) : ?><a class="sm-btn" href="<?php echo View::link( 'activity', 0, array_filter( array( 'action' => $filter, 'pg' => $page + 1 ) ) ); // phpcs:ignore ?>"><?php sm_e( 'Plus ancien', 'Older' ); ?> →</a><?php endif; ?>
</p>
