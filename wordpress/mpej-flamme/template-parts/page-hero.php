<?php
/**
 * Inner page hero. Args: title, sub, kicker, image.
 */
$a = wp_parse_args( $args ?? array(), array( 'title' => '', 'sub' => '', 'kicker' => '', 'image' => '' ) );
?>
<section class="page-hero<?php echo $a['image'] ? ' page-hero--image' : ''; ?>">
	<?php if ( $a['image'] ) : ?>
		<div class="page-hero__bg" style="background-image:url('<?php echo esc_url( $a['image'] ); ?>')" aria-hidden="true"></div>
	<?php endif; ?>
	<div class="page-hero__glow" aria-hidden="true"></div>
	<div class="container page-hero__inner reveal">
		<?php if ( $a['kicker'] ) : ?>
			<p class="kicker"><span class="kicker-dot"></span><?php echo esc_html( $a['kicker'] ); ?></p>
		<?php endif; ?>
		<h1 class="page-hero__title"><?php echo wp_kses( mpej_accent( $a['title'] ), array( 'em' => array( 'class' => true ) ) ); ?></h1>
		<?php if ( $a['sub'] ) : ?>
			<p class="page-hero__sub"><?php echo esc_html( $a['sub'] ); ?></p>
		<?php endif; ?>
	</div>
</section>
