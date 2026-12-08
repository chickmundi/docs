<?php
/**
 * Newsletter unsubscribe: the link shows a confirmation button (a GET never changes data).
 */

use StarMall\Forms;
use StarMall\Flash;
use StarMall\Newsletter;

defined( 'ABSPATH' ) || exit;

$sm_token = isset( $_GET['token'] ) ? preg_replace( '/[^a-f0-9]/', '', (string) wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore
$sm_sub   = $sm_token ? Newsletter::find_by_token( $sm_token ) : null;
$sm_flash = Flash::get( 'sm_unsubscribe' );
get_header();
?>
<main id="main" class="page-app-login">
	<div class="wrap wrap--narrow">
		<h1 class="t-display-s"><?php sm_e( 'Newsletter STAR Mall', 'STAR Mall newsletter' ); ?></h1>
		<?php if ( $sm_flash ) : ?>
			<p class="lede" role="status"><?php echo esc_html( $sm_flash['ok'] ?? $sm_flash['error'] ?? '' ); ?></p>
		<?php elseif ( ! $sm_sub ) : ?>
			<p class="lede"><?php sm_e( 'Ce lien de désabonnement est invalide ou a déjà été utilisé.', 'This unsubscribe link is invalid or was already used.' ); ?></p>
		<?php elseif ( 'unsubscribed' === $sm_sub->status ) : ?>
			<p class="lede"><?php sm_e( 'Cette adresse est déjà désabonnée.', 'This address is already unsubscribed.' ); ?></p>
		<?php else : ?>
			<p class="lede"><?php sm_e( 'Confirmez pour ne plus recevoir la newsletter STAR Mall.', 'Confirm to stop receiving the STAR Mall newsletter.' ); ?></p>
			<form method="post" action="<?php echo esc_url( Forms::action_url() ); ?>">
				<?php echo Forms::fields( 'sm_unsubscribe' ); // phpcs:ignore ?>
				<input type="hidden" name="token" value="<?php echo esc_attr( $sm_token ); ?>">
				<button class="btn btn--primary" type="submit"><?php sm_e( 'Me désabonner', 'Unsubscribe' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
