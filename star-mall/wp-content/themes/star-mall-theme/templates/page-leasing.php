<?php
/**
 * Template Name: Louer un espace
 *
 * Leasing wizard: business → space → timing & visibility → contact.
 * Submits an enquiry of type "leasing" to the mall team (StarMall\Leasing).
 */

use StarMall\Flash;
use StarMall\Forms;
use StarMall\Leasing;
use StarMall\Stores;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$o      = Leasing::options();
$old    = static fn( $k, $d = '' ) => '' !== Flash::old( 'sm_enquiry', $k ) ? Flash::old( 'sm_enquiry', $k ) : $d;
$oldarr = static fn( $k ) => array_filter( explode( ',', Flash::old( 'sm_enquiry', $k ) ) );
$err    = static fn( $k ) => smt_field_error( 'sm_enquiry', $k );
$min    = wp_date( 'Y-m' );
$max    = wp_date( 'Y-m', strtotime( '+36 months' ) );
$count  = count( Stores::query_public() );
$steps  = array(
	1 => sm_t( 'Votre activité', 'Your business' ),
	2 => sm_t( 'Votre espace', 'Your space' ),
	3 => sm_t( 'Calendrier & visibilité', 'Timing & visibility' ),
	4 => sm_t( 'Vos coordonnées', 'Your details' ),
);
?>
<main id="main" class="lease">
	<section class="lease-hero">
		<div class="wrap lease-hero__grid">
			<div>
				<?php smt_breadcrumbs( array( array( smt_page_title(), '' ) ) ); ?>
				<p class="eyebrow"><?php echo smt_icon( 'sparkle' ); // phpcs:ignore ?><?php sm_e( 'Espace professionnels', 'For businesses' ); ?></p>
				<h1><?php sm_e( 'Ouvrez votre boutique à STAR Mall.', 'Open your store at STAR Mall.' ); ?></h1>
				<p class="lede"><?php sm_e( 'Composez votre projet en 4 étapes : activité, surface, calendrier et visibilité. L’équipe de commercialisation vous recontacte sous 48 h ouvrées avec les disponibilités.', 'Build your project in 4 steps: business, space, timing and visibility. The leasing team contacts you within 2 working days with what is available.' ); ?></p>
				<a class="btn btn--primary btn--lg" href="#lease-form"><?php sm_e( 'Commencer', 'Get started' ); ?><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a>
			</div>
			<ul class="lease-facts">
				<li><strong><?php echo (int) $count; ?></strong><span><?php sm_e( 'enseignes déjà installées, dont SPAR, LG et DeFacto', 'brands already open, including SPAR, LG and DeFacto' ); ?></span></li>
				<li><strong>Bastos</strong><span><?php sm_e( 'Nouvelle Route Bastos, quartier résidentiel et diplomatique de Yaoundé', 'Nouvelle Route Bastos, Yaoundé’s residential and diplomatic district' ); ?></span></li>
				<li><strong>2023</strong><span><?php sm_e( 'ouvert en décembre 2023, un centre moderne et climatisé', 'opened in December 2023, a modern air-conditioned centre' ); ?></span></li>
			</ul>
		</div>
	</section>

	<section class="lease-body" id="lease-form">
		<div class="wrap">
			<?php if ( smt_form_notice( 'sm_enquiry' ) ) : ?>
				<div class="lease-done">
					<span class="lease-done__icon"><?php echo smt_icon( 'sparkle' ); // phpcs:ignore ?></span>
					<h2><?php sm_e( 'Votre projet a bien été transmis.', 'Your project has been sent.' ); ?></h2>
					<p><?php sm_e( 'L’équipe de commercialisation de STAR Mall étudie votre demande et vous recontacte sous 48 h ouvrées.', 'The STAR Mall leasing team is reviewing your request and will contact you within 2 working days.' ); ?></p>
					<a class="btn" href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><?php sm_e( 'Découvrir les enseignes', 'See the brands' ); ?></a>
				</div>
			<?php else : ?>
			<div class="lease-grid">
				<form class="wizard" method="post" action="<?php echo esc_url( Forms::action_url() ); ?>" data-wizard novalidate>
					<?php echo Forms::fields( 'sm_enquiry', 'lease-form' ); // phpcs:ignore ?>
					<input type="hidden" name="type" value="leasing">
					<input type="hidden" name="subject" value="<?php echo esc_attr( sm_t( 'Location d’espace', 'Space leasing' ) ); ?>">

					<ol class="wizard__nav" aria-label="<?php echo esc_attr( sm_t( 'Étapes', 'Steps' ) ); ?>">
						<?php foreach ( $steps as $n => $label ) : ?>
							<li><button type="button" data-goto="<?php echo (int) $n; ?>"><span><?php echo (int) $n; ?></span><?php echo esc_html( $label ); ?></button></li>
						<?php endforeach; ?>
					</ol>
					<div class="wizard__bar" aria-hidden="true"><span></span></div>

					<!-- 1. Business -->
					<fieldset class="wizard__step" data-step="1">
						<legend><?php echo esc_html( $steps[1] ); ?></legend>
						<p class="wizard__hint"><?php sm_e( 'Quel type d’enseigne souhaitez-vous ouvrir ?', 'What kind of business do you want to open?' ); ?></p>
						<div class="tiles tiles--business">
							<?php foreach ( $o['business'] as $k => $b ) : ?>
								<label class="tile"><input type="radio" name="business" value="<?php echo esc_attr( $k ); ?>" required<?php checked( $old( 'business' ), $k ); ?>><span class="tile__box"><?php echo smt_icon( $b[1] ); // phpcs:ignore ?><strong><?php echo esc_html( $b[0] ); ?></strong></span></label>
							<?php endforeach; ?>
						</div>
						<?php echo $err( 'business' ); // phpcs:ignore ?>
						<div class="form__grid">
							<div class="field"><label for="ls-brand"><?php sm_e( 'Nom de l’enseigne', 'Brand name' ); ?></label><input id="ls-brand" name="brand" required value="<?php echo esc_attr( $old( 'brand' ) ); ?>" data-sum="brand"><?php echo $err( 'brand' ); // phpcs:ignore ?></div>
							<div class="field"><label for="ls-company"><?php sm_e( 'Société', 'Company' ); ?></label><input id="ls-company" name="company" required autocomplete="organization" value="<?php echo esc_attr( $old( 'company' ) ); ?>"><?php echo $err( 'company' ); // phpcs:ignore ?></div>
							<div class="field field--full"><label for="ls-activity"><?php sm_e( 'Votre concept en quelques mots', 'Your concept in a few words' ); ?></label><textarea id="ls-activity" name="activity" rows="3" required placeholder="<?php echo esc_attr( sm_t( 'Produits, clientèle visée, ce qui vous rend unique…', 'Products, target customers, what makes you unique…' ) ); ?>"><?php echo esc_textarea( $old( 'activity' ) ); ?></textarea><?php echo $err( 'activity' ); // phpcs:ignore ?></div>
							<div class="field"><label for="ls-web"><?php sm_e( 'Site web ou réseau social (facultatif)', 'Website or social page (optional)' ); ?></label><input id="ls-web" name="website" type="url" inputmode="url" placeholder="https://" value="<?php echo esc_attr( $old( 'website' ) ); ?>"></div>
							<div class="field"><label for="ls-stores"><?php sm_e( 'Points de vente existants', 'Existing stores' ); ?></label><input id="ls-stores" name="stores_count" type="number" min="0" max="9999" inputmode="numeric" value="<?php echo esc_attr( $old( 'stores_count', '0' ) ); ?>"></div>
						</div>
					</fieldset>

					<!-- 2. Space -->
					<fieldset class="wizard__step" data-step="2">
						<legend><?php echo esc_html( $steps[2] ); ?></legend>
						<p class="wizard__hint"><?php sm_e( 'Choisissez un format. Les surfaces sont indicatives : nous vous proposerons les lots disponibles les plus proches.', 'Pick a format. Sizes are indicative: we will offer you the closest available units.' ); ?></p>
						<div class="tiles tiles--units">
							<?php foreach ( $o['units'] as $k => $u ) : ?>
								<label class="tile unit"><input type="radio" name="unit" value="<?php echo esc_attr( $k ); ?>" required<?php checked( $old( 'unit' ), $k ); ?> data-m2="<?php echo (int) $u[1]; ?>">
									<span class="tile__box">
										<span class="unit__plan" aria-hidden="true"><i style="width:<?php echo esc_attr( (string) round( $u[3] / 15 * 100 ) ); ?>%;height:<?php echo esc_attr( (string) round( $u[4] / 16.5 * 100 ) ); ?>%"></i></span>
										<span class="unit__m2"><?php echo (int) $u[1]; ?><small>m²</small></span>
										<strong><?php echo esc_html( $u[0] ); ?></strong>
										<span class="unit__desc"><?php echo esc_html( $u[2] ); ?></span>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
						<?php echo $err( 'unit' ); // phpcs:ignore ?>
						<div class="field">
							<span class="field__label"><?php sm_e( 'Niveau souhaité', 'Preferred level' ); ?></span>
							<div class="segmented">
								<?php foreach ( $o['levels'] as $k => $l ) : ?>
									<label><input type="radio" name="level" value="<?php echo esc_attr( $k ); ?>"<?php checked( $old( 'level', 'any' ), $k ); ?>><span><?php echo esc_html( $l ); ?></span></label>
								<?php endforeach; ?>
							</div>
						</div>
						<div class="field">
							<span class="field__label"><?php sm_e( 'Besoins techniques', 'Technical needs' ); ?></span>
							<div class="chips-check">
								<?php foreach ( $o['needs'] as $k => $l ) : ?>
									<label><input type="checkbox" name="needs[]" value="<?php echo esc_attr( $k ); ?>"<?php checked( in_array( $k, $oldarr( 'needs' ), true ) ); ?>><span><?php echo esc_html( $l ); ?></span></label>
								<?php endforeach; ?>
							</div>
						</div>
					</fieldset>

					<!-- 3. Timing & visibility -->
					<fieldset class="wizard__step" data-step="3">
						<legend><?php echo esc_html( $steps[3] ); ?></legend>
						<div class="form__grid">
							<div class="field"><label for="ls-opening"><?php sm_e( 'Ouverture souhaitée', 'Opening wanted' ); ?></label><input id="ls-opening" name="opening" type="month" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" required value="<?php echo esc_attr( $old( 'opening' ) ); ?>" placeholder="<?php echo esc_attr( $min ); ?>"><?php echo $err( 'opening' ); // phpcs:ignore ?></div>
							<div class="field">
								<span class="field__label"><?php sm_e( 'Durée d’occupation', 'Lease length' ); ?></span>
								<div class="segmented segmented--wrap">
									<?php foreach ( $o['duration'] as $k => $l ) : ?>
										<label><input type="radio" name="duration" value="<?php echo esc_attr( $k ); ?>" required<?php checked( $old( 'duration' ), $k ); ?>><span><?php echo esc_html( $l ); ?></span></label>
									<?php endforeach; ?>
								</div>
								<?php echo $err( 'duration' ); // phpcs:ignore ?>
							</div>
						</div>
						<div class="field">
							<span class="field__label"><?php sm_e( 'Budget marketing dans le mall, par mois', 'In-mall marketing budget, per month' ); ?></span>
							<div class="budget">
								<?php
								$i = 0;
								foreach ( $o['budget'] as $v => $l ) :
									?>
									<label style="--i:<?php echo (int) $i++; ?>"><input type="radio" name="budget" value="<?php echo (int) $v; ?>" required<?php checked( (string) $old( 'budget' ), (string) $v ); ?>><span><?php echo esc_html( $l ); ?></span></label>
								<?php endforeach; ?>
							</div>
							<?php echo $err( 'budget' ); // phpcs:ignore ?>
							<div class="reach" data-reach aria-live="polite">
								<span class="reach__label"><?php sm_e( 'Visibilité estimée', 'Estimated visibility' ); ?></span>
								<span class="reach__bar"><i></i></span>
								<strong class="reach__value" data-reach-value>—</strong>
							</div>
						</div>
						<div class="field">
							<span class="field__label"><?php sm_e( 'Leviers qui vous intéressent', 'Channels you are interested in' ); ?></span>
							<div class="chips-check">
								<?php foreach ( $o['marketing'] as $k => $l ) : ?>
									<label><input type="checkbox" name="marketing[]" value="<?php echo esc_attr( $k ); ?>"<?php checked( in_array( $k, $oldarr( 'marketing' ), true ) ); ?>><span><?php echo esc_html( $l ); ?></span></label>
								<?php endforeach; ?>
							</div>
						</div>
					</fieldset>

					<!-- 4. Contact -->
					<fieldset class="wizard__step" data-step="4">
						<legend><?php echo esc_html( $steps[4] ); ?></legend>
						<div class="form__grid">
							<div class="field"><label for="ls-name"><?php sm_e( 'Nom et prénom', 'Full name' ); ?></label><input id="ls-name" name="name" required autocomplete="name" value="<?php echo esc_attr( $old( 'name' ) ); ?>"><?php echo $err( 'name' ); // phpcs:ignore ?></div>
							<div class="field"><label for="ls-role"><?php sm_e( 'Fonction', 'Role' ); ?></label><input id="ls-role" name="role" autocomplete="organization-title" placeholder="<?php echo esc_attr( sm_t( 'Gérant, directeur du développement…', 'Owner, head of development…' ) ); ?>" value="<?php echo esc_attr( $old( 'role' ) ); ?>"></div>
							<div class="field"><label for="ls-phone"><?php sm_e( 'Téléphone / WhatsApp', 'Phone / WhatsApp' ); ?></label><input id="ls-phone" name="phone" type="tel" autocomplete="tel" placeholder="+237 6XX XX XX XX" value="<?php echo esc_attr( $old( 'phone' ) ); ?>"><?php echo $err( 'phone' ); // phpcs:ignore ?></div>
							<div class="field"><label for="ls-email"><?php sm_e( 'E-mail', 'Email' ); ?></label><input id="ls-email" name="email" type="email" autocomplete="email" value="<?php echo esc_attr( $old( 'email' ) ); ?>"><?php echo $err( 'email' ); // phpcs:ignore ?></div>
							<div class="field field--full"><label for="ls-msg"><?php sm_e( 'Autre chose à nous dire ? (facultatif)', 'Anything else? (optional)' ); ?></label><textarea id="ls-msg" name="message" rows="3"><?php echo esc_textarea( $old( 'message' ) ); ?></textarea></div>
						</div>
						<label class="consent"><input type="checkbox" name="consent" value="1" required> <?php sm_e( 'J’accepte que STAR Mall utilise ces informations pour étudier ma demande et me recontacter.', 'I agree that STAR Mall uses this information to review my request and contact me.' ); ?></label>
						<?php echo $err( 'consent' ); // phpcs:ignore ?>
					</fieldset>

					<div class="wizard__foot">
						<button class="btn" type="button" data-prev><?php sm_e( 'Retour', 'Back' ); ?></button>
						<span class="wizard__count" data-count></span>
						<button class="btn btn--primary" type="button" data-next><?php sm_e( 'Continuer', 'Continue' ); ?><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></button>
						<button class="btn btn--primary" type="submit" data-submit><?php sm_e( 'Envoyer mon projet', 'Send my project' ); ?><?php echo smt_icon( 'send' ); // phpcs:ignore ?></button>
					</div>
				</form>

				<aside class="lease-summary" aria-label="<?php echo esc_attr( sm_t( 'Récapitulatif', 'Summary' ) ); ?>">
					<p class="lease-summary__kicker"><?php sm_e( 'Votre projet', 'Your project' ); ?></p>
					<h2 data-sum-brand><?php sm_e( 'Votre enseigne', 'Your brand' ); ?></h2>
					<dl>
						<div><dt><?php sm_e( 'Activité', 'Business' ); ?></dt><dd data-sum-business>—</dd></div>
						<div><dt><?php sm_e( 'Surface', 'Space' ); ?></dt><dd data-sum-unit>—</dd></div>
						<div><dt><?php sm_e( 'Niveau', 'Level' ); ?></dt><dd data-sum-level>—</dd></div>
						<div><dt><?php sm_e( 'Ouverture', 'Opening' ); ?></dt><dd data-sum-opening>—</dd></div>
						<div><dt><?php sm_e( 'Durée', 'Length' ); ?></dt><dd data-sum-duration>—</dd></div>
						<div><dt><?php sm_e( 'Marketing / mois', 'Marketing / month' ); ?></dt><dd data-sum-budget>—</dd></div>
					</dl>
					<div class="lease-summary__plan" aria-hidden="true"><i data-sum-plan></i><span data-sum-m2></span></div>
					<p class="lease-summary__note"><?php sm_e( 'Sans engagement. Les formats et budgets sont indicatifs et servent à préparer notre échange.', 'No commitment. Formats and budgets are indicative and help us prepare our discussion.' ); ?></p>
				</aside>
			</div>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php
get_footer();
