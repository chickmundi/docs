<?php
/**
 * Homepage. Every section is driven by structured content so staff can
 * update it without touching code. Sections without real content (projects,
 * before/after, testimonials) hide themselves rather than show placeholders.
 */

defined( 'ABSPATH' ) || exit;
get_header();

$season    = llps_season_data();
$hero_id   = $season['image'];
$intro_id  = (int) get_theme_mod( 'llps_intro_image' );
$cats      = get_terms( array( 'taxonomy' => 'llps_service_cat', 'hide_empty' => true, 'orderby' => 'term_id', 'order' => 'ASC' ) );
$featured  = array_filter( array_map( static fn( $slug ) => get_page_by_path( $slug, OBJECT, 'llps_service' ), $season['featured'] ) );
$projects  = llps_projects( '', 8 );
$ba        = llps_projects( '', 3, true );
$reviews   = llps_testimonials( 6 );
$faqs      = llps_faqs( 'general', 6 );
$cat_icons = array( 'lawn-property' => 'mower', 'snow-ice' => 'snow', 'landscaping' => 'stone', 'construction' => 'hammer' );
?>

<section class="hero hero--<?php echo esc_attr( $season['key'] ); ?>" aria-labelledby="hero-title" data-season="<?php echo esc_attr( $season['key'] ); ?>">
	<div class="hero__media">
		<?php echo llps_image( $hero_id, 'llps-hero', array( 'class' => 'hero__img is-hero', 'alt' => '', 'sizes' => '100vw' ) ); // phpcs:ignore ?>
	</div>
	<?php if ( in_array( $season['key'], array( 'winter', 'fall' ), true ) ) : ?>
		<span class="hero__particles hero__particles--<?php echo esc_attr( $season['key'] ); ?>" aria-hidden="true"><?php echo str_repeat( '<i></i>', 14 ); // phpcs:ignore ?></span>
	<?php endif; ?>
	<div class="wrap hero__inner">
		<?php if ( 'summer' === $season['key'] ) : ?>
			<p class="eyebrow eyebrow--light hero__kicker"><?php echo esc_html( get_theme_mod( 'llps_hero_kicker', 'Sherwood Park · Edmonton · Surrounding communities' ) ); ?></p>
		<?php else : ?>
			<a class="hero__kicker hero__season hero__season--<?php echo esc_attr( $season['key'] ); ?>" href="<?php echo esc_url( $season['url'] ); ?>"><span class="hero__season-icon"><?php echo llps_icon( $season['icon'] ); // phpcs:ignore ?></span><span><?php echo esc_html( $season['topbar'] ); ?></span><?php echo llps_icon( 'chevron' ); // phpcs:ignore ?></a>
		<?php endif; ?>
		<h1 id="hero-title" class="hero__title"><?php echo esc_html( $season['title'] ); ?></h1>
		<p class="hero__text"><?php echo esc_html( $season['text'] ); ?></p>
		<div class="hero__actions">
			<a class="btn btn--sand btn--lg btn--arrow" href="<?php echo esc_url( $season['cta'] ? $season['quote'] : llps_t_quote_url() ); ?>"><?php echo esc_html( $season['cta'] ?: llps_t_quote_label() ); ?> <span class="btn__arrow"><?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></span></a>
			<a class="btn btn--outline-light btn--lg" href="<?php echo esc_url( 'summer' === $season['key'] ? home_url( '/services/' ) : $season['url'] ); ?>"><?php echo esc_html( array( 'winter' => __( 'See snow removal plans', 'llps' ), 'spring' => __( 'See spring packages', 'llps' ), 'fall' => __( 'See fall clean-ups', 'llps' ) )[ $season['key'] ] ?? __( 'Explore Our Services', 'llps' ) ); ?></a>
		</div>
		<div class="hero__proof">
			<?php echo llps_rating_badge( 'rating-badge--hero' ); // phpcs:ignore ?>
			<a class="hero__phone" href="<?php echo esc_url( llps_t_tel() ); ?>"><span class="hero__phone-icon"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?></span><span><small><?php esc_html_e( 'Prefer to talk?', 'llps' ); ?></small><?php echo esc_html( llps_t( 'phone' ) ); ?></span></a>
		</div>
	</div>
	<span class="hero__scroll" aria-hidden="true"></span>
</section>

