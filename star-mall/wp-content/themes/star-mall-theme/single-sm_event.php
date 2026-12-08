<?php
/**
 * Single event, with registration when the organiser enabled it.
 */

use StarMall\Events;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$smt_id    = get_the_ID();
$smt_c     = Events::card( $smt_id );
$smt_body  = sm_field( $smt_id, 'content' );
$smt_reg   = (bool) get_post_meta( $smt_id, '_sm_registration', true );
$smt_regu  = (string) get_post_meta( $smt_id, '_sm_registration_url', true );
$smt_store = (int) get_post_meta( $smt_id, '_sm_store_id', true );
$smt_slug  = $smt_store ? (string) get_post_field( 'post_name', $smt_store ) : '';
$smt_same  = sm_date( $smt_c['start'] ) === sm_date( $smt_c['end'] );
?>
<main id="main" data-view data-type="event" data-id="<?php echo (int) $smt_id; ?>">
	<div class="wrap">
		<header class="page-head" style="padding-bottom:1rem">
			<?php smt_breadcrumbs( array( array( sm_t( 'Événements', 'Events' ), get_post_type_archive_link( 'sm_event' ) ), array( $smt_c['title'], '' ) ) ); ?>
		</header>
		<article class="detail">
			<div class="detail__media"<?php echo $smt_c['image'] ? '' : ' style="background:var(--star)"'; ?>>
				<?php if ( $smt_c['image'] ) : ?>
					<img src="<?php echo esc_url( $smt_c['image'] ); ?>" alt="" fetchpriority="high">
				<?php else : ?>
					<span class="detail__flat"><?php echo esc_html( wp_date( 'j', $smt_c['start'], new DateTimeZone( 'Africa/Douala' ) ) . ' ' . sm_date( $smt_c['start'], 'M' ) ); ?></span>
				<?php endif; ?>
			</div>
			<div>
				<?php if ( 'ongoing' === $smt_c['phase'] ) : ?>
					<span class="badge badge--live"><?php sm_e( 'En ce moment', 'Happening now' ); ?></span>
				<?php elseif ( 'past' === $smt_c['phase'] ) : ?>
					<span class="badge badge--ended"><?php sm_e( 'Événement terminé', 'This event has ended' ); ?></span>
				<?php endif; ?>
				<h1 style="margin-top:.6rem"><?php echo esc_html( $smt_c['title'] ); ?></h1>
				<?php if ( $smt_c['excerpt'] ) : ?><p class="lede"><?php echo esc_html( $smt_c['excerpt'] ); ?></p><?php endif; ?>
				<dl class="facts">
					<div><dt><?php sm_e( 'Date', 'Date' ); ?></dt><dd>
						<?php
						echo $smt_same
							? esc_html( sm_date( $smt_c['start'], 'W d M Y' ) . ', ' . sm_time( $smt_c['start'] ) . '–' . sm_time( $smt_c['end'] ) )
							: esc_html( sprintf( sm_t( 'du %1$s au %2$s', 'from %1$s to %2$s' ), sm_date( $smt_c['start'] ) . ' ' . sm_time( $smt_c['start'] ), sm_date( $smt_c['end'] ) . ' ' . sm_time( $smt_c['end'] ) ) );
						?>
					</dd></div>
					<div><dt><?php sm_e( 'Lieu', 'Where' ); ?></dt><dd><?php echo esc_html( $smt_c['location'] ? $smt_c['location'] . ', STAR Mall' : 'STAR Mall, Nouvelle Route Bastos' ); ?></dd></div>
					<div><dt><?php sm_e( 'Organisateur', 'Organiser' ); ?></dt><dd><?php if ( $smt_c['store_url'] ) : ?><a href="<?php echo esc_url( $smt_c['store_url'] ); ?>"><?php echo esc_html( $smt_c['organizer'] ); ?></a><?php else : ?><?php echo esc_html( $smt_c['organizer'] ); ?><?php endif; ?></dd></div>
					<?php if ( $smt_c['category'] ) : ?><div><dt><?php sm_e( 'Catégorie', 'Category' ); ?></dt><dd><?php echo esc_html( $smt_c['category'] ); ?></dd></div><?php endif; ?>
				</dl>
				<?php if ( '' !== trim( wp_strip_all_tags( $smt_body ) ) ) : ?>
					<div class="prose"><?php echo wp_kses_post( wpautop( $smt_body ) ); ?></div>
				<?php endif; ?>
				<?php if ( 'past' !== $smt_c['phase'] && $smt_regu ) : ?>
					<p><a class="btn btn--primary" href="<?php echo esc_url( $smt_regu ); ?>" target="_blank" rel="noopener"><?php sm_e( 'S’inscrire sur le site de l’organisateur', 'Register on the organiser’s site' ); ?></a></p>
				<?php endif; ?>
			</div>
		</article>

		<?php if ( 'past' !== $smt_c['phase'] && $smt_reg ) : ?>
			<section class="page-body" id="register" aria-labelledby="register-title">
				<div class="wrap--narrow" style="max-width:760px">
					<div class="form-card">
						<h2 id="register-title"><?php sm_e( 'S’inscrire à cet événement', 'Register for this event' ); ?></h2>
						<p class="muted"><?php sm_e( 'L’organisateur reçoit votre demande et vous confirme votre place.', 'The organiser receives your request and confirms your place.' ); ?></p>
						<?php smt_enquiry_form( $smt_slug, 'event', 'event', $smt_id, $smt_c['title'], 'register' ); ?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
