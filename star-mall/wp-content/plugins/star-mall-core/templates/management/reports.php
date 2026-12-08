<?php
/**
 * Mall: first-party statistics (no personal data stored; aggregated per day).
 */

use StarMall\Stats;
use StarMall\Stores;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_view_reports' );
$days   = isset( $_GET['days'] ) && in_array( (int) $_GET['days'], array( 7, 30, 90 ), true ) ? (int) $_GET['days'] : 30; // phpcs:ignore
$totals = Stats::totals( null, $days );
$daily  = Stats::daily( null, $days );
$max    = max( 1, max( array_map( static fn( $d ) => $d['views'], $daily ) ) );
$labels = array(
	'view'             => sm_t( 'Vues', 'Views' ),
	'promo_click'      => sm_t( 'Clics sur des offres', 'Offer clicks' ),
	'whatsapp_click'   => sm_t( 'Clics WhatsApp', 'WhatsApp clicks' ),
	'phone_click'      => sm_t( 'Clics d’appel', 'Call clicks' ),
	'website_click'    => sm_t( 'Clics vers les sites', 'Website clicks' ),
	'directions_click' => sm_t( 'Itinéraires', 'Directions' ),
	'enquiry'          => sm_t( 'Demandes', 'Enquiries' ),
	'registration'     => sm_t( 'Candidatures boutiques', 'Store applications' ),
);
?>
<div class="sm-head">
	<h1><?php sm_e( 'Statistiques', 'Reports' ); ?></h1>
	<nav class="sm-tabs"><?php foreach ( array( 7, 30, 90 ) as $d ) : ?><a href="<?php echo View::link( 'reports', 0, array( 'days' => $d ) ); // phpcs:ignore ?>"<?php echo $d === $days ? ' aria-current="page"' : ''; ?>><?php echo (int) $d; ?> <?php sm_e( 'jours', 'days' ); ?></a><?php endforeach; ?></nav>
</div>
<p class="sm-muted"><?php sm_e( 'Mesure interne sans cookie ni donnée personnelle (compteurs agrégés par jour). Google Analytics, s’il est configuré, ne se charge qu’après consentement.', 'Internal measurement without cookies or personal data (counters aggregated per day). Google Analytics, if configured, only loads after consent.' ); ?></p>
<section class="sm-stats">
	<?php foreach ( $labels as $k => $l ) : ?>
		<div class="sm-stat"><span class="sm-stat__n"><?php echo (int) $totals[ $k ]; ?></span><span><?php echo esc_html( $l ); ?></span></div>
	<?php endforeach; ?>
</section>
<section class="sm-panel">
	<h2><?php sm_e( 'Vues par jour', 'Views per day' ); ?></h2>
	<div class="sm-bars" role="img" aria-label="<?php echo esc_attr( sm_t( 'Histogramme des vues par jour', 'Bar chart of views per day' ) ); ?>">
		<?php foreach ( $daily as $d ) : ?><span style="height:<?php echo (int) round( 100 * $d['views'] / $max ); ?>%" title="<?php echo esc_attr( $d['day'] . ' : ' . $d['views'] ); ?>"></span><?php endforeach; ?>
	</div>
</section>
<div class="sm-grid-2">
	<?php foreach ( array( 'store' => sm_t( 'Boutiques les plus vues', 'Most viewed stores' ), 'promotion' => sm_t( 'Offres les plus vues', 'Most viewed offers' ) ) as $type => $title ) : ?>
	<section class="sm-panel">
		<h2><?php echo esc_html( $title ); ?></h2>
		<ol class="sm-ranking">
			<?php foreach ( Stats::top( $type, $days, 8 ) as $r ) : ?><li><?php echo esc_html( get_the_title( (int) $r->object_id ) ); ?> <strong><?php echo (int) $r->n; ?></strong></li><?php endforeach; ?>
		</ol>
	</section>
	<?php endforeach; ?>
</div>
