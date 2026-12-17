<?php
/** Shopping benefits: only what the store really offers (values from the settings). */
defined('ABSPATH') || exit;
$en = chk_is_en();
$d = function_exists('chk_setting') ? chk_setting('delivery') : [];
$free = (float) ($d['free_min_subtotal'] ?? 0);
$km = (float) ($d['max_km'] ?? 0);
$pk = function_exists('chk_setting') ? chk_setting('pickup') : ['enabled' => false];
$pickup_min = (int) ($pk['prep_minutes'] ?? 45);
$all_week = count((array) ($d['days'] ?? [])) >= 7;
$items = [];
if (!empty($d['enabled'])) {
    $items[] = ['truck', $en ? 'Local delivery' : 'Livraison locale', ($en ? ($all_week ? '7 days a week within ' : 'Within ') . $km . ' km' : ($all_week ? '7 jours sur 7 jusqu’à ' : 'Jusqu’à ') . $km . ' km') . ($free > 0 ? sprintf($en ? ', free from %s.' : ', gratuite dès %s.', chst_money($free)) : '.')];
}
if (!empty($pk['enabled'])) {
    $items[] = ['store', $en ? 'In-store pickup' : 'Cueillette en magasin', $en ? sprintf('Free, ready in about %d minutes.', $pickup_min) : sprintf('Gratuite, prête en environ %d minutes.', $pickup_min)];
}
$items[] = ['lock', $en ? 'Secure payment' : 'Paiement sécurisé', $en ? 'Pay by card online, or in store.' : 'Payez par carte en ligne, ou en magasin.'];
$items[] = [chst_store('whatsapp') ? 'whatsapp' : 'phone', $en ? 'Friendly service' : 'Service attentionné', chst_store('whatsapp') ? ($en ? 'A question? Call us or write on WhatsApp.' : 'Une question ? Appelez-nous ou écrivez sur WhatsApp.') : ($en ? 'A question? Our team is here to help.' : 'Une question ? Notre équipe est là pour vous aider.')];
?>
<section class="section section--tight" aria-label="<?php echo esc_attr($en ? 'Why shop with us' : 'Pourquoi magasiner chez nous'); ?>">
  <div class="container">
    <ul class="trust">
      <?php foreach ($items as $i => [$icon, $title, $text]) : ?>
        <li data-reveal style="--d:<?php echo esc_attr($i * 0.05); ?>s"><span class="trust__ic"><?php echo chk_icon($icon, 22); ?></span><p><strong><?php echo esc_html($title); ?></strong><span><?php echo esc_html($text); ?></span></p></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
