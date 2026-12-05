<?php
/**
 * Cookie consent (Quebec Law 25: privacy by default).
 *
 * - Essential cookies (cart, language, secure payment and its fraud checks) are always on:
 *   the store cannot work without them.
 * - Everything that tracks visitors is OFF until they say yes. Today that is WooCommerce's
 *   "order attribution" (sourcebuster sbjs_* cookies, records where a visitor came from).
 * - The banner offers "Refuse all" and "Accept all" with the same weight, a "Customize" panel,
 *   and can be reopened at any time from the footer ("Témoins") to withdraw consent.
 * - The choice is kept in the mcr_consent cookie for 6 months, then the visitor is asked again.
 *
 * Works with page caching: the HTML is the same for everyone, the choice is applied in the browser.
 */
defined('ABSPATH') || exit;

const MCR_CONSENT_VERSION = 1; // bump when the list of optional cookies changes, so visitors are asked again

// Order attribution starts off for everyone; the browser turns it on only after consent.
add_filter('wc_order_attribution_allow_tracking', '__return_false', 99);

/** True when the visitor accepted the given optional category (server side, e.g. for future tags). */
function mcr_has_consent(string $cat): bool
{
    $c = isset($_COOKIE['mcr_consent']) ? (string) $_COOKIE['mcr_consent'] : '';
    if (!preg_match('/^v(\d+)\.([a-z,]*)\.\d+$/', $c, $m) || (int) $m[1] !== MCR_CONSENT_VERSION) {
        return false;
    }
    return in_array($cat, explode(',', $m[2]), true);
}

