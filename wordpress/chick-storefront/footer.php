<?php
defined('ABSPATH') || exit;
$en = chk_is_en();
$free = function_exists('chk_setting') ? (float) chk_setting('delivery', 'free_min_subtotal') : 0;
$deliv_on = function_exists('chk_setting') && !empty(chk_setting('delivery', 'enabled'));
$pick_on = function_exists('chk_setting') && !empty(chk_setting('pickup', 'enabled'));
$blurb = function_exists('chk_setting') ? chk_l((array) chk_setting('store'), 'blurb') : '';
$shop_cats = array_slice(array_values(array_filter(chk_top_categories(), fn($c) => !in_array($c->slug, ['autres', 'tout'], true))), 0, 8);
?>
</main>

<footer class="footer">
  <?php if (!is_front_page() && !is_cart() && !is_checkout()) : ?>
  <div class="footer__perks">
    <div class="container footer__perks-in">
      <?php if ($deliv_on) : ?><p><?php echo chk_icon('truck', 20); ?><span><strong><?php echo esc_html($en ? 'Home delivery' : 'Livraison à domicile'); ?></strong> <?php echo esc_html($free > 0 ? ($en ? sprintf('free from %s', chst_money($free)) : sprintf('gratuite dès %s', chst_money($free))) : ($en ? 'in our area' : 'dans notre secteur')); ?></span></p><?php endif; ?>
      <?php if ($pick_on) : ?><p><?php echo chk_icon('store', 20); ?><span><strong><?php echo esc_html($en ? 'In-store pickup' : 'Cueillette en magasin'); ?></strong> <?php echo esc_html($en ? 'free' : 'gratuite'); ?></span></p><?php endif; ?>
      <p><?php echo chk_icon('lock', 20); ?><span><strong><?php echo esc_html($en ? 'Secure payment' : 'Paiement sécurisé'); ?></strong> <?php echo esc_html($en ? 'card or in store' : 'carte ou en magasin'); ?></span></p>
      <?php if (chst_store('phone')) : ?><p><?php echo chk_icon('phone', 20); ?><span><strong><?php echo esc_html($en ? 'Questions?' : 'Une question ?'); ?></strong> <?php echo esc_html(chst_store('phone')); ?></span></p><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
  <div class="container footer__grid">
    <div class="footer__brand">
      <?php echo chst_logo(188, 59, chst_store_name()); // phpcs:ignore ?>
      <p><?php echo esc_html($blurb !== '' ? $blurb : (function_exists('chk_store_label') ? chk_store_label($en) : '')); ?></p>
      <p class="footer__social">
        <?php if (chst_store('facebook')) : ?><a href="<?php echo esc_url(chst_store('facebook')); ?>" rel="noopener" target="_blank" aria-label="Facebook"><?php echo chk_icon('facebook', 19); ?></a><?php endif; ?>
        <?php if (chst_store('instagram')) : ?><a href="<?php echo esc_url(chst_store('instagram')); ?>" rel="noopener" target="_blank" aria-label="Instagram"><?php echo chk_icon('instagram', 19); ?></a><?php endif; ?>
        <?php if ($wa = chst_whatsapp_link($en ? 'Hello, I have a question:' : 'Bonjour, j’ai une question :')) : ?><a href="<?php echo esc_url($wa); ?>" rel="noopener" target="_blank" aria-label="WhatsApp"><?php echo chk_icon('whatsapp', 19); ?></a><?php endif; ?>
      </p>
    </div>
    <div>
      <h3><?php echo esc_html($en ? 'Shop' : 'Magasiner'); ?></h3>
      <ul class="footer__links">
        <?php foreach ($shop_cats as $c) : ?><li><a href="<?php echo esc_url(get_term_link($c)); ?>"><?php echo esc_html($c->name); ?></a></li><?php endforeach; ?>
        <li><a href="<?php echo esc_url(chst_promos_url()); ?>"><?php chk_e('Promotions'); ?></a></li>
      </ul>
    </div>
    <div>
      <h3><?php chk_e('Informations'); ?></h3>
      <ul class="footer__links">
        <?php foreach (['a-propos' => 'À propos', 'livraison' => 'Livraison', 'contact' => 'Contact', 'conditions-generales' => 'Conditions générales', 'politique-de-remboursement-et-de-retour' => 'Retours et remboursements', 'politique-de-confidentialite' => 'Confidentialité'] as $slug => $label) : ?>
          <?php if (($pg = get_page_by_path($slug)) && $pg->post_status === 'publish') : ?><li><a href="<?php echo esc_url(get_permalink($pg)); ?>"><?php chk_e($label); ?></a></li><?php endif; ?>
        <?php endforeach; ?>
        <li><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>"><?php chk_e('Mon compte'); ?></a></li>
        <li><a href="#temoins" data-chk-consent-open><?php echo esc_html(function_exists('chk_is_en') && chk_is_en() ? 'Cookie settings' : 'Gérer les témoins'); ?></a></li>
      </ul>
    </div>
    <div>
      <h3><?php chk_e('Magasin'); ?></h3>
      <ul class="footer__info">
        <?php if (chst_store('street')) : ?><li><?php echo chk_icon('map-pin', 17); ?><a href="<?php echo esc_url(chst_map_url()); ?>" target="_blank" rel="noopener"><?php echo esc_html(chst_store('street')); ?><br><?php echo esc_html(chst_store('city') . ', ' . chst_store('region') . ' ' . chst_store('postal_code')); ?></a></li><?php endif; ?>
        <?php foreach (chst_hours_lines() as [$days, $time]) : ?>
          <li><?php echo chk_icon('clock', 17); ?><span><?php echo esc_html("{$days} : {$time}"); ?></span></li>
        <?php endforeach; ?>
        <?php if (chst_store('phone')) : ?><li><?php echo chk_icon('phone', 17); ?><a href="<?php echo esc_url(chst_phone_href()); ?>"><?php echo esc_html(chst_store('phone')); ?></a></li><?php endif; ?>
        <?php if (chst_store('email')) : ?><li><?php echo chk_icon('mail', 17); ?><a href="mailto:<?php echo esc_attr(chst_store('email')); ?>"><?php echo esc_html(chst_store('email')); ?></a></li><?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="container footer__bottom">
    <p>© <?php echo esc_html(gmdate('Y') . ' ' . chst_store_name()); ?>. <?php chk_e('Tous droits réservés.'); ?></p>
    <p class="footer__credit"><?php echo esc_html(chk_is_en() ? 'Designed by' : 'Conçu par'); ?> <a href="https://chickservice.com" target="_blank" rel="noopener">CHICK Service</a></p>
    <p><?php chk_e('Prix en dollars canadiens, taxes en sus s’il y a lieu.'); ?></p>
    <p class="footer__lang"><a href="<?php echo esc_url(chk_switch_url('fr')); ?>" <?php echo $en ? '' : 'aria-current="true"'; ?>>Français</a><a href="<?php echo esc_url(chk_switch_url('en')); ?>" <?php echo $en ? 'aria-current="true"' : ''; ?>>English</a></p>
  </div>
