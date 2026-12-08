<?php
/**
 * Mall dashboard: queues that need a decision, then the numbers.
 */

use StarMall\Accounts;
use StarMall\Activity_Log;
use StarMall\Enquiries;
use StarMall\Events;
use StarMall\Post_Types;
use StarMall\Promotions;
use StarMall\Stats;
use StarMall\Stores;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$stores  = wp_count_posts( Post_Types::STORE );
$promos  = Promotions::counts();
$events  = wp_count_posts( Post_Types::EVENT );
$queue   = array();
if ( current_user_can( 'sm_manage_tenants' ) ) {
	$queue[] = array( count( Accounts::applications( 'pending' ) ), sm_t( 'candidatures de boutiques', 'store applications' ), 'applications' );
	$queue[] = array( count( Stores::pending_changes() ), sm_t( 'modifications de fiches', 'profile change requests' ), 'changes' );
}
if ( current_user_can( 'sm_review_content' ) ) {
	$queue[] = array( (int) ( $promos['pending'] ?? 0 ), sm_t( 'promotions à valider', 'promotions to review' ), 'promotions' );
	$queue[] = array( (int) ( $events->pending ?? 0 ), sm_t( 'animations à valider', 'activities to review' ), 'events' );
}
if ( current_user_can( 'sm_manage_enquiries' ) ) {
	$queue[] = array( count( Enquiries::for_mall( 'mall', 'new' ) ), sm_t( 'nouvelles demandes au mall', 'new enquiries to the mall' ), 'enquiries' );
}
$totals = current_user_can( 'sm_view_reports' ) ? Stats::totals( null, 30 ) : null;
?>
<h1><?php sm_e( 'Tableau de bord', 'Dashboard' ); ?></h1>
<section aria-labelledby="q-title">
	<h2 id="q-title" class="sm-h2"><?php sm_e( 'À traiter', 'Needs a decision' ); ?></h2>
	<ul class="sm-queue">
		<?php foreach ( $queue as $q ) : ?>
			<li class="<?php echo $q[0] ? 'has-items' : ''; ?>"><a href="<?php echo View::link( $q[2] ); // phpcs:ignore ?>"><strong><?php echo (int) $q[0]; ?></strong> <?php echo esc_html( $q[1] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</section>
<section class="sm-stats" aria-label="<?php sm_e( 'Plateforme', 'Platform' ); ?>">
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) $stores->publish; ?></span><span><?php sm_e( 'boutiques en ligne', 'stores online' ); ?></span></div>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) ( $stores->draft + ( $stores->sm_suspended ?? 0 ) ); ?></span><span><?php sm_e( 'boutiques inactives ou suspendues', 'inactive or suspended stores' ); ?></span></div>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) ( $promos['publish'] ?? 0 ); ?></span><span><?php sm_e( 'promotions publiées', 'published promotions' ); ?></span></div>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo count( Events::query( 'upcoming', '', 100 ) ); ?></span><span><?php sm_e( 'événements à venir', 'upcoming events' ); ?></span></div>
</section>
<?php if ( $totals ) : ?>
<section class="sm-stats" aria-label="<?php sm_e( '30 derniers jours', 'Last 30 days' ); ?>">
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) $totals['view']; ?></span><span><?php sm_e( 'vues de fiches, offres et événements (30 j)', 'views of stores, offers and events (30 d)' ); ?></span></div>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) ( $totals['whatsapp_click'] + $totals['phone_click'] ); ?></span><span><?php sm_e( 'contacts WhatsApp / appel', 'WhatsApp / call contacts' ); ?></span></div>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) $totals['enquiry']; ?></span><span><?php sm_e( 'demandes envoyées', 'enquiries sent' ); ?></span></div>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) $totals['directions_click']; ?></span><span><?php sm_e( 'demandes d’itinéraire', 'directions requests' ); ?></span></div>
</section>
<?php endif; ?>
<?php if ( current_user_can( 'sm_view_audit' ) ) : ?>
<section class="sm-panel">
	<h2><?php sm_e( 'Activité récente', 'Recent activity' ); ?></h2>
	<ul class="sm-feed">
		<?php foreach ( Activity_Log::query( array( 'limit' => 10 ) ) as $a ) : ?>
			<li><?php echo esc_html( Activity_Log::label( $a->action ) ); ?><?php echo $a->store_id ? ' · ' . esc_html( get_the_title( (int) $a->store_id ) ) : ''; ?> · <?php echo esc_html( $a->user_label ); ?> <time><?php echo View::mysql_date( $a->created_at ); // phpcs:ignore ?></time></li>
		<?php endforeach; ?>
	</ul>
</section>
<?php endif; ?>
