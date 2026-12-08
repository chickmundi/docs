<?php
/**
 * Signed in, but not allowed into this area (or account suspended).
 *
 * @var string $sm_message
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="page-app-login">
	<div class="wrap wrap--narrow">
		<h1 class="t-display-s"><?php sm_e( 'Accès refusé', 'Access denied' ); ?></h1>
		<p class="lede"><?php echo esc_html( $sm_message ? $sm_message : sm_t( 'Votre compte ne donne pas accès à cet espace, ou il est suspendu. Contactez l’équipe STAR Mall si vous pensez que c’est une erreur.', 'Your account does not give access to this area, or it is suspended. Contact the STAR Mall team if you think this is a mistake.' ) ); ?></p>
		<p><a class="btn" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php sm_e( 'Se déconnecter', 'Sign out' ); ?></a></p>
	</div>
</main>
<?php
get_footer();
