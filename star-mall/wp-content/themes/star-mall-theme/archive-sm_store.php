<?php
/**
 * Store directory: /stores/ and /stores/category/{slug}/.
 * Filters work without JavaScript (GET); the search box also filters live.
 */

use StarMall\Placements;
use StarMall\Stores;

defined( 'ABSPATH' ) || exit;

$smt_q      = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$smt_brand  = isset( $_GET['brand'] ) ? sanitize_title( wp_unslash( $_GET['brand'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$smt_letter = isset( $_GET['letter'] ) ? strtoupper( substr( sanitize_text_field( wp_unslash( $_GET['letter'] ) ), 0, 1 ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$smt_term   = is_tax( 'sm_store_cat' ) ? get_queried_object() : null;
$smt_cat    = $smt_term ? $smt_term->slug : ( isset( $_GET['cat'] ) ? sanitize_title( wp_unslash( $_GET['cat'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
$smt_filter = $smt_q || $smt_brand || $smt_letter || $smt_cat;

$smt_stores = Stores::query_public(
	array(
		'search'   => $smt_q,
		'category' => $smt_cat,
		'brand'    => $smt_brand,
		'letter'   => $smt_letter,
	)
);
$smt_all    = Stores::query_public();
$smt_letters = array();
foreach ( $smt_all as $p ) {
	$first = strtoupper( remove_accents( mb_substr( ltrim( $p->post_title, "'’ " ), 0, 1 ) ) );
	$smt_letters[ ctype_alpha( $first ) ? $first : '#' ] = true;
}
$smt_cats  = get_terms( array( 'taxonomy' => 'sm_store_cat', 'hide_empty' => true ) );
$smt_base  = home_url( '/stores/' );
$smt_title = $smt_term ? sm_term_name( $smt_term ) : sm_t( 'Boutiques', 'Stores' );
$smt_brand_term = $smt_brand ? get_term_by( 'slug', $smt_brand, 'sm_brand' ) : null;

get_header();
?>
<main id="main" class="directory">
	<div class="wrap">
		<header class="page-head">
			<?php smt_breadcrumbs( $smt_term ? array( array( sm_t( 'Boutiques', 'Stores' ), $smt_base ), array( $smt_title, '' ) ) : array( array( $smt_title, '' ) ) ); ?>
			<h1><?php echo esc_html( $smt_title ); ?></h1>
			<p class="lede"><?php sm_e( 'Trouvez une enseigne, un produit ou un service à STAR Mall.', 'Find a brand, a product or a service at STAR Mall.' ); ?></p>
		</header>

		<div class="directory-tools">
			<form class="search-box" role="search" method="get" action="<?php echo esc_url( $smt_term ? get_term_link( $smt_term ) : $smt_base ); ?>">
				<label class="sr-only" for="directory-search"><?php sm_e( 'Rechercher une boutique', 'Search for a store' ); ?></label>
				<?php echo smt_icon( 'search' ); // phpcs:ignore ?>
				<input id="directory-search" name="q" type="search" value="<?php echo esc_attr( $smt_q ); ?>" placeholder="<?php echo esc_attr( sm_t( 'Nom, catégorie, marque…', 'Name, category, brand…' ) ); ?>" autocomplete="off">
				<button class="btn" type="submit"><?php sm_e( 'Rechercher', 'Search' ); ?></button>
			</form>
			<nav aria-label="<?php echo esc_attr( sm_t( 'Index alphabétique', 'A–Z index' ) ); ?>">
				<ul class="alpha">
					<?php foreach ( array_merge( range( 'A', 'Z' ), array( '#' ) ) as $l ) : ?>
						<li>
							<?php if ( isset( $smt_letters[ $l ] ) ) : ?>
								<a href="<?php echo esc_url( add_query_arg( 'letter', rawurlencode( $l ), $smt_base ) ); ?>"<?php echo $smt_letter === $l ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $l ); ?></a>
							<?php else : ?>
								<span aria-hidden="true"><?php echo esc_html( $l ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		</div>

		<?php if ( $smt_cats && ! is_wp_error( $smt_cats ) ) : ?>
			<nav aria-label="<?php echo esc_attr( sm_t( 'Catégories', 'Categories' ) ); ?>">
				<ul class="chips">
					<li><a class="chip" href="<?php echo esc_url( $smt_base ); ?>"<?php echo $smt_filter ? '' : ' aria-current="page"'; ?>><?php sm_e( 'Toutes', 'All' ); ?> <span><?php echo count( $smt_all ); ?></span></a></li>
					<?php foreach ( $smt_cats as $t ) : ?>
						<li><a class="chip" href="<?php echo esc_url( get_term_link( $t ) ); ?>"<?php echo $smt_cat === $t->slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html( sm_term_name( $t ) ); ?> <span><?php echo (int) $t->count; ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<?php if ( $smt_brand_term || $smt_letter || $smt_q ) : ?>
			<p class="results-count">
				<?php
				if ( $smt_brand_term ) {
					echo esc_html( sprintf( sm_t( 'Marque : %s', 'Brand: %s' ), $smt_brand_term->name ) ) . ' · ';
				}
				if ( $smt_letter ) {
					echo esc_html( sprintf( sm_t( 'Lettre %s', 'Letter %s' ), $smt_letter ) ) . ' · ';
				}
				?>
				<a href="<?php echo esc_url( $smt_base ); ?>"><?php sm_e( 'Effacer les filtres', 'Clear filters' ); ?></a>
			</p>
		<?php endif; ?>

		<?php
		if ( $smt_term && ! $smt_q && ! $smt_letter && ! $smt_brand ) :
			$smt_placed = array_values( array_filter( Placements::active_ids( 'category', 'store', (int) $smt_term->term_id ), static fn( $id ) => 'publish' === get_post_status( $id ) ) );
			if ( $smt_placed ) :
				?>
			<section class="directory-featured" aria-labelledby="featured-title">
				<h2 id="featured-title"><?php sm_e( 'À la une dans cette catégorie', 'Featured in this category' ); ?></h2>
				<div class="store-grid">
					<?php foreach ( $smt_placed as $id ) { smt_store_tile( Stores::card( $id ) ); } ?>
				</div>
			</section>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		if ( ! $smt_filter ) :
			$smt_featured = Stores::query_public( array( 'featured' => true ) );
			if ( $smt_featured ) :
				?>
			<section class="directory-featured" aria-labelledby="featured-title">
				<h2 id="featured-title"><?php sm_e( 'À la une', 'Featured' ); ?></h2>
				<div class="store-grid">
					<?php foreach ( $smt_featured as $p ) { smt_store_tile( Stores::card( $p ) ); } ?>
				</div>
			</section>
			<?php endif; ?>
		<?php endif; ?>

		<section class="directory-all section" style="padding-top:0" aria-labelledby="all-title">
			<h2 id="all-title"><?php echo $smt_filter ? esc_html( sm_t( 'Résultats', 'Results' ) ) : esc_html( sm_t( 'Toutes les boutiques de A à Z', 'All stores A–Z' ) ); ?></h2>
			<p class="results-count" aria-live="polite" data-results-count data-one="<?php echo esc_attr( sm_t( '%d boutique', '%d store' ) ); ?>" data-many="<?php echo esc_attr( sm_t( '%d boutiques', '%d stores' ) ); ?>">
				<?php echo esc_html( sprintf( 1 === count( $smt_stores ) ? sm_t( '%d boutique', '%d store' ) : sm_t( '%d boutiques', '%d stores' ), count( $smt_stores ) ) ); ?>
			</p>
			<div class="store-grid" data-directory>
				<?php
				foreach ( $smt_stores as $p ) :
					$c      = Stores::card( $p );
					$brands = wp_get_post_terms( $p->ID, 'sm_brand', array( 'fields' => 'names' ) );
					$kw     = $c['category'] . ' ' . ( is_array( $brands ) ? implode( ' ', $brands ) : '' ) . ' ' . $c['excerpt'];
					?>
					<div class="store-grid__item" data-name="<?php echo esc_attr( $c['name'] ); ?>" data-keywords="<?php echo esc_attr( $kw ); ?>">
						<?php smt_store_tile( $c ); ?>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="empty-line" data-directory-empty<?php echo $smt_stores ? ' hidden' : ''; ?>>
				<?php sm_e( 'Aucune boutique ne correspond à cette recherche. Essayez un autre mot ou parcourez les catégories.', 'No store matches this search. Try another word or browse the categories.' ); ?>
			</p>
		</section>
	</div>
</main>
<?php
get_footer();
