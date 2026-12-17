<?php
/**
 * Order received: a "thank you" hero with an animated check and confetti, what happens
 * next (pickup or delivery), then the referral block and the order details.
 *
 * @package CHK
 * @version 8.1.0
 */
defined('ABSPATH') || exit;

$en = function_exists('chk_is_en') && chk_is_en();
?>
<div class="woocommerce-order ty">
<?php
if (!$order) :
    ?>
  <p class="woocommerce-notice woocommerce-notice--success woocommerce-thankyou-order-received"><?php echo esc_html($en ? 'Thank you. Your order has been received.' : 'Merci. Votre commande a été reçue.'); ?></p>
    <?php
    echo '</div>';
    return;
endif;

do_action('woocommerce_before_thankyou', $order->get_id());

if ($order->has_status('failed')) :
    ?>
  <section class="ty-hero ty-hero--failed">
    <h1><?php echo esc_html($en ? 'Your payment did not go through' : 'Votre paiement n’a pas abouti'); ?></h1>
    <p><?php echo esc_html($en ? 'Your bank declined the transaction. Please try again with another card.' : 'Votre banque a refusé la transaction. Veuillez réessayer avec une autre carte.'); ?></p>
    <div class="ty-actions">
      <a href="<?php echo esc_url($order->get_checkout_payment_url()); ?>" class="btn btn--gold"><?php echo esc_html($en ? 'Try again' : 'Réessayer'); ?></a>
      <?php if (is_user_logged_in()) : ?><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" class="btn btn--ghost"><?php echo esc_html($en ? 'My account' : 'Mon compte'); ?></a><?php endif; ?>
    </div>
  </section>
    <?php
else :
    $mode = function_exists('chk_order_fulfilment') ? chk_order_fulfilment($order) : '';
    $pickup = $mode === 'pickup';
    $first = trim((string) $order->get_billing_first_name());
    $slot = function_exists('chk_order_slot_text') ? chk_order_slot_text($order, $en) : '';
    $street = function_exists('chk_setting') ? (string) chk_setting('store', 'street') : '';
    $city = function_exists('chk_setting') ? (string) chk_setting('store', 'city') : '';
    $store = trim($street . ', ' . $city, ', ');
    $hours = function_exists('chk_delivery_hours_text') ? chk_delivery_hours_text($en) : '';
    $addr = trim(implode(', ', array_filter([$order->get_shipping_address_1() ?: $order->get_billing_address_1(), $order->get_shipping_city() ?: $order->get_billing_city()])));
    $count = $order->get_item_count();
    ?>
  <section class="ty-hero" data-ty-hero>
    <span class="ty-hero__dot ty-hero__dot--a" aria-hidden="true"></span>
    <span class="ty-hero__dot ty-hero__dot--b" aria-hidden="true"></span>
    <span class="ty-hero__dot ty-hero__dot--c" aria-hidden="true"></span>
    <div class="ty-check" aria-hidden="true" data-ty-check>
      <svg viewBox="0 0 96 96" width="96" height="96"><circle class="ty-check__ring" cx="48" cy="48" r="44"/><path class="ty-check__tick" d="M28 49.5 42 63l27-29"/></svg>
    </div>
    <p class="ty-eyebrow"><?php echo esc_html($en ? 'Order confirmed' : 'Commande confirmée'); ?></p>
    <h1 class="ty-title"><?php
    if ($first) {
        echo esc_html($en ? "Thank you, {$first}!" : "Merci, {$first} !");
    } else {
        echo esc_html($en ? 'Thank you for your order!' : 'Merci pour votre commande !');
    }
    ?></h1>
    <p class="ty-lead"><?php
    $mail = (string) $order->get_billing_email();
    echo esc_html($en
        ? sprintf('We received your order%s.', $order->is_paid() ? ' and your payment' : '') . ($mail ? ' ' . sprintf('A confirmation was sent to %s.', $mail) : '')
        : sprintf('Nous avons bien reçu votre commande%s.', $order->is_paid() ? ' et votre paiement' : '') . ($mail ? ' ' . sprintf('Une confirmation a été envoyée à %s.', $mail) : ''));
    ?></p>
    <ul class="ty-chips">
      <li><span><?php echo esc_html($en ? 'Order' : 'Commande'); ?></span><strong>#<?php echo esc_html($order->get_order_number()); ?></strong></li>
      <li><span><?php echo esc_html($en ? 'Date' : 'Date'); ?></span><strong><?php echo esc_html(wc_format_datetime($order->get_date_created())); ?></strong></li>
      <li><span><?php echo esc_html($en ? 'Total' : 'Total'); ?></span><strong><?php echo wp_kses_post($order->get_formatted_order_total()); ?></strong></li>
      <?php if ($order->get_payment_method_title()) : ?>
        <li><span><?php echo esc_html($en ? 'Payment' : 'Paiement'); ?></span><strong><?php echo wp_kses_post($order->get_payment_method_title()); ?></strong></li>
      <?php endif; ?>
    </ul>
    <div class="ty-actions">
      <a class="btn btn--gold" href="<?php echo esc_url(function_exists('chk_shop_url') ? chk_shop_url() : wc_get_page_permalink('shop')); ?>"><?php echo esc_html($en ? 'Keep shopping' : 'Continuer mes achats'); ?> <?php echo chk_icon('arrow-right', 16); ?></a>
      <?php if (is_user_logged_in()) : ?>
        <a class="btn btn--ghost-light" href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>"><?php echo esc_html($en ? 'My orders' : 'Mes commandes'); ?></a>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($mode) : ?>
  <section class="ty-next ty-rise" aria-labelledby="h-ty-next">
    <h2 id="h-ty-next"><?php echo esc_html($en ? 'What happens next' : 'Et maintenant ?'); ?></h2>
    <ol class="ty-steps">
      <li class="is-done">
        <span class="ty-steps__ic"><?php echo chk_icon('check', 18); ?></span>
        <div><strong><?php echo esc_html($en ? 'Order received' : 'Commande reçue'); ?></strong><small><?php echo esc_html($en ? sprintf('%d item(s), confirmed.', $count) : sprintf('%d article(s), confirmée.', $count)); ?></small></div>
      </li>
      <li class="is-now">
        <span class="ty-steps__ic"><?php echo chk_icon('package', 18); ?></span>
        <div><strong><?php echo esc_html($en ? 'We prepare it' : 'Nous la préparons'); ?></strong><small><?php echo esc_html($en ? 'Our team is picking your products.' : 'Notre équipe rassemble vos produits.'); ?></small></div>
      </li>
      <li>
        <span class="ty-steps__ic"><?php echo chk_icon($pickup ? 'store' : 'truck', 18); ?></span>
        <div><strong><?php echo esc_html($pickup ? ($en ? 'Ready for pickup' : 'Prête à récupérer') : ($en ? 'On its way to you' : 'En route vers vous')); ?></strong><small><?php echo esc_html($pickup ? ($en ? 'We email you as soon as it is ready.' : 'On vous écrit dès qu’elle est prête.') : ($hours ? ($en ? 'Delivered ' . $hours . '.' : 'Livrée ' . $hours . '.') : '')); ?></small></div>
      </li>
    </ol>

    <div class="ty-when ty-when--<?php echo esc_attr($pickup ? 'pickup' : 'delivery'); ?>">
      <span class="ty-when__ic"><?php echo chk_icon($pickup ? 'clock' : 'truck', 26); ?></span>
      <div class="ty-when__body">
        <?php if ($pickup) : ?>
          <small><?php echo esc_html($en ? 'Your pickup time' : 'Votre heure de retrait'); ?></small>
          <strong><?php echo esc_html($slot ?: ($en ? 'We will confirm the time with you.' : 'Nous vous confirmerons l’heure.')); ?></strong>
          <?php if ($store) : ?><span><?php echo chk_icon('map-pin', 15); ?> <?php echo esc_html($store); ?></span><?php endif; ?>
        <?php else : ?>
          <small><?php echo esc_html($en ? 'Home delivery' : 'Livraison à domicile'); ?></small>
          <strong><?php echo esc_html($hours ? ($en ? 'Every day ' . $hours : 'Tous les jours ' . $hours) : ($en ? 'We will contact you.' : 'Nous vous contacterons.')); ?></strong>
          <?php if ($addr) : ?><span><?php echo chk_icon('map-pin', 15); ?> <?php echo esc_html($addr); ?></span><?php endif; ?>
        <?php endif; ?>
      </div>
      <?php if ($pickup && $store) : ?>
        <a class="btn btn--sm ty-when__btn" href="<?php echo esc_url('https://www.google.com/maps/search/?api=1&query=' . rawurlencode(chst_store_name() . ', ' . $store)); ?>" target="_blank" rel="noopener"><?php echo chk_icon('navigation', 15); ?> <?php echo esc_html($en ? 'Directions' : 'Itinéraire'); ?></a>
      <?php endif; ?>
    </div>
    <?php if (chst_store('phone')) : ?><p class="ty-help"><?php echo chk_icon('phone', 15); ?> <?php echo esc_html($en ? 'A question? Call us at' : 'Une question ? Appelez-nous au'); ?> <a href="<?php echo esc_url(chst_phone_href()); ?>"><?php echo esc_html(chst_store('phone')); ?></a></p><?php endif; ?>
  </section>
  <?php endif; ?>
    <?php
