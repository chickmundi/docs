<?php
/**
 * Rendering helpers. Every function escapes what it prints.
 */

use StarMall\Flash;
use StarMall\Forms;
use StarMall\Newsletter;
use StarMall\Settings;

defined( 'ABSPATH' ) || exit;

/** Inline SVG icons (decorative: aria-hidden). */
function smt_icon( string $name ): string {
	$paths = array(
		'whatsapp'  => '<path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M8.6 8.2c.2-.5.5-.5.8-.5h.5c.2 0 .4 0 .5.4l.7 1.7c.1.2 0 .4-.1.6l-.5.6c-.1.1-.2.3 0 .5.5.9 1.4 1.8 2.4 2.3.2.1.4.1.5 0l.6-.7c.2-.2.4-.2.6-.1l1.6.8c.3.1.4.3.3.6-.1.9-.9 1.6-1.8 1.6-2.9-.2-6-3.2-6.1-6 0-.6.3-1.2.6-1.8Z" fill="currentColor"/>',
		'phone'     => '<path d="M5 4h3.5l1.5 4-2 1.3a11 11 0 0 0 6.7 6.7L16 14l4 1.5V19a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>',
		'pin'       => '<path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="9" r="2.5" fill="none" stroke="currentColor" stroke-width="1.6"/>',
		'clock'     => '<circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M12 7.5V12l3 2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
		'globe'     => '<circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3.5 12h17M12 3.5c2.5 2.6 2.5 14.4 0 17M12 3.5c-2.5 2.6-2.5 14.4 0 17" fill="none" stroke="currentColor" stroke-width="1.6"/>',
		'mail'      => '<rect x="3.5" y="5.5" width="17" height="13" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m4 6.5 8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.6"/>',
		'arrow'     => '<path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
		'chat'      => '<path d="M4.5 5.5h15a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H10l-4.5 3.5V16.5h-1a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="8.5" cy="11" r="1.1" fill="currentColor"/><circle cx="12" cy="11" r="1.1" fill="currentColor"/><circle cx="15.5" cy="11" r="1.1" fill="currentColor"/>',
		'bag'       => '<path d="M5.5 8h13l-1 12h-11l-1-12Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 10V7a3 3 0 0 1 6 0v3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
		'close'     => '<path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
		'send'      => '<path d="M4 12 20 4l-6 16-3-7-7-1Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>',
		'sparkle'   => '<path d="M12 2.5c.6 4.6 2.9 6.9 7.5 7.5-4.6.6-6.9 2.9-7.5 7.5-.6-4.6-2.9-6.9-7.5-7.5 4.6-.6 6.9-2.9 7.5-7.5Z" fill="currentColor"/>',
		'search'    => '<circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
		'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor"/>',
		'facebook'  => '<path d="M14 8.5h2.5V5H14a4 4 0 0 0-4 4v2H7.5v3.5H10V21h3.5v-6.5H16l.5-3.5h-3V9.5a1 1 0 0 1 1-1Z" fill="currentColor"/>',
		'tiktok'    => '<path d="M14 3.5v11.2a3.3 3.3 0 1 1-3.3-3.3M14 3.5c.4 2.6 2.2 4.4 5 4.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>',
		'youtube'   => '<rect x="2.5" y="5.5" width="19" height="13" rx="4" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m10 9 5 3-5 3Z" fill="currentColor"/>',
		'linkedin'  => '<rect x="3.5" y="3.5" width="17" height="17" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8 10.5V16M8 7.8v.1M11.5 16v-3.2c0-1.4.9-2.3 2-2.3s1.8.8 1.8 2.3V16" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" fill="none"/>',
	);
	return isset( $paths[ $name ] ) ? '<svg class="icon icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>' : '';
}

