<?php
/**
 * Home page.
 */
get_header();

if ( ! mpej_theme_has_core() ) {
	echo '<div class="container section"><p class="notice-box">' . esc_html( mpej_t( 'install_core' ) ) . '</p></div>';
	get_footer();
	return;
}

$hero_img   = mpej_image_url( mpej_setting( 'hero_image' ), 'mpej-hero' );
$next       = mpej_next_service();
$services   = mpej_services();
$pastor_img = mpej_image_url( mpej_setting( 'pastor_image' ), 'mpej-tall' );
?>

<!-- 1. Hero -->
<section class="hero">
	<div class="hero__media" aria-hidden="true">
		<?php if ( $hero_img ) : ?>
			<img src="<?php echo esc_url( $hero_img ); ?>" alt="" fetchpriority="high">
		<?php endif; ?>
	</div>
	<div class="hero__shade" aria-hidden="true"></div>
	<div class="container hero__inner">
		<div class="hero__copy">
			<p class="kicker kicker--light"><span class="kicker-dot"></span><?php echo esc_html( mpej_setting_l( 'hero_kicker' ) ); ?></p>
			<h1 class="hero__title"><?php echo wp_kses( mpej_accent( mpej_setting_l( 'hero_title' ) ), array( 'em' => array( 'class' => true ) ) ); ?></h1>
			<p class="hero__text"><?php echo esc_html( mpej_setting_l( 'hero_text' ) ); ?></p>
			<div class="hero__cta">
				<a class="btn btn--fire btn--lg" href="<?php echo esc_url( mpej_page_url( 'visit' ) ); ?>"><?php mpej_e( 'visit' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></a>
				<a class="btn btn--outline-light btn--lg" href="<?php echo esc_url( mpej_page_url( 'give' ) ); ?>"><?php mpej_e( 'give' ); ?></a>
			</div>
		</div>

		<?php if ( $next ) : ?>
			<aside class="countdown" data-countdown="<?php echo esc_attr( $next['ts'] * 1000 ); ?>" data-live="<?php echo $next['live'] ? '1' : '0'; ?>" aria-live="polite">
				<p class="countdown__label"><?php echo mpej_icon( 'flame' ); // phpcs:ignore ?><span><?php mpej_e( 'next_service' ); ?></span></p>
				<p class="countdown__name"><?php echo esc_html( $next['title'] ); ?></p>
				<p class="countdown__date"><?php echo esc_html( mpej_format_date( $next['date'] ) . ' · ' . mpej_format_time( $next['date']->format( 'H:i' ) ) ); ?></p>
				<div class="countdown__grid" data-countdown-grid<?php echo $next['live'] ? ' hidden' : ''; ?>>
					<div><span data-unit="d">0</span><small><?php mpej_e( 'days' ); ?></small></div>
					<div><span data-unit="h">00</span><small><?php mpej_e( 'hours' ); ?></small></div>
					<div><span data-unit="m">00</span><small><?php mpej_e( 'minutes' ); ?></small></div>
					<div><span data-unit="s">00</span><small><?php mpej_e( 'seconds' ); ?></small></div>
				</div>
				<p class="countdown__live" data-countdown-live<?php echo $next['live'] ? '' : ' hidden'; ?>><span class="pulse"></span><?php mpej_e( 'happening_now' ); ?></p>
				<a class="countdown__link" href="<?php echo esc_url( mpej_directions_url() ); ?>" target="_blank" rel="noopener"><?php echo mpej_icon( 'pin' ); // phpcs:ignore ?><span><?php echo esc_html( mpej_setting( 'address' ) ); ?></span></a>
			</aside>
		<?php endif; ?>
	</div>
</section>

<div class="ribbon" aria-hidden="true">
	<div class="ribbon__track">
		<?php
		$words = 'en' === mpej_lang() ? array( 'Worship', 'Prayer', 'The Word', 'Holy Spirit', 'Family', 'Mission' ) : array( 'Louange', 'Prière', 'La Parole', 'Saint-Esprit', 'Famille', 'Mission' );
		for ( $r = 0; $r < 2; $r++ ) {
			foreach ( $words as $w ) {
				echo '<span>' . esc_html( $w ) . '</span>' . mpej_icon( 'flame' ); // phpcs:ignore
			}
		}
		?>
	</div>
</div>

<!-- 2. Welcome -->
<section class="section welcome">
	<div class="container welcome__grid">
		<div class="welcome__media reveal">
			<div class="welcome__frame">
				<?php if ( $pastor_img ) : ?>
					<img src="<?php echo esc_url( $pastor_img ); ?>" alt="<?php echo esc_attr( mpej_setting( 'pastor_name' ) ); ?>" loading="lazy">
				<?php endif; ?>
			</div>
			<p class="welcome__badge"><strong><?php echo esc_html( mpej_setting( 'pastor_name' ) ); ?></strong><span><?php echo esc_html( mpej_setting_l( 'pastor_role' ) ); ?></span></p>
		</div>
		<div class="welcome__copy reveal">
			<p class="kicker"><span class="kicker-dot"></span><?php mpej_e( 'welcome_kicker' ); ?></p>
			<h2 class="section-title"><?php echo wp_kses( mpej_accent( mpej_t( 'welcome_title' ) ), array( 'em' => array( 'class' => true ) ) ); ?></h2>
			<div class="welcome__text"><?php echo wp_kses_post( wpautop( mpej_setting_l( 'welcome_text' ) ) ); ?></div>
			<div class="welcome__actions">
				<a class="btn btn--dark" href="<?php echo esc_url( mpej_page_url( 'about' ) ); ?>"><?php mpej_e( 'learn_more_about' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></a>
				<a class="link-arrow" href="<?php echo esc_url( mpej_page_url( 'beliefs' ) ); ?>"><?php mpej_e( 'beliefs' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></a>
			</div>
		</div>
	</div>
</section>

<!-- 3. Vision -->
<section class="section vision" id="vision">
	<div class="vision__glow" aria-hidden="true"></div>
	<div class="container">
		<p class="kicker kicker--light reveal"><span class="kicker-dot"></span><?php mpej_e( 'vision_kicker' ); ?></p>
		<blockquote class="vision__quote reveal"><p><?php echo esc_html( mpej_setting_l( 'vision' ) ); ?></p></blockquote>
		<ol class="pillars">
			<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
				<li class="pillar reveal" style="--d:<?php echo (int) $i; ?>">
					<span class="pillar__num">0<?php echo (int) $i; ?></span>
					<h3><?php mpej_e( 'pillar_' . $i ); ?></h3>
					<p><?php mpej_e( 'pillar_' . $i . '_text' ); ?></p>
				</li>
			<?php endfor; ?>
		</ol>
		<div class="impact reveal">
			<p class="impact__sub"><?php mpej_e( 'impact_sub' ); ?></p>
			<ol class="impact__path">
				<?php
				$places = array( 'Lanaudière', 'Québec', 'Canada' );
				foreach ( $places as $i => $place ) :
					?>
					<li class="impact__stop impact__stop--<?php echo (int) $i + 1; ?>">
						<span class="impact__ring" aria-hidden="true"></span>
						<span class="impact__verb"><?php mpej_e( 'impact_' . ( $i + 1 ) ); ?></span>
						<strong><?php echo esc_html( $place ); ?></strong>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
</section>

<!-- 4. Service times -->
<section class="section services-section">
	<div class="container">
		<?php mpej_section_head( mpej_t( 'join_us' ), mpej_accent( mpej_t( 'services_title' ) ), mpej_t( 'services_sub' ) ); ?>
		<div class="week reveal" aria-label="<?php echo esc_attr( mpej_t( 'weekly_rhythm' ) ); ?>">
			<?php
			$active = array();
			foreach ( $services as $s ) {
				$active[ $s['day'] ][] = $s;
			}
			foreach ( array( 0, 1, 2, 3, 4, 5, 6 ) as $d ) :
				$on = ! empty( $active[ $d ] );
				?>
				<div class="week__day<?php echo $on ? ' is-on' : ''; ?>">
					<span class="week__name"><?php echo esc_html( mb_substr( mpej_day_name( $d ), 0, 3 ) ); ?></span>
					<?php if ( $on ) : ?>
						<span class="week__dot" aria-hidden="true"><?php echo mpej_icon( 'flame' ); // phpcs:ignore ?></span>
						<span class="week__time"><?php echo esc_html( mpej_format_time( $active[ $d ][0]['time'] ) ); ?></span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="service-cards">
			<?php foreach ( $services as $i => $s ) : ?>
				<article class="service-card reveal" style="--d:<?php echo (int) $i; ?>">
					<p class="service-card__day"><?php echo esc_html( mpej_t( 'every' ) . ' ' . mb_strtolower( mpej_day_name( $s['day'] ) ) ); ?></p>
					<p class="service-card__time"><?php echo esc_html( mpej_format_time( $s['time'] ) ); ?></p>
					<h3 class="service-card__title"><?php echo esc_html( $s['title'] ); ?></h3>
					<p class="service-card__desc"><?php echo esc_html( $s['desc'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
		<div class="services-section__foot reveal">
			<p><?php echo mpej_icon( 'pin' ); // phpcs:ignore ?><span><?php echo esc_html( mpej_setting( 'address' ) ); ?></span></p>
			<a class="btn btn--dark" href="<?php echo esc_url( mpej_directions_url() ); ?>" target="_blank" rel="noopener"><?php mpej_e( 'directions' ); ?><?php echo mpej_icon( 'arrow-up' ); // phpcs:ignore ?></a>
		</div>
	</div>
</section>

<!-- 5. Upcoming events -->
<?php $events = mpej_upcoming_events_query( 3 ); ?>
<section class="section events-section">
	<div class="container">
		<?php mpej_section_head( mpej_t( 'events' ), mpej_t( 'events_title' ), mpej_t( 'events_sub' ), mpej_archive_url( 'mpej_event' ), mpej_t( 'see_all_events' ) ); ?>
		<?php if ( $events->have_posts() ) : ?>
			<div class="event-list">
				<?php
				while ( $events->have_posts() ) :
					$events->the_post();
					get_template_part( 'template-parts/event-row' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<p class="empty"><?php mpej_e( 'no_events' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<!-- 6. Ministries -->
<?php $ministries = get_posts( array( 'post_type' => 'mpej_ministry', 'numberposts' => 20, 'orderby' => 'menu_order title', 'order' => 'ASC', 'suppress_filters' => false ) ); ?>
<?php if ( $ministries ) : ?>
<section class="section ministries-section">
	<div class="container">
		<header class="section-head">
			<div>
				<p class="kicker"><span class="kicker-dot"></span><?php mpej_e( 'ministries' ); ?></p>
				<h2 class="section-title"><?php echo wp_kses( mpej_accent( mpej_t( 'ministries_title' ) ), array( 'em' => array( 'class' => true ) ) ); ?></h2>
				<p class="section-sub"><?php mpej_e( 'ministries_sub' ); ?></p>
			</div>
			<div class="carousel-nav">
				<button type="button" class="icon-btn icon-btn--lg" data-scroll="-1" data-target="ministry-track" aria-label="<?php echo esc_attr( 'en' === mpej_lang() ? 'Previous' : 'Précédent' ); ?>"><?php echo mpej_icon( 'left' ); // phpcs:ignore ?></button>
				<button type="button" class="icon-btn icon-btn--lg" data-scroll="1" data-target="ministry-track" aria-label="<?php echo esc_attr( 'en' === mpej_lang() ? 'Next' : 'Suivant' ); ?>"><?php echo mpej_icon( 'right' ); // phpcs:ignore ?></button>
			</div>
		</header>
	</div>
	<div class="ministry-track" id="ministry-track" tabindex="0">
		<?php foreach ( $ministries as $i => $m ) : ?>
			<a class="ministry-card" href="<?php echo esc_url( get_permalink( $m ) ); ?>">
				<?php if ( has_post_thumbnail( $m ) ) : ?>
					<?php echo get_the_post_thumbnail( $m, 'mpej-tall', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
				<?php endif; ?>
				<span class="ministry-card__shade" aria-hidden="true"></span>
				<span class="ministry-card__num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
				<span class="ministry-card__body">
					<strong><?php echo esc_html( get_the_title( $m ) ); ?></strong>
					<span><?php echo esc_html( get_the_excerpt( $m ) ); ?></span>
					<span class="ministry-card__more"><?php mpej_e( 'discover' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></span>
				</span>
			</a>
		<?php endforeach; ?>
		<a class="ministry-card ministry-card--all" href="<?php echo esc_url( mpej_archive_url( 'mpej_ministry' ) ); ?>">
			<span class="ministry-card__body"><?php echo mpej_icon( 'users' ); // phpcs:ignore ?><strong><?php mpej_e( 'all_ministries' ); ?></strong><span class="ministry-card__more"><?php mpej_e( 'see_all' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></span></span>
		</a>
	</div>
</section>
<?php endif; ?>

<!-- 7. Latest sermons -->
<?php $sermons = get_posts( array( 'post_type' => 'mpej_sermon', 'numberposts' => 4, 'suppress_filters' => false ) ); ?>
<?php if ( $sermons ) : ?>
<section class="section sermons-section">
	<div class="container">
		<?php mpej_section_head( mpej_t( 'sermons' ), mpej_t( 'sermons_title' ), mpej_t( 'sermons_sub' ), mpej_archive_url( 'mpej_sermon' ), mpej_t( 'all_sermons' ) ); ?>
		<div class="sermons-feature">
			<?php
			$feat  = array_shift( $sermons );
			$embed = mpej_video_embed_url( get_post_meta( $feat->ID, '_mpej_video_url', true ) );
			?>
			<article class="sermon-feature reveal">
				<div class="sermon-feature__media">
					<?php if ( $embed ) : ?>
						<div class="video-frame"><iframe src="<?php echo esc_url( $embed ); ?>" title="<?php echo esc_attr( get_the_title( $feat ) ); ?>" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe></div>
					<?php else : ?>
						<a class="sermon-cover" href="<?php echo esc_url( get_permalink( $feat ) ); ?>" aria-label="<?php echo esc_attr( get_the_title( $feat ) ); ?>">
							<?php echo has_post_thumbnail( $feat ) ? get_the_post_thumbnail( $feat, 'large', array( 'alt' => '', 'loading' => 'lazy' ) ) : ''; ?>
							<span class="sermon-cover__play"><?php echo mpej_icon( 'play' ); // phpcs:ignore ?></span>
						</a>
					<?php endif; ?>
				</div>
				<div class="sermon-feature__body">
					<p class="tag"><?php mpej_e( 'latest_message' ); ?></p>
					<h3><a href="<?php echo esc_url( get_permalink( $feat ) ); ?>"><?php echo esc_html( get_the_title( $feat ) ); ?></a></h3>
					<p class="meta-line"><?php echo esc_html( get_post_meta( $feat->ID, '_mpej_speaker', true ) ); ?> · <?php echo esc_html( mpej_post_date( $feat ) ); ?></p>
					<?php if ( get_post_meta( $feat->ID, '_mpej_scripture', true ) ) : ?>
						<p class="scripture"><?php echo mpej_icon( 'book' ); // phpcs:ignore ?><?php echo esc_html( get_post_meta( $feat->ID, '_mpej_scripture', true ) ); ?></p>
					<?php endif; ?>
					<p><?php echo esc_html( get_the_excerpt( $feat ) ); ?></p>
					<a class="btn btn--fire" href="<?php echo esc_url( get_permalink( $feat ) ); ?>"><?php echo mpej_icon( 'play' ); // phpcs:ignore ?><?php mpej_e( 'watch' ); ?> / <?php mpej_e( 'listen' ); ?></a>
				</div>
			</article>
			<ol class="sermon-mini-list">
				<?php foreach ( $sermons as $s ) : ?>
					<li class="reveal">
						<a href="<?php echo esc_url( get_permalink( $s ) ); ?>" class="sermon-mini">
							<span class="sermon-mini__play"><?php echo mpej_icon( 'play' ); // phpcs:ignore ?></span>
							<span class="sermon-mini__body">
								<strong><?php echo esc_html( get_the_title( $s ) ); ?></strong>
								<span><?php echo esc_html( get_post_meta( $s->ID, '_mpej_speaker', true ) . ' · ' . mpej_post_date( $s ) ); ?></span>
							</span>
							<span class="sermon-mini__ref"><?php echo esc_html( get_post_meta( $s->ID, '_mpej_scripture', true ) ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 8. Verse of the week -->
<?php if ( mpej_setting_l( 'verse_text' ) ) : ?>
<section class="verse">
	<div class="container verse__inner reveal">
		<p class="kicker kicker--light"><span class="kicker-dot"></span><?php mpej_e( 'verse_title' ); ?></p>
		<blockquote>
			<p>« <?php echo esc_html( mpej_setting_l( 'verse_text' ) ); ?> »</p>
			<cite><?php echo esc_html( mpej_setting_l( 'verse_ref' ) ); ?></cite>
		</blockquote>
	</div>
</section>
<?php endif; ?>

<!-- 9. Newsletter -->
<section class="section newsletter-section">
	<div class="container">
		<div class="newsletter reveal">
			<div class="newsletter__copy">
				<h2 class="section-title"><?php echo wp_kses( mpej_accent( mpej_t( 'newsletter_title' ), array( 'connectés', 'Connected' ) ), array( 'em' => array( 'class' => true ) ) ); ?></h2>
				<p><?php mpej_e( 'newsletter_sub' ); ?></p>
			</div>
			<?php echo do_shortcode( '[mpej_form type="newsletter" class="mpej-form--inline"]' ); ?>
		</div>
	</div>
</section>

<!-- 10. Blog -->
<?php $news = new WP_Query( array( 'post_type' => 'post', 'posts_per_page' => 3, 'ignore_sticky_posts' => true ) ); ?>
<?php if ( $news->have_posts() ) : ?>
<section class="section blog-section">
	<div class="container">
		<?php mpej_section_head( mpej_t( 'blog' ), mpej_t( 'blog_title' ), mpej_t( 'blog_sub' ), mpej_page_url( 'blog' ), mpej_t( 'see_all' ) ); ?>
		<div class="card-grid">
			<?php
			while ( $news->have_posts() ) :
				$news->the_post();
				get_template_part( 'template-parts/card-post' );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
<?php endif; ?>

<!-- 11. Contact strip -->
<section class="contact-strip">
	<div class="container contact-strip__grid">
		<div class="contact-strip__info reveal">
			<p class="kicker kicker--light"><span class="kicker-dot"></span><?php mpej_e( 'contact' ); ?></p>
			<h2 class="section-title"><?php mpej_e( 'contact_title' ); ?></h2>
			<?php echo do_shortcode( '[mpej_contact_info]' ); ?>
			<?php echo mpej_socials(); // phpcs:ignore ?>
			<a class="btn btn--fire" href="<?php echo esc_url( mpej_page_url( 'contact' ) ); ?>"><?php mpej_e( 'form_title' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div class="contact-strip__map reveal"><?php echo do_shortcode( '[mpej_map]' ); ?></div>
	</div>
</section>

<?php
get_footer();
