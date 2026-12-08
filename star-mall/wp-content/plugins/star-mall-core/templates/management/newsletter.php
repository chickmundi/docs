<?php
/**
 * Mall: newsletter subscribers (consent-based) and export.
 */

use StarMall\Newsletter;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$active = Newsletter::list( 'active' );
$unsub  = Newsletter::list( 'unsubscribed' );
?>
<div class="sm-head">
	<h1><?php sm_e( 'Newsletter', 'Newsletter' ); ?></h1>
	<?php echo View::form( 'newsletter_export', 0, false, 'sm-inline' ); // phpcs:ignore ?><button class="sm-btn" type="submit"><?php sm_e( 'Exporter les abonnés (CSV)', 'Export subscribers (CSV)' ); ?></button></form>
</div>
<p class="sm-lede"><?php echo esc_html( sprintf( sm_t( '%1$d abonné(s) actif(s), %2$d désabonné(s). Chaque export contient le lien de désabonnement personnel à insérer dans vos envois.', '%1$d active subscriber(s), %2$d unsubscribed. Each export includes the personal unsubscribe link to put in your mailings.' ), count( $active ), count( $unsub ) ) ); ?></p>
<table class="sm-table">
	<thead><tr><th>E-mail</th><th><?php sm_e( 'Langue', 'Language' ); ?></th><th><?php sm_e( 'Sujets', 'Topics' ); ?></th><th><?php sm_e( 'Consentement', 'Consent' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( array_slice( $active, 0, 200 ) as $r ) : ?>
		<tr>
			<td><?php echo esc_html( $r->email ); ?></td>
			<td><?php echo esc_html( strtoupper( $r->locale ) ); ?></td>
			<td><?php echo esc_html( implode( ', ', array_map( array( Newsletter::class, 'topic_label' ), array_filter( explode( ',', (string) $r->topics ) ) ) ) ); ?></td>
			<td><?php echo View::mysql_date( $r->consent_at ); // phpcs:ignore ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