/** Section heading with an optional "see all" link. */
function smt_section_head( string $title, string $link_label = '', string $link_url = '', string $id = '' ): void {
	echo '<div class="section-head">';
	echo '<h2 class="t-h2"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>' . esc_html( $title ) . '</h2>';
	if ( $link_label ) {
		echo '<a class="link-more" href="' . esc_url( $link_url ) . '">' . esc_html( $link_label ) . smt_icon( 'arrow' ) . '</a>'; // phpcs:ignore -- icon is static markup.
	}
	echo '</div>';
}

/** STAR Mall logo (theme asset). */
function smt_logo( string $class = 'brand__logo', bool $eager = true ): void {
	printf(
		'<picture><source srcset="%1$s.webp" type="image/webp"><img class="%2$s" src="%1$s.png" width="560" height="278" alt="STAR Mall"%3$s></picture>',
		esc_url( SMT_URL . '/assets/img/logo-star-mall' ),
		esc_attr( $class ),
		$eager ? ' fetchpriority="high"' : ' loading="lazy"'
	);
}

/** Default hero picture (theme asset) or the image chosen in mall settings. */
function smt_hero_picture( string $class = 'hero__img' ): void {
	$id  = (int) Settings::get( 'hero_image_id' );
	$alt = sm_t( 'Façade de STAR Mall, Nouvelle Route Bastos à Yaoundé', 'STAR Mall facade, Nouvelle Route Bastos, Yaoundé' );
	if ( $id && wp_attachment_is_image( $id ) ) {
		echo wp_get_attachment_image( $id, 'full', false, array( 'class' => $class, 'alt' => $alt, 'fetchpriority' => 'high', 'loading' => 'eager', 'sizes' => '100vw' ) );
		return;
	}
	$base = SMT_URL . '/assets/img/hero-star-mall-';
	echo '<picture>';
	echo '<source type="image/webp" srcset="' . esc_url( $base . '700.webp' ) . ' 700w, ' . esc_url( $base . '1100.webp' ) . ' 1100w, ' . esc_url( $base . '1672.webp' ) . ' 1672w" sizes="100vw">';
	echo '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $base . '1672.jpg' ) . '" srcset="' . esc_url( $base . '700.jpg' ) . ' 700w, ' . esc_url( $base . '1100.jpg' ) . ' 1100w, ' . esc_url( $base . '1672.jpg' ) . ' 1672w" sizes="100vw" width="1672" height="941" alt="' . esc_attr( $alt ) . '" fetchpriority="high" decoding="async">';
	echo '</picture>';
}

/** Store tile: logo when the store supplied one, otherwise its name set as a wordmark. */
function smt_store_tile( array $c, string $heading = 'h3' ): void {
	?>
	<article class="store-tile">
		<a class="store-tile__link" href="<?php echo esc_url( $c['url'] ); ?>">
			<span class="store-tile__mark<?php echo $c['logo'] ? ' has-logo' : ''; ?>">
				<?php if ( $c['logo'] ) : ?>
					<img src="<?php echo esc_url( $c['logo'] ); ?>" alt="" loading="lazy">
				<?php else : ?>
					<span class="store-tile__word" aria-hidden="true"><?php echo esc_html( $c['name'] ); ?></span>
				<?php endif; ?>
			</span>
			<<?php echo tag_escape( $heading ); ?> class="store-tile__name"><?php echo esc_html( $c['name'] ); ?></<?php echo tag_escape( $heading ); ?>>
			<?php if ( $c['category'] ) : ?><span class="store-tile__cat"><?php echo esc_html( $c['category'] ); ?></span><?php endif; ?>
		</a>
	</article>
	<?php
}

