<?php
/**
 * Mall: enquiries addressed to the mall (and, read-only overview, to stores).
 */

use StarMall\Enquiries;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$scope  = isset( $_GET['scope'] ) && 'all' === $_GET['scope'] ? 'all' : 'mall'; // phpcs:ignore
$filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore
$rows   = Enquiries::for_mall( $scope, $filter );
?>
<h1><?php sm_e( 'Demandes', 'Enquiries' ); ?></h1>
<nav class="sm-tabs">
	<a href="<?php echo View::link( 'enquiries' ); // phpcs:ignore ?>"<?php echo 'mall' === $scope ? ' aria-current="page"' : ''; ?>><?php sm_e( 'Adressées au mall', 'To the mall' ); ?></a>
	<a href="<?php echo View::link( 'enquiries', 0, array( 'scope' => 'all' ) ); // phpcs:ignore ?>"<?php echo 'all' === $scope ? ' aria-current="page"' : ''; ?>><?php sm_e( 'Toutes (y compris boutiques)', 'All (including stores)' ); ?></a>
</nav>
<?php if ( ! $rows ) : ?><?php echo View::empty_state( sm_t( 'Aucune demande.', 'No enquiries.' ) ); // phpcs:ignore ?><?php endif; ?>
<?php foreach ( $rows as $r ) : ?>
	<article class="sm-panel sm-enquiry">
		<header>
			<h2><?php echo esc_html( $r->subject ?: Enquiries::type_label( $r->type ) ); ?></h2>
			<span class="sm-badge sm-badge--<?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( Enquiries::status_label( $r->status ) ); ?></span>
		</header>
		<p class="sm-muted"><?php echo esc_html( $r->store_id ? get_the_title( (int) $r->store_id ) : 'STAR Mall' ); ?> · <?php echo esc_html( Enquiries::type_label( $r->type ) ); ?> · <?php echo View::mysql_date( $r->created_at ); // phpcs:ignore ?></p>
		<p><strong><?php echo esc_html( $r->name ); ?></strong>
			<?php if ( $r->email ) : ?> · <a href="mailto:<?php echo esc_attr( $r->email ); ?>"><?php echo esc_html( $r->email ); ?></a><?php endif; ?>
			<?php if ( $r->phone ) : ?> · <a href="tel:<?php echo esc_attr( $r->phone ); ?>"><?php echo esc_html( sm_format_phone( $r->phone ) ); ?></a><?php endif; ?>
		</p>
		<blockquote><?php echo nl2br( esc_html( $r->message ) ); ?></blockquote>
		<?php echo View::form( 'enquiry_update', (int) $r->id, false, 'sm-form sm-form--inline' ); // phpcs:ignore ?>
			<label><?php sm_e( 'Statut', 'Status' ); ?>
				<select name="status"><?php foreach ( Enquiries::STATUSES as $st ) : ?><option value="<?php echo esc_attr( $st ); ?>" <?php selected( $st, $r->status ); ?>><?php echo esc_html( Enquiries::status_label( $st ) ); ?></option><?php endforeach; ?></select>
			</label>
			<label><?php sm_e( 'Note interne', 'Internal note' ); ?> <input type="text" name="note" value="<?php echo esc_attr( (string) $r->internal_note ); ?>" maxlength="500"></label>
			<button class="sm-btn" type="submit"><?php sm_e( 'Mettre à jour', 'Update' ); ?></button>
		</form>
	</article>
<?php endforeach; ?>
