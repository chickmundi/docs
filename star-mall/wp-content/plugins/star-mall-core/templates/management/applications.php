<?php
/**
 * Mall: tenant access requests. Approving creates an inactive store + owner account.
 */

use StarMall\Accounts;
use StarMall\Post_Types;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$tab    = isset( $_GET['tab'] ) && in_array( $_GET['tab'], array( 'approved', 'rejected' ), true ) ? sanitize_key( $_GET['tab'] ) : 'pending'; // phpcs:ignore
$rows   = Accounts::applications( $tab );
$stores = get_posts( array( 'post_type' => Post_Types::STORE, 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) );
?>
<h1><?php sm_e( 'Candidatures de boutiques', 'Store applications' ); ?></h1>
<nav class="sm-tabs">
	<?php foreach ( array( 'pending' => sm_t( 'En attente', 'Pending' ), 'approved' => sm_t( 'Approuvées', 'Approved' ), 'rejected' => sm_t( 'Refusées', 'Rejected' ) ) as $k => $l ) : ?>
		<a href="<?php echo View::link( 'applications', 0, array( 'tab' => $k ) ); // phpcs:ignore ?>"<?php echo $k === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $l ); ?></a>
	<?php endforeach; ?>
</nav>
<?php if ( ! $rows ) : ?><?php echo View::empty_state( sm_t( 'Aucune candidature ici.', 'No applications here.' ) ); // phpcs:ignore ?><?php endif; ?>
<?php foreach ( $rows as $a ) : ?>
	<article class="sm-panel">
		<h2><?php echo esc_html( $a->business_name ); ?></h2>
		<p class="sm-muted"><?php echo View::mysql_date( $a->created_at ); // phpcs:ignore ?> · <?php echo esc_html( $a->category_id ? sm_term_name( (int) $a->category_id ) : '' ); ?></p>
		<ul class="sm-kv">
			<li><?php sm_e( 'Contact', 'Contact' ); ?> <strong><?php echo esc_html( $a->contact_name ); ?></strong></li>
			<li>E-mail <strong><?php echo esc_html( $a->email ); ?></strong></li>
			<li><?php sm_e( 'Téléphone', 'Phone' ); ?> <strong><?php echo esc_html( sm_format_phone( $a->phone ) ); ?></strong></li>
		</ul>
		<?php if ( $a->logo_id ) : ?><img class="sm-thumb" src="<?php echo esc_url( sm_img_url( (int) $a->logo_id, 'thumbnail' ) ); ?>" alt=""><?php endif; ?>
		<?php if ( $a->description ) : ?><blockquote><?php echo nl2br( esc_html( $a->description ) ); ?></blockquote><?php endif; ?>
		<?php if ( $a->note ) : ?><p class="sm-muted"><?php echo esc_html( $a->note ); ?></p><?php endif; ?>
		<?php if ( 'pending' === $a->status ) : ?>
		<div class="sm-grid-2">
			<?php echo View::form( 'application_approve', (int) $a->id ); // phpcs:ignore ?>
				<div class="sm-field">
					<label for="ex-<?php echo (int) $a->id; ?>"><?php sm_e( 'Rattacher à une fiche existante', 'Link to an existing store' ); ?></label>
					<select id="ex-<?php echo (int) $a->id; ?>" name="existing_store_id">
						<option value="0"><?php sm_e( 'Non : créer une nouvelle fiche (inactive)', 'No: create a new (inactive) store' ); ?></option>
						<?php foreach ( $stores as $s ) : ?><option value="<?php echo (int) $s->ID; ?>"><?php echo esc_html( $s->post_title ); ?></option><?php endforeach; ?>
					</select>
					<p class="sm-field__hint"><?php sm_e( 'Vérifiez l’identité du demandeur avant de le rattacher à une boutique existante.', 'Verify the applicant’s identity before linking them to an existing store.' ); ?></p>
				</div>
				<button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Approuver', 'Approve' ); ?></button>
			</form>
			<?php echo View::form( 'application_reject', (int) $a->id ); // phpcs:ignore ?>
				<?php echo View::textarea( 'note', sm_t( 'Motif du refus (envoyé au demandeur)', 'Reason (sent to the applicant)' ), '', array( 'rows' => 2 ) ); // phpcs:ignore ?>
				<button class="sm-btn sm-btn--danger" type="submit"><?php sm_e( 'Refuser', 'Reject' ); ?></button>
			</form>
		</div>
		<?php endif; ?>
	</article>
<?php endforeach; ?>
