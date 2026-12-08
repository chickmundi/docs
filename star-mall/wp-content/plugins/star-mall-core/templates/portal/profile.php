<?php
/**
 * Tenant: store profile. Name and location changes go to the mall for approval.
 */

use StarMall\Stores;
use StarMall\Tenancy;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$store_id = Tenancy::current_store_id( 'sm_tenant_profile' );
$s        = get_post( $store_id );
$m        = static fn( $k ) => Stores::meta( $store_id, $k );
?>
<h1><?php sm_e( 'Ma boutique', 'My store' ); ?></h1>
<p class="sm-lede"><?php sm_e( 'Les informations de contact, horaires, descriptions et photos sont publiées dès l’enregistrement. Un changement de nom ou d’emplacement dans le mall est d’abord validé par l’équipe STAR Mall.', 'Contact details, hours, descriptions and photos go live when you save. A change of name or location in the mall is approved by the STAR Mall team first.' ); ?></p>

<?php echo View::form( 'profile_save', 0, true ); // phpcs:ignore ?>
	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Identité', 'Identity' ); ?></legend>
		<?php echo View::input( 'name', sm_t( 'Nom de la boutique', 'Store name' ), $s->post_title, array( 'hint' => sm_t( 'Soumis à validation.', 'Requires approval.' ), 'maxlength' => 120 ) ); // phpcs:ignore ?>
		<?php echo View::input( 'location', sm_t( 'Emplacement dans le mall', 'Location in the mall' ), $m( 'location' ), array( 'hint' => sm_t( 'Ex. : rez-de-chaussée, aile est. Soumis à validation.', 'E.g. ground floor, east wing. Requires approval.' ), 'maxlength' => 120 ) ); // phpcs:ignore ?>
		<div class="sm-pair">
			<?php echo View::file( 'logo', sm_t( 'Logo', 'Logo' ), sm_t( 'Uniquement votre logo officiel. JPEG, PNG ou WebP, 5 Mo maximum.', 'Your official logo only. JPEG, PNG or WebP, 5 MB maximum.' ), false, (int) get_post_meta( $store_id, '_sm_logo_id', true ) ); // phpcs:ignore ?>
			<?php echo View::file( 'cover', sm_t( 'Image de couverture', 'Cover image' ), sm_t( 'Une vraie photo de votre boutique ou de vos produits, que vous avez le droit d’utiliser.', 'A real photo of your store or products that you have the right to use.' ), false, (int) get_post_thumbnail_id( $store_id ) ); // phpcs:ignore ?>
		</div>
	</fieldset>
	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Présentation', 'Description' ); ?></legend>
		<?php echo View::pair( 'textarea', 'excerpt', sm_t( 'Description courte', 'Short description' ), $s->post_excerpt, $m( 'excerpt_en' ), array( 'rows' => 2, 'maxlength' => 300 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'content', sm_t( 'Description complète', 'Full description' ), $s->post_content, $m( 'content_en' ), array( 'rows' => 6 ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'services_fr', sm_t( 'Services proposés', 'Services offered' ), $m( 'services_fr' ), $m( 'services_en' ), array( 'rows' => 3 ) ); // phpcs:ignore ?>
	</fieldset>
	<fieldset class="sm-panel">
		<legend><?php sm_e( 'Contact & horaires', 'Contact & hours' ); ?></legend>
		<div class="sm-pair">
			<?php echo View::input( 'phone', sm_t( 'Téléphone', 'Phone' ), $m( 'phone' ), array( 'type' => 'tel', 'placeholder' => '+237 6XX XX XX XX' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'whatsapp', 'WhatsApp', $m( 'whatsapp' ), array( 'type' => 'tel', 'placeholder' => '+237 6XX XX XX XX' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'email', sm_t( 'E-mail public', 'Public email' ), $m( 'email' ), array( 'type' => 'email' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'website', sm_t( 'Site web', 'Website' ), $m( 'website' ), array( 'type' => 'url', 'placeholder' => 'https://' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'instagram', 'Instagram', $m( 'instagram' ), array( 'type' => 'url', 'placeholder' => 'https://instagram.com/…' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'facebook', 'Facebook', $m( 'facebook' ), array( 'type' => 'url', 'placeholder' => 'https://facebook.com/…' ) ); // phpcs:ignore ?>
			<?php echo View::input( 'tiktok', 'TikTok', $m( 'tiktok' ), array( 'type' => 'url', 'placeholder' => 'https://tiktok.com/@…' ) ); // phpcs:ignore ?>
		</div>
		<?php echo View::pair( 'textarea', 'hours_fr', sm_t( 'Horaires d’ouverture', 'Opening hours' ), $m( 'hours_fr' ), $m( 'hours_en' ), array( 'rows' => 3, 'hint' => sm_t( 'Une ligne par jour ou plage de jours. Laissez vide si vous ne souhaitez pas les afficher.', 'One line per day or range of days. Leave empty to hide them.' ) ) ); // phpcs:ignore ?>
		<?php echo View::pair( 'textarea', 'payment_fr', sm_t( 'Moyens de paiement', 'Payment methods' ), $m( 'payment_fr' ), $m( 'payment_en' ), array( 'rows' => 2 ) ); // phpcs:ignore ?>
	</fieldset>
	<p class="sm-actions"><button class="sm-btn sm-btn--primary" type="submit"><?php sm_e( 'Enregistrer la fiche', 'Save profile' ); ?></button></p>
</form>

<section class="sm-panel">
	<h2><?php sm_e( 'Galerie photos', 'Photo gallery' ); ?></h2>
	<?php $gallery = Stores::gallery( $store_id ); ?>
	<?php if ( $gallery ) : ?>
		<ul class="sm-gallery">
			<?php foreach ( $gallery as $att ) : ?>
				<li>
					<img src="<?php echo esc_url( sm_img_url( $att, 'thumbnail' ) ); ?>" alt="">
					<?php echo View::form( 'gallery_remove', 0, false, 'sm-inline' ); // phpcs:ignore ?>
						<input type="hidden" name="attachment_id" value="<?php echo (int) $att; ?>">
						<button class="sm-link sm-link--danger" type="submit"><?php sm_e( 'Retirer', 'Remove' ); ?></button>
					</form>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php echo View::form( 'gallery_add', 0, true ); // phpcs:ignore ?>
		<?php echo View::file( 'gallery', sm_t( 'Ajouter des photos (10 maximum à la fois)', 'Add photos (up to 10 at a time)' ), '', true ); // phpcs:ignore ?>
		<button class="sm-btn" type="submit"><?php sm_e( 'Ajouter', 'Add' ); ?></button>
	</form>
</section>
