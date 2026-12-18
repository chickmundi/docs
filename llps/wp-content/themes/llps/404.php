<?php
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/page-hero', null, array( 'title' => __( 'Page not found', 'llps' ), 'kicker' => '404', 'lead' => __( 'The page you\'re looking for has moved or no longer exists.', 'llps' ) ) );
?>
<section class="section section--tight"><div class="wrap">
	<div class="card-grid card-grid--3"><?php foreach ( array_slice( llps_services(), 0, 6 ) as $s ) { get_template_part( 'template-parts/service-card', null, array( 'post' => $s ) ); } ?></div>
	<p class="center"><a class="btn btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'llps' ); ?></a></p>
</div></section>
<?php get_footer(); ?>
