<?php
/**
 * 404.
 */
get_header();
?>
<section class="not-found">
	<div class="container not-found__inner reveal">
		<p class="not-found__code" aria-hidden="true">4<span><?php echo mpej_icon( 'flame' ); // phpcs:ignore ?></span>4</p>
		<h1><?php mpej_e( 'nf_title' ); ?></h1>
		<p><?php mpej_e( 'nf_sub' ); ?></p>
		<form class="search-bar" role="search" action="<?php echo esc_url( mpej_home_url() ); ?>">
			<label class="screen-reader-text" for="s404"><?php mpej_e( 'search' ); ?></label>
			<input id="s404" type="search" name="s" placeholder="<?php echo esc_attr( mpej_t( 'search' ) ); ?>…">
			<button class="btn btn--dark" type="submit"><?php echo mpej_icon( 'search' ); // phpcs:ignore ?><span class="screen-reader-text"><?php mpej_e( 'search' ); ?></span></button>
		</form>
		<a class="btn btn--fire" href="<?php echo esc_url( mpej_home_url() ); ?>"><?php mpej_e( 'back_home' ); ?><?php echo mpej_icon( 'arrow' ); // phpcs:ignore ?></a>
	</div>
</section>
<?php
get_footer();
