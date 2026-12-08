<?php
/**
 * Single offer.
 */

use StarMall\Promotions;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$smt_c     = Promotions::card( get_the_ID() );
$smt_live  = Promotions::is_live( get_the_ID() );
$smt_terms = sm_field( get_the_ID(), 'terms' );
$smt_cta   = (string) get_post_meta( get_the_ID(), '_sm_cta_url', true );
$smt_label = sm_field( get_the_ID(), 'cta_label' );
$smt_body  = sm_field( get_the_ID(), 'content' );
?>
<main id="main" data-view data-type="promotion" data-id="<?php echo (int) get_the_ID(); ?>">
	<div class="wrap">
		<header class="page-head" style="padding-bottom:1rem">
			<?php smt_breadcrumbs( array( array( sm_t( 'Offres', 'Offers' ), get_post_type_archive_link( 'sm_promotion' ) ), array( $smt_c['title'], '' ) ) ); ?>
		</header>
		<article class="detail">
			<div class="detail__media">
				<?php if ( $smt_c['image'] ) : ?>
					<img src="<?php echo esc_url( $smt_c['image'] ); ?>" alt="" fetchpriority="high">
				<?php else : ?>
					<span class="detail__flat"><?php echo esc_html( $smt_c['highlight'] ? $smt_c['highlight'] : $smt_c['type'] ); ?></span>
				<?php endif; ?>
			</div>
			<div>
				<?php if ( $smt_live ) : ?>
					<span class="badge badge--live"><?php sm_e( 'En cours', 'Running now' ); ?></span>
				<?php else : ?>
					<span class="badge badge--ended"><?php echo esc_html( $smt_c['start'] > time() ? sm_t( 'Bientôt', 'Coming soon' ) : sm_t( 'Offre terminée', 'This offer has ended' ) ); ?></span>
				<?php endif; ?>
				<h1 style="margin-top:.6rem"><?php echo esc_html( $smt_c['title'] ); ?></h1>
				<?php if ( $smt_c['excerpt'] ) : ?><p class="lede"><?php echo esc_html( $smt_c['excerpt'] ); ?></p><?php endif; ?>
				<dl class="facts">
					<div><dt><?php sm_e( 'Boutique', 'Store' ); ?></dt><dd><?php if ( $smt_c['store'] ) : ?><a href="<?php echo esc_url( $smt_c['store']['url'] ); ?>"><?php echo esc_html( $smt_c['store']['name'] ); ?></a><?php else : ?>STAR Mall<?php endif; ?></dd></div>
					<div><dt><?php sm_e( 'Valable', 'Valid' ); ?></dt><dd><?php echo esc_html( sprintf( sm_t( 'du %1$s au %2$s', 'from %1$s to %2$s' ), sm_date( $smt_c['start'] ), sm_date( $smt_c['end'] ) ) ); ?></dd></div>
					<?php if ( $smt_c['type'] ) : ?><div><dt><?php sm_e( 'Type', 'Type' ); ?></dt><dd><?php echo esc_html( $smt_c['type'] ); ?></dd></div><?php endif; ?>
				</dl>
				<?php if ( '' !== trim( wp_strip_all_tags( $smt_body ) ) ) : ?>
					<div class="prose"><?php echo wp_kses_post( wpautop( $smt_body ) ); ?></div>
				<?php endif; ?>
				<?php if ( $smt_terms ) : ?>
					<p class="terms"><strong><?php sm_e( 'Conditions :', 'Terms:' ); ?></strong> <?php echo esc_html( $smt_terms ); ?></p>
				<?php endif; ?>
				<div class="store-actions">
					<?php if ( $smt_live && $smt_cta ) : ?>
						<a class="btn btn--primary" href="<?php echo esc_url( $smt_cta ); ?>" target="_blank" rel="noopener" data-track="promo_click" data-type="promotion" data-id="<?php echo (int) $smt_c['id']; ?>"><?php echo esc_html( $smt_label ? $smt_label : sm_t( 'En profiter', 'Get the offer' ) ); ?></a>
					<?php endif; ?>
					<?php if ( $smt_c['store'] ) : ?>
						<a class="btn" href="<?php echo esc_url( $smt_c['store']['url'] . '#contact' ); ?>"><?php sm_e( 'Contacter la boutique', 'Contact the store' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</article>
	</div>
</main>
<?php
get_footer();