<section class="trust" aria-label="<?php esc_attr_e( 'Why customers trust LLPS', 'llps' ); ?>">
	<ul class="wrap trust__list">
		<li><?php echo llps_icon( 'family' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Family-owned', 'llps' ); ?></strong><?php esc_html_e( 'Based in Sherwood Park', 'llps' ); ?></span></li>
		<li><?php echo llps_icon( 'shield' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Licensed applicators', 'llps' ); ?></strong><?php esc_html_e( 'Alberta pesticide & herbicide', 'llps' ); ?></span></li>
		<li><?php echo llps_icon( 'snow' ); // phpcs:ignore ?><span><strong><?php esc_html_e( '24-hour snow guarantee', 'llps' ); ?></strong><?php esc_html_e( 'Or your next clearing is free', 'llps' ); ?></span></li>
		<li><?php echo llps_icon( 'doc' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Permits handled', 'llps' ); ?></strong><?php esc_html_e( 'Pulled whenever work requires it', 'llps' ); ?></span></li>
		<?php if ( 'yes' === llps_t( 'free_quotes', 'yes' ) ) : ?>
			<li><?php echo llps_icon( 'check' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Free quotes', 'llps' ); ?></strong><?php esc_html_e( 'On any work you need', 'llps' ); ?></span></li>
		<?php endif; ?>
	</ul>
</section>

<?php
$marquee = array( array( 'mower', __( 'Lawn care', 'llps' ) ), array( 'snow', __( 'Snow removal', 'llps' ) ), array( 'sprout', __( 'Landscaping', 'llps' ) ), array( 'stone', __( 'Hardscaping', 'llps' ) ), array( 'hammer', __( 'Concrete', 'llps' ) ), array( 'loader', __( 'Skid steer', 'llps' ) ), array( 'home', __( 'Decks & fences', 'llps' ) ), array( 'leaf', __( 'Seasonal clean-ups', 'llps' ) ) );
?>
<div class="marquee" aria-hidden="true">
	<div class="marquee__track">
		<?php for ( $g = 0; $g < 2; $g++ ) : ?>
			<div class="marquee__group">
				<?php foreach ( $marquee as $m ) : ?>
					<span class="marquee__item"><?php echo llps_icon( $m[0] ); // phpcs:ignore ?><?php echo esc_html( $m[1] ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endfor; ?>
	</div>
</div>

<?php
$intro_img  = $intro_id ?: $hero_id;
$second_img = 0;
foreach ( $projects as $p ) {
	$tid = (int) get_post_thumbnail_id( $p );
	if ( $tid && $tid !== $intro_img && $tid !== $hero_id ) {
		$second_img = $tid;
		break;
	}
}
?>
<section class="section intro" aria-labelledby="intro-title">
	<div class="wrap intro__grid">
		<div class="intro__media reveal<?php echo $second_img ? ' has-second' : ''; ?>">
			<div class="intro__main img-reveal"><?php echo llps_image( $intro_img, 'llps-tall', array( 'class' => 'intro__img', 'alt' => '' ) ); // phpcs:ignore ?></div>
			<?php if ( $second_img ) : ?>
				<div class="intro__second"><?php echo llps_image( $second_img, 'medium_large', array( 'class' => 'intro__img2', 'alt' => '' ) ); // phpcs:ignore ?></div>
			<?php endif; ?>
			<div class="intro__seal" aria-hidden="true">
				<svg viewBox="0 0 120 120"><defs><path id="seal-path" d="M60 60m-46 0a46 46 0 1 1 92 0a46 46 0 1 1-92 0"/></defs><text><textPath href="#seal-path" textLength="286" lengthAdjust="spacing"><?php esc_html_e( 'Family-owned · Sherwood Park ·', 'llps' ); ?></textPath></text></svg>
				<span class="intro__seal-icon"><?php echo llps_icon( 'leaf' ); // phpcs:ignore ?></span>
			</div>
			<div class="intro__stat">
				<span class="intro__stat-icon"><?php echo llps_icon( 'snow' ); // phpcs:ignore ?></span>
				<span><strong>24h</strong><?php esc_html_e( 'Snow clearing guarantee, or the next clearing is free', 'llps' ); ?></span>
			</div>
		</div>
		<div class="intro__copy reveal">
			<p class="eyebrow eyebrow--leaf"><?php echo llps_icon( 'leaf' ); // phpcs:ignore ?><?php esc_html_e( 'About LLPS', 'llps' ); ?></p>
			<h2 id="intro-title" class="display"><?php echo esc_html( get_theme_mod( 'llps_intro_title', 'Consistent details. Real customer service. Great results.' ) ); ?></h2>
			<p class="lead"><?php esc_html_e( 'Labrecque Landscaping & Property Services is a family-owned company that has grown from lawn care and snow removal into full landscaping, hardscaping, concrete and carpentry. We treat every property like it belongs to a neighbour, because here, it usually does.', 'llps' ); ?></p>
			<div class="feature-card">
				<div class="feature-card__item">
					<span class="feature-card__icon"><?php echo llps_icon( 'sprout' ); // phpcs:ignore ?></span>
					<div><h3><?php esc_html_e( 'Year-round care', 'llps' ); ?></h3><p><?php esc_html_e( 'Lawns in summer, snow in winter, from one local team.', 'llps' ); ?></p></div>
				</div>
				<div class="feature-card__item">
					<span class="feature-card__icon"><?php echo llps_icon( 'home' ); // phpcs:ignore ?></span>
					<div><h3><?php esc_html_e( 'Every kind of property', 'llps' ); ?></h3><p><?php esc_html_e( 'Homes, acreages and commercial lots, with trusted partner trades.', 'llps' ); ?></p></div>
				</div>
			</div>
			<div class="intro__actions">
				<a class="btn btn--primary btn--arrow" href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'Our story', 'llps' ); ?> <span class="btn__arrow"><?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></span></a>
				<a class="ask-expert" href="<?php echo esc_url( llps_t_tel() ); ?>"><span class="ask-expert__icon"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?></span><span><small><?php esc_html_e( 'Ask an expert', 'llps' ); ?></small><?php echo esc_html( llps_t( 'phone' ) ); ?></span></a>
			</div>
		</div>
	</div>
</section>

<?php
$llps_est = in_array( $season['key'], array( 'winter', 'fall' ), true ) ? do_shortcode( '[llps_snow_estimate title="' . esc_attr__( 'What will snow removal cost this winter?', 'llps' ) . '"]' ) : '';
if ( $llps_est ) :
	?>
<section class="section section--est" id="estimate" aria-label="<?php esc_attr_e( 'Instant snow removal estimate', 'llps' ); ?>"><div class="wrap reveal"><?php echo $llps_est; // phpcs:ignore ?></div></section>
<?php endif; ?>

<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
<section class="section section--bone categories" aria-labelledby="cats-title">
	<div class="wrap">
		<div class="section-head reveal">
			<p class="eyebrow"><?php esc_html_e( 'What we do', 'llps' ); ?></p>
			<h2 id="cats-title" class="section-title"><?php esc_html_e( 'Everything your property needs, in every season', 'llps' ); ?></h2>
		</div>
		<div class="cat-grid">
			<?php foreach ( $cats as $cat ) : ?>
				<div class="cat-card reveal">
					<span class="cat-card__icon"><?php echo llps_icon( $cat_icons[ $cat->slug ] ?? 'leaf' ); // phpcs:ignore ?></span>
					<h3><?php echo esc_html( $cat->name ); ?></h3>
					<ul>
						<?php foreach ( llps_services( $cat->slug ) as $s ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><?php echo esc_html( $s->post_title ); ?> <?php echo llps_icon( 'chevron' ); // phpcs:ignore ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php if ( $featured ) : ?>
<section class="section featured" aria-labelledby="featured-title">
	<div class="wrap">
		<div class="section-head section-head--split reveal">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'Featured services', 'llps' ); ?></p>
				<h2 id="featured-title" class="section-title"><?php esc_html_e( 'Most requested by our customers', 'llps' ); ?></h2>
			</div>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php esc_html_e( 'All services', 'llps' ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="card-grid card-grid--3">
			<?php foreach ( $featured as $s ) { get_template_part( 'template-parts/service-card', null, array( 'post' => $s ) ); } ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section section--forest why" aria-labelledby="why-title">
	<div class="wrap">
		<div class="section-head reveal">
			<p class="eyebrow eyebrow--light"><?php esc_html_e( 'Why choose LLPS', 'llps' ); ?></p>
			<h2 id="why-title" class="section-title"><?php esc_html_e( 'A property partner you can count on', 'llps' ); ?></h2>
		</div>
		<div class="why-grid">
			<?php
			$why = array(
				array( 'family', __( 'Family-owned, community-focused', 'llps' ), __( 'A local Sherwood Park business that cares about doing right by its neighbours.', 'llps' ) ),
				array( 'check', __( 'Consistent attention to detail', 'llps' ), __( 'The same care on every visit, from a single mow to a full landscape build.', 'llps' ) ),
				array( 'shield', __( 'Licensed and done properly', 'llps' ), __( 'Licensed chemical applicators, permits pulled and inspections coordinated.', 'llps' ) ),
				array( 'clock', __( 'Clear commitments', 'llps' ), __( 'Residential snow cleared within 24 hours of a completed snowfall, guaranteed.', 'llps' ) ),
				array( 'loader', __( 'Well-kept equipment', 'llps' ), __( 'Plow trucks, skid steers and tools cleaned, sharpened and serviced so we\'re ready when you need us.', 'llps' ) ),
				array( 'compass', __( 'One team, every season', 'llps' ), __( 'Lawn, snow, landscaping and construction under one roof, plus trusted partner trades.', 'llps' ) ),
			);
			foreach ( $why as $w ) :
				?>
				<div class="why-item reveal">
					<?php echo llps_icon( $w[0] ); // phpcs:ignore ?>
					<h3><?php echo esc_html( $w[1] ); ?></h3>
					<p><?php echo esc_html( $w[2] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="section audiences" aria-label="<?php esc_attr_e( 'Residential and commercial', 'llps' ); ?>">
	<div class="wrap audience-grid">
		<div class="audience audience--res reveal">
			<?php echo llps_icon( 'home', 'audience__icon' ); // phpcs:ignore ?>
			<p class="eyebrow"><?php esc_html_e( 'Residential & acreage', 'llps' ); ?></p>
			<h2><?php esc_html_e( 'Enjoy your home. Leave the yard work to us.', 'llps' ); ?></h2>
			<p><?php esc_html_e( 'Mowing, clean-ups, fertilizer and weed control, snow removal with a 24-hour guarantee, and custom landscaping, patios, concrete and decks.', 'llps' ); ?></p>
			<ul class="tag-list">
				<?php foreach ( array( 'lawn-care', 'seasonal-clean-ups', 'snow-removal', 'landscaping', 'hardscaping', 'decks-fences-carpentry' ) as $slug ) : $p = get_page_by_path( $slug, OBJECT, 'llps_service' ); if ( ! $p ) { continue; } ?>
					<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( $p->post_title ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<a class="btn btn--primary" href="<?php echo esc_url( llps_t_quote_url() ); ?>"><?php esc_html_e( 'Get a home quote', 'llps' ); ?></a>
		</div>
		<div class="audience audience--com reveal">
			<?php echo llps_icon( 'building', 'audience__icon' ); // phpcs:ignore ?>
			<p class="eyebrow eyebrow--light"><?php esc_html_e( 'Commercial', 'llps' ); ?></p>
			<h2><?php esc_html_e( 'Safe, accessible, well-kept properties.', 'llps' ); ?></h2>
			<p><?php esc_html_e( 'Parking lot and sidewalk snow removal for businesses, apartments and malls, with sanding, ice melt and haul-away, plus commercial lawn maintenance and site work.', 'llps' ); ?></p>
			<ul class="tag-list tag-list--light">
				<?php foreach ( array( 'commercial-snow-removal', 'lawn-care', 'skid-steer', 'concrete' ) as $slug ) : $p = get_page_by_path( $slug, OBJECT, 'llps_service' ); if ( ! $p ) { continue; } ?>
					<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( $p->post_title ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<a class="btn btn--sand" href="<?php echo esc_url( llps_t_quote_url( 'snow' ) ); ?>"><?php esc_html_e( 'Get a commercial quote', 'llps' ); ?></a>
		</div>
	</div>
</section>

<?php if ( $projects ) : ?>
<section class="section section--bone projects-strip" aria-labelledby="projects-title">
	<div class="wrap">
		<div class="section-head section-head--split reveal">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'Our work', 'llps' ); ?></p>
				<h2 id="projects-title" class="section-title"><?php esc_html_e( 'Recent projects', 'llps' ); ?></h2>
			</div>
			<a class="btn btn--ghost" href="<?php echo esc_url( (string) get_post_type_archive_link( 'llps_project' ) ); ?>"><?php esc_html_e( 'View the gallery', 'llps' ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="mosaic">
			<?php foreach ( array_slice( $projects, 0, 5 ) as $i => $p ) : ?>
				<a class="mosaic__item mosaic__item--<?php echo (int) $i; ?> reveal" href="<?php echo esc_url( (string) get_post_type_archive_link( 'llps_project' ) ); ?>">
					<?php echo llps_image( get_post_thumbnail_id( $p ), 'llps-card', array( 'alt' => get_the_title( $p ) ) ); // phpcs:ignore ?>
					<span class="mosaic__label"><?php echo esc_html( get_the_title( $p ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php if ( $ba ) : ?>
<section class="section before-after-section" aria-labelledby="ba-title">
	<div class="wrap">
		<div class="section-head reveal">
			<p class="eyebrow"><?php esc_html_e( 'Transformations', 'llps' ); ?></p>
			<h2 id="ba-title" class="section-title"><?php esc_html_e( 'Before & after', 'llps' ); ?></h2>
		</div>
		<div class="card-grid card-grid--<?php echo count( $ba ) > 1 ? 2 : 1; ?>">
			<?php foreach ( $ba as $p ) { get_template_part( 'template-parts/before-after', null, array( 'post' => $p ) ); } ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php if ( $reviews ) : ?>
<section class="section testimonials" aria-labelledby="reviews-title">
	<div class="wrap">
		<div class="section-head reveal">
			<p class="eyebrow"><?php esc_html_e( 'Customer reviews', 'llps' ); ?></p>
			<h2 id="reviews-title" class="section-title"><?php esc_html_e( 'What our customers say', 'llps' ); ?></h2>
		</div>
		<div class="card-grid card-grid--3">
			<?php foreach ( $reviews as $r ) : ?>
				<figure class="review reveal">
					<?php $rating = (int) llps_t_meta( 'rating', $r->ID ); if ( $rating ) : ?>
						<p class="review__stars" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5 stars', 'llps' ), $rating ) ); ?>"><?php echo esc_html( str_repeat( '★', $rating ) ); ?></p>
					<?php endif; ?>
					<blockquote><?php echo wp_kses_post( wpautop( $r->post_content ) ); ?></blockquote>
					<figcaption><strong><?php echo esc_html( llps_t_meta( 'author', $r->ID ) ?: $r->post_title ); ?></strong> <?php echo esc_html( llps_t_meta( 'location', $r->ID ) ); ?></figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section section--bone areas-home" aria-labelledby="areas-title">
	<div class="wrap areas-home__grid">
		<div class="reveal">
			<p class="eyebrow"><?php esc_html_e( 'Service areas', 'llps' ); ?></p>
			<h2 id="areas-title" class="section-title"><?php esc_html_e( 'Proudly serving Sherwood Park and the Edmonton region', 'llps' ); ?></h2>
			<p class="lead"><?php esc_html_e( 'From city lots to acreages, our crews work throughout Strathcona County and the surrounding communities.', 'llps' ); ?></p>
			<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/service-areas/' ) ); ?>"><?php esc_html_e( 'See all service areas', 'llps' ); ?> <?php echo llps_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<ul class="area-pills reveal">
			<?php foreach ( llps_t_areas() as $a ) : ?>
				<li><a href="<?php echo esc_url( home_url( '/service-areas/#' . sanitize_title( $a ) ) ); ?>"><?php echo llps_icon( 'pin' ); // phpcs:ignore ?> <?php echo esc_html( $a ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<?php if ( $faqs ) : ?>
<section class="section faq-section">
	<div class="wrap wrap--narrow reveal">
		<?php llps_render_faqs( $faqs, __( 'Questions we hear often', 'llps' ) ); ?>
	</div>
</section>
<?php endif; ?>

<?php if ( class_exists( 'LLPS_Chatbot' ) && LLPS_Chatbot::enabled() ) : ?>
<section class="section ai-intro" aria-labelledby="ai-title">
	<div class="wrap ai-intro__grid">
		<div class="reveal">
			<p class="eyebrow"><?php esc_html_e( 'Get answers any time', 'llps' ); ?></p>
			<h2 id="ai-title" class="section-title"><?php esc_html_e( 'Ask the LLPS assistant', 'llps' ); ?></h2>
			<p class="lead"><?php esc_html_e( 'Our website assistant answers questions about our services and service areas using LLPS\'s own information, and can pass your project details to our team for a quote, day or night.', 'llps' ); ?></p>
		</div>
		<div class="ai-intro__demo reveal">
			<?php foreach ( array( __( 'Do you offer commercial snow removal?', 'llps' ), __( 'What\'s in a spring clean-up?', 'llps' ), __( 'Do you serve Fort Saskatchewan?', 'llps' ), __( 'I need a new patio. Can you help?', 'llps' ) ) as $q ) : ?>
				<button type="button" class="ai-chip" data-llps-open-chat="<?php echo esc_attr( $q ); ?>"><?php echo llps_icon( 'chat' ); // phpcs:ignore ?> <?php echo esc_html( $q ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php get_template_part( 'template-parts/cta' ); ?>

<?php get_footer(); ?>
