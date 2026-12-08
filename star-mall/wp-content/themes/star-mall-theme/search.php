<?php
/**
 * Site search (stores, offers, events, pages; see functions.php).
 */

defined( 'ABSPATH' ) || exit;

$smt_types = array(
	'sm_store'     => sm_t( 'Boutique', 'Store' ),
	'sm_promotion' => sm_t( 'Offre', 'Offer' ),
	'sm_event'     => sm_t( 'Événement', 'Event' ),
	'page'         => sm_t( 'Page', 'Page' ),
);
get_header();
?>
<main id="main">
	<div class="wrap wrap--narrow">
		<header class="page-head">
			<h1><?php echo esc_html( sprintf( sm_t( 'Résultats pour « %s »', 'Results for “%s”' ), get_search_query() ) ); ?></h1>
			<form class="search-box" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="sr-only" for="site-search"><?php sm_e( 'Rechercher', 'Search' ); ?></label>
				<?php echo smt_icon( 'search' ); // phpcs:ignore ?>
				<input id="site-search" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
				<button class="btn" type="submit"><?php sm_e( 'Rechercher', 'Search' ); ?></button>
			</form>
		</header>
		<div class="page-body">
			<?php if ( have_posts() ) : ?>
				<ul class="search-results">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<li><a href="<?php the_permalink(); ?>"><small><?php echo esc_html( $smt_types[ get_post_type() ] ?? '' ); ?></small><?php echo esc_html( sm_field( get_the_ID(), 'title' ) ); ?></a></li>
					<?php endwhile; ?>
				</ul>
				<?php the_posts_pagination(); ?>
			<?php else : ?>
				<p class="empty-line"><?php sm_e( 'Aucun résultat. Essayez un autre mot, ou parcourez l’annuaire des boutiques.', 'No results. Try another word, or browse the store directory.' ); ?> <a href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><?php sm_e( 'Voir les boutiques', 'See all stores' ); ?></a></p>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
