<?php
/**
 * Mall: review a tenant promotion, or create / edit a mall campaign.
 */

use StarMall\Post_Types;
use StarMall\Router;
use StarMall\Stores;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_review_content' );
$id = Router::$id;
$p  = $id ? get_post( $id ) : null;
if ( $id && ( ! $p || Post_Types::PROMOTION !== $p->post_type ) ) {
	throw new \StarMall\Access_Denied();
}
$m        = static fn( $k ) => $p ? (string) get_post_meta( $p->ID, '_sm_' . $k, true ) : '';
$sid      = $p ? Tenancy::store_of( $p ) : 0;
$type     = $p ? wp_get_object_terms( $p->ID, 'sm_promo_type', array( 'fields' => 'ids' ) ) : array();
$can_edit = current_user_can( 'sm_manage_campaigns' );
$stores   = array( 0 => sm_t( 'STAR Mall (campagne du mall)', 'STAR Mall (mall campaign)' ) );
foreach ( get_posts( array( 'post_type' => Post_Types::STORE, 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $s ) {
	$stores[ $s->ID ] = $s->post_title;
}
?>
<p><a href="<?php echo View::link( 'promotions' ); // phpcs:ignore ?>">← <?php sm_e( 'Promotions', 'Promotions' ); ?></a></p>
<div class="sm-head">
	<h1><?php echo $p ? esc_html( $p->post_title ) : esc_html( sm_t( 'Nouvelle campagne', 'New campaign' ) ); ?></h1>
	<?php if ( $p && 'publish' === $p->post_status ) : ?><a class="sm-btn sm-btn--quiet" href="<?php echo esc_url( get_permalink( $p ) ); ?>" target="_blank" rel="noopener"><?php sm_e( 'Voir en ligne', 'View live' ); ?></a><?php endif; ?>
</div>
<?php if ( $p ) : ?>
	<p><?php echo View::badge( $p->post_status, Post_Types::PROMOTION ); // phpcs:ignore ?> · <?php echo esc_html( $sid ? get_the_title( $sid ) : 'STAR Mall' ); ?> · <?php echo View::date( $m( 'start' ), true ); // phpcs:ignore ?> → <?php echo View::date( $m( 'end' ), true ); // phpcs:ignore ?></p>
<?php endif; ?>

<?php if ( $p && in_array( $p->post_status, array( 'pending', 'sm_changes', 'sm_rejected', 'draft' ), true ) ) : ?>
<section class="sm-panel sm-review">
	<h2><?php sm_e( 'Décision', 'Decision' ); ?></h2>
	<div class="sm-preview">
		<?php if ( has_post_thumbnail( $p ) ) : ?><img src="<?php echo esc_url( get_the_post_thumbnail_url( $p, 'medium' ) ); ?>" alt=""><?php endif; ?>
		<div>
			<?php if ( $m( 'highlight' ) ) : ?><p class="sm-highlight"><?php echo esc_html( $m( 'highlight' ) ); ?></p><?php endif; ?>
			<p><?php echo esc_html( $p->post_excerpt ); ?></p>
			<?php if ( $m( 'terms' ) ) : ?><p class="sm-muted"><?php echo esc_html( $m( 'terms' ) ); ?></p><?php endif; ?>
			<?php if ( $m( 'title_en' ) || $m( 'excerpt_en' ) ) : ?><p class="sm-muted" lang="en">EN : <?php echo esc_html( $m( 'title_en' ) ); ?> — <?php echo esc_html( $m( 'excerpt_en' ) ); ?></p><?php endif; ?>
		</div>
	</div>
	<?php echo View::form( 'promotion_review', $p->ID ); // phpcs:ignore ?>
		<?php echo View::textarea( 'note', sm_t( 'Message à la boutique (obligatoire pour une correction ou un refus)', 'Message to the store (required to request changes or reject)' ), '', array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<p class="sm-actions">
			<button class="sm-btn sm-btn--primary" type="submit" name="decision" value="approve"><?php sm_e( 'Approuver', 'Approve' ); ?></button>
			<button class="sm-btn" type="submit" name="decision" value="changes"><?php sm_e( 'Demander des corrections', 'Request changes' ); ?></button>
			<button class="sm-btn sm-btn--danger" type="submit" name="decision" value="reject"><?php sm_e( 'Refuser', 'Reject' ); ?></button>
		</p>
		<p class="sm-muted"><?php sm_e( 'Une offre approuvée est publiée à sa date de début, puis expire automatiquement.', 'An approved offer goes live on its start date, then expires automatically.' ); ?></p>
	</form>
</section>
<?php endif; ?>

<?php if ( $p && $can_edit && ! in_array( $p->post_status, array( 'sm_archived' ), true ) ) : ?>
<section class="sm-panel sm-row">
	<?php echo View::form( 'promotion_feature', $p->ID, false, 'sm-inline' ); // phpcs:ignore ?>
		<input type="hidden" name="featured" value="<?php echo $m( 'featured' ) ? '0' : '1'; ?>">
		<button class="sm-btn" type="submit"><?php echo esc_html( $m( 'featured' ) ? sm_t( 'Retirer de la une', 'Unfeature' ) : sm_t( 'Mettre à la une', 'Feature' ) ); ?></button>
	</form>
	<?php echo View::form( 'promotion_archive', $p->ID, false, 'sm-inline' ); // phpcs:ignore ?>
		<button class="sm-btn sm-btn--quiet" type="submit" data-confirm="<?php echo esc_attr( sm_t( 'Archiver cette promotion ? Elle disparaîtra du site.', 'Archive this promotion? It will disappear from the site.' ) ); ?>"><?php sm_e( 'Archiver', 'Archive' ); ?></button>
	</form>
</section>
<?php endif; ?>

<?php if ( $can_edit ) : ?>
<details class="sm-panel"<?php echo $p ? '' : ' open'; ?>>
	<summary><h2><?php echo $p ? esc_html( sm_t( 'Modifier le contenu', 'Edit content' ) ) : esc_html( sm_t( 'Contenu', 'Content' ) ); ?></h2></summary>
	<?php echo View::form( 'promotion_save', $id, true ); // phpcs:ignore ?>
		<?php if ( ! $p ) : ?><?php echo View::select( 'store_id', sm_t( 'Boutique', 'Store' ), $stores, 0 ); // phpcs:ignore ?><?php endif; ?>
		<?php echo View::select( 'type_id', sm_t( 'Type', 'Type' ), View::terms( 'sm_promo_type' ), $type[0] ?? '', array( 'required' => true, 'empty' => sm_t( '— Choisir —', '— Choose —' ) ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'input', 'title', sm_t( 'Titre', 'Title' ), $p->post_title ?? '', $m( 'title_en' ), array( 'required' => true ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'input', 'highlight', sm_t( 'Accroche', 'Highlight' ), $m( 'highlight' ), $m( 'highlight_en' ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'excerpt', sm_t( 'Description', 'Description' ), $p->post_excerpt ?? '', $m( 'excerpt_en' ), array( 'rows' => 3, 'required' => true ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'start', sm_t( 'Début', 'Start' ), $p ? sm_local_input( $m( 'start' ) ) : '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'end', sm_t( 'Fin', 'End' ), $p ? sm_local_input( $m( 'end' ) ) : '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::pair( 'textarea', 'terms', sm_t( 'Conditions', 'Terms' ), $m( 'terms' ), $m( 'terms_en' ), array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'cta_label', sm_t( 'Bouton', 'Button' ), $m( 'cta_label' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'cta_url', sm_t( 'Lien du bouton', 'Button link' ), $m( 'cta_url' ), array( 'type' => 'url' ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::file( 'image', sm_t( 'Visuel', 'Image' ), '', false, $p ? (int) get_post_thumbnail_id( $p ) : 0 ); // phpcs:ignore ?>
		<?php echo View::check( 'featured', sm_t( 'À la une', 'Featured' ), (bool) $m( 'featured' ) ); // phpcs:ignore ?>
		<p class="sm-actions">
			<button class="sm-btn" type="submit"><?php sm_e( 'Enregistrer', 'Save' ); ?></button>
			<button class="sm-btn sm-btn--primary" type="submit" name="publish" value="1"><?php sm_e( 'Enregistrer et publier', 'Save and publish' ); ?></button>
		</p>
	</form>
</details>
<?php endif; ?>
