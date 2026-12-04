<?php
/**
 * Fallback template (blog index, archives).
 */
get_header();
if ( is_home() ) {
	$title = get_the_title( get_option( 'page_for_posts' ) );
	$title = $title ? $title : mpej_t( 'blog_title' );
	mpej_page_hero( mpej_t( 'blog_title' ), mpej_t( 'blog_sub' ), mpej_setting( 'short_name', 'MPEJ' ) );
} elseif ( is_search() ) {
	mpej_page_hero( mpej_t( 'search_results' ) . ' « ' . get_search_query() . ' »', '', mpej_t( 'search' ) );
} else {
	mpej_page_hero( wp_strip_all_tags( get_the_archive_title() ), wp_strip_all_tags( get_the_archive_description() ), mpej_t( 'blog' ) );
}
?>
<div class="section">
	<div class="container">
		<?php if ( is_home() || is_category() ) : ?>
			<nav class="chips" aria-label="Catégories">
				<a href="<?php echo esc_url( mpej_page_url( 'blog' ) ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>><?php mpej_e( 'all_posts' ); ?></a>
				<?php
				foreach ( get_categories( array( 'hide_empty' => true ) ) as $c ) {
					echo '<a href="' . esc_url( get_category_link( $c ) ) . '"' . ( is_category( $c->term_id ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $c->name ) . '</a>';
				}
				?>
			</nav>
		<?php endif; ?>
		<?php if ( is_search() ) : ?>
			<form class="search-bar" role="search" action="<?php echo esc_url( mpej_home_url() ); ?>">
				<label class="screen-reader-text" for="s"><?php mpej_e( 'search' ); ?></label>
				<input id="s" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
				<button class="btn btn--fire" type="submit"><?php echo mpej_icon( 'search' ); // phpcs:ignore ?><?php mpej_e( 'search' ); ?></button>
			</form>
		<?php endif; ?>
		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card', 'mpej_sermon' === get_post_type() ? 'sermon' : 'post' );
				endwhile;
				?>
			</div>
			<?php mpej_pagination(); ?>
		<?php else : ?>
			<p class="empty"><?php mpej_e( is_search() ? 'no_results' : 'no_posts' ); ?></p>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
