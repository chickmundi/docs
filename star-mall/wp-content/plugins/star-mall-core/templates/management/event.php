<?php
/**
 * Mall: review a store activity, or create / edit a mall event.
 */

use StarMall\Post_Types;
use StarMall\Router;
use StarMall\Stores;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

Stores::require_cap( 'sm_review_content' );
$id = Router::$id;
$e  = $id ? get_post( $id ) : null;
if ( $id && ( ! $e || Post_Types::EVENT !== $e->post_type ) ) {
	throw new \StarMall\Access_Denied();
}
$m      = static fn( $k ) => $e ? (string) get_post_meta( $e->ID, '_sm_' . $k, true ) : '';
$sid    = $e ? Tenancy::store_of( $e ) : 0;
$cat    = $e ? wp_get_object_terms( $e->ID, 'sm_event_cat', array( 'fields' => 'ids' ) ) : array();
$stores = array( 0 => sm_t( 'STAR Mall (événement du mall)', 'STAR Mall (mall event)' ) );
foreach ( get_posts( array( 'post_type' => Post_Types::STORE, 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $s ) {
	$stores[ $s->ID ] = $s->post_title;
}
?>
<p><a href="<?php echo View::link( 'events' ); // phpcs:ignore ?>">← <?php sm_e( 'Événements', 'Events' ); ?></a></p>
<h1><?php echo $e ? esc_html( $e->post_title ) : esc_html( sm_t( 'Nouvel événement', 'New event' ) ); ?></h1>
<?php if ( $e ) : ?>
	<p><?php echo View::badge( $e->post_status, Post_Types::EVENT ); // phpcs:ignore ?> · <?php echo esc_html( $sid ? get_the_title( $sid ) : 'STAR Mall' ); ?> · <?php echo View::date( $m( 'start' ), true ); // phpcs:ignore ?> → <?php echo View::date( $m( 'end' ), true ); // phpcs:ignore ?></p>
<?php endif; ?>

<?php if ( $e && in_array( $e->post_status, array( 'pending', 'sm_changes' ), true ) ) : ?>
<section class="sm-panel sm-review">
	<h2><?php sm_e( 'Décision', 'Decision' ); ?></h2>
	<p><?php echo esc_html( $e->post_excerpt ); ?></p>
	<?php echo View::form( 'event_review', $e->ID ); // phpcs:ignore ?>
		<?php echo View::textarea( 'note', sm_t( 'Message à la boutique (obligatoire pour une correction ou un refus)', 'Message to the store (required to request changes or reject)' ), '', array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<p class="sm-actions">
			<button class="sm-btn sm-btn--primary" type="submit" name="decision" value="approve"><?php sm_e( 'Publier', 'Publish' ); ?></button>
			<button class="sm-btn" type="submit" name="decision" value="changes"><?php sm_e( 'Demander des corrections', 'Request changes' ); ?></button>
			<button class="sm-btn sm-btn--danger" type="submit" name="decision" value="reject"><?php sm_e( 'Refuser', 'Reject' ); ?></button>
		</p>
	</form>
</section>
<?php endif; ?>

<?php if ( current_user_can( 'sm_manage_campaigns' ) ) : ?>
	<?php if ( $e && 'sm_archived' !== $e->post_status ) : ?>
		<?php echo View::form( 'event_archive', $e->ID, false, 'sm-inline' ); // phpcs:ignore ?><button class="sm-btn sm-btn--quiet" type="submit"><?php sm_e( 'Archiver', 'Archive' ); ?></button></form>
	<?php endif; ?>
<details class="sm-panel"<?php echo $e ? '' : ' open'; ?>>
	<summary><h2><?php sm_e( 'Contenu', 'Content' ); ?></h2></summary>
	<?php echo View::form( 'event_save', $id, true ); // phpcs:ignore ?>
		<?php if ( ! $e ) : ?><?php echo View::select( 'store_id', sm_t( 'Organisateur', 'Organiser' ), $stores, 0 ); // phpcs:ignore ?><?php endif; ?>
		<?php echo View::select( 'category_id', sm_t( 'Catégorie', 'Category' ), View::terms( 'sm_event_cat' ), $cat[0] ?? '', array( 'required' => true, 'empty' => sm_t( '— Choisir —', '— Choose —' ) ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'input', 'title', sm_t( 'Titre', 'Title' ), $e->post_title ?? '', $m( 'title_en' ), array( 'required' => true ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'excerpt', sm_t( 'Description courte', 'Short description' ), $e->post_excerpt ?? '', $m( 'excerpt_en' ), array( 'rows' => 2 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'content', sm_t( 'Programme', 'Programme' ), $e->post_content ?? '', $m( 'content_en' ), array( 'rows' => 5 ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::input( 'start', sm_t( 'Début', 'Start' ), $e ? sm_local_input( $m( 'start' ) ) : '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
			<?php echo View::input( 'end', sm_t( 'Fin', 'End' ), $e ? sm_local_input( $m( 'end' ) ) : '', array( 'type' => 'datetime-local', 'required' => true ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::pair( 'input', 'location', sm_t( 'Lieu', 'Location' ), $m( 'location' ), $m( 'location_en' ) ); // phpcs:ignore ?>
		<?php echo View::check( 'registration', sm_t( 'Inscriptions via formulaire', 'Registration via form' ), (bool) $m( 'registration' ) ); // phpcs:ignore ?>
		<?php echo View::input( 'registration_url', sm_t( 'Lien d’inscription externe', 'External registration link' ), $m( 'registration_url' ), array( 'type' => 'url' ) ); // phpcs:ignore ?>
		<?php echo View::file( 'image', sm_t( 'Visuel', 'Image' ), '', false, $e ? (int) get_post_thumbnail_id( $e ) : 0 ); // phpcs:ignore ?>
		<?php echo View::file( 'gallery', sm_t( 'Galerie (photos de l’événement)', 'Gallery (event photos)' ), '', true ); // phpcs:ignore ?>
		<?php echo View::check( 'featured', sm_t( 'À la une', 'Featured' ), (bool) $m( 'featured' ) ); // phpcs:ignore ?>
		<p class="sm-actions">
			<button class="sm-btn" type="submit"><?php sm_e( 'Enregistrer', 'Save' ); ?></button>
			<button class="sm-btn sm-btn--primary" type="submit" name="publish" value="1"><?php sm_e( 'Enregistrer et publier', 'Save and publish' ); ?></button>
		</p>
	</form>
</details>
<?php endif; ?>