endif;

do_action('woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id());
?>
  <div class="ty-more ty-rise<?php echo isset($pickup) && $pickup ? ' ty-more--pickup' : ''; ?>">
    <?php do_action('woocommerce_thankyou', $order->get_id()); ?>
  </div>
</div>
<?php if (!$order->has_status('failed')) : ?>
<script>
(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var check = document.querySelector('[data-ty-check]');
  if (!check) return;
  var colors = ['#f2c14e', '#e07a3f', '#2e8b57', '#ffffff', '#c94f7c', '#4fa3d9'];
  function burst(n, spread) {
    var r = check.getBoundingClientRect();
    var c = document.createElement('div');
    c.className = 'confetti';
    c.style.left = (r.left + r.width / 2) + 'px';
    c.style.top = (r.top + r.height / 2) + 'px';
    for (var i = 0; i < n; i++) {
      var p = document.createElement('i');
      var a = Math.random() * Math.PI * 2, d = spread * (0.45 + Math.random() * 0.75);
      p.style.setProperty('--x', Math.round(Math.cos(a) * d) + 'px');
      p.style.setProperty('--y', Math.round(Math.sin(a) * d * 0.8 - 30) + 'px');
      p.style.setProperty('--r', Math.round(Math.random() * 720 - 360) + 'deg');
      p.style.background = colors[i % colors.length];
      p.style.animationDuration = (1.1 + Math.random() * 0.7) + 's';
      p.style.animationDelay = (Math.random() * 0.12) + 's';
      c.appendChild(p);
    }
    document.body.appendChild(c);
    setTimeout(function () { c.parentNode && c.parentNode.removeChild(c); }, 2400);
  }
  setTimeout(function () { burst(46, 190); }, 900);
  setTimeout(function () { burst(30, 260); }, 1250);
})();
</script>
<?php endif; ?>