</footer>

<?php if (!is_product() && !is_cart() && !is_checkout() && ($wa = chst_whatsapp_link($en ? 'Hello ' . chst_store_name() . ', I have a question:' : 'Bonjour ' . chst_store_name() . ', j’ai une question :'))) : ?>
<a class="wa-fab" href="<?php echo esc_url($wa); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr(chk_t('Service client')); ?> WhatsApp">
  <span class="wa-fab__icon"><?php echo chk_icon('whatsapp', 26); ?></span>
  <span class="wa-fab__text"><strong><?php chk_e('Service client'); ?></strong><small><?php chk_e('Écrivez-nous sur WhatsApp'); ?></small></span>
</a>
<?php endif; ?>

<nav class="tabbar" aria-label="<?php echo esc_attr(chk_t('Navigation mobile')); ?>">
  <a href="<?php echo esc_url(home_url('/')); ?>" <?php echo is_front_page() ? 'aria-current="page"' : ''; ?>><?php echo chk_icon('house', 22); ?><span><?php chk_e('Accueil'); ?></span></a>
  <button type="button" data-drawer-open aria-controls="drawer"><?php echo chk_icon('layout-grid', 22); ?><span><?php chk_e('Catégories'); ?></span></button>
  <a href="<?php echo esc_url(chk_shop_url()); ?>" data-search-jump <?php echo is_search() ? 'aria-current="page"' : ''; ?>><?php echo chk_icon('search', 22); ?><span><?php chk_e('Recherche'); ?></span></a>
  <a href="<?php echo esc_url(home_url('/ma-liste/')); ?>"><span class="tabbar__icon"><?php echo chk_icon('heart', 22); ?><span class="count" data-wish-count hidden>0</span></span><span><?php chk_e('Ma liste'); ?></span></a>
  <a href="<?php echo esc_url(wc_get_cart_url()); ?>" <?php echo is_cart() ? 'aria-current="page"' : ''; ?>><span class="tabbar__icon"><?php echo chk_icon('shopping-cart', 22); ?><span class="count" data-cart-count <?php echo chk_cart_count() ? '' : 'hidden'; ?>><?php echo (int) chk_cart_count(); ?></span></span><span><?php chk_e('Panier'); ?></span></a>
</nav>

<?php wp_footer(); ?>
</body>
</html>
