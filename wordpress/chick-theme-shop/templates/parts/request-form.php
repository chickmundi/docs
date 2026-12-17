<?php
/**
 * Request form of a product page. Expects $item (WP_Post).
 * Chick Commerce asks for the type of business and a plan; "coming soon" products only ask
 * for a name and email ("notify me").
 */
defined('ABSPATH') || exit;

$kind = cts_request_kind($item);
$is_commerce = cts_meta($item, 'layout') === 'commerce';
$fr = cts_lang() === 'fr';
$submit = [
    'notify' => cts_t('Notify me', 'Me prévenir'),
    'trial' => cts_t('Send my trial request', 'Envoyer ma demande d’essai'),
    'get' => cts_t('Send my request', 'Envoyer ma demande'),
][$kind];
$ok = [
    'notify' => cts_t('Thank you, we will write to you when it is out.', 'Merci, nous vous écrirons dès sa sortie.'),
    'trial' => cts_t('Thank you, your request is in. We will reply by email with your licence key and the files.', 'Merci, votre demande est bien reçue. Nous vous répondrons par courriel avec votre clé de licence et les fichiers.'),
    'get' => cts_t('Thank you, your request is in. We will reply by email.', 'Merci, votre demande est bien reçue. Nous vous répondrons par courriel.'),
][$kind];
?>
<form class="cts-form" id="cts-form" novalidate>
	<input type="hidden" name="product" value="<?php echo esc_attr($item->post_name); ?>">
	<div class="cts-form__grid">
		<label class="cts-field"><span><?php echo esc_html(cts_t('Your name', 'Votre nom')); ?> *</span><input name="name" autocomplete="name" required></label>
		<label class="cts-field"><span><?php echo esc_html(cts_t('Email', 'Courriel')); ?> *</span><input name="email" type="email" autocomplete="email" required></label>
		<?php if ($kind !== 'notify') : ?>
			<label class="cts-field"><span><?php echo esc_html(cts_t('Business name', 'Nom de l’entreprise')); ?> *</span><input name="business" autocomplete="organization" required></label>
			<label class="cts-field"><span><?php echo esc_html(cts_t('Phone or WhatsApp', 'Téléphone ou WhatsApp')); ?></span><input name="phone" type="tel" autocomplete="tel"></label>
			<label class="cts-field cts-field--wide"><span><?php echo esc_html(cts_t('Current website, if any', 'Site actuel, s’il y en a un')); ?></span><input name="site" type="url" inputmode="url" placeholder="https://"></label>
		<?php endif; ?>
	</div>
	<?php if ($kind !== 'notify') : ?>
		<fieldset class="cts-choice" data-field="type">
			<legend><?php echo esc_html(cts_t('Type of business', 'Type d’entreprise')); ?><?php echo $is_commerce ? ' *' : ''; ?></legend>
			<?php foreach (cts_store_types() as $k => $l) : ?>
				<?php if ($is_commerce && $k === 'other') { continue; } ?>
				<label class="cts-pill"><input type="radio" name="type" value="<?php echo esc_attr($k); ?>"<?php echo $is_commerce ? ' data-required' : ''; ?>><span><?php echo esc_html($fr ? $l[1] : $l[0]); ?></span></label>
			<?php endforeach; ?>
		</fieldset>
		<?php if ($is_commerce) : ?>
			<fieldset class="cts-choice">
				<legend><?php echo esc_html(cts_t('Plan you are thinking of', 'Forfait envisagé')); ?></legend>
				<?php foreach (cts_plans() as $k => $p) : ?>
					<label class="cts-pill"><input type="radio" name="plan" value="<?php echo esc_attr($k); ?>"><span><?php echo esc_html($p['name'] . ' · ' . $p['price']); ?></span></label>
				<?php endforeach; ?>
				<label class="cts-pill"><input type="radio" name="plan" value="" checked><span><?php echo esc_html(cts_t('Not sure yet', 'Je ne sais pas encore')); ?></span></label>
			</fieldset>
		<?php endif; ?>
		<label class="cts-field cts-field--wide"><span><?php echo esc_html(cts_t('Anything we should know?', 'Quelque chose à nous dire ?')); ?></span><textarea name="note" rows="4" placeholder="<?php echo esc_attr($is_commerce ? cts_t('Number of products, delivery area, a feature you need…', 'Nombre de produits, zone de livraison, une fonction dont vous avez besoin…') : cts_t('What you would like to do with it, a question…', 'Ce que vous voulez en faire, une question…')); ?>"></textarea></label>
	<?php endif; ?>
	<label class="cts-consent" data-field="consent"><input type="checkbox" name="consent" value="1"><span><?php echo esc_html(cts_t('I agree that Chick uses these details to reply to my request. They are not shared or used for anything else.', 'J’accepte que Chick utilise ces renseignements pour répondre à ma demande. Ils ne sont ni partagés ni utilisés à d’autres fins.')); ?> *</span></label>
	<p class="cts-hp" aria-hidden="true"><label>Company URL <input name="company_url_confirm" tabindex="-1" autocomplete="off"></label></p>
	<input type="hidden" name="t" value="<?php echo esc_attr((string) time()); ?>">
	<p class="cts-form__msg" role="status" aria-live="polite"></p>
	<button class="btn btn--dark" type="submit"><span><?php echo esc_html($submit); ?></span><?php echo cts_arrow(); // phpcs:ignore ?></button>
	<div class="cts-form__ok" hidden>
		<strong><?php echo esc_html(cts_t('Request sent.', 'Demande envoyée.')); ?></strong>
		<p><?php echo esc_html($ok); ?> <?php echo esc_html(cts_t('Check your spam folder if you don’t see us.', 'Vérifiez vos indésirables si vous ne nous voyez pas.')); ?></p>
	</div>
</form>
