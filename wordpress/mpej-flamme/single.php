<?php
/**
 * Blog post.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$cats   = get_the_category();
	$author = get_post_meta( get_the_ID(), '_mpej_author_name', true );
	$author = $author ? $author : get_the_author();
	?>
	<article <?php post_class( 'single-post' ); ?>>
		<header class="article-head">
			<div class="container container--narrow reveal">
				<p class="kicker"><span class="kicker-dot"></span><?php echo esc_html( $cats ? $cats[0]->name : mpej_t( 'blog' ) ); ?></p>
				<h1 class="article-title"><?php the_title(); ?></h1>
				<p class="meta-line"><?php echo esc_html( mpej_t( 'published_on' ) . ' ' . mpej_post_date() . ' · ' . mpej_t( 'by' ) . ' ' . $author ); ?></p>
			</div>
		</header>
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="container article-media reveal"><?php the_post_thumbnail( 'mpej-hero', array( 'alt' => '' ) ); ?></div>
		<?php endif; ?>
		<div class="container container--narrow">
			<div class="prose"><?php the_content(); ?></div>
			<?php mpej_share_links( get_permalink(), get_the_title() ); ?>
			<nav class="post-nav">
				<?php
				$prev = get_previous_post();
				$next = get_next_post();
				if ( $prev ) {
					echo '<a class="post-nav__prev" href="' . esc_url( get_permalink( $prev ) ) . '">' . mpej_icon( 'left' ) . '<span>' . esc_html( get_the_title( $prev ) ) . '</span></a>'; // phpcs:ignore
				}
				if ( $next ) {
					echo '<a class="post-nav__next" href="' . esc_url( get_permalink( $next ) ) . '"><span>' . esc_html( get_the_title( $next ) ) . '</span>' . mpej_icon( 'right' ) . '</a>'; // phpcs:ignore
				}
				?>
			</nav>
		</div>
	</article>
	<?php
endwhile;
get_footer();
