<?php
/**
 * Store profile: /stores/{slug}/.
 * Banner, logo as profile picture, about, products with order / booking, contact.
 * Shows only what the store or the mall has entered.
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
$smt_products = Stores::meta( $smt_id, 'catalogue' ) ? array_map( array( Products::class, 'card' ), Products::for_store( $smt_id, 24 ) ) : array();
$smt_promos   = Promotions::active( array( 'store_id' => $smt_id ) );
$smt_events   = Events::query( 'upcoming', '', 6, array( 'store_id' => $smt_id ) );
$smt_cat      = Stores::category( $smt_id );
$smt_brands   = get_the_terms( $smt_id, 'sm_brand' );
$smt_mode     = Stores::meta( $smt_id, 'order_mode' );
$smt_mode     = in_array( $smt_mode, array( 'order', 'book', 'both', 'none' ), true ) ? $smt_mode : 'order';
$smt_can_ord  = in_array( $smt_mode, array( 'order', 'both' ), true ) && $smt_products;
$smt_can_book = in_array( $smt_mode, array( 'book', 'both' ), true );
$smt_credit   = (string) get_post_meta( $smt_id, '_sm_cover_credit', true );
$smt_wa_text  = sprintf( sm_t( 'Bonjour %s, je vous contacte depuis le site de STAR Mall.', 'Hello %s, I am contacting you from the STAR Mall website.' ), $smt_c['name'] );

// phpcs:disable WordPress.Security.NonceVerification
$smt_ref   = isset( $_GET['ref_id'] ) ? absint( $_GET['ref_id'] ) : 0;
$smt_do    = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
// phpcs:enable
$smt_ref   = in_array( $smt_ref, wp_list_pluck( $smt_products, 'id' ), true ) ? $smt_ref : 0;
?>
<main id="main" class="store-page" data-cat="<?php echo esc_attr( $smt_c['category_slug'] ); ?>" data-view data-type="store" data-id="<?php echo (int) $smt_id; ?>" data-chat-store="<?php echo esc_attr( $smt_c['slug'] ); ?>" data-chat-name="<?php echo esc_attr( $smt_c['name'] ); ?>">
	<section class="profile-banner<?php echo $smt_c['cover'] ? ' has-cover' : ''; ?>" data-cat="<?php echo esc_attr( $smt_c['category_slug'] ); ?>">
		<?php if ( $smt_c['cover'] ) : ?>
			<img class="profile-banner__img" src="<?php echo esc_url( $smt_c['cover'] ); ?>" alt="" fetchpriority="high">
		<?php else : ?>
			<span class="profile-banner__word" aria-hidden="true"><?php echo esc_html( $smt_c['name'] ); ?></span>
		<?php endif; ?>
		<?php if ( $smt_credit ) : ?><span class="profile-banner__credit"><?php echo esc_html( $smt_credit ); ?></span><?php endif; ?>
	</section>

	<section class="profile-head">
		<div class="wrap">
			<?php
			$crumbs = array( array( sm_t( 'Boutiques', 'Stores' ), home_url( '/stores/' ) ) );
			if ( $smt_cat ) {
				$crumbs[] = array( sm_term_name( $smt_cat ), get_term_link( $smt_cat ) );
			}
			$crumbs[] = array( $smt_c['name'], '' );
			?>
			<div class="profile-head__grid">
				<div class="profile-avatar<?php echo $smt_c['logo'] ? ' has-logo' : ''; ?>">
					<?php if ( $smt_c['logo'] ) : ?>
						<img src="<?php echo esc_url( $smt_c['logo'] ); ?>" alt="<?php echo esc_attr( sprintf( sm_t( 'Logo %s', '%s logo' ), $smt_c['name'] ) ); ?>">
					<?php else : ?>
						<span aria-hidden="true"><?php echo esc_html( smt_monogram( $smt_c['name'] ) ); ?></span>
					<?php endif; ?>
				</div>
				<div class="profile-head__id">
					<?php smt_breadcrumbs( $crumbs ); ?>
					<h1><?php echo esc_html( $smt_c['name'] ); ?></h1>
					<p class="profile-head__meta">
						<?php if ( $smt_c['category'] ) : ?><span class="tag"><?php echo esc_html( $smt_c['category'] ); ?></span><?php endif; ?>
						<span><?php echo smt_icon( 'pin' ); // phpcs:ignore ?>STAR Mall · Bastos, Yaoundé</span>
					</p>
				</div>
				<div class="profile-head__actions">
					<?php if ( $smt_can_ord ) : ?>
						<a class="btn btn--primary" href="<?php echo esc_url( add_query_arg( 'do', 'order', get_permalink( $smt_id ) ) . '#reserve' ); ?>" data-request="order"><?php sm_e( 'Commander', 'Order' ); ?></a>
					<?php endif; ?>
					<?php if ( $smt_can_book ) : ?>
						<a class="btn <?php echo $smt_can_ord ? '' : 'btn--primary'; ?>" href="<?php echo esc_url( add_query_arg( 'do', 'booking', get_permalink( $smt_id ) ) . '#reserve' ); ?>" data-request="booking"><?php sm_e( 'Réserver une table', 'Book a table' ); ?></a>
					<?php endif; ?>
					<?php if ( $smt_wa ) : ?>
						<a class="btn" href="<?php echo esc_url( sm_whatsapp_url( $smt_wa, $smt_wa_text ) ); ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-type="store" data-id="<?php echo (int) $smt_id; ?>"><?php echo smt_icon( 'whatsapp' ); // phpcs:ignore ?>WhatsApp</a>
					<?php endif; ?>
					<?php if ( $smt_phone ) : ?>
						<a class="btn" href="<?php echo esc_url( 'tel:' . $smt_phone ); ?>" data-track="phone_click" data-type="store" data-id="<?php echo (int) $smt_id; ?>"><?php echo smt_icon( 'phone' ); // phpcs:ignore ?><?php sm_e( 'Appeler', 'Call' ); ?></a>
					<?php endif; ?>
					<a class="btn btn--icon" href="<?php echo esc_url( smt_maps_url() ); ?>" target="_blank" rel="noopener" data-track="directions_click" data-type="store" data-id="<?php echo (int) $smt_id; ?>" aria-label="<?php echo esc_attr( sm_t( 'Itinéraire', 'Directions' ) ); ?>"><?php echo smt_icon( 'pin' ); // phpcs:ignore ?></a>
				</div>
			</div>
			<?php if ( $smt_c['excerpt'] ) : ?>
				<p class="profile-head__bio"><?php echo esc_html( $smt_c['excerpt'] ); ?></p>
			<?php endif; ?>
			<nav class="profile-tabs" aria-label="<?php echo esc_attr( sm_t( 'Sections de la page', 'Page sections' ) ); ?>">
				<a href="#about"><?php sm_e( 'À propos', 'About' ); ?></a>
				<?php if ( $smt_promos ) : ?><a href="#offers"><?php sm_e( 'Offres', 'Offers' ); ?></a><?php endif; ?>
				<?php if ( $smt_products ) : ?><a href="#products"><?php sm_e( 'Produits', 'Products' ); ?> <span><?php echo (int) count( $smt_products ); ?></span></a><?php endif; ?>
				<?php if ( $smt_events ) : ?><a href="#events"><?php sm_e( 'Événements', 'Events' ); ?></a><?php endif; ?>
				<a href="#reserve"><?php echo esc_html( $smt_can_ord || $smt_can_book ? sm_t( 'Commander · Réserver', 'Order · Book' ) : sm_t( 'Contact', 'Contact' ) ); ?></a>
			</nav>
		</div>
	</section>

	<div class="wrap store-body" id="about">
		<div>
			<h2 class="block-title"><?php echo esc_html( sprintf( sm_t( 'À propos de %s', 'About %s' ), $smt_c['name'] ) ); ?></h2>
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
				<div class="info-block"><h2><?php echo smt_icon( 'sparkle' ); // phpcs:ignore ?><?php sm_e( 'Services', 'Services' ); ?></h2><p><?php echo esc_html( $smt_services ); ?></p></div>
			<?php endif; ?>
			<?php if ( $smt_payment ) : ?>
				<div class="info-block"><h2><?php sm_e( 'Paiement', 'Payment' ); ?></h2><p><?php echo esc_html( $smt_payment ); ?></p></div>
			<?php endif; ?>
			<?php if ( $smt_email ) : ?>
				<div class="info-block"><h2><?php echo smt_icon( 'mail' ); // phpcs:ignore ?><?php sm_e( 'E-mail', 'Email' ); ?></h2><p><a href="<?php echo esc_url( 'mailto:' . $smt_email ); ?>"><?php echo esc_html( $smt_email ); ?></a></p></div>
			<?php endif; ?>
			<?php if ( $smt_web ) : ?>
				<div class="info-block"><h2><?php echo smt_icon( 'globe' ); // phpcs:ignore ?><?php sm_e( 'Site web', 'Website' ); ?></h2><p><a href="<?php echo esc_url( $smt_web ); ?>" target="_blank" rel="noopener" data-track="website_click" data-type="store" data-id="<?php echo (int) $smt_id; ?>"><?php echo esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $smt_web ) ) ); ?></a></p></div>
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
			<button class="chat-ask" type="button" data-chat-open><?php echo smt_icon( 'chat' ); // phpcs:ignore ?><span><?php echo esc_html( sprintf( sm_t( 'Une question sur %s ? Demandez à l’assistant', 'A question about %s? Ask the assistant' ), $smt_c['name'] ) ); ?></span></button>
		</aside>
	</div>

	<?php if ( $smt_promos ) : ?>
		<section class="store-section" id="offers" aria-labelledby="store-offers">
			<div class="wrap">
				<h2 class="block-title" id="store-offers"><?php sm_e( 'Offres en cours', 'Current offers' ); ?></h2>
				<div class="promo-grid">
					<?php foreach ( $smt_promos as $p ) { smt_promo_card( Promotions::card( $p ), false ); } ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $smt_products ) : ?>
		<section class="store-section store-section--tint" id="products" aria-labelledby="store-products">
			<div class="wrap">
				<div class="section-head">
					<h2 class="block-title" id="store-products"><?php sm_e( 'Produits et services', 'Products and services' ); ?></h2>
					<?php if ( $smt_can_ord ) : ?><p class="muted"><?php sm_e( 'Commandez en ligne, la boutique confirme et prépare votre retrait.', 'Order online, the store confirms and prepares your pick-up.' ); ?></p><?php endif; ?>
				</div>
				<div class="product-grid">
					<?php foreach ( $smt_products as $pc ) : ?>
						<article class="product-card" id="product-<?php echo (int) $pc['id']; ?>">
							<div class="product-card__media">
								<?php if ( $pc['image'] ) : ?>
									<img src="<?php echo esc_url( $pc['image'] ); ?>" alt="" loading="lazy">
								<?php else : ?>
									<span class="product-card__ph" aria-hidden="true"><?php echo smt_icon( 'service' === $pc['kind'] ? 'sparkle' : 'bag' ); // phpcs:ignore ?></span>
								<?php endif; ?>
								<?php if ( 'service' === $pc['kind'] ) : ?><span class="product-card__kind"><?php sm_e( 'Sur commande', 'Made to order' ); ?></span><?php endif; ?>
							</div>
							<div class="product-card__body">
								<h3><?php echo esc_html( $pc['title'] ); ?></h3>
								<?php if ( $pc['excerpt'] ) : ?><p><?php echo esc_html( $pc['excerpt'] ); ?></p><?php endif; ?>
								<p class="price">
									<?php if ( '' !== $pc['price'] && '' !== $pc['promo_price'] ) : ?>
										<del><?php echo esc_html( sm_format_xaf( $pc['price'] ) ); ?></del><ins><?php echo esc_html( sm_format_xaf( $pc['promo_price'] ) ); ?></ins>
									<?php elseif ( '' !== $pc['price'] ) : ?>
										<?php echo esc_html( sm_format_xaf( $pc['price'] ) ); ?>
									<?php else : ?>
										<span class="price__ask"><?php sm_e( 'Prix en boutique', 'Price in store' ); ?></span>
									<?php endif; ?>
								</p>
								<?php if ( $pc['availability'] ) : ?><p class="product-card__avail"><?php echo esc_html( Products::availability_label( $pc['availability'] ) ); ?></p><?php endif; ?>
								<div class="product-card__actions">
									<?php if ( $smt_can_ord ) : ?>
										<a class="btn btn--primary btn--sm" href="<?php echo esc_url( add_query_arg( array( 'do' => 'order', 'ref_id' => $pc['id'] ), get_permalink( $smt_id ) ) . '#reserve' ); ?>" data-request="order" data-product="<?php echo (int) $pc['id']; ?>"><?php sm_e( 'Commander', 'Order' ); ?></a>
									<?php endif; ?>
									<button class="btn btn--sm btn--ghost" type="button" data-chat-open data-chat-q="<?php echo esc_attr( sprintf( sm_t( 'Parlez-moi de « %s »', 'Tell me about “%s”' ), $pc['title'] ) ); ?>"><?php sm_e( 'Une question ?', 'Question?' ); ?></button>
								</div>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $smt_events ) : ?>
		<section class="store-section" id="events" aria-labelledby="store-events">
			<div class="wrap">
				<h2 class="block-title" id="store-events"><?php sm_e( 'Événements à venir', 'Upcoming events' ); ?></h2>
				<div class="event-list">
					<?php foreach ( $smt_events as $e ) { smt_event_row( Events::card( $e ) ); } ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
	$smt_credits = array_filter( array_merge( array( $smt_credit ), array_map( static fn( $pc ) => (string) get_post_meta( $pc['id'], '_sm_image_credit', true ), $smt_products ) ) );
	?>
	<section class="store-section" id="reserve" aria-labelledby="reserve-title">
		<div class="wrap reserve__grid">
			<div class="reserve__intro">
				<p class="eyebrow"><?php echo smt_icon( 'sparkle' ); // phpcs:ignore ?><?php echo esc_html( $smt_c['name'] ); ?></p>
				<h2 class="t-h2" id="reserve-title">
					<?php
					if ( $smt_can_ord && $smt_can_book ) {
						sm_e( 'Commander ou réserver', 'Order or book' );
					} elseif ( $smt_can_book ) {
						sm_e( 'Réserver une table', 'Book a table' );
					} elseif ( $smt_can_ord ) {
						sm_e( 'Commander et retirer en boutique', 'Order and pick up in store' );
					} else {
						echo esc_html( sprintf( sm_t( 'Écrire à %s', 'Message %s' ), $smt_c['name'] ) );
					}
					?>
				</h2>
				<ol class="steps">
					<li><?php sm_e( 'Choisissez et envoyez votre demande.', 'Choose and send your request.' ); ?></li>
					<li><?php sm_e( 'La boutique vous rappelle ou vous écrit pour confirmer.', 'The store calls or writes to confirm.' ); ?></li>
					<li>
						<?php
						if ( $smt_can_ord && $smt_can_book ) {
							sm_e( 'Commande prête ou table réservée : il ne reste qu’à venir.', 'Order ready or table booked: just come over.' );
						} elseif ( $smt_can_book ) {
							sm_e( 'Votre table vous attend à STAR Mall.', 'Your table is waiting at STAR Mall.' );
						} else {
							sm_e( 'Votre commande vous attend en boutique.', 'Your order is waiting in store.' );
						}
						?>
					</li>
				</ol>
			</div>
			<div class="form-card">
				<?php smt_store_request_form( $smt_c, $smt_mode, $smt_products, $smt_do, $smt_ref ); ?>
			</div>
		</div>
	</section>
	<?php if ( $smt_credits ) : ?>
		<p class="wrap photo-credits"><?php sm_e( 'Crédits photos (illustrations, Wikimedia Commons) :', 'Photo credits (illustrations, Wikimedia Commons):' ); ?> <?php echo esc_html( implode( ' · ', array_unique( $smt_credits ) ) ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
