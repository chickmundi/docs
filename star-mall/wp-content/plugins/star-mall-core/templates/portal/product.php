<?php
/**
 * Tenant: create / edit a product or service.
 */

use StarMall\Post_Types;
use StarMall\Router;
use StarMall\Settings;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$id = Router::$id;
$p  = $id ? Tenancy::owned_post( $id, Post_Types::PRODUCT, 'sm_tenant_products' ) : null;
$m  = static fn( $k ) => $p ? (string) get_post_meta( $p->ID, '_sm_' . $k, true ) : '';
$cat = $p ? wp_get_object_terms( $p->ID, 'sm_product_cat', array( 'fields' => 'ids' ) ) : array();
?>
<p><a href="<?php echo View::link( 'products' ); // phpcs:ignore ?>">← <?php sm_e( 'Produits & services', 'Products & services' ); ?></a></p>
<h1><?php echo $p ? esc_html( $p->post_title ) : esc_html( sm_t( 'Nouveau produit ou service', 'New product or service' ) ); ?></h1>
<?php if ( $p ) : ?><p><?php echo View::badge( $p->post_status, Post_Types::PRODUCT ); // phpcs:ignore ?></p><?php endif; ?>
<?php if ( $p && 'sm_rejected' === $p->post_status && $m( 'review_note' ) ) : ?>
	<div class="sm-notice sm-notice--warn"><p><strong><?php sm_e( 'Message de l’équipe STAR Mall :', 'Message from the STAR Mall team:' ); ?></strong> <?php echo esc_html( $m( 'review_note' ) ); ?></p></div>
<?php endif; ?>
<?php if ( Settings::get( 'tenant_products_need_review' ) ) : ?>
	<p class="sm-muted"><?php sm_e( 'Les produits sont publiés après validation par l’équipe STAR Mall.', 'Products are published after approval by the STAR Mall team.' ); ?></p>
<?php endif; ?>

<?php echo View::form( 'product_save', $id, true ); // phpcs:ignore ?>
	<div class="sm-panel">
		<?php echo View::select( 'kind', sm_t( 'Type', 'Type' ), array( 'product' => sm_t( 'Produit', 'Product' ), 'service' => sm_t( 'Service', 'Service' ) ), $m( 'kind' ) ?: 'product' ); // phpcs:ignore ?>
		<?php echo View::pair( 'input', 'title', sm_t( 'Nom', 'Name' ), $p->post_title ?? '', $m( 'title_en' ), array( 'required' => true, 'maxlength' => 140 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'excerpt', sm_t( 'Description', 'Description' ), $p->post_excerpt ?? '', $m( 'excerpt_en' ), array( 'rows' => 3, 'maxlength' => 600 ) ); // phpcs:ignore ?>
		<?php echo View::select( 'category_id', sm_t( 'Catégorie', 'Category' ), View::terms( 'sm_product_cat' ), $cat[0] ?? '', array( 'empty' => sm_t( '— Choisir —', '— Choose —' ) ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'price', sm_t( 'Prix (FCFA, facultatif)', 'Price (XAF, optional)' ), $m( 'price' ), array( 'type' => 'number', 'min' => 0, 'step' => 1, 'hint' => sm_t( 'Laissez vide pour ne pas afficher de prix.', 'Leave empty to show no price.' ) ) ); // phpcs:ignore ?>
			<?php echo View::input( 'promo_price', sm_t( 'Prix promotionnel (FCFA, facultatif)', 'Promotional price (XAF, optional)' ), $m( 'promo_price' ), array( 'type' => 'number', 'min' => 0, 'step' => 1 ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::select( 'availability', sm_t( 'Disponibilité', 'Availability' ), array( 'in_stock' => \StarMall\Products::availability_label( 'in_stock' ), 'limited' => \StarMall\Products::availability_label( 'limited' ), 'on_order' => \StarMall\Products::availability_label( 'on_order' ), 'out' => \StarMall\Products::availability_label( 'out' ) ), $m( 'availability' ), array( 'empty' => sm_t( 'Ne pas afficher', 'Do not show' ) ) ); // phpcs:ignore ?>
		<?php echo View::file( 'image', sm_t( 'Photo', 'Photo' ), sm_t( 'Une photo réelle du produit que vous avez le droit d’utiliser.', 'A real photo of the product that you have the right to use.' ), false, $p ? (int) get_post_thumbnail_id( $p ) : 0 ); // phpcs:ignore ?>
		<?php echo View::check( 'published', sm_t( 'Visible sur ma fiche', 'Visible on my page' ), $p ? in_array( $p->post_status, array( 'publish', 'pending' ), true ) : true ); // phpcs:ignore ?>
		<?php echo View::check( 'featured', sm_t( 'Mettre en avant sur ma fiche', 'Highlight on my page' ), (bool) $m( 'featured' ) ); // phpcs:ignore ?>
	</div>
	<p class="sm-actions"><button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Enregistrer', 'Save' ); ?></button></p>
</form>
<?php if ( $p ) : ?>
	<?php echo View::form( 'product_delete', $id, false, 'sm-inline sm-danger-zone' ); // phpcs:ignore ?>
		<button class="sm-btn sm-btn--danger" type="submit" data-confirm="<?php echo esc_attr( sm_t( 'Supprimer ce produit ?', 'Delete this product?' ) ); ?>"><?php sm_e( 'Supprimer', 'Delete' ); ?></button>
	</form>
<?php endif; ?>
