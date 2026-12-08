<?php
/**
 * Mall: product moderation.
 */

use StarMall\Post_Types;
use StarMall\Products;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$rows = Products::admin_list();
usort( $rows, static fn( $a, $b ) => ( 'pending' === $b->post_status ) <=> ( 'pending' === $a->post_status ) );
?>
<h1><?php sm_e( 'Produits & services', 'Products & services' ); ?></h1>
<p class="sm-lede"><?php sm_e( 'Masquez un produit non conforme (prix trompeur, image sans droits, contenu inapproprié) ; la boutique reçoit votre message.', 'Hide a non-compliant product (misleading price, image without rights, inappropriate content); the store receives your message.' ); ?></p>
<?php if ( ! $rows ) : ?><?php echo View::empty_state( sm_t( 'Aucun produit.', 'No products.' ) ); // phpcs:ignore ?><?php else : ?>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Produit', 'Product' ); ?></th><th><?php sm_e( 'Boutique', 'Store' ); ?></th><th><?php sm_e( 'Prix', 'Price' ); ?></th><th><?php sm_e( 'Statut', 'Status' ); ?></th><th><?php sm_e( 'Action', 'Action' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( $rows as $p ) : ?>
		<tr>
			<td><?php echo esc_html( $p->post_title ); ?></td>
			<td><?php echo esc_html( get_the_title( Tenancy::store_of( $p ) ) ); ?></td>
			<td><?php echo esc_html( sm_format_xaf( get_post_meta( $p->ID, '_sm_price', true ) ) ?: '—' ); ?></td>
			<td><?php echo View::badge( $p->post_status, Post_Types::PRODUCT ); // phpcs:ignore ?></td>
			<td>
				<?php echo View::form( 'product_moderate', $p->ID, false, 'sm-form--inline' ); // phpcs:ignore ?>
					<?php if ( 'publish' === $p->post_status ) : ?>
						<input type="text" name="note" placeholder="<?php echo esc_attr( sm_t( 'Motif', 'Reason' ) ); ?>" required maxlength="300">
						<button class="sm-link sm-link--danger" type="submit" name="decision" value="hide"><?php sm_e( 'Masquer', 'Hide' ); ?></button>
					<?php else : ?>
						<button class="sm-link" type="submit" name="decision" value="publish"><?php sm_e( 'Publier', 'Publish' ); ?></button>
					<?php endif; ?>
				</form>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php endif; ?>
