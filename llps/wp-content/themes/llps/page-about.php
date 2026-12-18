<?php
/**
 * Template Name: About LLPS
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$img = get_post_thumbnail_id() ?: (int) get_theme_mod( 'llps_intro_image' ) ?: (int) get_theme_mod( 'llps_hero_image' );
	?>
	<section class="hero hero--about" aria-labelledby="about-title">
		<div class="hero__media"><?php echo llps_image( $img, 'llps-hero', array( 'class' => 'hero__img is-hero', 'alt' => '' ) ); // phpcs:ignore ?></div>
		<div class="wrap hero__inner">
			<?php llps_breadcrumb_html(); ?>
			<p class="eyebrow eyebrow--light"><?php esc_html_e( 'Family-owned · Sherwood Park, Alberta', 'llps' ); ?></p>
			<h1 id="about-title" class="hero__title"><?php esc_html_e( 'Rooted in our community. Built on consistent work.', 'llps' ); ?></h1>
		</div>
	</section>
	<section class="section">
		<div class="wrap split split--about">
			<div class="prose reveal"><?php the_content(); ?></div>
			<aside class="values reveal">
				<h2 class="section-title"><?php esc_html_e( 'Our values', 'llps' ); ?></h2>
				<?php
				$values = array(
					array( 'check', __( 'Consistent details', 'llps' ), __( 'The small things done right, every visit.', 'llps' ) ),
					array( 'chat', __( 'Customer service', 'llps' ), __( 'Clear, transparent communication and fair pricing.', 'llps' ) ),
					array( 'leaf', __( 'Great results', 'llps' ), __( 'Pride in our work and a goal to exceed expectations.', 'llps' ) ),
					array( 'family', __( 'Community first', 'llps' ), __( 'A local, family-owned business serving our neighbours.', 'llps' ) ),
					array( 'shield', __( 'Done properly', 'llps' ), __( 'Licensed applicators, permits pulled, inspections coordinated.', 'llps' ) ),
				);
				foreach ( $values as $v ) :
					?>
					<div class="value"><?php echo llps_icon( $v[0] ); // phpcs:ignore ?><div><h3><?php echo esc_html( $v[1] ); ?></h3><p><?php echo esc_html( $v[2] ); ?></p></div></div>
				<?php endforeach; ?>
			</aside>
		</div>
	</section>
	<section class="section section--bone">
		<div class="wrap">
			<div class="section-head reveal"><p class="eyebrow"><?php esc_html_e( 'Our team', 'llps' ); ?></p><h2 class="section-title"><?php esc_html_e( 'Who you\'ll be working with', 'llps' ); ?></h2></div>
			<div class="team-grid">
				<?php
				$team = apply_filters(
					'llps_team',
					array(
						array( 'Tanner', __( 'Operations Manager', 'llps' ), 'tanner@llps.ca', llps_t( 'phone' ) ),
						array( 'Trudy', __( 'Bookkeeper', 'llps' ), 'trudy@llps.ca', llps_t( 'phone_alt' ) ),
						array( __( 'Property Services', 'llps' ), __( 'Account Manager', 'llps' ), llps_t( 'email_office' ), '' ),
						array( __( 'Construction & Landscaping', 'llps' ), __( 'Sales Manager', 'llps' ), llps_t( 'email_sales' ), '' ),
					)
				);
				foreach ( $team as $m ) :
					?>
					<div class="team-card reveal">
						<span class="team-card__avatar" aria-hidden="true"><?php echo esc_html( mb_substr( $m[0], 0, 1 ) ); ?></span>
						<h3><?php echo esc_html( $m[0] ); ?></h3>
						<p class="team-card__role"><?php echo esc_html( $m[1] ); ?></p>
						<?php if ( $m[2] ) : ?><a href="<?php echo esc_url( 'mailto:' . $m[2] ); ?>"><?php echo esc_html( $m[2] ); ?></a><?php endif; ?>
						<?php if ( $m[3] ) : ?><a href="<?php echo esc_url( function_exists( 'llps_tel' ) ? llps_tel( $m[3] ) : 'tel:' . $m[3] ); ?>"><?php echo esc_html( $m[3] ); ?></a><?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php get_template_part( 'template-parts/cta', null, array( 'title' => __( 'Let\'s talk about your property', 'llps' ) ) ); ?>
<?php endwhile; get_footer();
