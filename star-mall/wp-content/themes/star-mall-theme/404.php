<?php
/**
 * Not found.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<div class="wrap not-found">
		<h1>404</h1>
		<p class="lede"><?php sm_e( 'Cette page n’existe pas ou plus. Une offre terminée ou une boutique fermée n’est plus affichée.', 'This page does not exist, or no longer does. Ended offers and closed stores are no longer shown.' ); ?></p>
		<p class="store-actions">
			<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><?php sm_e( 'Voir les boutiques', 'See all stores' ); ?></a>
			<a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php sm_e( 'Retour à l’accueil', 'Back to home' ); ?></a>
		</p>
	</div>
</main>
<?php
get_footer();