add_action('wp_footer', function () {
    if (is_admin() || wp_doing_ajax() || (function_exists('is_customize_preview') && is_customize_preview())) {
        return;
    }
    $en = mcr_is_en();
    $policy = home_url('/politique-de-confidentialite/'); // same link as the footer
    $t = fn($fr, $e) => esc_html($en ? $e : $fr);
    ?>
<dialog class="mcr-cc" id="mcr-cc" aria-labelledby="mcr-cc-title" aria-describedby="mcr-cc-text" data-v="<?php echo (int) MCR_CONSENT_VERSION; ?>">
  <form method="dialog" class="mcr-cc__in">
    <h2 id="mcr-cc-title" class="mcr-cc__title" tabindex="-1" autofocus><?php echo $t('Vos témoins (cookies), votre choix', 'Your cookies, your choice'); ?></h2>
    <p id="mcr-cc-text" class="mcr-cc__text"><?php echo $t(
        'Nous utilisons des témoins essentiels pour faire fonctionner le site : panier, langue et paiement sécurisé. Avec votre accord, nous utilisons aussi un témoin de mesure qui indique d’où viennent nos commandes (ex. Facebook ou Google). Il reste désactivé tant que vous ne l’acceptez pas.',
        'We use essential cookies to run the site: cart, language and secure payment. With your consent, we also use a measurement cookie that tells us where our orders come from (e.g. Facebook or Google). It stays off unless you accept it.'
    ); ?> <a href="<?php echo esc_url($policy); ?>"><?php echo $t('Politique de confidentialité', 'Privacy policy'); ?></a></p>
    <div class="mcr-cc__more" data-cc-more hidden>
      <label class="mcr-cc__opt">
        <input type="checkbox" checked disabled>
        <span><strong><?php echo $t('Essentiels (toujours actifs)', 'Essential (always on)'); ?></strong>
        <small><?php echo $t(
            'Panier et session (WooCommerce), langue et pays, paiement sécurisé et prévention de la fraude (Stripe / WooPayments).',
            'Cart and session (WooCommerce), language and country, secure payment and fraud prevention (Stripe / WooPayments).'
        ); ?></small></span>
      </label>
      <label class="mcr-cc__opt">
        <input type="checkbox" name="marketing" data-cc-cat="marketing">
        <span><strong><?php echo $t('Mesure et provenance des commandes', 'Measurement and order source'); ?></strong>
        <small><?php echo $t(
            'Retient la page ou le site d’où vous arrivez (ex. publicité, réseau social) et le joint à votre commande. Témoins sbjs_*, gardés sur notre site seulement, jamais vendus.',
            'Remembers the page or site you came from (e.g. an ad, social media) and attaches it to your order. sbjs_* cookies, kept on our site only, never sold.'
        ); ?></small></span>
      </label>
    </div>
    <div class="mcr-cc__btns">
      <button type="button" class="mcr-cc__btn" data-cc="none"><?php echo $t('Tout refuser', 'Refuse all'); ?></button>
      <button type="button" class="mcr-cc__btn" data-cc="all"><?php echo $t('Tout accepter', 'Accept all'); ?></button>
      <button type="button" class="mcr-cc__link" data-cc="more" aria-expanded="false"><?php echo $t('Personnaliser', 'Customize'); ?></button>
      <button type="button" class="mcr-cc__btn mcr-cc__btn--save" data-cc="save" hidden><?php echo $t('Enregistrer mes choix', 'Save my choices'); ?></button>
    </div>
  </form>
</dialog>
<style id="mcr-cc-css">
.mcr-cc{position:fixed;inset:auto auto 16px 16px;margin:0;z-index:2147483000;width:min(460px,calc(100vw - 32px));max-height:calc(100dvh - 32px);overflow:auto;padding:0;border:1px solid var(--line,#e4ddce);border-radius:var(--radius,16px);background:#fff;color:var(--ink,#18231d);box-shadow:0 18px 48px -18px rgb(16 40 30/.45);font:15px/1.5 var(--font-body,system-ui,sans-serif)}
.mcr-cc[open]{display:block;animation:mcr-cc-in .35s cubic-bezier(.2,.8,.2,1)}
@keyframes mcr-cc-in{from{opacity:0;transform:translateY(16px)}}
@media (prefers-reduced-motion:reduce){.mcr-cc[open]{animation:none}}
.mcr-cc__in{padding:20px 20px 16px}
.mcr-cc__title{outline:0;margin:0 0 6px;font:700 17px/1.3 var(--font-head,inherit)}
.mcr-cc__text{margin:0 0 14px;color:var(--muted,#5d6963);font-size:14px}
.mcr-cc__text a{color:var(--brand,#1f5c3d);text-decoration:underline}
.mcr-cc__more{display:grid;gap:10px;margin:0 0 14px}
.mcr-cc__more[hidden]{display:none}
.mcr-cc__opt{display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--line,#e4ddce);border-radius:12px;font-size:14px;cursor:pointer}
.mcr-cc__opt input{width:18px;height:18px;margin:2px 0 0;flex:none;accent-color:var(--brand,#1f5c3d)}
.mcr-cc__opt small{display:block;color:var(--muted,#5d6963);font-size:13px;margin-top:2px}
.mcr-cc__btns{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.mcr-cc__btn{min-height:44px;padding:10px 14px;border:2px solid var(--brand,#1f5c3d);border-radius:999px;background:var(--brand,#1f5c3d);color:#fff;font:600 15px/1.2 inherit;cursor:pointer}
.mcr-cc__btn:hover{filter:brightness(1.08)}
.mcr-cc__btn--save{grid-column:1/-1}
.mcr-cc__btn[hidden],.mcr-cc__link[hidden]{display:none}
.mcr-cc__link{grid-column:1/-1;justify-self:center;min-height:36px;padding:4px 8px;border:0;background:none;color:var(--brand,#1f5c3d);font:600 14px/1.2 inherit;text-decoration:underline;cursor:pointer}
.mcr-cc :focus-visible:not(.mcr-cc__title){outline:3px solid var(--gold,#e6b74f);outline-offset:2px}
@media (max-width:520px){.mcr-cc{inset:auto 8px 8px 8px;width:auto}}
</style>
<script id="mcr-cc-js">
(function () {
  var d = document.getElementById('mcr-cc');
  if (!d) return;
  var V = +d.getAttribute('data-v'), NAME = 'mcr_consent', AGE = 15552000; // 6 months
  var more = d.querySelector('[data-cc-more]'), box = d.querySelector('[data-cc-cat="marketing"]');
  var btn = function (k) { return d.querySelector('[data-cc="' + k + '"]'); };
  function read() {
    var m = document.cookie.match(/(?:^|; )mcr_consent=v(\d+)\.([a-z,]*)\.(\d+)/);
    return m && +m[1] === V ? m[2].split(',').filter(Boolean) : null;
  }
  function apply(cats) {
    var on = cats.indexOf('marketing') > -1, oa = window.wc_order_attribution;
    if (oa && typeof oa.setOrderTracking === 'function') { try { oa.setOrderTracking(on); } catch (e) {} }
    if (!on) { // also clear any measurement cookie left from before
      ['sbjs_migrations', 'sbjs_current_add', 'sbjs_first_add', 'sbjs_current', 'sbjs_first', 'sbjs_udata', 'sbjs_session'].forEach(function (n) {
        document.cookie = n + '=; path=/; max-age=0'; document.cookie = n + '=; path=/; max-age=0; domain=.' + location.hostname.replace(/^www\./, '');
      });
    }
    window.mcrConsent.cats = cats;
    try { document.dispatchEvent(new CustomEvent('mcr:consent', { detail: { categories: cats } })); } catch (e) {}
  }
  function save(cats) {
    document.cookie = NAME + '=v' + V + '.' + cats.join(',') + '.' + Math.floor(Date.now() / 1000) + '; path=/; max-age=' + AGE + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    apply(cats);
    d.close();
  }
  function showMore(on) {
    more.hidden = !on; btn('more').hidden = on; btn('save').hidden = !on;
    btn('more').setAttribute('aria-expanded', String(on));
  }
  function open(withMore) {
    var cur = read() || [];
    box.checked = cur.indexOf('marketing') > -1;
    showMore(!!withMore);
    if (!d.open) d.show(); // not modal: the page stays usable; other pop-ups wait while it is open
    (withMore ? box : d.querySelector('#mcr-cc-title')).focus({ preventScroll: true });
  }
  window.mcrConsent = { cats: [], has: function (c) { return (read() || []).indexOf(c) > -1; }, open: function () { open(true); } };
  d.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cc]');
    if (!b) return;
    var k = b.getAttribute('data-cc');
    if (k === 'all') save(['marketing']);
    else if (k === 'none') save([]);
    else if (k === 'more') showMore(true);
    else if (k === 'save') save(box.checked ? ['marketing'] : []);
  });
  d.addEventListener('cancel', function (e) { if (!read()) e.preventDefault(); }); // Esc does not dismiss before a choice
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-mcr-consent-open], a[href$="#temoins"], a[href$="#cookies"]');
    if (a) { e.preventDefault(); open(true); }
  });
  var cur = read();
  var start = function () { if (cur) apply(cur); else { apply([]); open(false); } };
  if (document.readyState === 'complete') start(); else window.addEventListener('load', start, { once: true });
})();
</script>
    <?php
}, 5);
