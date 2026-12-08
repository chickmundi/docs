<?php
/**
 * Own account: password and recent sign-in / activity history (shared by both apps).
 */

use StarMall\Activity_Log;
use StarMall\Roles;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$u = wp_get_current_user();
global $wpdb;
$history = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'activity' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT 25', $u->ID ) ); // phpcs:ignore
?>
<h1><?php sm_e( 'Mon compte', 'My account' ); ?></h1>
<div class="sm-grid-2">
	<section class="sm-panel">
		<h2><?php sm_e( 'Profil', 'Profile' ); ?></h2>
		<ul class="sm-kv">
			<li><?php sm_e( 'Nom', 'Name' ); ?> <strong><?php echo esc_html( $u->display_name ); ?></strong></li>
			<li>E-mail <strong><?php echo esc_html( $u->user_email ); ?></strong></li>
			<li><?php sm_e( 'Rôle', 'Role' ); ?> <strong><?php echo esc_html( Roles::label( $u->roles[0] ?? '' ) ); ?></strong></li>
		</ul>
		<p class="sm-muted"><?php sm_e( 'Pour changer d’adresse e-mail, contactez l’équipe STAR Mall.', 'To change your email address, contact the STAR Mall team.' ); ?></p>
	</section>
	<section class="sm-panel">
		<h2><?php sm_e( 'Changer de mot de passe', 'Change password' ); ?></h2>
		<?php echo View::form( 'password_change' ); // phpcs:ignore ?>
			<?php echo View::input( 'current_password', sm_t( 'Mot de passe actuel', 'Current password' ), '', array( 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'pass1', sm_t( 'Nouveau mot de passe', 'New password' ), '', array( 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'hint' => sm_t( '12 caractères minimum.', 'At least 12 characters.' ) ) ); // phpcs:ignore ?>
			<?php echo View::input( 'pass2', sm_t( 'Confirmer', 'Confirm' ), '', array( 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password' ) ); // phpcs:ignore ?>
			<button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Changer le mot de passe', 'Change password' ); ?></button>
		</form>
	</section>
</div>
<section class="sm-panel">
	<h2><?php sm_e( 'Historique de mon compte', 'My account history' ); ?></h2>
	<ul class="sm-feed">
		<?php foreach ( $history as $a ) : ?>
			<li><?php echo esc_html( Activity_Log::label( $a->action ) ); ?> <time><?php echo View::mysql_date( $a->created_at ); // phpcs:ignore ?></time></li>
		<?php endforeach; ?>
	</ul>
</section>
