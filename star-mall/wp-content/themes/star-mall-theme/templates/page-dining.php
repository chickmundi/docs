<?php
/**
 * Template Name: Restaurants & cafés / Dining
 */

use StarMall\Promotions;
use StarMall\Stores;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
$smt_cats   = array( 'restaurants', 'coffee-desserts' );
$smt_stores = array();
foreach ( $smt_cats as $cat ) {
	foreach ( Stores::query_public( array( 'category' => $cat ) ) as $p ) {
		$smt_stores[ $p->ID ] = $p;
	}
}
$smt_promos = array();
foreach ( $smt_stores as $id => $p ) {
	$smt_promos = array_merge( $smt_promos, Promotions::active( array( 'store_id' => $id ) ) );
}
$smt_body = sm_field( get_the_ID(), 'content' );
?>
<main id="main">
	<section class="section section--ink" style="padding-bottom:clamp(2.5rem,5vw,4rem)">
		<div class="wrap">
			<?php smt_breadcrumbs( array( array( smt_page_title(), '' ) ) ); ?>
			<h1 class="t-display-s" style="max-width:18ch"><?php sm_e( 'Restaurants, cafés et douceurs', 'Restaurants, cafés and treats' ); ?></h1>
			<p class="lede"><?php sm_e( 'Les adresses où faire une pause pendant votre visite.', 'Where to take a break during your visit.' ); ?></p>
			<?php if ( '' !== trim( wp_strip_all_tags( $smt_body ) ) ) : ?>
				<div class="prose" style="color:rgba(255,255,255,.85)"><?php echo wp_kses_post( apply_filters( 'the_content', $smt_body ) ); ?></div>
			<?php endif; ?>
			<ul class="dining-list" style="margin-top:2rem">
				<?php
				foreach ( $smt_stores as $p ) :
					$c = Stores::card( $p );
					?>
					<li><a href="<?php echo esc_url( $c['url'] ); ?>"><span class="dining-list__name"><?php echo esc_html( $c['name'] ); ?></span><span class="dining-list__cat"><?php echo esc_html( $c['category'] ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php if ( $smt_promos ) : ?>
		<section class="section section--stone">
			<div class="wrap">
				<?php smt_section_head( sm_t( 'Offres gourmandes en cours', 'Current food offers' ) ); ?>
				<div class="promo-grid">
					<?php foreach ( $smt_promos as $p ) { smt_promo_card( Promotions::card( $p ) ); } ?>
				</div>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