/** Promotion card. */
function smt_promo_card( array $c, bool $show_store = true ): void {
	$ends = $c['end'] ? sprintf( sm_t( 'Jusqu’au %s', 'Until %s' ), sm_date( $c['end'], 'd M' ) ) : '';
	?>
	<article class="promo-card">
		<a class="promo-card__link" href="<?php echo esc_url( $c['url'] ); ?>" data-track="promo_click" data-type="promotion" data-id="<?php echo (int) $c['id']; ?>">
			<div class="promo-card__media">
				<?php if ( $c['image'] ) : ?>
					<img src="<?php echo esc_url( $c['image'] ); ?>" alt="" loading="lazy">
				<?php else : ?>
					<span class="promo-card__flat"><?php echo esc_html( $c['highlight'] ? $c['highlight'] : $c['type'] ); ?></span>
				<?php endif; ?>
				<?php if ( $c['highlight'] && $c['image'] ) : ?><span class="promo-card__flag"><?php echo esc_html( $c['highlight'] ); ?></span><?php endif; ?>
			</div>
			<div class="promo-card__body">
				<?php if ( $show_store ) : ?><p class="promo-card__store"><?php echo esc_html( $c['store'] ? $c['store']['name'] : 'STAR Mall' ); ?></p><?php endif; ?>
				<h3 class="promo-card__title"><?php echo esc_html( $c['title'] ); ?></h3>
				<p class="promo-card__meta"><?php echo esc_html( $ends ); ?></p>
			</div>
		</a>
	</article>
	<?php
}

/** Event row, date first. */
function smt_event_row( array $c ): void {
	?>
	<article class="event-row">
		<a class="event-row__link" href="<?php echo esc_url( $c['url'] ); ?>">
			<time class="event-row__date" datetime="<?php echo esc_attr( gmdate( 'c', $c['start'] ) ); ?>">
				<span class="event-row__day"><?php echo esc_html( wp_date( 'j', $c['start'], new DateTimeZone( 'Africa/Douala' ) ) ); ?></span>
				<span class="event-row__month"><?php echo esc_html( sm_date( $c['start'], 'm3' ) ); ?></span>
			</time>
			<div class="event-row__body">
				<p class="event-row__meta">
					<?php if ( 'ongoing' === $c['phase'] ) : ?><span class="live"><?php sm_e( 'En ce moment', 'Happening now' ); ?></span><?php endif; ?>
					<?php echo esc_html( sm_date( $c['start'], 'W' ) . ' · ' . sm_time( $c['start'] ) . '–' . sm_time( $c['end'] ) ); ?>
				</p>
				<h3 class="event-row__title"><?php echo esc_html( $c['title'] ); ?></h3>
				<p class="event-row__org"><?php echo esc_html( $c['organizer'] ); ?><?php echo $c['category'] ? ' · ' . esc_html( $c['category'] ) : ''; ?></p>
			</div>
			<?php if ( $c['image'] ) : ?><img class="event-row__img" src="<?php echo esc_url( $c['image'] ); ?>" alt="" loading="lazy"><?php endif; ?>
		</a>
	</article>
	<?php
}

/** Flash message of a public form. */
function smt_form_notice( string $form ): bool {
	$f = Flash::get( $form );
	if ( ! $f ) {
		return false;
	}
	if ( ! empty( $f['error'] ) ) {
		echo '<div class="notice notice--error" role="alert"><p>' . esc_html( $f['error'] ) . '</p></div>';
		return false;
	}
	echo '<div class="notice notice--ok" role="status"><p>' . esc_html( (string) $f['ok'] ) . '</p></div>';
	return true;
}

function smt_field_error( string $form, string $field ): string {
	$e = Flash::field_error( $form, $field );
	return $e ? '<p class="field__error" id="' . esc_attr( $form . '-' . $field . '-err' ) . '">' . esc_html( $e ) . '</p>' : '';
}

