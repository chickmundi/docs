<?php
/**
 * Empty cart.
 *
 * @package CHK
 * @version 7.0.1
 */
defined('ABSPATH') || exit;

$en = function_exists('chk_is_en') && chk_is_en();
do_action('woocommerce_cart_is_empty');
?>
<div class="cartx-empty">
  <span class="cartx-empty__ic"><?php echo chk_icon('shopping-basket', 40); ?></span>
  <h2><?php echo esc_html($en ? 'Your cart is empty' : 'Votre panier est vide'); ?></h2>
  <p><?php echo esc_html($en ? 'All our products are a few clicks away.' : 'Tous nos produits sont à quelques clics.'); ?></p>
  <div class="cartx-empty__cta">
    <a class="btn" href="<?php echo esc_url(function_exists('chk_shop_url') ? chk_shop_url() : wc_get_page_permalink('shop')); ?>"><?php echo chk_icon('shopping-basket', 18); ?> <?php echo esc_html($en ? 'Start shopping' : 'Commencer mes achats'); ?></a>
    <a class="btn btn--ghost" href="<?php echo esc_url(chst_promos_url()); ?>"><?php echo chk_icon('badge-percent', 18); ?> <?php echo esc_html($en ? 'See the deals' : 'Voir les promotions'); ?></a>
  </div>
</div>
