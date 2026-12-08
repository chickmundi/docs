<?php
/**
 * Mall: sensitive profile changes (name, location) awaiting approval.
 */

use StarMall\Stores;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_manage_tenants' );
$rows = Stores::pending_changes();
?>
<h1><?php sm_e( 'Modifications à valider', 'Changes to approve' ); ?></h1>
<?php if ( ! $rows ) : ?><?php echo View::empty_state( sm_t( 'Aucune modification en attente.', 'No pending changes.' ) ); // phpcs:ignore ?><?php endif; ?>
<?php foreach ( $rows as $c ) : ?>
	<article class="sm-panel">
		<h2><?php echo esc_html( get_the_title( (int) $c->store_id ) ); ?> — <?php echo esc_html( 'name' === $c->field ? sm_t( 'Nom', 'Name' ) : sm_t( 'Emplacement', 'Location' ) ); ?></h2>
		<p class="sm-diff"><del><?php echo esc_html( $c->old_value ?: '—' ); ?></del> → <ins><?php echo esc_html( $c->new_value ); ?></ins></p>
		<p class="sm-muted"><?php echo View::mysql_date( $c->created_at ); // phpcs:ignore ?></p>
		<?php echo View::form( 'change_review' ); // phpcs:ignore ?>
			<input type="hidden" name="change_id" value="<?php echo (int) $c->id; ?>">
			<?php echo View::input( 'note', sm_t( 'Note (facultative)', 'Note (optional)' ), '' ); // phpcs:ignore ?>
			<button class="sm-btn sm-btn--primary" type="submit" name="decision" value="approve"><?php sm_e( 'Approuver', 'Approve' ); ?></button>
			<button class="sm-btn sm-btn--danger" type="submit" name="decision" value="reject"><?php sm_e( 'Refuser', 'Reject' ); ?></button>
		</form>
	</article>
<?php endforeach; ?>