/** Newsletter form with explicit consent and topics. */
function smt_newsletter_form( string $anchor = 'newsletter' ): void {
	$done = smt_form_notice( 'sm_newsletter' );
	if ( $done ) {
		return;
	}
	?>
	<form class="newsletter-form" method="post" action="<?php echo esc_url( Forms::action_url() ); ?>" novalidate>
		<?php echo Forms::fields( 'sm_newsletter', $anchor ); // phpcs:ignore -- escaped in Forms. ?>
		<div class="newsletter-form__row">
			<label class="sr-only" for="nl-email"><?php sm_e( 'Votre adresse e-mail', 'Your email address' ); ?></label>
			<input id="nl-email" type="email" name="email" required autocomplete="email" placeholder="<?php echo esc_attr( sm_t( 'Votre adresse e-mail', 'Your email address' ) ); ?>" value="<?php echo esc_attr( Flash::old( 'sm_newsletter', 'email' ) ); ?>">
			<button class="btn btn--primary" type="submit"><?php sm_e( 'S’inscrire', 'Subscribe' ); ?></button>
		</div>
		<?php echo smt_field_error( 'sm_newsletter', 'email' ); // phpcs:ignore ?>
		<fieldset class="newsletter-form__topics">
			<legend><?php sm_e( 'Je veux recevoir :', 'I want to hear about:' ); ?></legend>
			<?php foreach ( Newsletter::TOPICS as $t ) : ?>
				<label><input type="checkbox" name="topics[]" value="<?php echo esc_attr( $t ); ?>" checked> <?php echo esc_html( Newsletter::topic_label( $t ) ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<label class="consent"><input type="checkbox" name="consent" value="1" required> <?php echo esc_html( Newsletter::consent_text() ); ?></label>
		<?php echo smt_field_error( 'sm_newsletter', 'consent' ); // phpcs:ignore ?>
	</form>
	<?php
}

/**
 * Enquiry form (contact a store, ask about a product, register for an event, contact the mall).
 *
 * @param string $store_slug '' for the mall.
 */
function smt_enquiry_form( string $store_slug, string $type = 'contact', string $ref_type = '', int $ref_id = 0, string $subject = '', string $anchor = 'contact' ): void {
	if ( smt_form_notice( 'sm_enquiry' ) ) {
		return;
	}
	$old = static fn( $k ) => Flash::old( 'sm_enquiry', $k );
	?>
	<form class="form enquiry-form" method="post" action="<?php echo esc_url( Forms::action_url() ); ?>" novalidate>
		<?php echo Forms::fields( 'sm_enquiry', $anchor ); // phpcs:ignore ?>
		<input type="hidden" name="store" value="<?php echo esc_attr( $store_slug ); ?>">
		<input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="ref_type" value="<?php echo esc_attr( $ref_type ); ?>">
		<input type="hidden" name="ref_id" value="<?php echo (int) $ref_id; ?>">
		<input type="hidden" name="subject" value="<?php echo esc_attr( $subject ); ?>">
		<div class="form__grid">
			<div class="field">
				<label for="eq-name"><?php sm_e( 'Nom', 'Name' ); ?></label>
				<input id="eq-name" name="name" required autocomplete="name" value="<?php echo esc_attr( $old( 'name' ) ); ?>">
				<?php echo smt_field_error( 'sm_enquiry', 'name' ); // phpcs:ignore ?>
			</div>
			<div class="field">
				<label for="eq-phone"><?php sm_e( 'Téléphone / WhatsApp', 'Phone / WhatsApp' ); ?></label>
				<input id="eq-phone" name="phone" type="tel" autocomplete="tel" placeholder="+237 6XX XX XX XX" value="<?php echo esc_attr( $old( 'phone' ) ); ?>">
				<?php echo smt_field_error( 'sm_enquiry', 'phone' ); // phpcs:ignore ?>
			</div>
			<div class="field field--full">
				<label for="eq-email"><?php sm_e( 'E-mail', 'Email' ); ?></label>
				<input id="eq-email" name="email" type="email" autocomplete="email" value="<?php echo esc_attr( $old( 'email' ) ); ?>">
				<?php echo smt_field_error( 'sm_enquiry', 'email' ); // phpcs:ignore ?>
			</div>
			<div class="field field--full">
				<label for="eq-message"><?php echo 'event' === $type ? esc_html( sm_t( 'Nombre de personnes, questions…', 'Number of people, questions…' ) ) : esc_html( sm_t( 'Votre message', 'Your message' ) ); ?></label>
				<textarea id="eq-message" name="message" rows="4" required><?php echo esc_textarea( $old( 'message' ) ); ?></textarea>
				<?php echo smt_field_error( 'sm_enquiry', 'message' ); // phpcs:ignore ?>
			</div>
		</div>
		<label class="consent"><input type="checkbox" name="consent" value="1" required> <?php echo esc_html( $store_slug ? sm_t( 'J’accepte que mes coordonnées soient transmises à cette boutique pour qu’elle me réponde.', 'I agree that my details are sent to this store so it can reply.' ) : sm_t( 'J’accepte que STAR Mall utilise mes coordonnées pour me répondre.', 'I agree that STAR Mall uses my details to reply.' ) ); ?></label>
		<?php echo smt_field_error( 'sm_enquiry', 'consent' ); // phpcs:ignore ?>
		<button class="btn btn--primary" type="submit"><?php echo 'event' === $type ? esc_html( sm_t( 'Envoyer mon inscription', 'Send my registration' ) ) : esc_html( sm_t( 'Envoyer', 'Send' ) ); ?></button>
	</form>
	<?php
}

/** Mall opening hours, shown only when confirmed by management. */
function smt_mall_hours(): void {
	$rows = (array) Settings::get( 'hours', array() );
	if ( ! Settings::get( 'hours_confirmed' ) || ! $rows ) {
		echo '<p class="muted">' . esc_html( sm_t( 'Horaires communiqués prochainement. Appelez-nous pour toute question.', 'Opening hours coming soon. Call us with any question.' ) ) . '</p>';
		return;
	}
	echo '<dl class="hours">';
	foreach ( $rows as $r ) {
		echo '<dt>' . esc_html( 'en' === sm_lang() ? $r[1] : $r[0] ) . '</dt><dd>' . esc_html( $r[2] . ' – ' . $r[3] ) . '</dd>';
	}
	echo '</dl>';
	$note = Settings::localized( 'hours_note' );
	if ( $note ) {
		echo '<p class="muted">' . esc_html( $note ) . '</p>';
	}
}

/** Google Maps search link (opens the app or site; nothing is embedded before consent). */
function smt_maps_url(): string {
	$lat = (string) Settings::get( 'latitude' );
	$lng = (string) Settings::get( 'longitude' );
	$q   = is_numeric( $lat ) && is_numeric( $lng ) ? $lat . ',' . $lng : (string) Settings::get( 'map_query' );
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $q );
}

