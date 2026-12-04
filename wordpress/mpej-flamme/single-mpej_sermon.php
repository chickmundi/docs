<?php
/**
 * Single sermon.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$sid     = get_the_ID();
	$video   = mpej_video_embed_url( get_post_meta( $sid, '_mpej_video_url', true ) );
	$audio   = get_post_meta( $sid, '_mpej_audio_url', true );
	$pdf     = get_post_meta( $sid, '_mpej_pdf_url', true );
	$speaker = get_post_meta( $sid, '_mpej_speaker', true );
	$refs    = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $sid, '_mpej_scripture', true ) ) ) );
	$series  = get_the_terms( $sid, 'mpej_series' );
	$topics  = get_the_terms( $sid, 'mpej_topic' );
	?>
	<article class="sermon-single">
		<header class="article-head article-head--dark">
			<div class="page-hero__glow" aria-hidden="true"></div>
			<div class="container reveal">
				<a class="back-link" href="<?php echo esc_url( mpej_archive_url( 'mpej_sermon' ) ); ?>"><?php echo mpej_icon( 'left' ); // phpcs:ignore ?><?php mpej_e( 'sermons' ); ?></a>
				<?php if ( $series && ! is_wp_error( $series ) ) : ?>
					<p class="kicker kicker--light"><span class="kicker-dot"></span><?php echo esc_html( mpej_t( 'series' ) . ' · ' . $series[0]->name ); ?></p>
				<?php endif; ?>
				<h1 class="article-title"><?php the_title(); ?></h1>
				<p class="meta-line"><?php echo esc_html( $speaker . ' · ' . mpej_post_date() ); ?></p>
			</div>
		</header>
		<div class="container sermon-single__grid">
			<div class="sermon-single__main">
				<?php if ( $video ) : ?>
					<div class="video-frame reveal"><iframe src="<?php echo esc_url( $video ); ?>" title="<?php the_title_attribute(); ?>" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe></div>
				<?php elseif ( has_post_thumbnail() ) : ?>
					<div class="sermon-single__cover reveal"><?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?></div>
				<?php endif; ?>
				<?php if ( $audio ) : ?>
					<div class="audio-box reveal">
						<p><?php echo mpej_icon( 'headphones' ); // phpcs:ignore ?><?php mpej_e( 'listen' ); ?></p>
						<audio controls preload="none" src="<?php echo esc_url( $audio ); ?>"></audio>
					</div>
				<?php endif; ?>
				<div class="prose reveal">
					<h2><?php mpej_e( 'notes' ); ?></h2>
					<?php the_content(); ?>
				</div>
				<?php mpej_share_links( get_permalink(), get_the_title() ); ?>
			</div>
			<aside class="sermon-single__aside">
				<dl class="facts reveal">
					<?php if ( $speaker ) : ?>
						<div><dt><?php mpej_e( 'speaker' ); ?></dt><dd><a href="<?php echo esc_url( add_query_arg( 'speaker', rawurlencode( $speaker ), mpej_archive_url( 'mpej_sermon' ) ) ); ?>"><?php echo esc_html( $speaker ); ?></a></dd></div>
					<?php endif; ?>
					<div><dt><?php mpej_e( 'date' ); ?></dt><dd><?php echo esc_html( mpej_post_date() ); ?></dd></div>
					<?php if ( $series && ! is_wp_error( $series ) ) : ?>
						<div><dt><?php mpej_e( 'series' ); ?></dt><dd><a href="<?php echo esc_url( get_term_link( $series[0] ) ); ?>"><?php echo esc_html( $series[0]->name ); ?></a></dd></div>
					<?php endif; ?>
					<?php if ( $refs ) : ?>
						<div><dt><?php mpej_e( 'scripture' ); ?></dt><dd><?php foreach ( $refs as $r ) { echo '<span class="scripture">' . mpej_icon( 'book' ) . esc_html( $r ) . '</span>'; } // phpcs:ignore ?></dd></div>
					<?php endif; ?>
					<?php if ( $topics && ! is_wp_error( $topics ) ) : ?>
						<div><dt><?php mpej_e( 'topic' ); ?></dt><dd class="chips chips--sm"><?php foreach ( $topics as $t ) { echo '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>'; } ?></dd></div>
					<?php endif; ?>
				</dl>
				<?php if ( $pdf ) : ?>
					<a class="btn btn--fire btn--block" href="<?php echo esc_url( $pdf ); ?>" download><?php echo mpej_icon( 'download' ); // phpcs:ignore ?><?php mpej_e( 'download_pdf' ); ?></a>
				<?php endif; ?>
			</aside>
		</div>
	</article>
	<?php
	$more = get_posts( array( 'post_type' => 'mpej_sermon', 'numberposts' => 3, 'post__not_in' => array( $sid ), 'suppress_filters' => false ) );
	if ( $more ) :
		?>
		<section class="section section--sand">
			<div class="container">
				<?php mpej_section_head( '', mpej_t( 'more_sermons' ), '', mpej_archive_url( 'mpej_sermon' ), mpej_t( 'all_sermons' ) ); ?>
				<div class="card-grid">
					<?php
					global $post;
					foreach ( $more as $post ) { // phpcs:ignore
						setup_postdata( $post );
						get_template_part( 'template-parts/card', 'sermon' );
					}
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;
get_footer();
