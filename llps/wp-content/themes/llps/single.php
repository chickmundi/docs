<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$cat = get_the_category();
	get_template_part( 'template-parts/page-hero', null, array( 'kicker' => get_the_date() . ( $cat ? ' · ' . $cat[0]->name : '' ) ) );
	?>
	<article class="section section--tight">
		<div class="wrap wrap--narrow">
			<?php if ( has_post_thumbnail() ) : ?><figure class="post-feature"><?php the_post_thumbnail( 'llps-hero', array( 'class' => 'is-hero' ) ); ?></figure><?php endif; ?>
			<div class="prose"><?php the_content(); ?></div>
			<aside class="post-cta">
				<h2><?php esc_html_e( 'Need a hand with your property?', 'llps' ); ?></h2>
				<p><?php esc_html_e( 'LLPS serves Sherwood Park, Edmonton and nearby communities.', 'llps' ); ?></p>
				<a class="btn btn--primary" href="<?php echo esc_url( llps_t_quote_url() ); ?>"><?php echo esc_html( llps_t_quote_label() ); ?></a>
			</aside>
			<nav class="post-nav"><?php previous_post_link( '%link', '&larr; %title' ); ?><?php next_post_link( '%link', '%title &rarr;' ); ?></nav>
		</div>
	</article>
<?php endwhile; get_footer();
