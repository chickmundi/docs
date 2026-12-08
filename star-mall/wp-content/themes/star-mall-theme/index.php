<?php
/**
 * Fallback listing.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<div class="wrap wrap--narrow">
		<header class="page-head"><h1><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ? get_the_archive_title() : get_bloginfo( 'name' ) ) ); ?></h1></header>
		<div class="page-body">
			<?php if ( have_posts() ) : ?>
				<ul class="search-results">
					<?php while ( have_posts() ) : the_post(); ?>
						<li><a href="<?php the_permalink(); ?>"><?php echo esc_html( sm_field( get_the_ID(), 'title' ) ); ?></a></li>
					<?php endwhile; ?>
				</ul>
				<?php the_posts_pagination(); ?>
			<?php else : ?>
				<p class="empty-line"><?php sm_e( 'Rien à afficher ici.', 'Nothing to show here.' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
