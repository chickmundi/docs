<?php defined( 'ABSPATH' ) || exit; ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'llps' ); ?></a>
<?php $llps_concept = llps_t_concept(); if ( $llps_concept ) : ?>
<div class="concept-bar" role="note">
	<p class="wrap"><strong><?php esc_html_e( 'Unofficial redesign concept', 'llps' ); ?></strong> <span><?php echo esc_html( sprintf( __( 'by %s. Not the official LLPS website and not endorsed by LLPS.', 'llps' ), $llps_concept['by'] ) ); ?></span><?php if ( $llps_concept['url'] ) : ?> <a href="<?php echo esc_url( $llps_concept['url'] ); ?>"><?php esc_html_e( 'Read the disclaimer', 'llps' ); ?></a><?php endif; ?></p>
</div>
<?php endif; ?>
<header class="site-header" data-header>
	<div class="topbar">
		<div class="wrap topbar__inner">
			<p class="topbar__areas"><?php echo llps_icon( 'pin' ); // phpcs:ignore ?> <?php echo esc_html( sprintf( __( 'Serving %s', 'llps' ), implode( ' · ', llps_t_areas() ) ) ); ?></p>
			<p class="topbar__contact">
				<?php $llps_s = llps_season_data(); ?>
				<a class="topbar__season topbar__season--<?php echo esc_attr( $llps_s['key'] ); ?>" href="<?php echo esc_url( $llps_s['url'] ); ?>"><?php echo llps_icon( $llps_s['icon'] ); // phpcs:ignore ?> <span><?php echo esc_html( $llps_s['topbar'] ); ?></span></a>
				<a href="<?php echo esc_url( 'mailto:' . llps_t( 'email_public', 'office@llps.ca' ) ); ?>"><?php echo llps_icon( 'mail' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'email_public', 'office@llps.ca' ) ); ?></a>
			</p>
		</div>
	</div>
	<div class="wrap site-header__inner">
		<a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( llps_t( 'business_name', get_bloginfo( 'name' ) ) . ' — ' . __( 'home', 'llps' ) ); ?>">
			<?php echo llps_logo(); // phpcs:ignore ?>
		</a>
		<nav class="primary-nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Main', 'llps' ); ?>" data-nav>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'menu',
					'fallback_cb'    => false,
					'depth'          => 2,
				)
			);
			?>
			<div class="primary-nav__mobile-cta">
				<a class="btn btn--primary" href="<?php echo esc_url( llps_t_quote_url() ); ?>"><?php echo esc_html( llps_t_quote_label() ); ?></a>
				<a class="btn btn--ghost" href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?> <?php echo esc_html( llps_t( 'phone', '587-988-8266' ) ); ?></a>
			</div>
		</nav>
		<div class="site-header__actions">
			<a class="header-phone" href="<?php echo esc_url( llps_t_tel() ); ?>"><?php echo llps_icon( 'phone' ); // phpcs:ignore ?><span><small><?php esc_html_e( 'Call the team', 'llps' ); ?></small><?php echo esc_html( llps_t( 'phone', '587-988-8266' ) ); ?></span></a>
			<a class="btn btn--primary btn--sm header-cta" href="<?php echo esc_url( llps_t_quote_url() ); ?>"><?php esc_html_e( 'Get a Quote', 'llps' ); ?></a>
			<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" data-nav-toggle>
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'llps' ); ?></span>
				<span class="nav-toggle__bars" aria-hidden="true"></span>
			</button>
		</div>
	</div>
	<span class="scroll-progress" data-progress aria-hidden="true"></span>
</header>
<main id="main" class="site-main" tabindex="-1">
