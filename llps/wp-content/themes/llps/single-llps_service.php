<?php
/** Individual service landing page. */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$id       = get_the_ID();
	$includes = llps_t_pairs( llps_t_meta( 'includes' ) );
	$benefits = llps_t_lines( llps_t_meta( 'benefits' ) );
	$ptypes   = llps_t_lines( llps_t_meta( 'property_types' ) );
	$process  = llps_t_pairs( llps_t_meta( 'process' ) );
	$group    = (string) llps_t_meta( 'quote_group' );
	$faq      = (string) llps_t_meta( 'faq_topic' );
	$gal      = (string) llps_t_meta( 'project_cat' );
	$related  = array_filter( array_map( static fn( $s ) => get_page_by_path( trim( $s ), OBJECT, 'llps_service' ), explode( ',', (string) llps_t_meta( 'related' ) ) ) );
	$projects = $gal ? llps_projects( $gal, 6 ) : array();
	?>
	<section class="hero hero--service" aria-labelledby="svc-title">
		<div class="hero__media"><?php echo llps_image( get_post_thumbnail_id(), 'llps-hero', array( 'class' => 'hero__img is-hero', 'alt' => '', 'sizes' => '100vw' ), get_the_title() ); // phpcs:ignore ?></div>
		<div class="wrap hero__inner">
			<?php llps_breadcrumb_html(); ?>
			<p class="eyebrow eyebrow--light"><?php echo esc_html( llps_t_meta( 'hero_kicker' ) ?: get_the_title() ); ?></p>
			<h1 id="svc-title" class="hero__title"><span class="hero__service-name"><?php the_title(); ?></span> <?php echo esc_html( llps_t_meta( 'hero_heading' ) ); ?></h1>
			<p class="hero__text"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<div class="hero__actions">
				<a class="btn btn--sand btn--lg" href="<?php echo esc_url( llps_t_quote_url( $group ) ); ?>"><?php echo esc_html( llps_t_quote_label() ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a>
				<a class="btn btn--outline-light btn--lg" href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone' ) ); ?></a>
			</div>
		</div>
	</section>

	<section class="section">
		<div class="wrap svc-layout">
			<article class="prose reveal">
				<?php the_content(); ?>
			</article>
			<aside class="svc-aside">
				<div class="svc-aside__card">
					<h2><?php esc_html_e( 'Get a quote', 'llps' ); ?></h2>
					<p><?php esc_html_e( 'Tell us about your property and send photos. We\'ll review the details and get back to you.', 'llps' ); ?></p>
					<a class="btn btn--primary btn--block" href="<?php echo esc_url( llps_t_quote_url( $group ) ); ?>"><?php echo esc_html( llps_t_quote_label() ); ?></a>
					<a class="btn btn--ghost btn--block" href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone' ) ); ?></a>
					<?php if ( $ptypes ) : ?>
						<h3><?php esc_html_e( 'Properties we serve', 'llps' ); ?></h3>
						<ul class="checklist checklist--sm"><?php foreach ( $ptypes as $t ) : ?><li><?php echo llps_icon( 'check' ); // phpcs:ignore ?> <?php echo esc_html( $t ); ?></li><?php endforeach; ?></ul>
					<?php endif; ?>
				</div>
			</aside>
		</div>
	</section>

	<?php
	$llps_est = 'snow-removal' === get_post_field( 'post_name' ) ? do_shortcode( '[llps_snow_estimate]' ) : '';
	if ( $llps_est ) :
		?>
		<section class="section section--est" id="estimate"><div class="wrap reveal"><?php echo $llps_est; // phpcs:ignore ?></div></section>
	<?php endif; ?>

	<?php if ( $includes ) : ?>
	<section class="section section--bone">
		<div class="wrap">
			<div class="section-head reveal"><p class="eyebrow"><?php esc_html_e( 'What\'s included', 'llps' ); ?></p><h2 class="section-title"><?php echo esc_html( sprintf( __( '%s, done properly', 'llps' ), get_the_title() ) ); ?></h2></div>
			<div class="include-grid">
				<?php foreach ( $includes as $inc ) : ?>
					<div class="include reveal"><?php echo llps_icon( 'check' ); // phpcs:ignore ?><h3><?php echo esc_html( $inc[0] ); ?></h3><p><?php echo esc_html( $inc[1] ); ?></p></div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $benefits || $process ) : ?>
	<section class="section">
		<div class="wrap split">
			<?php if ( $benefits ) : ?>
			<div class="reveal">
				<p class="eyebrow"><?php esc_html_e( 'Why it matters', 'llps' ); ?></p>
				<h2 class="section-title"><?php esc_html_e( 'The benefits', 'llps' ); ?></h2>
				<ul class="checklist"><?php foreach ( $benefits as $b ) : ?><li><?php echo llps_icon( 'check' ); // phpcs:ignore ?> <?php echo esc_html( $b ); ?></li><?php endforeach; ?></ul>
			</div>
			<?php endif; ?>
			<?php if ( $process ) : ?>
			<div class="reveal">
				<p class="eyebrow"><?php esc_html_e( 'How it works', 'llps' ); ?></p>
				<h2 class="section-title"><?php esc_html_e( 'Our process', 'llps' ); ?></h2>
				<ol class="process">
					<?php foreach ( $process as $step ) : ?><li><h3><?php echo esc_html( $step[0] ); ?></h3><p><?php echo esc_html( $step[1] ); ?></p></li><?php endforeach; ?>
				</ol>
			</div>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $projects ) : ?>
	<section class="section section--bone">
		<div class="wrap">
			<div class="section-head section-head--split reveal"><div><p class="eyebrow"><?php esc_html_e( 'Our work', 'llps' ); ?></p><h2 class="section-title"><?php esc_html_e( 'Project photos', 'llps' ); ?></h2></div><a class="btn btn--ghost" href="<?php echo esc_url( (string) get_post_type_archive_link( 'llps_project' ) . '#' . $gal ); ?>"><?php esc_html_e( 'Full gallery', 'llps' ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a></div>
			<div class="gallery-grid" data-lightbox-group>
				<?php foreach ( $projects as $p ) : $img = get_post_thumbnail_id( $p ); if ( ! $img ) { continue; } ?>
					<a class="gallery-item reveal" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $img, 'full' ) ); ?>" data-lightbox data-caption="<?php echo esc_attr( get_the_title( $p ) ); ?>"><?php echo wp_get_attachment_image( $img, 'llps-card', false, array( 'alt' => get_the_title( $p ) ) ); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<section class="section">
		<div class="wrap split split--faq">
			<div class="reveal">
				<p class="eyebrow"><?php esc_html_e( 'Local service', 'llps' ); ?></p>
				<h2 class="section-title"><?php echo esc_html( sprintf( __( '%s near you', 'llps' ), get_the_title() ) ); ?></h2>
				<p><?php echo esc_html( llps_t_meta( 'local_seo' ) ); ?></p>
				<ul class="area-pills area-pills--compact">
					<?php foreach ( llps_t_areas() as $a ) : ?><li><a href="<?php echo esc_url( home_url( '/service-areas/#' . sanitize_title( $a ) ) ); ?>"><?php echo llps_icon( 'pin' ); // phpcs:ignore ?> <?php echo esc_html( $a ); ?></a></li><?php endforeach; ?>
				</ul>
			</div>
			<div class="reveal"><?php if ( $faq ) { llps_render_faqs( llps_faqs( $faq, 6 ), __( 'Questions', 'llps' ) ); } ?></div>
		</div>
	</section>

	<?php if ( $related ) : ?>
	<section class="section section--bone">
		<div class="wrap">
			<div class="section-head reveal"><p class="eyebrow"><?php esc_html_e( 'Related services', 'llps' ); ?></p><h2 class="section-title"><?php esc_html_e( 'Customers also book', 'llps' ); ?></h2></div>
			<div class="card-grid card-grid--3"><?php foreach ( $related as $r ) { get_template_part( 'template-parts/service-card', null, array( 'post' => $r ) ); } ?></div>
		</div>
	</section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/cta', null, array( 'title' => sprintf( __( 'Ready to book %s?', 'llps' ), strtolower( get_the_title() ) ), 'group' => $group ) ); ?>
	<?php
endwhile;
get_footer();
