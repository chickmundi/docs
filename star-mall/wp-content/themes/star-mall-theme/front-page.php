<?php
/**
 * Homepage. Sections can be switched off in Mall management → Content & settings.
 */

use StarMall\Events;
use StarMall\Placements;
use StarMall\Post_Types;
use StarMall\Promotions;
use StarMall\Settings;
use StarMall\Stores;

defined( 'ABSPATH' ) || exit;

$on    = static fn( string $k ) => ! empty( Settings::get( 'home_sections', array() )[ $k ] );
$title = array_filter( array_map( 'trim', explode( "\n", Settings::localized( 'hero_title' ) ) ) );

/** Placed items first (scheduled placements), then the regular selection, de-duplicated. */
$merge = static function ( array $placed, array $rest, int $limit ): array {
	$ids = array();
	foreach ( array_merge( $placed, $rest ) as $p ) {
		$id = is_object( $p ) ? $p->ID : (int) $p;
		if ( 'publish' === get_post_status( $id ) && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	return array_slice( $ids, 0, $limit );
};

get_header();
?>
<main id="main">

	<section class="hero" aria-labelledby="hero-title">
		<div class="hero__media" aria-hidden="false">
			<?php smt_hero_picture(); ?>
			<?php if ( Settings::get( 'hero_image_is_render' ) ) : ?>
				<span class="hero__credit"><?php sm_e( 'Illustration', 'Illustration' ); ?></span>
			<?php endif; ?>
		</div>
		<div class="hero__content wrap">
			<h1 class="hero__title" id="hero-title">
				<span class="hero__brand">STAR Mall</span>
				<?php foreach ( $title as $i => $line ) : ?>
					<span class="hero__line" style="--i:<?php echo (int) $i; ?>"><?php echo esc_html( $line ); ?></span>
				<?php endforeach; ?>
			</h1>
			<p class="hero__text"><?php echo esc_html( Settings::localized( 'hero_text' ) ); ?></p>
			<div class="hero__actions">
				<a class="btn btn--primary btn--lg" href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><?php sm_e( 'Explorer les boutiques', 'Explore the stores' ); ?></a>
				<a class="btn btn--glass btn--lg" href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php sm_e( 'Que se passe-t-il aujourd’hui ?', 'What’s on today?' ); ?></a>
			</div>
			<?php
			// Main highlight booked in Mall management → Placements (first live object wins).
			$smt_spot = null;
			foreach ( array( 'promotion', 'event', 'store' ) as $smt_type ) {
				foreach ( Placements::active_ids( 'home_hero', $smt_type ) as $smt_pid ) {
					$ok = 'promotion' === $smt_type ? Promotions::is_live( $smt_pid ) : ( 'publish' === get_post_status( $smt_pid ) && ( 'event' !== $smt_type || 'past' !== Events::phase( get_post( $smt_pid ) ) ) );
					if ( $ok ) {
						$smt_spot = array( $smt_type, $smt_pid );
						break 2;
					}
				}
			}
			if ( $smt_spot ) :
				$smt_labels = array(
					'promotion' => sm_t( 'Offre à la une', 'Featured offer' ),
					'event'     => sm_t( 'À ne pas manquer', 'Don’t miss' ),
					'store'     => sm_t( 'Boutique à la une', 'Featured store' ),
				);
				?>
				<a class="hero__spot" href="<?php echo esc_url( get_permalink( $smt_spot[1] ) ); ?>"<?php echo 'promotion' === $smt_spot[0] ? ' data-track="promo_click" data-type="promotion" data-id="' . (int) $smt_spot[1] . '"' : ''; ?>>
					<span class="hero__spot-label"><?php echo esc_html( $smt_labels[ $smt_spot[0] ] ); ?></span>
					<span class="hero__spot-title"><?php echo esc_html( sm_field( $smt_spot[1], 'title' ) ); ?></span>
					<?php echo smt_icon( 'arrow' ); // phpcs:ignore ?>
				</a>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $on( 'discover' ) ) : ?>
	<section class="section discover" aria-labelledby="discover-title">
		<div class="wrap discover__grid">
			<h2 class="t-display-s" id="discover-title"><?php echo esc_html( Settings::localized( 'about_title' ) ); ?></h2>
			<div class="discover__text">
				<p class="lede"><?php echo esc_html( Settings::localized( 'about_text' ) ); ?></p>
				<ul class="pillars">
					<li><a href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><strong><?php sm_e( 'Shopping', 'Shopping' ); ?></strong><span><?php sm_e( 'Mode, électronique, voyage, supermarché', 'Fashion, electronics, travel, supermarket' ); ?></span></a></li>
					<li><a href="<?php echo esc_url( home_url( '/dining/' ) ); ?>"><strong><?php sm_e( 'Gastronomie', 'Dining' ); ?></strong><span><?php sm_e( 'Boulangerie, cafés, glaces et desserts', 'Bakery, cafés, ice cream and desserts' ); ?></span></a></li>
					<li><a href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><strong><?php sm_e( 'Art de vivre', 'Lifestyle' ); ?></strong><span><?php sm_e( 'Animations, lancements et rendez-vous', 'Activities, launches and gatherings' ); ?></span></a></li>
				</ul>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php
	if ( $on( 'stores' ) ) :
		$ids  = $merge( Placements::active_ids( 'home_stores', 'store' ), Stores::query_public( array( 'featured' => 1 ) ), 8 );
		$ids  = $ids ? $ids : wp_list_pluck( Stores::query_public( array( 'limit' => 8 ) ), 'ID' );
		$cats = get_terms( array( 'taxonomy' => 'sm_store_cat', 'hide_empty' => true ) );
		?>
	<section class="section stores-home" aria-labelledby="stores-title">
		<div class="wrap">
			<?php smt_section_head( sm_t( 'Explorer les boutiques', 'Explore the stores' ), sm_t( 'Toutes les boutiques', 'All stores' ), home_url( '/stores/' ), 'stores-title' ); ?>
			<ul class="chips" aria-label="<?php sm_e( 'Catégories', 'Categories' ); ?>">
				<?php foreach ( $cats as $c ) : ?>
					<li><a class="chip" href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( sm_term_name( $c ) ); ?> <span><?php echo (int) $c->count; ?></span></a></li>
				<?php endforeach; ?>
			</ul>
			<div class="store-grid">
				<?php foreach ( $ids as $id ) { smt_store_tile( Stores::card( $id ) ); } ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php
	if ( $on( 'promotions' ) ) :
		$promos = $merge( Placements::active_ids( 'home_promotions', 'promotion' ), array_merge( Promotions::active( array( 'featured' => 1 ) ), Promotions::active( array( 'limit' => 8 ) ) ), 4 );
		$promos = array_values( array_filter( $promos, array( Promotions::class, 'is_live' ) ) );
		?>
	<section class="section section--stone promos-home" aria-labelledby="promos-title">
		<div class="wrap">
			<?php smt_section_head( sm_t( 'Offres du moment', 'Current offers' ), sm_t( 'Voir toutes les offres', 'See all offers' ), home_url( '/offers/' ), 'promos-title' ); ?>
			<?php if ( $promos ) : ?>
				<div class="promo-grid">
					<?php foreach ( $promos as $id ) { smt_promo_card( Promotions::card( $id ) ); } ?>
				</div>
			<?php else : ?>
				<p class="empty-line"><?php sm_e( 'Aucune offre en cours pour le moment. Inscrivez-vous à la newsletter pour être prévenu(e) des prochaines.', 'No offers running right now. Join the newsletter to hear about the next ones.' ); ?> <a href="#newsletter"><?php sm_e( 'S’inscrire', 'Subscribe' ); ?></a></p>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php
	if ( $on( 'events' ) ) :
		$events = $merge( Placements::active_ids( 'home_events', 'event' ), Events::query( 'upcoming', '', 6 ), 4 );
		?>
	<section class="section events-home" aria-labelledby="events-title">
		<div class="wrap">
			<?php smt_section_head( sm_t( 'Événements à venir', 'Upcoming events' ), sm_t( 'Tous les événements', 'All events' ), home_url( '/events/' ), 'events-title' ); ?>
			<?php if ( $events ) : ?>
				<div class="event-list">
					<?php foreach ( $events as $id ) { smt_event_row( Events::card( $id ) ); } ?>
				</div>
			<?php else : ?>
				<p class="empty-line"><?php sm_e( 'Le programme des prochaines animations sera publié ici.', 'The programme of upcoming activities will be published here.' ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php
	if ( $on( 'dining' ) ) :
		$dining = array();
		foreach ( array( 'maison-kayser', 'cold-stone', 'censa-coffee', 'waccao', 'spar' ) as $slug ) {
			$p = get_page_by_path( $slug, OBJECT, Post_Types::STORE );
			if ( $p && 'publish' === $p->post_status ) {
				$dining[] = Stores::card( $p );
			}
		}
		?>
	<section class="section section--ink dining-home" aria-labelledby="dining-title">
		<div class="wrap dining-home__grid">
			<div>
				<h2 class="t-display-s" id="dining-title"><?php sm_e( 'Une pause, un café, un dessert.', 'A break, a coffee, a dessert.' ); ?></h2>
				<p class="lede"><?php sm_e( 'Viennoiseries, cafés, chocolats, glaces et courses du quotidien : les adresses gourmandes de STAR Mall.', 'Pastries, coffee, chocolate, ice cream and everyday groceries: the food addresses of STAR Mall.' ); ?></p>
				<a class="btn btn--light" href="<?php echo esc_url( home_url( '/dining/' ) ); ?>"><?php sm_e( 'Découvrir nos adresses gourmandes', 'Discover our food spots' ); ?></a>
			</div>
			<ul class="dining-list">
				<?php foreach ( $dining as $d ) : ?>
					<li><a href="<?php echo esc_url( $d['url'] ); ?>"><span class="dining-list__name"><?php echo esc_html( $d['name'] ); ?></span><span class="dining-list__cat"><?php echo esc_html( $d['category'] ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $on( 'brands' ) ) : ?>
	<section class="section brands-home" aria-labelledby="brands-title">
		<div class="wrap">
			<?php smt_section_head( sm_t( 'Les enseignes', 'Our brands' ), '', '', 'brands-title' ); ?>
			<ul class="brand-wall">
				<?php foreach ( Stores::query_public() as $s ) : $c = Stores::card( $s ); ?>
					<li><a href="<?php echo esc_url( $c['url'] ); ?>">
						<?php if ( $c['logo'] ) : ?><img src="<?php echo esc_url( $c['logo'] ); ?>" alt="<?php echo esc_attr( $c['name'] ); ?>" loading="lazy"><?php else : ?><span><?php echo esc_html( $c['name'] ); ?></span><?php endif; ?>
					</a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $on( 'visit' ) ) : ?>
	<section class="section section--stone visit-home" aria-labelledby="visit-title">
		<div class="wrap visit-home__grid">
			<div>
				<h2 class="t-display-s" id="visit-title"><?php sm_e( 'Préparer sa visite', 'Plan your visit' ); ?></h2>
				<p class="lede"><?php echo esc_html( 'en' === sm_lang() ? Settings::get( 'address_en' ) : Settings::get( 'address' ) ); ?></p>
				<div class="visit-home__actions">
					<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/visit/' ) ); ?>"><?php sm_e( 'Comment venir ?', 'How to get here' ); ?></a>
					<a class="btn" href="<?php echo esc_url( smt_maps_url() ); ?>" target="_blank" rel="noopener" data-track="directions_click" data-type="mall"><?php echo smt_icon( 'pin' ); // phpcs:ignore ?><?php sm_e( 'Ouvrir dans Google Maps', 'Open in Google Maps' ); ?></a>
				</div>
			</div>
			<div class="visit-home__facts">
				<div><h3><?php echo smt_icon( 'clock' ); // phpcs:ignore ?><?php sm_e( 'Horaires', 'Opening hours' ); ?></h3><?php smt_mall_hours(); ?></div>
				<div>
					<h3><?php echo smt_icon( 'phone' ); // phpcs:ignore ?><?php sm_e( 'Nous joindre', 'Contact us' ); ?></h3>
					<p>
						<a href="tel:<?php echo esc_attr( Settings::get( 'phone' ) ); ?>" data-track="phone_click" data-type="mall"><?php echo esc_html( sm_format_phone( Settings::get( 'phone' ) ) ); ?></a><br>
						<a href="<?php echo esc_url( sm_whatsapp_url( (string) Settings::get( 'whatsapp' ) ) ); ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-type="mall"><?php sm_e( 'Écrire sur WhatsApp', 'Message on WhatsApp' ); ?></a>
					</p>
				</div>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php
	$gallery = array_filter( (array) Settings::get( 'social_gallery', array() ), 'wp_attachment_is_image' );
	$socials = array_filter( (array) Settings::get( 'social', array() ) );
	if ( $on( 'social' ) && ( $gallery || $socials ) ) :
		?>
	<section class="section social-home" aria-labelledby="social-title">
		<div class="wrap">
			<?php smt_section_head( sm_t( 'STAR Mall en images', 'STAR Mall in pictures' ), '', '', 'social-title' ); ?>
			<?php if ( $gallery ) : ?>
				<ul class="social-grid">
					<?php foreach ( array_slice( $gallery, 0, 8 ) as $att ) : ?>
						<li><?php echo wp_get_attachment_image( (int) $att, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => (string) get_post_meta( (int) $att, '_wp_attachment_image_alt', true ) ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="social-home__follow"><p><?php sm_e( 'Suivez-nous', 'Follow us' ); ?></p><?php smt_social_links(); ?></div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $on( 'newsletter' ) ) : ?>
	<section class="section newsletter" id="newsletter" aria-labelledby="newsletter-title">
		<div class="wrap newsletter__grid">
			<div>
				<h2 class="t-display-s" id="newsletter-title"><?php sm_e( 'Restez dans la boucle.', 'Stay in the loop.' ); ?></h2>
				<p><?php sm_e( 'Les offres, ouvertures et événements de STAR Mall dans votre boîte mail. Désabonnement en un clic depuis chaque e-mail.', 'STAR Mall offers, openings and events in your inbox. Unsubscribe in one click from any email.' ); ?></p>
			</div>
			<?php smt_newsletter_form(); ?>
		</div>
	</section>
	<?php endif; ?>

</main>
<?php
get_footer();