/** Social links of the mall. */
function smt_social_links( string $class = 'social' ): void {
	$links = array_filter( (array) Settings::get( 'social', array() ) );
	if ( ! $links ) {
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( $links as $net => $url ) {
		echo '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . smt_icon( $net ) . '<span class="sr-only">' . esc_html( ucfirst( $net ) ) . '</span></a></li>'; // phpcs:ignore
	}
	echo '</ul>';
}

/** Breadcrumb trail (visible; the JSON-LD version is printed by the plugin). */
function smt_breadcrumbs( array $items ): void {
	echo '<nav class="crumbs" aria-label="' . esc_attr( sm_t( 'Fil d’Ariane', 'Breadcrumb' ) ) . '"><ol>';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( sm_t( 'Accueil', 'Home' ) ) . '</a></li>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		echo $i === $last ? '<li aria-current="page">' . esc_html( $item[0] ) . '</li>' : '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
	}
	echo '</ol></nav>';
}

/** Localized page title for pages created by the installer. */
function smt_page_title( $post = null ): string {
	return sm_field( $post ? $post : get_the_ID(), 'title' );
}

/**
 * Store request form: order (pick-up), table booking or message, in one form.
 * The fields shown follow the chosen tab (CSS :has(), JS fallback in main.js).
 *
 * @param array $products Product cards of the store.
 */
