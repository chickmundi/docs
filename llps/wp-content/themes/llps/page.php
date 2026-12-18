<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-hero' );
	?>
	<section class="section section--tight"><div class="wrap wrap--narrow prose"><?php the_content(); ?></div></section>
<?php endwhile; get_footer();
