<?php
/**
 * Mall: store directory management.
 */

use StarMall\Post_Types;
use StarMall\Stores;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_manage_tenants' );
$q      = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore
$stores = get_posts( array( 'post_type' => Post_Types::STORE, 'post_status' => array( 'publish', 'draft', 'sm_suspended' ), 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC', 's' => $q ) );
$status = static fn( $p ) => 'publish' === $p->post_status ? 'active' : ( 'sm_suspended' === $p->post_status ? 'suspended' : 'inactive' );
?>
<div class="sm-head">
	<h1><?php sm_e( 'Boutiques', 'Stores' ); ?></h1>
	<a class="sm-btn sm-btn--primary" href="<?php echo View::link( 'tenant' ); // phpcs:ignore ?>"><?php sm_e( 'Ajouter une boutique', 'Add a store' ); ?></a>
</div>
<form class="sm-search" method="get"><label class="sm-sr" for="q"><?php sm_e( 'Rechercher', 'Search' ); ?></label><input id="q" type="search" name="q" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php echo esc_attr( sm_t( 'Rechercher une boutique', 'Search a store' ) ); ?>"><button class="sm-btn" type="submit"><?php sm_e( 'Rechercher', 'Search' ); ?></button></form>
<table class="sm-table">
	<thead><tr><th><?php sm_e( 'Boutique', 'Store' ); ?></th><th><?php sm_e( 'Catégorie', 'Category' ); ?></th><th><?php sm_e( 'Fiche', 'Profile' ); ?></th><th><?php sm_e( 'Comptes', 'Accounts' ); ?></th><th><?php sm_e( 'À la une', 'Featured' ); ?></th><th><?php sm_e( 'Statut', 'Status' ); ?></th></tr></thead>
	<tbody>
	<?php foreach ( $stores as $s ) : $cat = Stores::category( $s ); $c = Stores::completion( $s->ID ); ?>
		<tr>
			<td><a href="<?php echo View::link( 'tenant', $s->ID ); // phpcs:ignore ?>"><?php echo esc_html( $s->post_title ); ?></a></td>
			<td><?php echo esc_html( $cat ? sm_term_name( $cat ) : '—' ); ?></td>
			<td><?php echo (int) $c['percent']; ?> %</td>
			<td><?php echo count( Tenancy::store_users( $s->ID ) ); ?></td>
			<td><?php echo get_post_meta( $s->ID, '_sm_featured', true ) ? '★' : ''; ?></td>
			<td><span class="sm-badge sm-badge--<?php echo esc_attr( $status( $s ) ); ?>"><?php echo esc_html( Post_Types::status_label( $s->post_status, Post_Types::STORE ) ); ?></span></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php if ( current_user_can( 'sm_manage_campaigns' ) ) : ?>
<section class="sm-panel">
	<h2><?php sm_e( 'Boutiques à la une (page d’accueil)', 'Featured stores (homepage)' ); ?></h2>
	<p class="sm-muted"><?php sm_e( 'Cochez les boutiques à afficher ; l’ordre suit l’ordre de la liste.', 'Tick the stores to show; the order follows the list order.' ); ?></p>
	<?php echo View::form( 'stores_featured' ); // phpcs:ignore ?>
		<div class="sm-checks sm-checks--cols">
		<?php foreach ( $stores as $s ) : if ( 'publish' !== $s->post_status ) { continue; } ?>
			<label><input type="checkbox" name="featured[]" value="<?php echo (int) $s->ID; ?>" <?php checked( (bool) get_post_meta( $s->ID, '_sm_featured', true ) ); ?>> <?php echo esc_html( $s->post_title ); ?></label>
		<?php endforeach; ?>
		</div>
		<button class="sm-btn" type="submit"><?php sm_e( 'Enregistrer la sélection', 'Save selection' ); ?></button>
	</form>
</section>
<?php endif; ?>
