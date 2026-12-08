<?php
/**
 * Tenant owner: store team (staff accounts of this store only).
 */

use StarMall\Roles;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$store_id = Tenancy::current_store_id( 'sm_tenant_team' );
?>
<h1><?php sm_e( 'Équipe', 'Team' ); ?></h1>
<p class="sm-lede"><?php sm_e( 'Les employés peuvent modifier la fiche, les produits, les promotions et répondre aux demandes, mais pas gérer l’équipe.', 'Staff can edit the profile, products, promotions and answer enquiries, but cannot manage the team.' ); ?></p>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Nom', 'Name' ); ?></th><th>E-mail</th><th><?php sm_e( 'Rôle', 'Role' ); ?></th><th><?php sm_e( 'Accès', 'Access' ); ?></th><th></th></tr></thead>
	<tbody>
	<?php foreach ( Tenancy::store_users( $store_id ) as $u ) : $status = Tenancy::user_status( $u->ID ); ?>
		<tr>
			<td><?php echo esc_html( $u->display_name ); ?></td>
			<td><?php echo esc_html( $u->user_email ); ?></td>
			<td><?php echo esc_html( Roles::label( $u->roles[0] ?? '' ) ); ?></td>
			<td><span class="sm-badge sm-badge--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( 'active' === $status ? sm_t( 'Actif', 'Active' ) : sm_t( 'Suspendu', 'Suspended' ) ); ?></span></td>
			<td>
				<?php if ( in_array( 'sm_tenant_staff', $u->roles, true ) && get_current_user_id() !== $u->ID ) : ?>
					<?php echo View::form( 'member_status', 0, false, 'sm-inline' ); // phpcs:ignore ?>
						<input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>">
						<input type="hidden" name="status" value="<?php echo 'active' === $status ? 'suspended' : 'active'; ?>">
						<button class="sm-link" type="submit"><?php echo esc_html( 'active' === $status ? sm_t( 'Suspendre', 'Suspend' ) : sm_t( 'Réactiver', 'Reactivate' ) ); ?></button>
					</form>
				<?php endif; ?>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<section class="sm-panel">
	<h2><?php sm_e( 'Inviter un employé', 'Invite a staff member' ); ?></h2>
	<?php echo View::form( 'team_invite' ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'name', sm_t( 'Nom', 'Name' ), '', array( 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'email', 'E-mail', '', array( 'type' => 'email', 'required' => true ) ); // phpcs:ignore ?>
		</div>
		<button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Envoyer l’invitation', 'Send invitation' ); ?></button>
	</form>
</section>
