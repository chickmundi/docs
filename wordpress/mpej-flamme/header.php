<?php
/**
 * Site header.
 */
$mpej_services = mpej_services();
$mpej_first    = $mpej_services ? $mpej_services[0] : null;
?><!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php mpej_e( 'skip' ); ?></a>

<div class="topbar">
	<div class="container topbar__inner">
		<p class="topbar__info">
			<a href="<?php echo esc_url( mpej_directions_url() ); ?>" target="_blank" rel="noopener"><?php echo mpej_icon( 'pin' ); // phpcs:ignore ?><span><?php echo esc_html( mpej_setting( 'address' ) ); ?></span></a>
			<?php if ( $mpej_first ) : ?>
				<span class="topbar__sep" aria-hidden="true"></span>
				<span><?php echo mpej_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( mpej_day_name( $mpej_first['day'] ) . ' · ' . mpej_format_time( $mpej_first['time'] ) . ' — ' . $mpej_first['title'] ); ?></span>
			<?php endif; ?>
		</p>
		<div class="topbar__right">
			<a class="topbar__visit" href="<?php echo esc_url( mpej_page_url( 'visit' ) ); ?>"><?php mpej_e( 'visit' ); ?><?php echo mpej_icon( 'arrow-up' ); // phpcs:ignore ?></a>
			<?php mpej_lang_switch(); ?>
		</div>
	</div>
</div>

<header class="site-header" data-header>
	<div class="container site-header__inner">
		<a class="brand" href="<?php echo esc_url( mpej_home_url() ); ?>" rel="home">
			<?php echo mpej_logo_mark(); // phpcs:ignore ?>
			<span class="brand__text">
				<span class="brand__short"><?php echo esc_html( mpej_setting( 'short_name', 'MPEJ' ) ); ?></span>
				<span class="brand__long"><?php bloginfo( 'name' ); ?></span>
			</span>
		</a>

		<nav class="primary-nav" id="primary-nav" aria-label="<?php echo esc_attr( mpej_t( 'menu' ) ); ?>" data-nav>
			<div class="primary-nav__mobile-top">
				<?php mpej_lang_switch( 'lang-switch--menu' ); ?>
			</div>
			<?php mpej_primary_nav( 'nav' ); ?>
			<div class="primary-nav__mobile-cta">
				<a class="btn btn--light" href="<?php echo esc_url( mpej_page_url( 'visit' ) ); ?>"><?php mpej_e( 'visit' ); ?></a>
				<a class="btn btn--fire" href="<?php echo esc_url( mpej_page_url( 'give' ) ); ?>"><?php mpej_e( 'give' ); ?></a>
			</div>
		</nav>

		<div class="site-header__actions">
			<a class="btn btn--fire btn--sm give-btn" href="<?php echo esc_url( mpej_page_url( 'give' ) ); ?>"><?php echo mpej_icon( 'heart' ); // phpcs:ignore ?><span><?php mpej_e( 'give' ); ?></span></a>
			<button type="button" class="menu-toggle" aria-expanded="false" aria-controls="primary-nav" data-menu-toggle>
				<span class="menu-toggle__open"><?php echo mpej_icon( 'menu' ); // phpcs:ignore ?></span>
				<span class="menu-toggle__close"><?php echo mpej_icon( 'close' ); // phpcs:ignore ?></span>
				<span class="screen-reader-text"><?php mpej_e( 'menu' ); ?></span>
			</button>
		</div>
	</div>
</header>

<main id="main" class="site-main" tabindex="-1">
