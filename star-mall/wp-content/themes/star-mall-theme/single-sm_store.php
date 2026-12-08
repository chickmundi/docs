<?php
/**
 * Store page: /stores/{slug}/.
 * Shows only what the store or the mall has entered; nothing is filled in by the theme.
 */

use StarMall\Events;
use StarMall\Products;
use StarMall\Promotions;
use StarMall\Stores;

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$smt_id       = get_the_ID();
$smt_c        = Stores::card( $smt_id );
$smt_phone    = Stores::meta( $smt_id, 'phone' );
$smt_wa       = Stores::meta( $smt_id, 'whatsapp' );
$smt_email    = Stores::meta( $smt_id, 'email' );
$smt_web      = Stores::meta( $smt_id, 'website' );
$smt_hours    = 'en' === sm_lang() && Stores::meta( $smt_id, 'hours_en' ) ? Stores::meta( $smt_id, 'hours_en' ) : Stores::meta( $smt_id, 'hours_fr' );
$smt_services = Stores::meta( $smt_id, 'en' === sm_lang() && Stores::meta( $smt_id, 'services_en' ) ? 'services_en' : 'services_fr' );
$smt_payment  = Stores::meta( $smt_id, 'payment_verified' ) ? Stores::meta( $smt_id, 'en' === sm_lang() && Stores::meta( $smt_id, 'payment_en' ) ? 'payment_en' : 'payment_fr' ) : '';
$smt_location = Stores::meta( $smt_id, 'location_verified' ) ? Stores::meta( $smt_id, 'location' ) : '';
$smt_content  = sm_field( $smt_id, 'content' );
$smt_socials  = Stores::socials( $smt_id );
$smt_gallery  = Stores::gallery( $smt_id );
$smt_products = Stores::meta( $smt_id, 'catalogue' ) ? Products::for_store( $smt_id, 12 ) : array();
$smt_promos   = Promotions::active( array( 'store_id' => $smt_id ) );
$smt_events   = Events::query( 'upcoming', '', 6, array( 'store_id' => $smt_id ) );
$smt_cat      = Stores::category( $smt_id );
$smt_brands   = get_the_terms( $smt_id, 'sm_brand' );
$smt_wa_text  = sprintf( sm_t( 'Bonjour %s, je vous contacte depuis le site de STAR Mall.', 'Hello %s, I am contacting you from the STAR Mall website.' ), $smt_c['name'] );
?>
<main id="main" data-view data-type="store" data-id="<?php echo (int) $smt_id; ?>">
	<section class="store-hero">
		<div class="wrap">
			<?php
			$crumbs = array( array( sm_t( 'Boutiques', 'Stores' ), home_url( '/stores/' ) ) );
			if ( $smt_cat ) {
				$crumbs[] = array( sm_term_name( $smt_cat ), get_term_link( $smt_cat ) );
			}
			$crumbs[] = array( $smt_c['name'], '' );
			smt_breadcrumbs( $crumbs );
			?>
			<div class="store-hero__grid">
				<div>
					<div class="store-hero__id">
						<?php if ( $smt_c['logo'] ) : ?>
							<span class="store-hero__logo"><img src="<?php echo esc_url( $smt_c['logo'] ); ?>" alt="<?php echo esc_attr( sprintf( sm_t( 'Logo %s', '%s logo' ), $smt_c['name'] ) ); ?>"></span>
						<?php endif; ?>
						<div>
							<h1><?php echo esc_html( $smt_c['name'] ); ?></h1>
							<?php if ( $smt_c['category'] ) : ?><p class="store-hero__cat"><?php echo esc_html( $smt_c['category'] ); ?></p><?php endif; ?>
						</div>
					</div>
					<?php if ( $smt_c['excerpt'] ) : ?>
						<p class="lede" style="margin-top:1.25rem"><?php echo esc_html( $smt_c['excerpt'] ); ?></p>
					<?php endif; ?>
					<div class="store-actions">
						<?php if ( $smt_wa ) : ?>
							<a class="btn btn--primary" href="<?php echo esc_url( sm_whatsapp_url( $smt_wa, $smt_wa_text ) ); ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-type="store" data-id="<?php echo (int) $smt_id; ?>"><?php echo smt_icon( 'whatsapp' ); // phpcs:ignore ?>WhatsApp</a>
						<?php endif; ?>
						<?php if ( $smt_phone ) : ?>
							<a class="btn" href="<?php echo esc_url( 'tel:' . $smt_phone ); ?>" data-track="phone_click" data-type="store" data-id="<?php echo (int) $smt_id; ?>"><?php echo smt_icon( 'phone' ); // phpcs:ignore ?><?php echo esc_html( sm_format_phone( $smt_phone ) ); ?></a>
						<?php endif; ?>
						<?php if ( $smt_web ) : ?>
							<a class="btn" href="<?php echo esc_url( $smt_web ); ?>" target="_blank" rel="noopener" data-track="website_click" data-type="store" data-id="<?php echo (int) $smt_id; ?>"><?php echo smt_icon( 'globe' ); // phpcs:ignore ?><?php sm_e( 'Site web', 'Website' ); ?></a>
						<?php endif; ?>
						<a class="btn" href="<?php echo esc_url( smt_maps_url() ); ?>" target="_blank" rel="noopener" data-track="directions_click" data-type="store" data-id="<?php echo (int) $smt_id; ?>"><?php echo smt_icon( 'pin' ); // phpcs:ignore ?><?php sm_e( 'Itinéraire', 'Directions' ); ?></a>
						<a class="btn" href="#contact"><?php echo smt_icon( 'mail' ); // phpcs:ignore ?><?php sm_e( 'Écrire', 'Send a message' ); ?></a>
					</div>
				</div>
				<?php if ( $smt_c['cover'] ) : ?>
					<div class="store-hero__cover"><img src="<?php echo esc_url( $smt_c['cover'] ); ?>" alt="" fetchpriority="high"></div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<div class="wrap store-body">
		<div>
			<?php if ( '' !== trim( wp_strip_all_tags( $smt_content ) ) ) : ?>
				<div class="prose"><?php echo wp_kses_post( wpautop( $smt_content ) ); ?></div>
			<?php else : ?>
				<p class="muted"><?php sm_e( 'La présentation de cette boutique sera bientôt complétée par l’enseigne. En attendant, contactez-la directement ou passez la voir à STAR Mall.', 'This store will add its full presentation soon. In the meantime, contact it directly or visit it at STAR Mall.' ); ?></p>
			<?php endif; ?>

			<?php if ( $smt_gallery ) : ?>
				<ul class="store-gallery">
					<?php foreach ( $smt_gallery as $img ) : ?>
						<li><?php echo wp_get_attachment_image( $img, 'sm-card', false, array( 'loading' => 'lazy' ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<aside class="store-info" aria-label="<?php echo esc_attr( sm_t( 'Informations pratiques', 'Practical information' ) ); ?>">
			<div class="info-block">
				<h2><?php echo smt_icon( 'pin' ); // phpcs:ignore ?><?php sm_e( 'Emplacement', 'Location' ); ?></h2>
				<p><?php echo $smt_location ? esc_html( $smt_location ) : esc_html( sm_t( 'À STAR Mall, Nouvelle Route Bastos. Demandez à l’accueil pour l’emplacement exact.', 'At STAR Mall, Nouvelle Route Bastos. Ask at the information desk for the exact location.' ) ); ?></p>
			</div>
			<div class="info-block">
				<h2><?php echo smt_icon( 'clock' ); // phpcs:ignore ?><?php sm_e( 'Horaires', 'Opening hours' ); ?></h2>
				<p><?php echo $smt_hours ? esc_html( $smt_hours ) : esc_html( sm_t( 'Non communiqués. Contactez la boutique avant de vous déplacer.', 'Not provided yet. Contact the store before you visit.' ) ); ?></p>
			</div>
			<?php if ( $smt_services ) : ?>
				<div class="info-block"><h2><?php sm_e( 'Services', 'Services' ); ?></h2><p><?php echo esc_html( $smt_services ); ?></p></div>
			<?php endif; ?>
			<?php if ( $smt_payment ) : ?>
				<div class="info-block"><h2><?php sm_e( 'Paiement', 'Payment' ); ?></h2><p><?php echo esc_html( $smt_payment ); ?></p></div>
			<?php endif; ?>
			<?php if ( $smt_email ) : ?>
				<div class="info-block"><h2><?php echo smt_icon( 'mail' ); // phpcs:ignore ?><?php sm_e( 'E-mail', 'Email' ); ?></h2><p><a href="<?php echo esc_url( 'mailto:' . $smt_email ); ?>"><?php echo esc_html( $smt_email ); ?></a></p></div>
			<?php endif; ?>
			<?php if ( $smt_brands && ! is_wp_error( $smt_brands ) ) : ?>
				<div class="info-block">
					<h2><?php sm_e( 'Marques', 'Brands' ); ?></h2>
					<p><?php echo implode( ', ', array_map( static fn( $b ) => '<a href="' . esc_url( add_query_arg( 'brand', $b->slug, home_url( '/stores/' ) ) ) . '">' . esc_html( $b->name ) . '</a>', $smt_brands ) ); // phpcs:ignore ?></p>
				</div>
			<?php endif; ?>
			<?php if ( $smt_socials ) : ?>
				<ul class="social">
					<?php foreach ( $smt_socials as $net => $url ) : ?>
						<li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo smt_icon( $net ); // phpcs:ignore ?><span class="sr-only"><?php echo esc_html( ucfirst( $net ) ); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</aside>
	</div>

	<?php if ( $smt_promos ) : ?>
		<section class="store-section" aria-labelledby="store-offers">
			<div class="wrap">
				<h2 class="block-title" id="store-offers"><?php sm_e( 'Offres en cours', 'Current offers' ); ?></h2>
				<div class="promo-grid">
					<?php foreach ( $smt_promos as $p ) { smt_promo_card( Promotions::card( $p ), false ); } ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $smt_products ) : ?>
		<section class="store-section" id="products" aria-labelledby="store-products">
			<div class="wrap">
				<h2 class="block-title" id="store-products"><?php sm_e( 'Produits et services', 'Products and services' ); ?></h2>
				<div class="product-grid">
					<?php
					foreach ( $smt_products as $p ) :
						$pc = Products::card( $p );
						?>
						<article class="product-card" id="product-<?php echo (int) $pc['id']; ?>">
							<?php if ( $pc['image'] ) : ?><img src="<?php echo esc_url( $pc['image'] ); ?>" alt="" loading="lazy"><?php endif; ?>
							<div class="product-card__body">
								<h3><?php echo esc_html( $pc['title'] ); ?></h3>
								<?php if ( $pc['excerpt'] ) : ?><p><?php echo esc_html( $pc['excerpt'] ); ?></p><?php endif; ?>
								<?php if ( '' !== $pc['price'] ) : ?>
									<p class="price">
										<?php if ( '' !== $pc['promo_price'] ) : ?>
											<del><?php echo esc_html( sm_format_xaf( $pc['price'] ) ); ?></del><ins><?php echo esc_html( sm_format_xaf( $pc['promo_price'] ) ); ?></ins>
										<?php else : ?>
											<?php echo esc_html( sm_format_xaf( $pc['price'] ) ); ?>
										<?php endif; ?>
									</p>
								<?php endif; ?>
								<?php if ( $pc['availability'] ) : ?><p><?php echo esc_html( Products::availability_label( $pc['availability'] ) ); ?></p><?php endif; ?>
								<a class="product-card__ask" href="<?php echo esc_url( add_query_arg( array( 'ref' => 'product', 'ref_id' => $pc['id'] ), get_permalink( $smt_id ) ) . '#contact' ); ?>"><?php sm_e( 'Demander des informations', 'Ask about this' ); ?></a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $smt_events ) : ?>
		<section class="store-section" aria-labelledby="store-events">
			<div class="wrap">
				<h2 class="block-title" id="store-events"><?php sm_e( 'Événements à venir', 'Upcoming events' ); ?></h2>
				<div class="event-list">
					<?php foreach ( $smt_events as $e ) { smt_event_row( Events::card( $e ) ); } ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="store-section" id="contact" aria-labelledby="contact-title">
		<div class="wrap wrap--narrow">
			<div class="form-card">
				<h2 id="contact-title"><?php echo esc_html( sprintf( sm_t( 'Écrire à %s', 'Message %s' ), $smt_c['name'] ) ); ?></h2>
				<?php
				// phpcs:disable WordPress.Security.NonceVerification
				$ref_id  = isset( $_GET['ref_id'] ) ? absint( $_GET['ref_id'] ) : 0;
				$ref_ok  = $ref_id && 'sm_product' === get_post_type( $ref_id ) && (int) get_post_meta( $ref_id, '_sm_store_id', true ) === $smt_id && 'publish' === get_post_status( $ref_id );
				// phpcs:enable
				smt_enquiry_form(
					$smt_c['slug'],
					$ref_ok ? 'product' : 'contact',
					$ref_ok ? 'product' : '',
					$ref_ok ? $ref_id : 0,
					$ref_ok ? sm_field( $ref_id, 'title' ) : ''
				);
				?>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
