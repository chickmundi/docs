<?php
/**
 * Tenant: create / edit an activity, save as draft or send for review.
 */

use StarMall\Post_Types;
use StarMall\Router;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$id     = Router::$id;
$e      = $id ? Tenancy::owned_post( $id, Post_Types::EVENT, 'sm_tenant_events' ) : null;
$m      = static fn( $k ) => $e ? (string) get_post_meta( $e->ID, '_sm_' . $k, true ) : '';
$cat    = $e ? wp_get_object_terms( $e->ID, 'sm_event_cat', array( 'fields' => 'ids' ) ) : array();
$locked = $e && in_array( $e->post_status, array( 'sm_archived', 'publish' ), true ) && (int) $m( 'end' ) < time();
?>
<p><a href="<?php echo View::link( 'events' ); // phpcs:ignore ?>">← <?php sm_e( 'Animations', 'Activities' ); ?></a></p>
<h1><?php echo $e ? esc_html( $e->post_title ) : esc_html( sm_t( 'Nouvelle animation', 'New activity' ) ); ?></h1>
<?php if ( $e ) : ?><p><?php echo View::badge( $e->post_status, Post_Types::EVENT ); // phpcs:ignore ?></p><?php endif; ?>
<?php if ( $e && $m( 'review_note' ) && in_array( $e->post_status, array( 'sm_changes', 'sm_rejected' ), true ) ) : ?>
	<div class="sm-notice sm-notice--warn"><p><strong><?php sm_e( 'Message de l’équipe STAR Mall :', 'Message from the STAR Mall team:' ); ?></strong> <?php echo esc_html( $m( 'review_note' ) ); ?></p></div>
<?php endif; ?>
<?php if ( $locked ) : ?>
	<p class="sm-muted"><?php sm_e( 'Cette animation est terminée.', 'This activity has ended.' ); ?></p>
<?php else : ?>
<?php echo View::form( 'event_save', $id, true ); // phpcs:ignore ?>
	<div class="sm-panel">
		<?php echo View::select( 'category_id', sm_t( 'Catégorie', 'Category' ), View::terms( 'sm_event_cat' ), $cat[0] ?? '', array( 'required' => true, 'empty' => sm_t( '— Choisir —', '— Choose —' ) ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'input', 'title', sm_t( 'Titre', 'Title' ), $e->post_title ?? '', $m( 'title_en' ), array( 'required' => true, 'maxlength' => 140 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'excerpt', sm_t( 'Description courte', 'Short description' ), $e->post_excerpt ?? '', $m( 'excerpt_en' ), array( 'rows' => 2, 'maxlength' => 300 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'content', sm_t( 'Programme / détails', 'Programme / details' ), $e->post_content ?? '', $m( 'content_en' ), array( 'rows' => 5 ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'start', sm_t( 'Début (heure de Yaoundé)', 'Start (Yaoundé time)' ), $e ? sm_local_input( $m( 'start' ) ) : '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'end', sm_t( 'Fin (heure de Yaoundé)', 'End (Yaoundé time)' ), $e ? sm_local_input( $m( 'end' ) ) : '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::pair( 'input', 'location', sm_t( 'Lieu', 'Location' ), $m( 'location' ), $m( 'location_en' ), array( 'maxlength' => 120, 'placeholder' => sm_t( 'Ex. : dans la boutique', 'E.g. in the store' ) ) ); // phpcs:ignore ?>
		<?php echo View::check( 'registration', sm_t( 'Inscription souhaitée (les visiteurs peuvent s’inscrire via un formulaire)', 'Registration wanted (visitors can sign up through a form)' ), (bool) $m( 'registration' ) ); // phpcs:ignore ?>
		<?php echo View::input( 'registration_url', sm_t( 'Ou lien d’inscription externe', 'Or external registration link' ), $m( 'registration_url' ), array( 'type' => 'url', 'placeholder' => 'https://' ) ); // phpcs:ignore ?>
		<?php echo View::file( 'image', sm_t( 'Visuel', 'Image' ), '', false, $e ? (int) get_post_thumbnail_id( $e ) : 0 ); // phpcs:ignore ?>
	</div>
	<p class="sm-actions">
		<button class="sm-btn" type="submit"><?php sm_e( 'Enregistrer le brouillon', 'Save draft' ); ?></button>
		<button class="sm-btn sm-btn--primary" type="submit" name="submit_review" value="1"><?php sm_e( 'Envoyer pour validation', 'Send for review' ); ?></button>
	</p>
</form>
<?php endif; ?>
