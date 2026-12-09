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

/** New sections are on unless switched off explicitly in the settings. */
$on_default = static function ( string $k ): bool {
	$sections = (array) Settings::get( 'home_sections', array() );
	return ! array_key_exists( $k, $sections ) || ! empty( $sections[ $k ] );
};

$events     = $on( 'events' ) ? $merge( Placements::active_ids( 'home_events', 'event' ), Events::query( 'upcoming', '', 6 ), 4 ) : array();
$all_stores = array_map( array( Stores::class, 'card' ), Stores::query_public() );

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
				<?php if ( $events ) : ?>
					<a class="btn btn--glass btn--lg" href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php sm_e( 'Que se passe-t-il aujourd’hui ?', 'What’s on today?' ); ?></a>
				<?php else : ?>
					<a class="btn btn--glass btn--lg" href="<?php echo esc_url( home_url( '/offers/' ) ); ?>"><?php sm_e( 'Voir les offres du moment', 'See current offers' ); ?></a>
				<?php endif; ?>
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

	<?php if ( $on( 'brands' ) && $all_stores ) : ?>
	<section class="logos" aria-labelledby="logos-title">
		<h2 class="sr-only" id="logos-title"><?php sm_e( 'Nos enseignes', 'Our brands' ); ?></h2>
		<div class="logos__viewport">
			<div class="logos__track">
				<?php for ( $copy = 0; $copy < 2; $copy++ ) : ?>
					<ul class="logos__group"<?php echo $copy ? ' aria-hidden="true"' : ''; ?>>
						<?php foreach ( $all_stores as $c ) : ?>
							<li>
								<a class="logo-card<?php echo $c['logo'] ? ' has-logo' : ''; ?>" href="<?php echo esc_url( $c['url'] ); ?>"<?php echo $copy ? ' tabindex="-1"' : ''; ?> title="<?php echo esc_attr( $c['name'] ); ?>">
									<?php if ( $c['logo'] ) : ?>
										<img src="<?php echo esc_url( $c['logo'] ); ?>" alt="<?php echo esc_attr( $c['name'] ); ?>" loading="lazy">
									<?php else : ?>
										<span><?php echo esc_html( $c['name'] ); ?></span>
									<?php endif; ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endfor; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php
	if ( $on( 'discover' ) ) :
		$cat_count = count( get_terms( array( 'taxonomy' => 'sm_store_cat', 'hide_empty' => true, 'fields' => 'ids' ) ) );
		$img       = SMT_URL . '/assets/img/';
		?>
	<section class="section discover" aria-labelledby="discover-title">
		<div class="wrap discover__grid">
			<div class="discover__media" data-reveal>
				<picture class="discover__main">
					<source type="image/webp" srcset="<?php echo esc_url( $img . 'about-facade-520.webp' ); ?> 520w, <?php echo esc_url( $img . 'about-facade-900.webp' ); ?> 900w" sizes="(min-width: 960px) 520px, 92vw">
					<img src="<?php echo esc_url( $img . 'about-facade-900.jpg' ); ?>" width="900" height="870" alt="<?php sm_e( 'L’entrée principale de STAR Mall, avec SPAR, Censa Coffee et Cold Stone', 'The main entrance of STAR Mall, with SPAR, Censa Coffee and Cold Stone' ); ?>" loading="lazy">
				</picture>
				<picture class="discover__detail">
					<source type="image/webp" srcset="<?php echo esc_url( $img . 'about-detail-560.webp' ); ?>">
					<img src="<?php echo esc_url( $img . 'about-detail-560.jpg' ); ?>" width="560" height="365" alt="" loading="lazy">
				</picture>
				<div class="discover__stat">
					<strong><?php echo (int) count( $all_stores ); ?></strong>
					<span><?php sm_e( 'enseignes', 'brands' ); ?><br><?php printf( esc_html( sm_t( 'dans %d univers', 'across %d worlds' ) ), (int) $cat_count ); ?></span>
				</div>
				<svg class="discover__seal" viewBox="0 0 120 120" aria-hidden="true">
					<defs><path id="seal-circle" d="M60 60m-46 0a46 46 0 1 1 92 0a46 46 0 1 1-92 0"/></defs>
					<text><textPath href="#seal-circle">STAR MALL ✦ YAOUNDÉ ✦ BASTOS ✦ </textPath></text>
					<path class="discover__seal-star" d="M60 44c.9 7.1 4.5 10.7 11.6 11.6-7.1.9-10.7 4.5-11.6 11.6-.9-7.1-4.5-10.7-11.6-11.6 7.1-.9 10.7-4.5 11.6-11.6Z"/>
				</svg>
				<?php if ( Settings::get( 'hero_image_is_render' ) ) : ?>
					<span class="discover__credit"><?php sm_e( 'Illustration', 'Illustration' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="discover__text" data-reveal>
				<p class="eyebrow"><?php echo smt_icon( 'sparkle' ); // phpcs:ignore ?><?php sm_e( 'Bienvenue à STAR Mall', 'Welcome to STAR Mall' ); ?></p>
				<h2 class="t-display-s" id="discover-title"><?php echo esc_html( Settings::localized( 'about_title' ) ); ?></h2>
				<p class="lede"><?php echo esc_html( Settings::localized( 'about_text' ) ); ?></p>
				<ul class="pillars">
					<li><a href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><em>01</em><strong><?php sm_e( 'Shopping', 'Shopping' ); ?></strong><span><?php sm_e( 'Mode, électronique, voyage, supermarché', 'Fashion, electronics, travel, supermarket' ); ?></span><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/dining/' ) ); ?>"><em>02</em><strong><?php sm_e( 'Gastronomie', 'Dining' ); ?></strong><span><?php sm_e( 'Boulangerie, cafés, glaces et desserts', 'Bakery, cafés, ice cream and desserts' ); ?></span><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/offers/' ) ); ?>"><em>03</em><strong><?php sm_e( 'Art de vivre', 'Lifestyle' ); ?></strong><span><?php sm_e( 'Offres, lancements et rendez-vous', 'Offers, launches and gatherings' ); ?></span><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a></li>
				</ul>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php
	/*
	 * Newest store spotlight. The store is chosen with the `smt_spotlight_store` filter
	 * (slug, default Maison Kayser). Its live offer is shown; with none, a sample offer
	 * labelled "Exemple" shows the layout. Turn the sample off with
	 * add_filter( 'smt_spotlight_sample', '__return_false' ) before launch.
	 */
	$spot_post = $on_default( 'spotlight' ) ? get_page_by_path( (string) apply_filters( 'smt_spotlight_store', 'maison-kayser' ), OBJECT, Post_Types::STORE ) : null;
	if ( $spot_post && 'publish' === $spot_post->post_status ) :
		$spot       = Stores::card( $spot_post );
		$spot_promo = Promotions::active( array( 'store_id' => $spot['id'], 'limit' => 1 ) );
		$spot_promo = $spot_promo ? Promotions::card( $spot_promo[0] ) : null;
		$sample     = ! $spot_promo && apply_filters( 'smt_spotlight_sample', true );
		$spot_text  = $spot['excerpt'] ? $spot['excerpt'] : sm_t( 'Boulangerie artisanale d’inspiration parisienne : pains au levain, viennoiseries dorées et pâtisseries fines, à déguster sur place ou à emporter.', 'Parisian-inspired artisan bakery: sourdough breads, golden pastries and fine cakes, to enjoy in or take away.' );
		?>
	<?php
	// Opening poster and date (filterable per store).
	$spot_poster  = (string) apply_filters( 'smt_spotlight_poster', 'maison-kayser' === $spot['slug'] ? 'kayser-opening' : '', $spot['slug'] );
	$spot_open    = (string) apply_filters( 'smt_spotlight_opening', 'maison-kayser' === $spot['slug'] ? '2026-12-03' : '', $spot['slug'] );
	$spot_open_ts = $spot_open ? strtotime( $spot_open . ' 00:00:00 Africa/Douala' ) : 0;
	$spot_date    = $spot_open_ts ? wp_date( 'en' === sm_lang() ? 'j F Y' : 'j F Y', $spot_open_ts, new DateTimeZone( 'Africa/Douala' ) ) : '';
	$spot_head    = $spot_open_ts
		? ( time() < $spot_open_ts ? sprintf( sm_t( 'Ouverture le %s', 'Opening on %s' ), $spot_date ) : sprintf( sm_t( 'Ouvert depuis le %s', 'Open since %s' ), $spot_date ) )
		: sm_t( 'Dernière arrivée à STAR Mall', 'Latest arrival at STAR Mall' );
	$spot_mode    = Stores::meta( $spot['id'], 'order_mode' );
	$img          = SMT_URL . '/assets/img/';
	?>
	<section class="section spotlight" aria-labelledby="spotlight-title">
		<div class="wrap">
			<div class="poster<?php echo $spot_poster ? '' : ' poster--plain'; ?>" data-reveal>
				<?php if ( $spot_poster ) : ?>
					<picture class="poster__img">
						<source type="image/webp" srcset="<?php echo esc_url( $img . $spot_poster . '-900.webp' ); ?> 900w, <?php echo esc_url( $img . $spot_poster . '-1600.webp' ); ?> 1600w" sizes="(min-width: 1280px) 1240px, 100vw">
						<img src="<?php echo esc_url( $img . $spot_poster . '-1600.jpg' ); ?>" width="1600" height="768" alt="<?php echo esc_attr( sprintf( sm_t( '%s, artisan boulanger à Paris : le goût de Paris arrive à Yaoundé. Boulangerie, pâtisserie, café.', '%s, artisan baker from Paris: the taste of Paris comes to Yaoundé. Bakery, patisserie, café.' ), $spot['name'] ) ); ?>" loading="lazy">
					</picture>
				<?php endif; ?>
				<div class="poster__content">
					<p class="poster__badge"><span class="pulse" aria-hidden="true"></span><?php sm_e( 'Nouvelle boutique', 'New store' ); ?></p>
					<h2 class="poster__title" id="spotlight-title"><span class="sr-only"><?php echo esc_html( $spot['name'] ); ?> : </span><?php echo esc_html( $spot_head ); ?></h2>
					<p class="poster__text"><?php echo esc_html( $spot_text ); ?></p>
					<div class="poster__actions">
						<a class="btn btn--primary" href="<?php echo esc_url( $spot['url'] ); ?>"><?php sm_e( 'Découvrir la boutique', 'Visit the store' ); ?><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a>
						<?php if ( in_array( $spot_mode, array( 'book', 'both' ), true ) ) : ?>
							<a class="btn btn--light" href="<?php echo esc_url( add_query_arg( 'do', 'booking', $spot['url'] ) . '#reserve' ); ?>"><?php sm_e( 'Réserver une table', 'Book a table' ); ?></a>
						<?php endif; ?>
					</div>
				</div>

			<?php if ( $spot_promo || $sample ) : ?>
				<?php
				$t = $spot_promo ? array(
					'url'   => $spot_promo['url'],
					'big'   => $spot_promo['highlight'] ? $spot_promo['highlight'] : $spot_promo['type'],
					'title' => $spot_promo['title'],
					'meta'  => $spot_promo['end'] ? sprintf( sm_t( 'Jusqu’au %s', 'Until %s' ), sm_date( $spot_promo['end'], 'd M' ) ) : '',
				) : array(
					'url'   => $spot['url'],
					'big'   => '-20 %',
					'title' => sm_t( 'Formule petit-déjeuner : café + viennoiserie', 'Breakfast deal: coffee + pastry' ),
					'meta'  => sm_t( 'Du lundi au vendredi, de 7 h à 10 h', 'Monday to Friday, 7 to 10 am' ),
				);
				?>
				<a class="ticket ticket--compact<?php echo $sample ? ' ticket--sample' : ''; ?>" href="<?php echo esc_url( $t['url'] ); ?>"<?php echo $spot_promo ? ' data-track="promo_click" data-type="promotion" data-id="' . (int) $spot_promo['id'] . '"' : ''; ?>>
					<?php if ( $sample ) : ?><span class="ticket__sample"><?php sm_e( 'Exemple d’offre', 'Sample offer' ); ?></span><?php endif; ?>
					<span class="ticket__top">
						<span class="ticket__label"><?php echo smt_icon( 'sparkle' ); // phpcs:ignore ?><?php sm_e( 'Offre de bienvenue', 'Welcome offer' ); ?></span>
						<span class="ticket__big"><?php echo esc_html( $t['big'] ); ?></span>
					</span>
					<span class="ticket__body">
						<span class="ticket__store"><?php echo esc_html( $spot['name'] ); ?></span>
						<span class="ticket__title"><?php echo esc_html( $t['title'] ); ?></span>
						<?php if ( $t['meta'] ) : ?><span class="ticket__meta"><?php echo smt_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( $t['meta'] ); ?></span><?php endif; ?>
						<span class="ticket__cta"><?php echo $spot_promo ? esc_html( sm_t( 'Voir l’offre', 'See the offer' ) ) : esc_html( sm_t( 'Voir la boutique', 'See the store' ) ); ?><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></span>
					</span>
				</a>
			<?php endif; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php
	if ( $on( 'stores' ) ) :
		// Featured stores first, then the others, so the grid fills whole rows (10 = 5 × 2 or 2 × 5).
		$ids  = $merge( array_merge( Placements::active_ids( 'home_stores', 'store' ), Stores::query_public( array( 'featured' => 1 ) ) ), Stores::query_public(), 10 );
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
	$promos = $on( 'promotions' ) ? $merge( Placements::active_ids( 'home_promotions', 'promotion' ), array_merge( Promotions::active( array( 'featured' => 1 ) ), Promotions::active( array( 'limit' => 8 ) ) ), 4 ) : array();
	$promos = array_values( array_filter( $promos, array( Promotions::class, 'is_live' ) ) );
	// With no live offer the section is hidden: the spotlight and the newsletter cover it.
	if ( $promos ) :
		?>
	<section class="section section--stone promos-home" aria-labelledby="promos-title">
		<div class="wrap">
			<?php smt_section_head( sm_t( 'Offres du moment', 'Current offers' ), sm_t( 'Voir toutes les offres', 'See all offers' ), home_url( '/offers/' ), 'promos-title' ); ?>
			<div class="promo-grid">
				<?php foreach ( $promos as $id ) { smt_promo_card( Promotions::card( $id ) ); } ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $events ) : ?>
	<section class="section events-home" aria-labelledby="events-title">
		<div class="wrap">
			<?php smt_section_head( sm_t( 'Événements à venir', 'Upcoming events' ), sm_t( 'Tous les événements', 'All events' ), home_url( '/events/' ), 'events-title' ); ?>
			<div class="event-list">
				<?php foreach ( $events as $id ) { smt_event_row( Events::card( $id ) ); } ?>
			</div>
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
