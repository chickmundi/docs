<?php
/** Blog / resources listing and generic fallback. */
defined( 'ABSPATH' ) || exit;
get_header();
$title = is_home() ? get_the_title( (int) get_option( 'page_for_posts' ) ) : ( is_search() ? sprintf( __( 'Search results for “%s”', 'llps' ), get_search_query() ) : wp_strip_all_tags( get_the_archive_title() ) );
get_template_part( 'template-parts/page-hero', null, array( 'title' => $title ?: __( 'Resources', 'llps' ), 'kicker' => __( 'Tips & news', 'llps' ), 'lead' => is_home() ? __( 'Seasonal advice on lawns, landscaping and snow from the LLPS team.', 'llps' ) : '' ) );
$cats = get_categories( array( 'hide_empty' => true ) );
?>
<section class="section section--tight">
	<div class="wrap">
		<?php if ( $cats && ( is_home() || is_category() ) ) : ?>
			<nav class="filter-bar filter-bar--links" aria-label="<?php esc_attr_e( 'Categories', 'llps' ); ?>">
				<a href="<?php echo esc_url( get_permalink( (int) get_option( 'page_for_posts' ) ) ); ?>" <?php echo is_home() ? 'class="is-active" aria-current="page"' : ''; ?>><?php esc_html_e( 'All', 'llps' ); ?></a>
				<?php foreach ( $cats as $c ) : ?><a href="<?php echo esc_url( get_category_link( $c ) ); ?>" <?php echo is_category( $c->term_id ) ? 'class="is-active" aria-current="page"' : ''; ?>><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<?php if ( have_posts() ) : ?>
			<div class="post-grid"><?php while ( have_posts() ) { the_post(); get_template_part( 'template-parts/post-card' ); } ?></div>
			<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
		<?php else : ?>
			<p class="empty-note"><?php esc_html_e( 'No articles yet. Check back soon for seasonal tips.', 'llps' ); ?></p>
		<?php endif; ?>
	</div>
</section>
<?php get_template_part( 'template-parts/cta' ); ?>
<?php get_footer(); ?>
