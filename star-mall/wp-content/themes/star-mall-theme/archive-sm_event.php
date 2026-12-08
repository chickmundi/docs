<?php
/**
 * Events: /events/?when=upcoming|ongoing|past&kind=mall|store.
 */

use StarMall\Events;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification
$smt_when = isset( $_GET['when'] ) && in_array( $_GET['when'], array( 'upcoming', 'ongoing', 'past' ), true ) ? sanitize_key( $_GET['when'] ) : 'upcoming';
$smt_kind = isset( $_GET['kind'] ) && in_array( $_GET['kind'], array( 'mall', 'store' ), true ) ? sanitize_key( $_GET['kind'] ) : '';
// phpcs:enable
$smt_base   = get_post_type_archive_link( 'sm_event' );
$smt_events = Events::query( $smt_when, $smt_kind, 'past' === $smt_when ? 24 : -1 );
$smt_link   = static fn( $w, $k ) => add_query_arg( array_filter( array( 'when' => 'upcoming' === $w ? '' : $w, 'kind' => $k ) ), $smt_base );
$smt_whens  = array(
	'upcoming' => sm_t( 'À venir', 'Upcoming' ),
	'ongoing'  => sm_t( 'En ce moment', 'Happening now' ),
	'past'     => sm_t( 'Passés', 'Past' ),
);
$smt_kinds = array(
	''      => sm_t( 'Tous', 'All' ),
	'mall'  => sm_t( 'Organisés par STAR Mall', 'By STAR Mall' ),
	'store' => sm_t( 'Organisés par les boutiques', 'By stores' ),
);

get_header();
?>
<main id="main">
	<div class="wrap">
		<header class="page-head">
			<?php smt_breadcrumbs( array( array( sm_t( 'Événements', 'Events' ), '' ) ) ); ?>
			<h1><?php sm_e( 'Événements', 'Events' ); ?></h1>
			<p class="lede"><?php sm_e( 'Animations, lancements, dégustations et rendez-vous à STAR Mall.', 'Activities, launches, tastings and gatherings at STAR Mall.' ); ?></p>
		</header>

		<nav class="filters" aria-label="<?php echo esc_attr( sm_t( 'Période', 'When' ) ); ?>">
			<ul class="chips" style="margin:0">
				<?php foreach ( $smt_whens as $k => $label ) : ?>
					<li><a class="chip" href="<?php echo esc_url( $smt_link( $k, $smt_kind ) ); ?>"<?php echo $smt_when === $k ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<nav class="filters" aria-label="<?php echo esc_attr( sm_t( 'Organisateur', 'Organiser' ) ); ?>">
			<ul class="chips" style="margin:0">
				<?php foreach ( $smt_kinds as $k => $label ) : ?>
					<li><a class="chip" href="<?php echo esc_url( $smt_link( $smt_when, $k ) ); ?>"<?php echo $smt_kind === $k ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="page-body">
			<?php if ( $smt_events ) : ?>
				<div class="event-list">
					<?php foreach ( $smt_events as $e ) { smt_event_row( Events::card( $e ) ); } ?>
				</div>
			<?php else : ?>
				<p class="empty-line">
					<?php
					echo 'past' === $smt_when
						? esc_html( sm_t( 'Aucun événement passé à afficher.', 'No past events to show.' ) )
						: esc_html( sm_t( 'Aucun événement annoncé pour le moment. Inscrivez-vous à la newsletter pour être prévenu.', 'No events announced yet. Sign up to the newsletter to hear first.' ) );
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
