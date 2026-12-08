<?php
/**
 * Offers: /offers/ and /offers/type/{slug}/. The main query already holds only
 * live offers (approved, started, not ended), see Promotions::filter_archive().
 */

use StarMall\Placements;
use StarMall\Promotions;

defined( 'ABSPATH' ) || exit;

$smt_term  = is_tax( 'sm_promo_type' ) ? get_queried_object() : null;
$smt_types = get_terms( array( 'taxonomy' => 'sm_promo_type', 'hide_empty' => false ) );
$smt_base  = get_post_type_archive_link( 'sm_promotion' );
$smt_title = $smt_term ? sm_term_name( $smt_term ) : sm_t( 'Offres et promotions', 'Offers and promotions' );

get_header();
?>
<main id="main">
	<div class="wrap">
		<header class="page-head">
			<?php smt_breadcrumbs( $smt_term ? array( array( sm_t( 'Offres', 'Offers' ), $smt_base ), array( $smt_title, '' ) ) : array( array( sm_t( 'Offres', 'Offers' ), '' ) ) ); ?>
			<h1><?php echo esc_html( $smt_title ); ?></h1>
			<p class="lede"><?php sm_e( 'Les offres publiées par les boutiques de STAR Mall et validées par la direction du centre. Elles disparaissent automatiquement à leur date de fin.', 'Offers published by STAR Mall stores and approved by mall management. They disappear automatically on their end date.' ); ?></p>
		</header>

		<?php if ( $smt_types && ! is_wp_error( $smt_types ) ) : ?>
			<nav aria-label="<?php echo esc_attr( sm_t( 'Types d’offres', 'Offer types' ) ); ?>">
				<ul class="chips">
					<li><a class="chip" href="<?php echo esc_url( $smt_base ); ?>"<?php echo $smt_term ? '' : ' aria-current="page"'; ?>><?php sm_e( 'Toutes', 'All' ); ?></a></li>
					<?php foreach ( $smt_types as $t ) : ?>
						<li><a class="chip" href="<?php echo esc_url( get_term_link( $t ) ); ?>"<?php echo $smt_term && $smt_term->term_id === $t->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( sm_term_name( $t ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<div class="page-body">
			<?php
			$smt_cards = array();
			$smt_seen  = array();
			// Offers placed on "Offers page — top" come first (first page, all types only).
			if ( ! $smt_term && ! is_paged() ) {
				foreach ( Placements::active_ids( 'offers_top', 'promotion' ) as $pid ) {
					if ( Promotions::is_live( $pid ) && ! isset( $smt_seen[ $pid ] ) ) {
						$smt_cards[]       = Promotions::card( $pid );
						$smt_seen[ $pid ] = true;
					}
				}
			}
			while ( have_posts() ) {
				the_post();
				if ( Promotions::store_is_active( get_post() ) && ! isset( $smt_seen[ get_the_ID() ] ) ) {
					$smt_cards[] = Promotions::card( get_post() );
				}
			}
			if ( $smt_cards ) :
				?>
				<div class="promo-grid">
					<?php foreach ( $smt_cards as $c ) { smt_promo_card( $c ); } ?>
				</div>
				<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
			<?php else : ?>
				<p class="empty-line"><?php sm_e( 'Aucune offre en cours pour le moment. Inscrivez-vous à la newsletter pour être prévenu des prochaines.', 'No offers running right now. Sign up to the newsletter to hear about the next ones.' ); ?> <a href="<?php echo esc_url( home_url( '/#newsletter' ) ); ?>"><?php sm_e( 'S’inscrire', 'Sign up' ); ?></a></p>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
