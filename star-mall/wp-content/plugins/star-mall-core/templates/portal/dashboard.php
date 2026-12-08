<?php
/**
 * Tenant dashboard.
 */

use StarMall\Activity_Log;
use StarMall\Enquiries;
use StarMall\Notifications;
use StarMall\Post_Types;
use StarMall\Promotions;
use StarMall\Stats;
use StarMall\Stores;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$store_id   = Tenancy::current_store_id( 'sm_tenant_access' );
$completion = Stores::completion( $store_id );
$totals     = Stats::totals( $store_id, 30 );
$promos     = current_user_can( 'sm_tenant_promotions' ) ? Promotions::tenant_list() : array();
$by_status  = array_count_values( wp_list_pluck( $promos, 'post_status' ) );
$store      = get_post( $store_id );
$clicks     = $totals['whatsapp_click'] + $totals['phone_click'] + $totals['website_click'] + $totals['directions_click'];
?>
<h1><?php echo esc_html( sprintf( sm_t( 'Bonjour, %s', 'Hello, %s' ), wp_get_current_user()->display_name ) ); ?></h1>
<?php if ( 'publish' !== $store->post_status ) : ?>
	<div class="sm-notice sm-notice--warn"><p><?php echo esc_html( 'sm_suspended' === $store->post_status ? sm_t( 'Votre boutique est suspendue : elle n’apparaît pas sur le site.', 'Your store is suspended: it does not appear on the site.' ) : sm_t( 'Votre fiche n’est pas encore en ligne. Complétez-la ; l’équipe STAR Mall l’activera après vérification.', 'Your profile is not online yet. Complete it; the STAR Mall team will activate it after review.' ) ); ?></p></div>
<?php endif; ?>

<section class="sm-stats" aria-label="<?php sm_e( '30 derniers jours', 'Last 30 days' ); ?>">
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) $totals['view']; ?></span><span><?php sm_e( 'vues de votre fiche et de vos contenus (30 j)', 'views of your page and content (30 d)' ); ?></span></div>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) $clicks; ?></span><span><?php sm_e( 'clics WhatsApp, appel, site, itinéraire', 'WhatsApp, call, website, directions clicks' ); ?></span></div>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) $totals['promo_click']; ?></span><span><?php sm_e( 'clics sur vos promotions', 'clicks on your promotions' ); ?></span></div>
	<?php if ( current_user_can( 'sm_tenant_enquiries' ) ) : ?>
	<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) Enquiries::count_new( $store_id ); ?></span><a href="<?php echo View::link( 'enquiries' ); // phpcs:ignore ?>"><?php sm_e( 'nouvelles demandes', 'new enquiries' ); ?></a></div>
	<?php endif; ?>
</section>

<div class="sm-grid-2">
	<section class="sm-panel">
		<h2><?php echo esc_html( sprintf( sm_t( 'Fiche complétée à %d %%', 'Profile %d%% complete' ), $completion['percent'] ) ); ?></h2>
		<div class="sm-progress" role="progressbar" aria-valuenow="<?php echo (int) $completion['percent']; ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?php echo (int) $completion['percent']; ?>%"></span></div>
		<?php if ( $completion['missing'] ) : ?>
			<p><?php sm_e( 'À compléter :', 'Still missing:' ); ?></p>
			<ul class="sm-list-plain"><?php foreach ( $completion['missing'] as $m ) : ?><li><?php echo esc_html( $m ); ?></li><?php endforeach; ?></ul>
		<?php endif; ?>
		<?php if ( current_user_can( 'sm_tenant_profile' ) ) : ?><a class="sm-btn" href="<?php echo View::link( 'profile' ); // phpcs:ignore ?>"><?php sm_e( 'Modifier ma fiche', 'Edit my profile' ); ?></a><?php endif; ?>
		<?php foreach ( Stores::pending_changes( $store_id ) as $c ) : ?>
			<p class="sm-muted"><?php echo esc_html( sprintf( sm_t( 'En attente de validation : %1$s → « %2$s »', 'Awaiting approval: %1$s → "%2$s"' ), 'name' === $c->field ? sm_t( 'nom', 'name' ) : sm_t( 'emplacement', 'location' ), $c->new_value ) ); ?></p>
		<?php endforeach; ?>
	</section>

	<?php if ( current_user_can( 'sm_tenant_promotions' ) ) : ?>
	<section class="sm-panel">
		<h2><?php sm_e( 'Promotions', 'Promotions' ); ?></h2>
		<ul class="sm-kv">
			<?php foreach ( array( 'draft', 'pending', 'sm_changes', 'sm_approved', 'publish', 'sm_rejected', 'sm_expired' ) as $st ) : ?>
				<li><?php echo View::badge( $st, Post_Types::PROMOTION ); // phpcs:ignore ?> <strong><?php echo (int) ( $by_status[ $st ] ?? 0 ); ?></strong></li>
			<?php endforeach; ?>
		</ul>
		<a class="sm-btn sm-btn--primary" href="<?php echo View::link( 'promotion' ); // phpcs:ignore ?>"><?php sm_e( 'Créer une promotion', 'Create a promotion' ); ?></a>
	</section>
	<?php endif; ?>
</div>

<div class="sm-grid-2">
	<section class="sm-panel">
		<h2><?php sm_e( 'Dernières notifications', 'Latest notifications' ); ?></h2>
		<?php $items = Notifications::inbox( 'store', $store_id, 5 ); ?>
		<?php if ( ! $items ) : ?><p class="sm-muted"><?php sm_e( 'Aucune notification pour l’instant.', 'No notifications yet.' ); ?></p><?php endif; ?>
		<ul class="sm-feed">
			<?php foreach ( $items as $n ) : ?>
				<li class="<?php echo $n->unread ? 'is-unread' : ''; ?>"><?php if ( $n->link ) : ?><a href="<?php echo esc_url( $n->link ); ?>"><?php endif; ?><?php echo esc_html( $n->title ); ?><?php if ( $n->link ) : ?></a><?php endif; ?> <time><?php echo View::mysql_date( $n->created_at ); // phpcs:ignore ?></time></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<section class="sm-panel">
		<h2><?php sm_e( 'Activité récente', 'Recent activity' ); ?></h2>
		<ul class="sm-feed">
			<?php foreach ( Activity_Log::query( array( 'store_id' => $store_id, 'limit' => 6 ) ) as $a ) : ?>
				<li><?php echo esc_html( Activity_Log::label( $a->action ) ); ?> · <?php echo esc_html( $a->user_label ); ?> <time><?php echo View::mysql_date( $a->created_at ); // phpcs:ignore ?></time></li>
			<?php endforeach; ?>
		</ul>
	</section>
</div>
