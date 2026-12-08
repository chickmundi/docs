<?php
/**
 * Tenant: products & services list.
 */

use StarMall\Products;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$items = Products::tenant_list();
?>
<div class="sm-head">
	<h1><?php sm_e( 'Produits & services', 'Products & services' ); ?></h1>
	<a class="sm-btn sm-btn--primary" href="<?php echo View::link( 'product' ); // phpcs:ignore ?>"><?php sm_e( 'Ajouter', 'Add' ); ?></a>
</div>
<?php if ( ! $items ) : ?>
	<?php echo View::empty_state( sm_t( 'Ajoutez vos produits phares ou vos services : ils apparaîtront sur votre fiche publique. Le prix est facultatif.', 'Add your key products or services: they will appear on your public page. The price is optional.' ), sm_t( 'Ajouter un produit', 'Add a product' ), \StarMall\Router::url( 'portal', 'product' ) ); // phpcs:ignore ?>
<?php else : ?>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Nom', 'Name' ); ?></th><th><?php sm_e( 'Prix', 'Price' ); ?></th><th><?php sm_e( 'Statut', 'Status' ); ?></th><th><?php sm_e( 'Modifié', 'Updated' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( $items as $p ) : ?>
		<tr>
			<td><a href="<?php echo View::link( 'product', $p->ID ); // phpcs:ignore ?>"><?php echo esc_html( $p->post_title ); ?></a></td>
			<td><?php echo esc_html( sm_format_xaf( get_post_meta( $p->ID, '_sm_price', true ) ) ?: '—' ); ?></td>
			<td><?php echo View::badge( $p->post_status, 'sm_product' ); // phpcs:ignore ?></td>
			<td><?php echo View::date( strtotime( $p->post_modified_gmt . ' UTC' ) ); // phpcs:ignore ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php endif; ?>
