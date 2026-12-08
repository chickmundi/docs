<?php
/**
 * Layout of /tenant-portal/ and /mall-management/. $sm_body holds the rendered view.
 *
 * @var string $sm_body
 */

use StarMall\Router;
use StarMall\Notifications;
use StarMall\Settings;
use StarMall\I18n;

defined( 'ABSPATH' ) || exit;

$sm_is_portal = 'portal' === Router::$app;
$sm_store_id  = $sm_is_portal ? sm_user_store_id() : 0;
$sm_unread    = Notifications::unread_count( $sm_is_portal ? 'store' : 'mall', $sm_store_id );
$sm_user      = wp_get_current_user();
?><!doctype html>
<html lang="<?php echo esc_attr( sm_lang() ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( ( $sm_is_portal ? sm_t( 'Espace boutique', 'Store portal' ) : sm_t( 'Gestion du mall', 'Mall management' ) ) . ' | STAR Mall' ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( SM_URL . 'assets/css/app.css?v=' . SM_VERSION ); ?>">
<script src="<?php echo esc_url( SM_URL . 'assets/js/app.js?v=' . SM_VERSION ); ?>" defer></script>
</head>
<body class="sm-app sm-app--<?php echo esc_attr( Router::$app ); ?> view-<?php echo esc_attr( Router::$view ); ?>">
<a class="sm-skip" href="#sm-main"><?php sm_e( 'Aller au contenu', 'Skip to content' ); ?></a>
<?php if ( Settings::get( 'demo_mode' ) ) : ?>
	<div class="sm-demo-bar"><?php sm_e( 'Environnement de démonstration : les contenus marqués [DÉMO] sont fictifs.', 'Demonstration environment: content marked [DEMO] is fictitious.' ); ?></div>
<?php endif; ?>
<header class="sm-topbar">
	<button class="sm-topbar__menu" type="button" aria-controls="sm-nav" aria-expanded="false" data-sm-nav-toggle><span class="sm-sr"><?php sm_e( 'Menu', 'Menu' ); ?></span><svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path d="M2 5h16M2 10h16M2 15h16" stroke="currentColor" stroke-width="1.6"/></svg></button>
	<a class="sm-topbar__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">STAR<span>Mall</span></a>
	<span class="sm-topbar__area"><?php echo $sm_is_portal ? esc_html( get_the_title( $sm_store_id ) ) : esc_html( sm_t( 'Gestion du mall', 'Mall management' ) ); ?></span>
	<nav class="sm-topbar__tools" aria-label="<?php sm_e( 'Compte', 'Account' ); ?>">
		<a href="<?php echo esc_url( I18n::switch_url( 'en' === sm_lang() ? 'fr' : 'en' ) ); ?>" hreflang="<?php echo 'en' === sm_lang() ? 'fr' : 'en'; ?>" lang="<?php echo 'en' === sm_lang() ? 'fr' : 'en'; ?>"><?php echo 'en' === sm_lang() ? 'FR' : 'EN'; ?></a>
		<a href="<?php echo esc_url( Router::url( Router::$app, 'notifications' ) ); ?>" class="sm-topbar__bell">
			<?php sm_e( 'Notifications', 'Notifications' ); ?><?php if ( $sm_unread ) : ?> <span class="sm-count"><?php echo (int) $sm_unread; ?></span><?php endif; ?>
		</a>
		<a href="<?php echo esc_url( Router::url( Router::$app, 'account' ) ); ?>"><?php echo esc_html( $sm_user->display_name ); ?></a>
		<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php sm_e( 'Déconnexion', 'Sign out' ); ?></a>
	</nav>
</header>
<div class="sm-layout">
	<nav id="sm-nav" class="sm-nav" aria-label="<?php echo esc_attr( $sm_is_portal ? sm_t( 'Espace boutique', 'Store portal' ) : sm_t( 'Gestion du mall', 'Mall management' ) ); ?>">
		<ul>
		<?php
		$sm_parent = array( 'product' => 'products', 'promotion' => 'promotions', 'event' => 'events', 'tenant' => 'tenants' );
		$sm_active = $sm_parent[ Router::$view ] ?? Router::$view;
		foreach ( Router::nav() as $sm_key => $sm_item ) :
			?>
			<li><a href="<?php echo esc_url( Router::url( Router::$app, $sm_key ) ); ?>"<?php echo $sm_key === $sm_active ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $sm_item[0] ); ?><?php if ( $sm_item[2] ) : ?> <span class="sm-count"><?php echo (int) $sm_item[2]; ?></span><?php endif; ?></a></li>
		<?php endforeach; ?>
		</ul>
		<?php if ( $sm_is_portal ) : ?>
			<a class="sm-nav__public" href="<?php echo esc_url( get_permalink( $sm_store_id ) ); ?>" target="_blank" rel="noopener"><?php sm_e( 'Voir ma fiche publique', 'View my public page' ); ?></a>
		<?php endif; ?>
	</nav>
	<main id="sm-main" class="sm-main" tabindex="-1">
		<?php echo \StarMall\View::flash(); // phpcs:ignore -- escaped in View. ?>
		<?php echo $sm_body; // phpcs:ignore -- views escape their output. ?>
	</main>
</div>
</body>
</html>