function smt_store_request_form( array $store, string $mode, array $products, string $type = '', int $product_id = 0 ): void {
	if ( smt_form_notice( 'sm_enquiry' ) ) {
		return;
	}
	$old   = static fn( $k ) => Flash::old( 'sm_enquiry', $k );
	$types = array();
	if ( in_array( $mode, array( 'order', 'both' ), true ) && $products ) {
		$types['order'] = sm_t( 'Commander', 'Order' );
	}
	if ( in_array( $mode, array( 'book', 'both' ), true ) ) {
		$types['booking'] = sm_t( 'Réserver une table', 'Book a table' );
	}
	$types['contact'] = sm_t( 'Écrire', 'Message' );
	$type             = (string) ( $old( 'type' ) ? $old( 'type' ) : $type );
	$type             = isset( $types[ $type ] ) ? $type : (string) array_key_first( $types );
	$product_id       = (int) ( $old( 'ref_id' ) ? $old( 'ref_id' ) : $product_id );
	$today            = wp_date( 'Y-m-d', null, new DateTimeZone( 'Africa/Douala' ) );
	$max              = wp_date( 'Y-m-d', time() + 90 * DAY_IN_SECONDS, new DateTimeZone( 'Africa/Douala' ) );
	?>
	<form class="form request-form" method="post" action="<?php echo esc_url( Forms::action_url() ); ?>" data-request-form novalidate>
		<?php echo Forms::fields( 'sm_enquiry', 'reserve' ); // phpcs:ignore ?>
		<input type="hidden" name="store" value="<?php echo esc_attr( $store['slug'] ); ?>">
		<input type="hidden" name="ref_type" value="product">
		<input type="hidden" name="subject" value="" data-request-subject>
		<?php if ( count( $types ) > 1 ) : ?>
			<fieldset class="request-tabs">
				<legend class="sr-only"><?php sm_e( 'Que souhaitez-vous faire ?', 'What would you like to do?' ); ?></legend>
				<?php foreach ( $types as $k => $label ) : ?>
					<label class="request-tab"><input type="radio" name="type" value="<?php echo esc_attr( $k ); ?>"<?php checked( $type, $k ); ?>><span><?php echo esc_html( $label ); ?></span></label>
				<?php endforeach; ?>
			</fieldset>
		<?php else : ?>
			<input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>">
		<?php endif; ?>

		<div class="form__grid">
			<?php if ( isset( $types['order'] ) ) : ?>
				<div class="field field--full" data-for="order">
					<label for="rq-product"><?php sm_e( 'Article', 'Item' ); ?></label>
					<select id="rq-product" name="ref_id" data-request-product>
						<option value=""><?php sm_e( 'Choisissez un article', 'Choose an item' ); ?></option>
						<?php foreach ( $products as $p ) : ?>
							<option value="<?php echo (int) $p['id']; ?>"<?php selected( $product_id, (int) $p['id'] ); ?>><?php echo esc_html( $p['title'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php echo smt_field_error( 'sm_enquiry', 'ref_id' ); // phpcs:ignore ?>
				</div>
				<div class="field" data-for="order">
					<label for="rq-qty"><?php sm_e( 'Quantité', 'Quantity' ); ?></label>
					<input id="rq-qty" name="qty" type="number" min="1" max="99" inputmode="numeric" value="<?php echo esc_attr( $old( 'qty' ) ? $old( 'qty' ) : '1' ); ?>">
					<?php echo smt_field_error( 'sm_enquiry', 'qty' ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
			<?php if ( isset( $types['booking'] ) ) : ?>
				<div class="field" data-for="booking">
					<label for="rq-guests"><?php sm_e( 'Nombre de personnes', 'Number of guests' ); ?></label>
					<input id="rq-guests" name="guests" type="number" min="1" max="30" inputmode="numeric" value="<?php echo esc_attr( $old( 'guests' ) ? $old( 'guests' ) : '2' ); ?>">
					<?php echo smt_field_error( 'sm_enquiry', 'guests' ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
			<?php if ( isset( $types['order'] ) || isset( $types['booking'] ) ) : ?>
				<div class="field" data-for="order booking">
					<label for="rq-date"><span data-for="order"><?php sm_e( 'Date de retrait', 'Pick-up date' ); ?></span><span data-for="booking"><?php sm_e( 'Date', 'Date' ); ?></span></label>
					<input id="rq-date" name="date" type="date" min="<?php echo esc_attr( $today ); ?>" max="<?php echo esc_attr( $max ); ?>" value="<?php echo esc_attr( $old( 'date' ) ); ?>">
					<?php echo smt_field_error( 'sm_enquiry', 'date' ); // phpcs:ignore ?>
				</div>
				<div class="field" data-for="order booking">
					<label for="rq-time"><?php sm_e( 'Heure', 'Time' ); ?></label>
					<input id="rq-time" name="time" type="time" step="900" value="<?php echo esc_attr( $old( 'time' ) ); ?>">
					<?php echo smt_field_error( 'sm_enquiry', 'time' ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
			<div class="field">
				<label for="rq-name"><?php sm_e( 'Nom', 'Name' ); ?></label>
				<input id="rq-name" name="name" required autocomplete="name" value="<?php echo esc_attr( $old( 'name' ) ); ?>">
				<?php echo smt_field_error( 'sm_enquiry', 'name' ); // phpcs:ignore ?>
			</div>
			<div class="field">
				<label for="rq-phone"><?php sm_e( 'Téléphone / WhatsApp', 'Phone / WhatsApp' ); ?></label>
				<input id="rq-phone" name="phone" type="tel" autocomplete="tel" placeholder="+237 6XX XX XX XX" value="<?php echo esc_attr( $old( 'phone' ) ); ?>">
				<?php echo smt_field_error( 'sm_enquiry', 'phone' ); // phpcs:ignore ?>
			</div>
			<div class="field field--full">
				<label for="rq-email"><?php sm_e( 'E-mail', 'Email' ); ?></label>
				<input id="rq-email" name="email" type="email" autocomplete="email" value="<?php echo esc_attr( $old( 'email' ) ); ?>">
				<?php echo smt_field_error( 'sm_enquiry', 'email' ); // phpcs:ignore ?>
			</div>
			<div class="field field--full">
				<label for="rq-message"><span data-for="contact"><?php sm_e( 'Votre message', 'Your message' ); ?></span><span data-for="order booking"><?php sm_e( 'Précisions (facultatif)', 'Details (optional)' ); ?></span></label>
				<textarea id="rq-message" name="message" rows="3"><?php echo esc_textarea( $old( 'message' ) ); ?></textarea>
				<?php echo smt_field_error( 'sm_enquiry', 'message' ); // phpcs:ignore ?>
			</div>
		</div>
		<p class="request-form__note" data-for="order booking"><?php sm_e( 'Aucun paiement en ligne : la boutique vous recontacte pour confirmer la disponibilité, le prix et l’horaire.', 'No online payment: the store contacts you to confirm availability, price and time.' ); ?></p>
		<label class="consent"><input type="checkbox" name="consent" value="1" required> <?php sm_e( 'J’accepte que mes coordonnées soient transmises à cette boutique pour qu’elle me réponde.', 'I agree that my details are sent to this store so it can reply.' ); ?></label>
		<?php echo smt_field_error( 'sm_enquiry', 'consent' ); // phpcs:ignore ?>
		<button class="btn btn--primary btn--lg" type="submit">
			<span data-for="order"><?php sm_e( 'Envoyer la commande', 'Send the order' ); ?></span>
			<span data-for="booking"><?php sm_e( 'Demander la réservation', 'Request the booking' ); ?></span>
			<span data-for="contact"><?php sm_e( 'Envoyer le message', 'Send the message' ); ?></span>
		</button>
	</form>
	<?php
}

/** Monogram for a store without a logo. */
function smt_monogram( string $name ): string {
	$words = preg_split( '/[\s\-]+/u', trim( preg_replace( '/[^\p{L}\p{N}\s\-]/u', '', $name ) ) );
	$out   = '';
	foreach ( array_slice( array_filter( $words ), 0, 2 ) as $w ) {
		$out .= mb_strtoupper( mb_substr( $w, 0, 1 ) );
	}
	return '' !== $out ? $out : '★';
}
