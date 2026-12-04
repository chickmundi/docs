<?php
/**
 * Default page.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$key    = mpej_page_key( get_the_ID() );
	$subs   = array( 'give' => 'give_sub', 'contact' => 'contact_sub', 'visit' => 'visit_sub' );
	$parent = wp_get_post_parent_id( get_the_ID() );
	mpej_page_hero(
		get_the_title(),
		isset( $subs[ $key ] ) ? mpej_t( $subs[ $key ] ) : ( has_excerpt() ? get_the_excerpt() : '' ),
		$parent ? get_the_title( $parent ) : mpej_setting( 'short_name', 'MPEJ' ),
		has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'mpej-hero' ) : ''
	);
	?>
	<div class="section section--page">
		<div class="container">
			<?php if ( $parent ) : ?>
				<nav class="subnav" aria-label="<?php echo esc_attr( get_the_title( $parent ) ); ?>">
					<?php
					foreach ( get_pages( array( 'child_of' => $parent, 'sort_column' => 'menu_order' ) ) as $sib ) {
						echo '<a href="' . esc_url( get_permalink( $sib ) ) . '"' . ( $sib->ID === get_the_ID() ? ' aria-current="page"' : '' ) . '>' . esc_html( get_the_title( $sib ) ) . '</a>';
					}
					?>
				</nav>
			<?php endif; ?>
			<article <?php post_class( 'prose page-' . ( $key ? $key : 'default' ) ); ?>>
				<?php the_content(); ?>
			</article>
		</div>
	</div>
	<?php
endwhile;
get_footer();
