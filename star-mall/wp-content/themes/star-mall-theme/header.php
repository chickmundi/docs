<?php
/**
 * Site header.
 */

use StarMall\I18n;
use StarMall\Settings;

defined( 'ABSPATH' ) || exit;

$smt_nav = array(
	array( sm_t( 'Boutiques', 'Stores' ), home_url( '/stores/' ), is_post_type_archive( 'sm_store' ) || is_singular( 'sm_store' ) || is_tax( 'sm_store_cat' ) ),
	array( sm_t( 'Restaurants & cafés', 'Dining' ), home_url( '/dining/' ), is_page( 'dining' ) ),
	array( sm_t( 'Offres', 'Offers' ), home_url( '/offers/' ), is_post_type_archive( 'sm_promotion' ) || is_singular( 'sm_promotion' ) ),
	array( sm_t( 'Événements', 'Events' ), home_url( '/events/' ), is_post_type_archive( 'sm_event' ) || is_singular( 'sm_event' ) ),
	array( sm_t( 'Infos pratiques', 'Plan your visit' ), home_url( '/visit/' ), is_page( 'visit' ) ),
);
$smt_other = 'en' === sm_lang() ? 'fr' : 'en';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php sm_e( 'Aller au contenu', 'Skip to content' ); ?></a>
<?php if ( Settings::get( 'demo_mode' ) ) : ?>
	<div class="demo-bar" role="note"><?php sm_e( 'Site de démonstration : les offres et événements marqués [DÉMO] sont fictifs.', 'Demonstration site: offers and events marked [DEMO] are fictitious.' ); ?></div>
<?php endif; ?>
<header class="site-header" data-header>
	<div class="site-header__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( sm_t( 'STAR Mall, accueil', 'STAR Mall, home' ) ); ?>">
			<span class="brand__star">STAR</span><span class="brand__mall">Mall</span>
		</a>
		<nav class="site-nav" id="site-nav" aria-label="<?php sm_e( 'Navigation principale', 'Main navigation' ); ?>">
			<ul>
				<?php foreach ( $smt_nav as $item ) : ?>
					<li><a href="<?php echo esc_url( $item[1] ); ?>"<?php echo $item[2] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item[0] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<div class="site-nav__extra">
				<a class="site-nav__search" href="<?php echo esc_url( home_url( '/stores/#directory-search' ) ); ?>"><?php echo smt_icon( 'search' ); // phpcs:ignore ?><span><?php sm_e( 'Trouver une boutique', 'Find a store' ); ?></span></a>
				<a class="site-nav__lang" href="<?php echo esc_url( I18n::switch_url( $smt_other ) ); ?>" hreflang="<?php echo esc_attr( $smt_other ); ?>" lang="<?php echo esc_attr( $smt_other ); ?>"><?php echo 'en' === $smt_other ? 'English' : 'Français'; ?></a>
			</div>
		</nav>
		<a class="site-header__lang" href="<?php echo esc_url( I18n::switch_url( $smt_other ) ); ?>" hreflang="<?php echo esc_attr( $smt_other ); ?>" lang="<?php echo esc_attr( $smt_other ); ?>" aria-label="<?php echo esc_attr( 'en' === $smt_other ? 'English version' : 'Version française' ); ?>"><?php echo esc_html( strtoupper( $smt_other ) ); ?></a>
		<button class="nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" data-nav-toggle>
			<span class="nav-toggle__bars" aria-hidden="true"></span><span class="sr-only"><?php sm_e( 'Menu', 'Menu' ); ?></span>
		</button>
	</div>
</header>
