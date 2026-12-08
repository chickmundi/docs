<?php
/**
 * Platform administrators: mall staff accounts and roles.
 */

use StarMall\Roles;
use StarMall\Stores;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_manage_platform' );
$staff   = get_users( array( 'role__in' => Roles::assignable_mall_roles(), 'orderby' => 'display_name' ) );
$tenants = get_users( array( 'role__in' => array( 'sm_tenant_owner', 'sm_tenant_staff' ), 'orderby' => 'display_name', 'number' => 500 ) );
$roles   = array();
foreach ( Roles::assignable_mall_roles() as $r ) {
	$roles[ $r ] = Roles::label( $r );
}
?>
<h1><?php sm_e( 'Utilisateurs', 'Users' ); ?></h1>
<section class="sm-panel">
	<h2><?php sm_e( 'Équipe du mall', 'Mall team' ); ?></h2>
	<table class="sm-table">
		<thead><tr><th><?php sm_e( 'Nom', 'Name' ); ?></th><th>E-mail</th><th><?php sm_e( 'Rôle', 'Role' ); ?></th><th><?php sm_e( 'Accès', 'Access' ); ?></th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $staff as $u ) : $st = Tenancy::user_status( $u->ID ); $self = get_current_user_id() === $u->ID; ?>
			<tr>
				<td><?php echo esc_html( $u->display_name ); ?></td>
				<td><?php echo esc_html( $u->user_email ); ?></td>
				<td>
					<?php if ( $self ) : ?><?php echo esc_html( Roles::label( $u->roles[0] ?? '' ) ); ?><?php else : ?>
					<?php echo View::form( 'user_role', 0, false, 'sm-form--inline' ); // phpcs:ignore ?>
						<input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>">
						<select name="role" aria-label="<?php sm_e( 'Rôle', 'Role' ); ?>"><?php foreach ( $roles as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( in_array( $k, $u->roles, true ) ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
						<button class="sm-link" type="submit"><?php sm_e( 'Changer', 'Change' ); ?></button>
					</form>
					<?php endif; ?>
				</td>
				<td><span class="sm-badge sm-badge--<?php echo esc_attr( $st ); ?>"><?php echo esc_html( 'active' === $st ? sm_t( 'Actif', 'Active' ) : sm_t( 'Suspendu', 'Suspended' ) ); ?></span></td>
				<td><?php if ( ! $self ) : ?>
					<?php echo View::form( 'user_status', 0, false, 'sm-inline' ); // phpcs:ignore ?>
						<input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>"><input type="hidden" name="status" value="<?php echo 'active' === $st ? 'suspended' : 'active'; ?>">
						<button class="sm-link" type="submit"><?php echo esc_html( 'active' === $st ? sm_t( 'Suspendre', 'Suspend' ) : sm_t( 'Réactiver', 'Reactivate' ) ); ?></button>
					</form>
				<?php endif; ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<h3><?php sm_e( 'Créer un compte d’équipe', 'Create a team account' ); ?></h3>
	<?php echo View::form( 'staff_create' ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'name', sm_t( 'Nom', 'Name' ), '', array( 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'email', 'E-mail', '', array( 'type' => 'email', 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::select( 'role', sm_t( 'Rôle', 'Role' ), $roles, 'sm_marketing_manager' ); // phpcs:ignore ?>
		</div>
		<button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Créer et envoyer le lien', 'Create and send link' ); ?></button>
	</form>
</section>
<section class="sm-panel">
	<h2><?php sm_e( 'Comptes boutiques', 'Store accounts' ); ?></h2>
	<table class="sm-table">
		<thead><tr><th><?php sm_e( 'Nom', 'Name' ); ?></th><th>E-mail</th><th><?php sm_e( 'Boutique', 'Store' ); ?></th><th><?php sm_e( 'Rôle', 'Role' ); ?></th><th><?php sm_e( 'Accès', 'Access' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $tenants as $u ) : $st = Tenancy::user_status( $u->ID ); $sid = sm_user_store_id( $u->ID ); ?>
			<tr>
				<td><?php echo esc_html( $u->display_name ); ?></td>
				<td><?php echo esc_html( $u->user_email ); ?></td>
				<td><?php if ( $sid ) : ?><a href="<?php echo View::link( 'tenant', $sid ); // phpcs:ignore ?>"><?php echo esc_html( get_the_title( $sid ) ); ?></a><?php else : ?>—<?php endif; ?></td>
				<td><?php echo esc_html( Roles::label( $u->roles[0] ?? '' ) ); ?></td>
				<td><span class="sm-badge sm-badge--<?php echo esc_attr( $st ); ?>"><?php echo esc_html( 'active' === $st ? sm_t( 'Actif', 'Active' ) : sm_t( 'Suspendu', 'Suspended' ) ); ?></span></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</section>
