<?php
/**
 * Sign-in page of the two apps; the tenant portal also offers the access request form.
 */

use StarMall\Forms;
use StarMall\Flash;
use StarMall\Router;
use StarMall\View;

defined( 'ABSPATH' ) || exit;

$sm_portal = 'portal' === Router::$app;
$sm_flash  = Flash::get( 'sm_apply' );
get_header();
?>
<main id="main" class="page-app-login">
	<div class="wrap wrap--narrow">
		<h1 class="t-display-s"><?php echo esc_html( $sm_portal ? sm_t( 'Espace boutique', 'Store portal' ) : sm_t( 'Gestion du mall', 'Mall management' ) ); ?></h1>
		<p class="lede"><?php echo esc_html( $sm_portal ? sm_t( 'Connectez-vous pour gérer la fiche de votre boutique, vos produits, vos promotions et vos demandes clients.', 'Sign in to manage your store profile, products, promotions and customer enquiries.' ) : sm_t( 'Réservé à l’équipe STAR Mall.', 'For the STAR Mall team only.' ) ); ?></p>
		<div class="login-box">
			<?php
			wp_login_form(
				array(
					'redirect'       => esc_url_raw( Router::url( Router::$app, Router::$view, Router::$id ) ),
					'label_username' => sm_t( 'E-mail ou identifiant', 'Email or username' ),
					'label_password' => sm_t( 'Mot de passe', 'Password' ),
					'label_remember' => sm_t( 'Rester connecté(e)', 'Keep me signed in' ),
					'label_log_in'   => sm_t( 'Se connecter', 'Sign in' ),
				)
			);
			?>
			<p><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php sm_e( 'Mot de passe oublié ?', 'Forgot your password?' ); ?></a></p>
		</div>

		<?php if ( $sm_portal ) : ?>
		<section id="apply" class="apply" aria-labelledby="apply-title">
			<h2 id="apply-title" class="t-h2"><?php sm_e( 'Votre boutique est à STAR Mall ? Demandez votre accès', 'Is your store at STAR Mall? Request access' ); ?></h2>
			<p><?php sm_e( 'L’équipe du mall vérifie chaque demande avant d’ouvrir un accès. Une demande ne publie rien sur le site.', 'The mall team checks every request before opening access. A request publishes nothing on the site.' ); ?></p>
			<?php if ( $sm_flash && ! empty( $sm_flash['ok'] ) ) : ?>
				<div class="notice notice--ok" role="status"><?php echo esc_html( $sm_flash['ok'] ); ?></div>
			<?php else : ?>
				<?php if ( $sm_flash && ! empty( $sm_flash['error'] ) ) : ?>
					<div class="notice notice--error" role="alert"><?php echo esc_html( $sm_flash['error'] ); ?></div>
				<?php endif; ?>
				<form class="form" method="post" action="<?php echo esc_url( Forms::action_url() ); ?>" enctype="multipart/form-data" novalidate>
					<?php echo Forms::fields( 'sm_apply', 'apply' ); // phpcs:ignore -- escaped. ?>
					<?php
					$sm_fields = array(
						array( 'business_name', sm_t( 'Nom de la boutique', 'Store name' ), 'text', true ),
						array( 'contact_name', sm_t( 'Votre nom', 'Your name' ), 'text', true ),
						array( 'email', sm_t( 'E-mail professionnel', 'Business email' ), 'email', true ),
						array( 'phone', sm_t( 'Téléphone', 'Phone' ), 'tel', true ),
					);
					foreach ( $sm_fields as $f ) :
						$err = Flash::field_error( 'sm_apply', $f[0] );
						?>
						<div class="field<?php echo $err ? ' has-error' : ''; ?>">
							<label for="ap-<?php echo esc_attr( $f[0] ); ?>"><?php echo esc_html( $f[1] ); ?></label>
							<input id="ap-<?php echo esc_attr( $f[0] ); ?>" name="<?php echo esc_attr( $f[0] ); ?>" type="<?php echo esc_attr( $f[2] ); ?>" value="<?php echo esc_attr( Flash::old( 'sm_apply', $f[0] ) ); ?>" required<?php echo $err ? ' aria-invalid="true"' : ''; ?>>
							<?php if ( $err ) : ?><p class="field__error"><?php echo esc_html( $err ); ?></p><?php endif; ?>
						</div>
					<?php endforeach; ?>
					<div class="field">
						<label for="ap-category"><?php sm_e( 'Catégorie', 'Category' ); ?></label>
						<select id="ap-category" name="category_id">
							<?php foreach ( View::terms( 'sm_store_cat' ) as $tid => $tname ) : ?>
								<option value="<?php echo (int) $tid; ?>" <?php selected( (string) $tid, Flash::old( 'sm_apply', 'category_id' ) ); ?>><?php echo esc_html( $tname ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php $err = Flash::field_error( 'sm_apply', 'category_id' ); ?>
						<?php if ( $err ) : ?><p class="field__error"><?php echo esc_html( $err ); ?></p><?php endif; ?>
					</div>
					<div class="field">
						<label for="ap-description"><?php sm_e( 'Présentez votre activité', 'Describe your business' ); ?></label>
						<?php $err = Flash::field_error( 'sm_apply', 'description' ); ?>
						<textarea id="ap-description" name="description" rows="4" minlength="20" required aria-describedby="ap-description-hint"<?php echo $err ? ' aria-invalid="true"' : ''; ?>><?php echo esc_textarea( Flash::old( 'sm_apply', 'description' ) ); ?></textarea>
						<p class="field__hint" id="ap-description-hint"><?php sm_e( 'Quelques phrases : ce que vous vendez, depuis quand vous êtes à STAR Mall.', 'A few sentences: what you sell, since when you are at STAR Mall.' ); ?></p>
						<?php if ( $err ) : ?><p class="field__error"><?php echo esc_html( $err ); ?></p><?php endif; ?>
					</div>
					<?php $err = Flash::field_error( 'sm_apply', 'logo' ); ?>
					<?php if ( $err ) : ?><p class="field__error"><?php echo esc_html( $err ); ?></p><?php endif; ?>
					<div class="field">
						<label for="ap-logo"><?php sm_e( 'Logo (facultatif)', 'Logo (optional)' ); ?></label>
						<input id="ap-logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
						<p class="field__hint"><?php sm_e( 'Uniquement un logo que vous êtes autorisé(e) à utiliser. JPEG, PNG ou WebP, 5 Mo maximum.', 'Only a logo you are authorised to use. JPEG, PNG or WebP, 5 MB maximum.' ); ?></p>
					</div>
					<?php $err = Flash::field_error( 'sm_apply', 'consent' ); ?>
					<div class="field field--check<?php echo $err ? ' has-error' : ''; ?>">
						<label><input type="checkbox" name="consent" value="1" required> <?php sm_e( 'J’accepte que STAR Mall utilise ces informations pour traiter ma demande.', 'I agree that STAR Mall uses this information to handle my request.' ); ?></label>
						<?php if ( $err ) : ?><p class="field__error"><?php echo esc_html( $err ); ?></p><?php endif; ?>
					</div>
					<button class="btn btn--primary" type="submit"><?php sm_e( 'Envoyer la demande', 'Send request' ); ?></button>
				</form>
			<?php endif; ?>
		</section>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
