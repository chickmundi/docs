<?php
/**
 * Site footer.
 */

use StarMall\Settings;

defined( 'ABSPATH' ) || exit;

$smt_phone = (string) Settings::get( 'phone' );
$smt_wa    = (string) Settings::get( 'whatsapp' );
?>
<footer class="site-footer">
	<div class="wrap site-footer__grid">
		<div class="site-footer__brand">
			<a class="brand brand--footer" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php smt_logo( 'brand__logo', false ); ?></a>
			<p><?php echo esc_html( Settings::localized( 'tagline' ) ); ?></p>
			<?php smt_social_links( 'social social--footer' ); ?>
		</div>
		<div>
			<h2 class="site-footer__title"><?php sm_e( 'Nous trouver', 'Find us' ); ?></h2>
			<address>
				<?php echo esc_html( 'en' === sm_lang() ? Settings::get( 'address_en' ) : Settings::get( 'address' ) ); ?><br>
				<?php if ( $smt_phone ) : ?><a href="tel:<?php echo esc_attr( $smt_phone ); ?>" data-track="phone_click" data-type="mall"><?php echo esc_html( sm_format_phone( $smt_phone ) ); ?></a><br><?php endif; ?>
				<?php if ( $smt_wa ) : ?><a href="<?php echo esc_url( sm_whatsapp_url( $smt_wa ) ); ?>" target="_blank" rel="noopener" data-track="whatsapp_click" data-type="mall">WhatsApp</a><?php endif; ?>
			</address>
			<a class="link-more" href="<?php echo esc_url( smt_maps_url() ); ?>" target="_blank" rel="noopener" data-track="directions_click" data-type="mall"><?php sm_e( 'Itinéraire', 'Directions' ); ?><?php echo smt_icon( 'arrow' ); // phpcs:ignore ?></a>
		</div>
		<div>
			<h2 class="site-footer__title"><?php sm_e( 'Explorer', 'Explore' ); ?></h2>
			<ul class="site-footer__links">
				<li><a href="<?php echo esc_url( home_url( '/stores/' ) ); ?>"><?php sm_e( 'Boutiques', 'Stores' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/dining/' ) ); ?>"><?php sm_e( 'Restaurants & cafés', 'Dining' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/offers/' ) ); ?>"><?php sm_e( 'Offres', 'Offers' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php sm_e( 'Événements', 'Events' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php sm_e( 'À propos', 'About' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php sm_e( 'Contact', 'Contact' ); ?></a></li>
			</ul>
		</div>
		<div>
			<h2 class="site-footer__title"><?php sm_e( 'Professionnels', 'Business' ); ?></h2>
			<ul class="site-footer__links">
				<li><a href="<?php echo esc_url( home_url( '/tenant-portal/' ) ); ?>"><?php sm_e( 'Espace boutique', 'Store portal' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/tenant-portal/#apply' ) ); ?>"><?php sm_e( 'Demander un accès boutique', 'Request store access' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/leasing/' ) ); ?>"><?php sm_e( 'Louer un espace', 'Lease a space' ); ?></a></li>
			</ul>
		</div>
	</div>
	<div class="wrap site-footer__legal">
		<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( Settings::get( 'mall_name' ) ); ?> · <?php echo esc_html( Settings::get( 'operator' ) ); ?></p>
		<ul>
			<li><a href="<?php echo esc_url( home_url( '/legal-notice/' ) ); ?>"><?php sm_e( 'Mentions légales', 'Legal notice' ); ?></a></li>
			<li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php sm_e( 'Confidentialité', 'Privacy' ); ?></a></li>
			<li><button class="linklike" type="button" data-consent-open><?php sm_e( 'Préférences de mesure', 'Tracking preferences' ); ?></button></li>
		</ul>
	</div>
</footer>
<?php
$smt_chat_store = is_singular( 'sm_store' ) ? \StarMall\Stores::card( get_queried_object_id() ) : null;
?>
<div class="chat" data-chat data-store="<?php echo esc_attr( $smt_chat_store ? $smt_chat_store['slug'] : '' ); ?>" data-endpoint="<?php echo esc_url( rest_url( 'starmall/v1/chat' ) ); ?>" data-lang="<?php echo esc_attr( sm_lang() ); ?>">
	<button class="chat__fab" type="button" aria-expanded="false" aria-controls="chat-panel" data-chat-toggle>
		<?php echo smt_icon( 'chat' ); // phpcs:ignore ?>
		<span class="chat__fab-label"><?php echo $smt_chat_store ? esc_html( sprintf( sm_t( 'Questions sur %s ?', 'Questions about %s?' ), $smt_chat_store['name'] ) ) : esc_html( sm_t( 'Une question ?', 'Need help?' ) ); ?></span>
	</button>
	<section class="chat__panel" id="chat-panel" role="dialog" aria-modal="false" aria-labelledby="chat-title" hidden>
		<header class="chat__head">
			<span class="chat__avatar<?php echo $smt_chat_store && $smt_chat_store['logo'] ? ' has-logo' : ''; ?>" aria-hidden="true">
				<?php if ( $smt_chat_store && $smt_chat_store['logo'] ) : ?>
					<img src="<?php echo esc_url( $smt_chat_store['logo'] ); ?>" alt="">
				<?php elseif ( $smt_chat_store ) : ?>
					<?php echo esc_html( smt_monogram( $smt_chat_store['name'] ) ); ?>
				<?php else : ?>
					<?php echo smt_icon( 'sparkle' ); // phpcs:ignore ?>
				<?php endif; ?>
			</span>
			<div>
				<h2 id="chat-title"><?php echo $smt_chat_store ? esc_html( sprintf( sm_t( 'Assistant %s', '%s assistant' ), $smt_chat_store['name'] ) ) : esc_html( sm_t( 'Assistant STAR Mall', 'STAR Mall assistant' ) ); ?></h2>
				<p><span class="chat__dot" aria-hidden="true"></span><?php sm_e( 'Répond en quelques secondes', 'Replies in seconds' ); ?></p>
			</div>
			<button class="chat__close" type="button" data-chat-toggle aria-label="<?php echo esc_attr( sm_t( 'Fermer', 'Close' ) ); ?>"><?php echo smt_icon( 'close' ); // phpcs:ignore ?></button>
		</header>
		<div class="chat__log" data-chat-log aria-live="polite">
			<div class="chat__msg chat__msg--bot">
				<p><?php echo $smt_chat_store ? esc_html( sprintf( sm_t( 'Bonjour ! Je suis l’assistant de %s à STAR Mall. Posez-moi vos questions sur ses produits, la commande, la réservation ou l’accès.', 'Hello! I am the %s assistant at STAR Mall. Ask me about its products, ordering, booking or directions.' ), $smt_chat_store['name'] ) ) : esc_html( sm_t( 'Bonjour ! Je suis l’assistant de STAR Mall. Je peux vous aider à trouver une boutique, un café, une offre ou les infos pratiques.', 'Hello! I am the STAR Mall assistant. I can help you find a store, a café, an offer or practical information.' ) ); ?></p>
			</div>
		</div>
		<div class="chat__suggest" data-chat-suggest>
			<?php
			$smt_sugg = $smt_chat_store
				? array( sm_t( 'Que proposez-vous ?', 'What do you offer?' ), sm_t( 'Comment commander ?', 'How do I order?' ), sm_t( 'Quels sont les horaires ?', 'What are the hours?' ) )
				: array( sm_t( 'Où prendre un café ?', 'Where can I get a coffee?' ), sm_t( 'Quelles sont les boutiques ?', 'Which stores are there?' ), sm_t( 'Comment venir ?', 'How do I get there?' ) );
			foreach ( $smt_sugg as $smt_s ) :
				?>
				<button type="button" data-chat-q="<?php echo esc_attr( $smt_s ); ?>"><?php echo esc_html( $smt_s ); ?></button>
			<?php endforeach; ?>
		</div>
		<form class="chat__form" data-chat-form>
			<label class="sr-only" for="chat-input"><?php sm_e( 'Votre question', 'Your question' ); ?></label>
			<input id="chat-input" name="q" autocomplete="off" maxlength="800" placeholder="<?php echo esc_attr( sm_t( 'Écrivez votre question…', 'Type your question…' ) ); ?>">
			<button type="submit" aria-label="<?php echo esc_attr( sm_t( 'Envoyer', 'Send' ) ); ?>"><?php echo smt_icon( 'send' ); // phpcs:ignore ?></button>
		</form>
		<p class="chat__legal">
			<?php
			if ( ( defined( 'SM_ANTHROPIC_API_KEY' ) && SM_ANTHROPIC_API_KEY ) || getenv( 'SM_ANTHROPIC_API_KEY' ) ) {
				sm_e( 'Réponses générées par une IA (Claude, d’Anthropic) à partir des informations du site, qui peuvent comporter des erreurs. Vos messages ne sont pas conservés par STAR Mall.', 'Answers generated by AI (Claude, by Anthropic) from the site’s information; they may contain mistakes. STAR Mall does not keep your messages.' );
			} else {
				sm_e( 'Réponses automatiques à partir des informations du site. Vos messages ne sont pas conservés.', 'Automatic answers from the site’s information. Your messages are not kept.' );
			}
			?>
		</p>
	</section>
</div>
<?php wp_footer(); ?>
</body>
</html>
