<?php
/**
 * Mall: create / edit a store, its status and its accounts.
 */

use StarMall\Post_Types;
use StarMall\Roles;
use StarMall\Router;
use StarMall\Stores;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_manage_tenants' );
$id = Router::$id;
$s  = $id ? get_post( $id ) : null;
if ( $id && ( ! $s || Post_Types::STORE !== $s->post_type || 'trash' === $s->post_status ) ) {
	throw new \StarMall\Access_Denied();
}
$m      = static fn( $k ) => $s ? Stores::meta( $s->ID, $k ) : '';
$cat    = $s ? Stores::category( $s ) : null;
$brands = $s ? wp_get_object_terms( $s->ID, 'sm_brand', array( 'fields' => 'names' ) ) : array();
?>
<p><a href="<?php echo View::link( 'tenants' ); // phpcs:ignore ?>">← <?php sm_e( 'Boutiques', 'Stores' ); ?></a></p>
<div class="sm-head">
	<h1><?php echo $s ? esc_html( $s->post_title ) : esc_html( sm_t( 'Nouvelle boutique', 'New store' ) ); ?></h1>
	<?php if ( $s ) : ?><a class="sm-btn sm-btn--quiet" href="<?php echo esc_url( get_permalink( $s ) ); ?>" target="_blank" rel="noopener"><?php sm_e( 'Voir la fiche', 'View page' ); ?></a><?php endif; ?>
</div>

<?php if ( $s ) : ?>
<section class="sm-panel sm-row">
	<p><?php sm_e( 'Statut :', 'Status:' ); ?> <strong><?php echo esc_html( Post_Types::status_label( $s->post_status, Post_Types::STORE ) ); ?></strong></p>
	<?php foreach ( array( 'active' => sm_t( 'Activer', 'Activate' ), 'inactive' => sm_t( 'Désactiver', 'Deactivate' ), 'suspended' => sm_t( 'Suspendre', 'Suspend' ) ) as $st => $label ) : ?>
		<?php echo View::form( 'store_status', $s->ID, false, 'sm-inline' ); // phpcs:ignore ?>
			<input type="hidden" name="status" value="<?php echo esc_attr( $st ); ?>">
			<button class="sm-btn<?php echo 'suspended' === $st ? ' sm-btn--danger' : ''; ?>" type="submit"<?php echo 'suspended' === $st ? ' data-confirm="' . esc_attr( sm_t( 'Suspendre la boutique ? Ses comptes seront aussi suspendus et déconnectés.', 'Suspend the store? Its accounts will be suspended and signed out too.' ) ) . '"' : ''; ?>><?php echo esc_html( $label ); ?></button>
		</form>
	<?php endforeach; ?>
</section>
<?php endif; ?>

