<?php
/**
 * Mall: scheduled featured placements and sponsored campaigns (no payment is taken here).
 */

use StarMall\Placements;
use StarMall\Post_Types;
use StarMall\Stores;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_manage_campaigns' );
$slots   = Placements::slots();
$rows    = Placements::all();
$objects = array();
foreach ( array( 'store' => Post_Types::STORE, 'promotion' => Post_Types::PROMOTION, 'event' => Post_Types::EVENT ) as $k => $type ) {
	foreach ( get_posts( array( 'post_type' => $type, 'post_status' => array( 'publish', 'sm_approved' ), 'posts_per_page' => 300, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
		$objects[ $k ][ $p->ID ] = $p->post_title;
	}
}
$now = current_time( 'mysql', true );
?>
<h1><?php sm_e( 'Mises en avant', 'Placements' ); ?></h1>
<p class="sm-lede"><?php sm_e( 'Programmez une boutique, une offre ou un événement sur un emplacement pour une période. « Sponsorisé » est affiché aux visiteurs ; le champ « Formule » prépare de futures offres payantes, aucun paiement n’est encaissé ici.', 'Schedule a store, offer or event on a slot for a period. "Sponsored" is shown to visitors; the "Package" field prepares future paid packages, no payment is taken here.' ); ?></p>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Emplacement', 'Slot' ); ?></th><th><?php sm_e( 'Contenu', 'Item' ); ?></th><th><?php sm_e( 'Période', 'Period' ); ?></th><th><?php sm_e( 'Priorité', 'Priority' ); ?></th><th><?php sm_e( 'Statut', 'Status' ); ?></th><th></th></tr></thead>
	<tbody>
	<?php foreach ( $rows as $r ) : $live = $r->starts_at <= $now && $r->ends_at >= $now; ?>
		<tr>
			<td><?php echo esc_html( $slots[ $r->slot ][0] ?? $r->slot ); ?><?php echo $r->term_id ? ' · ' . esc_html( sm_term_name( (int) $r->term_id ) ) : ''; ?></td>
			<td><?php echo esc_html( get_the_title( (int) $r->object_id ) ); ?><?php echo $r->sponsored ? ' <span class="sm-badge">' . esc_html( sm_t( 'Sponsorisé', 'Sponsored' ) ) . '</span>' : ''; ?><?php echo $r->package ? ' · ' . esc_html( $r->package ) : ''; ?></td>
			<td><?php echo View::mysql_date( $r->starts_at ); // phpcs:ignore ?> → <?php echo View::mysql_date( $r->ends_at ); // phpcs:ignore ?></td>
			<td><?php echo (int) $r->priority; ?></td>
			<td><span class="sm-badge sm-badge--<?php echo $live ? 'publish' : ( $r->ends_at < $now ? 'sm_expired' : 'sm_approved' ); ?>"><?php echo esc_html( $live ? sm_t( 'En cours', 'Live' ) : ( $r->ends_at < $now ? sm_t( 'Terminée', 'Ended' ) : sm_t( 'Programmée', 'Scheduled' ) ) ); ?></span></td>
			<td><?php echo View::form( 'placement_delete', (int) $r->id, false, 'sm-inline' ); // phpcs:ignore ?><button class="sm-link sm-link--danger" type="submit"><?php sm_e( 'Supprimer', 'Delete' ); ?></button></form></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<section class="sm-panel">
	<h2><?php sm_e( 'Programmer une mise en avant', 'Schedule a placement' ); ?></h2>
	<?php echo View::form( 'placement_save' ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::select( 'slot', sm_t( 'Emplacement', 'Slot' ), array_map( static fn( $s ) => $s[0], $slots ), '', array( 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::select( 'object_type', sm_t( 'Type de contenu', 'Item type' ), array( 'store' => sm_t( 'Boutique', 'Store' ), 'promotion' => sm_t( 'Promotion', 'Promotion' ), 'event' => sm_t( 'Événement', 'Event' ) ), '', array( 'required' => true ) ); // phpcs:ignore ?>
		</div>
		<div class="sm-field">
			<label for="f-object_id"><?php sm_e( 'Contenu', 'Item' ); ?></label>
			<select id="f-object_id" name="object_id" required>
				<?php foreach ( $objects as $k => $list ) : ?>
					<optgroup label="<?php echo esc_attr( array( 'store' => sm_t( 'Boutiques', 'Stores' ), 'promotion' => sm_t( 'Promotions', 'Promotions' ), 'event' => sm_t( 'Événements', 'Events' ) )[ $k ] ); ?>">
						<?php foreach ( $list as $oid => $title ) : ?><option value="<?php echo (int) $oid; ?>"><?php echo esc_html( $title ); ?></option><?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
			<?php echo View::error( 'object_id' ); // phpcs:ignore ?>
		</div>
		<?php echo View::select( 'term_id', sm_t( 'Catégorie (emplacement « Catégorie » uniquement)', 'Category ("Category" slot only)' ), View::terms( 'sm_store_cat' ), '', array( 'empty' => '—' ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'start', sm_t( 'Début', 'Start' ), '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'end', sm_t( 'Fin', 'End' ), '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'priority', sm_t( 'Priorité (0 = en premier)', 'Priority (0 = first)' ), '10', array( 'type' => 'number', 'min' => 0, 'max' => 99 ) ); // phpcs:ignore ?>
			<?php echo View::input( 'package', sm_t( 'Formule (facultatif)', 'Package (optional)' ), '', array( 'maxlength' => 60 ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::check( 'sponsored', sm_t( 'Campagne sponsorisée (mention visible)', 'Sponsored campaign (visible label)' ) ); // phpcs:ignore ?>
		<?php echo View::textarea( 'notes', sm_t( 'Notes internes', 'Internal notes' ), '', array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Programmer', 'Schedule' ); ?></button>
	</form>
</section>
