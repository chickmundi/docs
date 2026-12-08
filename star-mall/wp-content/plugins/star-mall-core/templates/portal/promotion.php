<?php
/**
 * Tenant: create / edit a promotion, save as draft or send for review.
 */

use StarMall\Post_Types;
use StarMall\Products;
use StarMall\Router;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$id     = Router::$id;
$p      = $id ? Tenancy::owned_post( $id, Post_Types::PROMOTION, 'sm_tenant_promotions' ) : null;
$m      = static fn( $k ) => $p ? (string) get_post_meta( $p->ID, '_sm_' . $k, true ) : '';
$type   = $p ? wp_get_object_terms( $p->ID, 'sm_promo_type', array( 'fields' => 'ids' ) ) : array();
$locked = $p && in_array( $p->post_status, array( 'sm_expired', 'sm_archived' ), true );
$linked = $p ? array_map( 'intval', (array) get_post_meta( $p->ID, '_sm_product_ids', true ) ) : array();
$prods  = current_user_can( 'sm_tenant_products' ) ? Products::tenant_list() : array();
?>
<p><a href="<?php echo View::link( 'promotions' ); // phpcs:ignore ?>">← <?php sm_e( 'Promotions', 'Promotions' ); ?></a></p>
<h1><?php echo $p ? esc_html( $p->post_title ) : esc_html( sm_t( 'Nouvelle promotion', 'New promotion' ) ); ?></h1>
<?php if ( $p ) : ?><p><?php echo View::badge( $p->post_status, Post_Types::PROMOTION ); // phpcs:ignore ?></p><?php endif; ?>
<?php if ( $p && $m( 'review_note' ) && in_array( $p->post_status, array( 'sm_changes', 'sm_rejected' ), true ) ) : ?>
	<div class="sm-notice sm-notice--warn"><p><strong><?php sm_e( 'Message de l’équipe STAR Mall :', 'Message from the STAR Mall team:' ); ?></strong> <?php echo esc_html( $m( 'review_note' ) ); ?></p></div>
<?php endif; ?>

<?php if ( $locked ) : ?>
	<p class="sm-muted"><?php sm_e( 'Cette promotion est terminée ; elle ne peut plus être modifiée.', 'This promotion has ended; it can no longer be edited.' ); ?></p>
<?php else : ?>
<?php echo View::form( 'promotion_save', $id, true ); // phpcs:ignore ?>
	<div class="sm-panel">
		<?php echo View::select( 'type_id', sm_t( 'Type de promotion', 'Promotion type' ), View::terms( 'sm_promo_type' ), $type[0] ?? '', array( 'required' => true, 'empty' => sm_t( '— Choisir —', '— Choose —' ) ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'input', 'title', sm_t( 'Titre', 'Title' ), $p->post_title ?? '', $m( 'title_en' ), array( 'required' => true, 'maxlength' => 140 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'input', 'highlight', sm_t( 'Accroche courte (ex. -20 %)', 'Short highlight (e.g. -20%)' ), $m( 'highlight' ), $m( 'highlight_en' ), array( 'maxlength' => 40 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'excerpt', sm_t( 'Description', 'Description' ), $p->post_excerpt ?? '', $m( 'excerpt_en' ), array( 'rows' => 3, 'maxlength' => 400, 'required' => true ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'start', sm_t( 'Début (heure de Yaoundé)', 'Start (Yaoundé time)' ), $p ? sm_local_input( $m( 'start' ) ) : '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'end', sm_t( 'Fin (heure de Yaoundé)', 'End (Yaoundé time)' ), $p ? sm_local_input( $m( 'end' ) ) : '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::pair( 'textarea', 'terms', sm_t( 'Conditions', 'Terms' ), $m( 'terms' ), $m( 'terms_en' ), array( 'rows' => 2, 'maxlength' => 600 ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'cta_label', sm_t( 'Bouton (facultatif)', 'Button (optional)' ), $m( 'cta_label' ), array( 'maxlength' => 40, 'placeholder' => sm_t( 'Ex. : Voir la collection', 'E.g. See the collection' ) ) ); // phpcs:ignore ?>
			<?php echo View::input( 'cta_url', sm_t( 'Lien du bouton', 'Button link' ), $m( 'cta_url' ), array( 'type' => 'url', 'placeholder' => 'https://' ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::file( 'image', sm_t( 'Visuel', 'Image' ), sm_t( 'Votre propre visuel, sans fausse mention de prix. JPEG, PNG ou WebP, 5 Mo maximum.', 'Your own artwork, with no misleading price claims. JPEG, PNG or WebP, 5 MB maximum.' ), false, $p ? (int) get_post_thumbnail_id( $p ) : 0 ); // phpcs:ignore ?>
		<?php if ( $prods ) : ?>
		<fieldset class="sm-field">
			<legend><?php sm_e( 'Produits concernés (facultatif)', 'Products included (optional)' ); ?></legend>
			<div class="sm-checks">
			<?php foreach ( $prods as $pr ) : ?>
				<label><input type="checkbox" name="product_ids[]" value="<?php echo (int) $pr->ID; ?>" <?php checked( in_array( $pr->ID, $linked, true ) ); ?>> <?php echo esc_html( $pr->post_title ); ?></label>
			<?php endforeach; ?>
			</div>
		</fieldset>
		<?php endif; ?>
	</div>
	<p class="sm-actions">
		<button class="sm-btn" type="submit"><?php sm_e( 'Enregistrer le brouillon', 'Save draft' ); ?></button>
		<button class="sm-btn sm-btn--primary" type="submit" name="submit_review" value="1"><?php sm_e( 'Envoyer pour validation', 'Send for review' ); ?></button>
	</p>
	<?php if ( $p && in_array( $p->post_status, array( 'publish', 'sm_approved' ), true ) ) : ?>
		<p class="sm-muted"><?php sm_e( 'Modifier une promotion publiée la renvoie en validation (brouillon si vous n’envoyez pas).', 'Editing a published promotion sends it back to review (draft if you do not send it).' ); ?></p>
	<?php endif; ?>
</form>
<?php endif; ?>

<?php if ( $p && in_array( $p->post_status, array( 'pending', 'sm_approved', 'publish', 'sm_changes' ), true ) ) : ?>
	<?php echo View::form( 'promotion_withdraw', $id, false, 'sm-inline' ); // phpcs:ignore ?>
		<button class="sm-btn sm-btn--quiet" type="submit" data-confirm="<?php echo esc_attr( sm_t( 'Retirer cette promotion ? Elle repassera en brouillon et ne sera plus visible.', 'Withdraw this promotion? It will return to draft and no longer be visible.' ) ); ?>"><?php sm_e( 'Retirer la promotion', 'Withdraw promotion' ); ?></button>
	</form>
<?php endif; ?>