<?php echo View::form( 'store_save', $id, true ); // phpcs:ignore ?>
	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Identité', 'Identity' ); ?></legend>
		<div class="sm-pair">
			<?php echo View::input( 'name', sm_t( 'Nom (FR)', 'Name (FR)' ), $s->post_title ?? '', array( 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'title_en', sm_t( 'Nom (EN, si différent)', 'Name (EN, if different)' ), $m( 'title_en' ) ); // phpcs:ignore ?>
		</div>
		<?php if ( ! $s ) : ?><?php echo View::input( 'slug', sm_t( 'Adresse (slug)', 'Address (slug)' ), '', array( 'hint' => sm_t( 'Ex. : maison-kayser → /stores/maison-kayser/', 'E.g. maison-kayser → /stores/maison-kayser/' ) ) ); // phpcs:ignore ?><?php endif; ?>
		<?php echo View::select( 'category_id', sm_t( 'Catégorie', 'Category' ), View::terms( 'sm_store_cat' ), $cat ? $cat->term_id : '', array( 'required' => true, 'empty' => sm_t( '— Choisir —', '— Choose —' ) ) ); // phpcs:ignore ?>
		<?php echo View::input( 'brands', sm_t( 'Marques (séparées par des virgules)', 'Brands (comma-separated)' ), implode( ', ', $brands ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'location', sm_t( 'Emplacement dans le mall', 'Location in the mall' ), $m( 'location' ) ); // phpcs:ignore ?>
			<?php echo View::check( 'location_verified', sm_t( 'Emplacement vérifié (affiché publiquement)', 'Location verified (shown publicly)' ), (bool) $m( 'location_verified' ) ); // phpcs:ignore ?>
		</div>
		<div class="sm-pair">
			<?php echo View::file( 'logo', sm_t( 'Logo officiel', 'Official logo' ), sm_t( 'Uniquement un logo fourni ou autorisé par la marque.', 'Only a logo supplied or authorised by the brand.' ), false, (int) $m( 'logo_id' ) ); // phpcs:ignore ?>
			<?php echo View::file( 'cover', sm_t( 'Couverture', 'Cover' ), '', false, $s ? (int) get_post_thumbnail_id( $s ) : 0 ); // phpcs:ignore ?>
		</div>
		<?php if ( $s ) : ?>
			<?php echo View::check( 'remove_logo', sm_t( 'Retirer le logo', 'Remove the logo' ) ); // phpcs:ignore ?>
			<?php echo View::check( 'remove_cover', sm_t( 'Retirer la couverture', 'Remove the cover' ) ); // phpcs:ignore ?>
		<?php endif; ?>
	</fieldset>
	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Contenu', 'Content' ); ?></legend>
		<?php echo View::pair( 'textarea', 'excerpt', sm_t( 'Description courte', 'Short description' ), $s->post_excerpt ?? '', $m( 'excerpt_en' ), array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'content', sm_t( 'Description complète', 'Full description' ), $s->post_content ?? '', $m( 'content_en' ), array( 'rows' => 5 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'services_fr', sm_t( 'Services', 'Services' ), $m( 'services_fr' ), $m( 'services_en' ), array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'hours_fr', sm_t( 'Horaires', 'Hours' ), $m( 'hours_fr' ), $m( 'hours_en' ), array( 'rows' => 3 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'payment_fr', sm_t( 'Paiement', 'Payment' ), $m( 'payment_fr' ), $m( 'payment_en' ), array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<?php echo View::check( 'payment_verified', sm_t( 'Moyens de paiement vérifiés', 'Payment methods verified' ), (bool) $m( 'payment_verified' ) ); // phpcs:ignore ?>
		<?php echo View::check( 'catalogue', sm_t( 'Afficher le catalogue produits', 'Show the product catalogue' ), $s ? (bool) $m( 'catalogue' ) : true ); // phpcs:ignore ?>
	</fieldset>
	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Contact', 'Contact' ); ?></legend>
		<div class="sm-pair">
			<?php foreach ( array( 'phone' => sm_t( 'Téléphone', 'Phone' ), 'whatsapp' => 'WhatsApp', 'email' => 'E-mail', 'website' => sm_t( 'Site web', 'Website' ), 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok' ) as $k => $label ) : ?>
				<?php echo View::input( $k, $label, $m( $k ), array( 'type' => in_array( $k, array( 'phone', 'whatsapp' ), true ) ? 'tel' : ( 'email' === $k ? 'email' : 'url' ) ) ); // phpcs:ignore ?>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<p class="sm-actions"><button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Enregistrer', 'Save' ); ?></button></p>
</form>

<?php if ( $s ) : ?>
<section class="sm-panel">
	<h2><?php sm_e( 'Comptes de la boutique', 'Store accounts' ); ?></h2>
	<table class="sm-table">
		<thead><tr><th><?php sm_e( 'Nom', 'Name' ); ?></th><th>E-mail</th><th><?php sm_e( 'Rôle', 'Role' ); ?></th><th><?php sm_e( 'Accès', 'Access' ); ?></th><th></th></tr></thead>
		<tbody>
		<?php foreach ( Tenancy::store_users( $s->ID ) as $u ) : $us = Tenancy::user_status( $u->ID ); ?>
			<tr>
				<td><?php echo esc_html( $u->display_name ); ?></td>
				<td><?php echo esc_html( $u->user_email ); ?></td>
				<td><?php echo esc_html( Roles::label( $u->roles[0] ?? '' ) ); ?></td>
				<td><span class="sm-badge sm-badge--<?php echo esc_attr( $us ); ?>"><?php echo esc_html( 'active' === $us ? sm_t( 'Actif', 'Active' ) : sm_t( 'Suspendu', 'Suspended' ) ); ?></span></td>
				<td class="sm-row">
					<?php echo View::form( 'user_status', 0, false, 'sm-inline' ); // phpcs:ignore ?>
						<input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>"><input type="hidden" name="status" value="<?php echo 'active' === $us ? 'suspended' : 'active'; ?>">
						<button class="sm-link" type="submit"><?php echo esc_html( 'active' === $us ? sm_t( 'Suspendre', 'Suspend' ) : sm_t( 'Réactiver', 'Reactivate' ) ); ?></button>
					</form>
					<?php echo View::form( 'user_reset', 0, false, 'sm-inline' ); // phpcs:ignore ?>
						<input type="hidden" name="user_id" value="<?php echo (int) $u->ID; ?>">
						<button class="sm-link" type="submit"><?php sm_e( 'Envoyer un lien de mot de passe', 'Send password link' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<h3><?php sm_e( 'Ajouter un compte', 'Add an account' ); ?></h3>
	<?php echo View::form( 'tenant_user_add', $s->ID ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'name', sm_t( 'Nom', 'Name' ), '', array( 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'email', 'E-mail', '', array( 'type' => 'email', 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::select( 'role', sm_t( 'Rôle', 'Role' ), array( 'owner' => Roles::label( 'sm_tenant_owner' ), 'staff' => Roles::label( 'sm_tenant_staff' ) ), 'owner' ); // phpcs:ignore ?>
			<?php echo View::select( 'locale', sm_t( 'Langue des e-mails', 'Email language' ), array( 'fr' => 'Français', 'en' => 'English' ), 'fr' ); // phpcs:ignore ?>
		</div>
		<button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Créer et envoyer le lien', 'Create and send link' ); ?></button>
	</form>
</section>

<section class="sm-panel sm-danger-zone">
	<h2><?php sm_e( 'Supprimer la boutique', 'Delete the store' ); ?></h2>
	<p><?php sm_e( 'Met la fiche, ses produits, promotions et animations à la corbeille et détache ses comptes. Préférez « Désactiver » si la boutique ferme temporairement.', 'Moves the profile, its products, promotions and activities to the trash and detaches its accounts. Prefer "Deactivate" if the store closes temporarily.' ); ?></p>
	<?php echo View::form( 'store_delete', $s->ID ); // phpcs:ignore ?>
		<?php echo View::input( 'confirm', sm_t( 'Tapez SUPPRIMER pour confirmer', 'Type DELETE to confirm' ), '' ); // phpcs:ignore ?>
		<button class="sm-btn sm-btn--danger" type="submit"><?php sm_e( 'Supprimer définitivement la boutique', 'Delete the store' ); ?></button>
	</form>
</section>
<?php endif; ?>
