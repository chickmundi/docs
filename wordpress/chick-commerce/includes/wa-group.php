<?php
/**
 * "Nouveaux arrivages sur WhatsApp": a small window inviting visitors to receive news about new
 * arrivals. Two ways, chosen in Chick Commerce > WhatsApp :
 *  - "liste de diffusion" (default): the store sends broadcasts from WhatsApp Business. A broadcast
 *    only reaches people who saved the store's number in their contacts, so after giving their
 *    number the visitor gets two steps: save our number (contact card) and send "INSCRIPTION"
 *    on WhatsApp (the store sees the request and saves the person in turn);
 *  - "groupe": the visitor opens the group's invite link. It appears on any page, at a random moment, only after the homepage promotions
 * pop-up (or after a few pages if the visitor never saw it). Visitors are told plainly that
 * messages come only once in a while.
 *
 * Once a number has been given, the visitor is never asked again (cookie + browser storage,
 * and an account flag for logged-in customers). "Plus tard" hides it for 3 days.
 * Numbers are kept in {prefix}chk_wa_group with the date of consent; list, export and the group
 * link are in Chick Commerce > WhatsApp.
 */
defined('ABSPATH') || exit;

const CHK_WAG_DB = 1;
const CHK_WAG_COOKIE = 'chk_wag';

function chk_wag_table(): string
{
    global $wpdb;
    return $wpdb->prefix . 'chk_wa_group';
}

add_action('init', function () {
    if ((int) get_option('chk_wag_db') >= CHK_WAG_DB) {
        return;
    }
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . chk_wag_table() . ' (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  phone varchar(20) NOT NULL,
  name varchar(120) NOT NULL DEFAULT \'\',
  lang varchar(5) NOT NULL DEFAULT \'fr\',
  user_id bigint unsigned NOT NULL DEFAULT 0,
  page varchar(255) NOT NULL DEFAULT \'\',
  consent_at datetime NOT NULL,
  added_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY phone (phone)
) ' . $wpdb->get_charset_collate() . ';');
    update_option('chk_wag_db', CHK_WAG_DB);
});

function chk_wag_settings(): array
{
    return wp_parse_args((array) get_option('chk_wag_settings', []), ['on' => true, 'link' => '', 'mode' => 'list']);
}

/** Broadcast-list mode (no group invite link)? */
function chk_wag_is_list(): bool
{
    $s = chk_wag_settings();
    return $s['mode'] !== 'group' || $s['link'] === '';
}

/** The store's WhatsApp number, digits only ('' outside Canada). */
function chk_wag_store_digits(): string
{
    return preg_replace('/\D+/', '', (string) chk_setting('store', 'whatsapp'));
}

/** wa.me link with the "INSCRIPTION" message ready to send. */
function chk_wag_signup_link(bool $en): string
{
    $d = chk_wag_store_digits();
    return $d === '' ? '' : 'https://wa.me/' . $d . '?text=' . rawurlencode($en ? 'SIGN UP – New arrivals' : 'INSCRIPTION – Nouveaux arrivages');
}

/**
 * The two steps that make broadcasts reach the customer: save our number, send INSCRIPTION.
 * Shared by the sign-up window and the welcome wheel.
 */
function chk_wag_steps_html(bool $en): string
{
    $vcf = WC_AJAX::get_endpoint('chk_wa_vcard');
    $wa = chk_wag_signup_link($en);
    if ($wa === '') {
        return '';
    }
    $ic = fn($n, $z = 18) => function_exists('chk_icon') ? chk_icon($n, $z) : '';
    static $css = false;
    $out = '';
    if (!$css) {
        $css = true;
        $out .= '<style>.wsteps{margin:14px 0 6px;padding:14px;border-radius:14px;background:#effaf3;border:1px solid #bfe8cd;text-align:left}.wsteps__t{margin:0 0 4px;font-weight:700;color:#0f3324}.wsteps__why{margin:0 0 10px;font-size:13px;color:#46564e}.wsteps ol{list-style:none;margin:0;padding:0;display:grid;gap:8px}.wsteps li{display:grid;grid-template-columns:28px 1fr;gap:10px;align-items:center}.wsteps__n{width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:#1fa855;color:#fff;font-weight:700;font-size:14px}.wsteps .btn{width:100%;justify-content:center;font-size:15px;line-height:1.2;padding:11px 14px;min-height:46px;white-space:normal;text-align:center}.wsteps .wsteps__save{background:#fff!important;color:#0f3324!important;border:2px solid #1fa855!important}.wsteps .wsteps__save:hover{background:#e3f6ea!important}.wsteps .btn{display:flex;align-items:center;gap:8px}.wsteps li.is-done .wsteps__n{background:#0f3324}.wsteps li.is-done .wsteps__n::after{content:"✓"}.wsteps li.is-done .wsteps__n span{display:none}</style>';
        $out .= '<script>document.addEventListener("click",function(e){var a=e.target.closest("[data-wstep]");if(a){var li=a.closest("li");if(li)li.classList.add("is-done");}});</script>';
    }
    $out .= '<div class="wsteps"><p class="wsteps__t">' . esc_html($en ? 'Two quick steps to receive our messages' : 'Deux petites étapes pour recevoir nos messages') . '</p>'
        . '<p class="wsteps__why">' . esc_html($en ? 'We send our news by WhatsApp broadcast: it only reaches people who have saved our number.' : 'Nous envoyons nos nouvelles par liste de diffusion WhatsApp : elles n’arrivent qu’aux personnes qui ont enregistré notre numéro.') . '</p><ol>'
        . '<li><span class="wsteps__n"><span>1</span></span><a class="btn wsteps__save" data-wstep href="' . esc_url($vcf) . '">' . $ic('user') . ' ' . esc_html($en ? 'Save our number' : 'Enregistrer notre numéro') . '</a></li>'
        . '<li><span class="wsteps__n"><span>2</span></span><a class="btn btn--wa" data-wstep href="' . esc_url($wa) . '" target="_blank" rel="noopener">' . $ic('whatsapp') . ' ' . esc_html($en ? 'Send “SIGN UP”' : 'Envoyer « INSCRIPTION »') . '</a></li>'
        . '</ol></div>';
    return $out;
}

// Contact card of the store (opens "Add contact" on phones).
add_action('wc_ajax_chk_wa_vcard', function () {
    $d = chk_wag_store_digits();
    if ($d === '') {
        status_header(404);
        exit;
    }
    $name = chk_store_name();
    $esc = fn($v) => str_replace([',', ';'], ['\\,', '\\;'], $v);
    $lines = ['BEGIN:VCARD', 'VERSION:3.0', 'N:' . $esc($name) . ';;;;', 'FN:' . $esc($name), 'ORG:' . $esc($name),
        'TEL;TYPE=CELL,VOICE:+' . $d, 'URL:' . home_url('/'), 'NOTE:WhatsApp – nouveaux arrivages / new arrivals', 'END:VCARD'];
    nocache_headers();
    header('Content-Type: text/vcard; charset=utf-8');
    header('Content-Disposition: inline; filename="' . sanitize_title(chk_store_name() ?: 'contact') . '.vcf"');
    echo implode("\r\n", $lines) . "\r\n"; // phpcs:ignore
    exit;
});

/** Has this visitor already given a number? */
function chk_wag_joined(): bool
{
    if (!empty($_COOKIE[CHK_WAG_COOKIE])) {
        return true;
    }
    return is_user_logged_in() && get_user_meta(get_current_user_id(), '_chk_wa_group', true);
}

// ---------------------------------------------------------------- Saving a number

add_action('wc_ajax_chk_wa_join', function () {
    // phpcs:disable WordPress.Security.NonceVerification -- public form: honeypot, consent box and rate limit.
    $en = ($_POST['lang'] ?? '') === 'en';
    if (!chk_wag_settings()['on'] || !empty($_POST['website'])) {
        wp_send_json_error(['message' => 'off'], 400);
    }
    $ip = preg_replace('/[^0-9a-f:.]/i', '', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $key = 'chk_wag_' . md5($ip);
    $n = (int) get_transient($key);
    if ($n >= 6) {
        wp_send_json_error(['message' => $en ? 'Too many attempts, please try again later.' : 'Trop d’essais, réessayez plus tard.'], 429);
    }
    set_transient($key, $n + 1, 30 * MINUTE_IN_SECONDS);
    $phone = chk_wag_phone((string) wp_unslash($_POST['phone'] ?? ''));
    if ($phone === '') {
        wp_send_json_error(['message' => $en ? 'Please enter a valid WhatsApp number, e.g. ' . chk_phone_example() . '.' : 'Entrez un numéro WhatsApp valide, par ex. ' . chk_phone_example() . '.'], 400);
    }
    if (!chk_phone_canadian($phone)) {
        wp_send_json_error(['message' => $en ? 'Only Canadian phone numbers are accepted (+1, e.g. ' . chk_phone_example() . ').' : 'Seuls les numéros canadiens sont acceptés (indicatif +1, par ex. ' . chk_phone_example() . ').'], 400);
    }
    if (empty($_POST['consent'])) {
        wp_send_json_error(['message' => $en ? 'Please tick the box to agree to receive our messages.' : 'Cochez la case pour accepter de recevoir nos messages.'], 400);
    }
    global $wpdb;
    $name = mb_substr(sanitize_text_field(wp_unslash($_POST['name'] ?? '')), 0, 120);
    $page = mb_substr(esc_url_raw(wp_unslash($_POST['page'] ?? '')), 0, 255);
    $wpdb->query($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        'INSERT INTO ' . chk_wag_table() . ' (phone, name, lang, user_id, page, consent_at) VALUES (%s, %s, %s, %d, %s, %s)
         ON DUPLICATE KEY UPDATE name = IF(VALUES(name) <> \'\', VALUES(name), name), consent_at = VALUES(consent_at)',
        $phone, $name, $en ? 'en' : 'fr', get_current_user_id(), $page, gmdate('Y-m-d H:i:s')
    ));
    if (is_user_logged_in()) {
        update_user_meta(get_current_user_id(), '_chk_wa_group', $phone);
    }
    setcookie(CHK_WAG_COOKIE, '1', ['expires' => time() + 2 * YEAR_IN_SECONDS, 'path' => COOKIEPATH ?: '/', 'secure' => is_ssl(), 'httponly' => false, 'samesite' => 'Lax']);
    wp_send_json_success(['link' => chk_wag_is_list() ? '' : (string) chk_wag_settings()['link']]);
    // phpcs:enable
});

// ---------------------------------------------------------------- The window (every page except cart, checkout, account)

add_action('wp_footer', function () {
    if (is_admin() || !chk_wa_allowed() || !chk_wag_settings()['on'] || chk_wag_joined() || (function_exists('chk_rw_wheel_on') && chk_rw_wheel_on()) // the welcome wheel asks for the number instead
        || (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page()))) {
        return;
    }
    $en = chk_is_en();
    $ic = fn($n, $s = 20) => function_exists('chk_icon') ? chk_icon($n, $s) : '';
    $list = chk_wag_is_list();
    ?>
<dialog class="wag" id="wa-group" aria-labelledby="wag-h" data-wa-group data-lang="<?php echo $en ? 'en' : 'fr'; ?>" data-ajax="<?php echo esc_url(WC_AJAX::get_endpoint('chk_wa_join')); ?>">
  <button type="button" class="wag__x" data-wag-later aria-label="<?php echo esc_attr($en ? 'Close' : 'Fermer'); ?>">×</button>
  <div class="wag__top" aria-hidden="true">
    <span class="wag__ring"></span><span class="wag__ring wag__ring--2"></span>
    <span class="wag__logo"><?php echo $ic('whatsapp', 34); // phpcs:ignore ?></span>
    <span class="wag__bubble wag__bubble--a"><?php echo esc_html($en ? 'New arrivals!' : 'Nouveaux arrivages !'); ?></span>
    <span class="wag__bubble wag__bubble--b"><?php echo esc_html($en ? 'Fresh stock in store' : 'Du frais en magasin'); ?></span>
  </div>
  <div class="wag__body" data-wag-step="form">
    <h2 id="wag-h" tabindex="-1" autofocus><?php echo esc_html($list ? ($en ? 'Get our new arrivals on WhatsApp' : 'Recevez nos arrivages sur WhatsApp') : ($en ? 'Join our WhatsApp group' : 'Rejoignez notre groupe WhatsApp')); ?></h2>
    <p class="wag__lead"><?php echo esc_html($en ? 'Be the first to know when new products arrive in store, plus our best deals.' : 'Soyez les premiers informés de l’arrivée de nouveaux produits en magasin, et de nos meilleures promotions.'); ?></p>
    <p class="wag__promise"><?php echo $ic('circle-check', 18); // phpcs:ignore ?> <span><?php echo esc_html($en ? 'No daily messages: we only write once in a while, when there is something new. ' . ($list ? 'Reply STOP at any time to stop.' : 'You can leave the group at any time.') : 'Pas de messages tous les jours : nous écrivons seulement de temps en temps, quand il y a du nouveau. ' . ($list ? 'Répondez STOP à tout moment pour arrêter.' : 'Vous pouvez quitter le groupe à tout moment.')); ?></span></p>
    <form class="wag__form" novalidate>
      <div class="wag__row">
      <label class="wag__field"><span><?php echo esc_html($en ? 'WhatsApp number' : 'Numéro WhatsApp'); ?></span>
        <input type="tel" name="phone" inputmode="tel" autocomplete="tel" placeholder="<?php echo esc_attr(chk_phone_example()); ?>" required></label>
      <label class="wag__field"><span><?php echo esc_html($en ? 'First name' : 'Prénom'); ?></span>
        <input type="text" name="name" autocomplete="given-name" maxlength="120"></label>
      </div>
      <label class="wag__check"><input type="checkbox" name="consent" value="1" required> <span><?php echo esc_html(sprintf($en ? 'I agree to receive WhatsApp messages from %s.' : 'J’accepte de recevoir des messages WhatsApp de %s.', chk_store_name())); ?></span></label>
      <input type="text" name="website" tabindex="-1" autocomplete="off" class="wag__hp" aria-hidden="true">
      <p class="wag__err" role="alert" hidden></p>
      <button type="submit" class="btn btn--wa btn--block"><?php echo $ic('whatsapp', 18); // phpcs:ignore ?> <?php echo esc_html($list ? ($en ? 'Sign me up' : 'Je m’inscris') : ($en ? 'Join the group' : 'Rejoindre le groupe')); ?></button>
      <button type="button" class="wag__later" data-wag-later><?php echo esc_html($en ? 'Maybe later' : 'Plus tard'); ?></button>
    </form>
  </div>
  <div class="wag__body wag__done" data-wag-step="done" hidden>
    <span class="wag__tick" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="3"/><path d="M15 27l7 7 15-16" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
    <h2><?php echo esc_html($en ? 'Thank you!' : 'Merci !'); ?></h2>
    <p data-wag-msg-link hidden><?php echo esc_html($en ? 'Tap below to open the group in WhatsApp.' : 'Touchez le bouton ci-dessous pour ouvrir le groupe dans WhatsApp.'); ?></p>
    <?php if ($list) : ?>
    <p><?php echo esc_html($en ? 'You are on our list. One last thing:' : 'Vous êtes sur notre liste. Une dernière chose :'); ?></p>
    <?php echo chk_wag_steps_html($en); // phpcs:ignore ?>
    <?php else : ?>
    <p data-wag-msg-wait hidden><?php echo esc_html($en ? 'We will add you to the group very soon. See you on WhatsApp!' : 'Nous vous ajouterons au groupe très bientôt. À bientôt sur WhatsApp !'); ?></p>
    <?php endif; ?>
    <a class="btn btn--wa btn--block" data-wag-link href="#" target="_blank" rel="noopener" hidden><?php echo $ic('whatsapp', 18); // phpcs:ignore ?> <?php echo esc_html($en ? 'Open the WhatsApp group' : 'Ouvrir le groupe WhatsApp'); ?></a>
    <button type="button" class="wag__later" data-wag-close><?php echo esc_html($en ? 'Close' : 'Fermer'); ?></button>
  </div>
</dialog>
<script id="chk-wa-group-js">
(function () {
  var d = document.getElementById('wa-group');
  if (!d || typeof d.showModal !== 'function') return;
  var now = Math.floor(Date.now() / 1000);
  var ck = function (n) { var m = document.cookie.match('(?:^|; )' + n + '=([^;]*)'); return m ? decodeURIComponent(m[1]) : ''; };
  var setCk = function (n, v, s) { document.cookie = n + '=' + v + '; path=/; max-age=' + s + '; SameSite=Lax'; };
  var ls = function (k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } };
  if (ck('chk_wag') || ls('chk_wag') || ck('chk_wag_later')) return; // joined, or "later" in the last 3 days
  // Pages seen in this visit
  var pages = 0; try { pages = +(sessionStorage.getItem('chk_pages') || 0) + 1; sessionStorage.setItem('chk_pages', pages); } catch (e) {}
  // Only after the promotions pop-up was shown (at least a minute ago), or after a few pages without it.
  var promoAt = +ck('chk_pp_seen') || 0;
  var eligible = (promoAt && now - promoAt > 60) || pages >= 3;
  if (!eligible || Math.random() > 0.45) return; // at random: not on every page
  var later = function () { setCk('chk_wag_later', '1', 3 * 86400); if (d.open) d.close(); };
  d.addEventListener('click', function (e) {
    if (e.target === d || e.target.closest('[data-wag-later]')) { e.preventDefault(); later(); }
    if (e.target.closest('[data-wag-close]')) d.close();
  });
  d.addEventListener('cancel', function () { setCk('chk_wag_later', '1', 3 * 86400); });
  var show = function (tries) {
    if (document.querySelector('dialog[open]') || document.hidden) { if (tries < 4) setTimeout(function () { show(tries + 1); }, 15000); return; }
    d.showModal();
  };
  setTimeout(function () { show(0); }, (12 + Math.floor(Math.random() * 25)) * 1000);
  var f = d.querySelector('form'), err = d.querySelector('.wag__err'), btn = f.querySelector('[type=submit]');
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    err.hidden = true; btn.disabled = true;
    var body = new URLSearchParams(new FormData(f));
    body.append('lang', d.getAttribute('data-lang'));
    body.append('page', location.href);
    if (!f.consent.checked) body.delete('consent');
    fetch(d.getAttribute('data-ajax'), { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        btn.disabled = false;
        if (!r || !r.success) { err.textContent = (r && r.data && r.data.message) || 'Erreur'; err.hidden = false; return; }
        setCk('chk_wag', '1', 2 * 365 * 86400); ls('chk_wag', '1');
        d.querySelector('[data-wag-step=form]').hidden = true;
        d.querySelector('[data-wag-step=done]').hidden = false;
        var a = d.querySelector('[data-wag-link]');
        var wait = d.querySelector('[data-wag-msg-wait]');
        if (r.data.link) { a.href = r.data.link; a.hidden = false; d.querySelector('[data-wag-msg-link]').hidden = false; }
        else if (wait) wait.hidden = false;
      })
      .catch(function () { btn.disabled = false; err.textContent = (d.getAttribute('data-lang') === 'en' ? 'Network error, please try again.' : 'Erreur réseau, réessayez.'); err.hidden = false; });
  });
})();
</script>
    <?php
}, 0); // before the theme's icon sprite (wp_footer priority 1)

// ---------------------------------------------------------------- Admin: Chick Commerce > Groupe WhatsApp

add_action('admin_menu', function () {
    add_submenu_page('chk', 'WhatsApp : nouveaux arrivages', 'WhatsApp arrivages', 'manage_woocommerce', 'chk-wa-group', 'chk_render_wag_page');
}, 30);

add_action('admin_post_chk_wag', function () {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('', 403);
    }
    check_admin_referer('chk_wag');
    global $wpdb;
    $do = sanitize_key($_POST['do'] ?? ''); // phpcs:ignore WordPress.Security.NonceVerification
    if ($do === 'settings') {
        $link = esc_url_raw(trim((string) wp_unslash($_POST['link'] ?? '')));
        if ($link !== '' && !preg_match('#^https://(chat\.whatsapp\.com|wa\.me|whatsapp\.com)/#', $link)) {
            $link = '';
        }
        $mode = ($_POST['mode'] ?? '') === 'group' ? 'group' : 'list'; // phpcs:ignore WordPress.Security.NonceVerification
        update_option('chk_wag_settings', ['on' => !empty($_POST['on']), 'link' => $link, 'mode' => $mode], false);
    } elseif ($do === 'added' || $do === 'delete') {
        $id = absint($_POST['id'] ?? 0);
        if ($do === 'added') {
            $wpdb->update(chk_wag_table(), ['added_at' => gmdate('Y-m-d H:i:s')], ['id' => $id]); // phpcs:ignore
        } else {
            $wpdb->delete(chk_wag_table(), ['id' => $id]); // phpcs:ignore
        }
    } elseif ($do === 'gcsv') {
        // Google Contacts import: synced to the store's phone, so the numbers can be picked in WhatsApp Business.
        $rows = $wpdb->get_results('SELECT phone, name FROM ' . chk_wag_table() . ' ORDER BY id ASC', ARRAY_A); // phpcs:ignore
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=contacts-google-arrivages-' . gmdate('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['First Name', 'Last Name', 'Phone 1 - Label', 'Phone 1 - Value', 'Labels']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['name'] !== '' ? $r['name'] : 'Client', 'CHK', 'Mobile', '+' . $r['phone'], 'CHK Arrivages ::: * myContacts']);
        }
        exit;
    } elseif ($do === 'csv') {
        $rows = $wpdb->get_results('SELECT phone, name, lang, consent_at, added_at FROM ' . chk_wag_table() . ' ORDER BY id DESC', ARRAY_A); // phpcs:ignore
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=whatsapp-arrivages-' . gmdate('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Numéro', 'Prénom', 'Langue', 'Consentement (UTC)', 'Ajouté à la liste (UTC)']);
        foreach ($rows as $r) {
            fputcsv($out, ['+' . $r['phone'], $r['name'], $r['lang'], $r['consent_at'], (string) $r['added_at']]);
        }
        exit;
    }
    wp_safe_redirect(admin_url('admin.php?page=chk-wa-group&saved=1'));
    exit;
});

function chk_render_wag_page(): void
{
    global $wpdb;
    $s = chk_wag_settings();
    $rows = $wpdb->get_results('SELECT * FROM ' . chk_wag_table() . ' ORDER BY id DESC LIMIT 500'); // phpcs:ignore
    $list = chk_wag_is_list();
    // Broadcast lists hold 256 people: number them in the order they were added.
    $added = $wpdb->get_col('SELECT id FROM ' . chk_wag_table() . ' WHERE added_at IS NOT NULL ORDER BY added_at ASC, id ASC'); // phpcs:ignore
    $batch = array_flip(array_map('intval', $added));
    $next = intdiv(count($added), 256) + 1;
    $room = 256 - count($added) % 256;
    $total = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . chk_wag_table()); // phpcs:ignore
    $waiting = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . chk_wag_table() . ' WHERE added_at IS NULL'); // phpcs:ignore
    $form = function (string $do, array $fields = []) {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">';
        wp_nonce_field('chk_wag');
        echo '<input type="hidden" name="action" value="chk_wag"><input type="hidden" name="do" value="' . esc_attr($do) . '">';
        foreach ($fields as $k => $v) {
            echo '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr($v) . '">';
        }
    };
    ?>
<div class="wrap">
  <h1>WhatsApp « Nouveaux arrivages »</h1>
  <?php if (isset($_GET['saved'])) : // phpcs:ignore ?><div class="notice notice-success is-dismissible"><p>Enregistré.</p></div><?php endif; ?>
  <p>Les visiteurs qui donnent leur numéro (avec leur accord) apparaissent ici. La fenêtre s’affiche au hasard sur le site, après la fenêtre des promotions, et n’est plus jamais proposée à quelqu’un qui a déjà donné son numéro.</p>
  <p><strong><?php echo (int) $total; ?></strong> numéro(s), dont <strong><?php echo (int) $waiting; ?></strong> à ajouter <?php echo $list ? 'à une liste de diffusion' : 'au groupe'; ?>.</p>
  <?php if ($list) : ?>
  <div class="notice notice-info inline"><p><strong>Comment envoyer vos nouvelles (WhatsApp Business, téléphone du magasin)</strong></p><ol>
    <li>Quand un client s’inscrit, il enregistre votre numéro et vous envoie « INSCRIPTION ». <strong>Enregistrez-le aussi dans vos contacts</strong> depuis cette conversation (ou importez tous les numéros d’un coup avec « Exporter pour Google Contacts », puis synchronisez le téléphone).</li>
    <li>Dans WhatsApp Business : ⋮ (ou « Discussions » sur iPhone) → <strong>Nouvelle diffusion</strong> → cochez les contacts → ✓. Une liste contient au plus 256 personnes : créez « Arrivages 1 », « Arrivages 2 »…</li>
    <li>Cliquez « Marquer comme ajouté » ici : la colonne vous dit dans quelle liste mettre chaque numéro.</li>
    <li>Envoyez votre message à la liste : chaque client le reçoit en privé, et seuls ceux qui ont enregistré votre numéro le reçoivent. Retirez de la liste toute personne qui répond STOP.</li>
  </ol><p>Prochains ajouts : <strong>liste « Arrivages <?php echo (int) $next; ?> »</strong> (encore <?php echo (int) $room; ?> place(s)).</p></div>
  <?php endif; ?>

  <h2>Réglages</h2>
  <?php $form('settings'); ?>
    <table class="form-table" role="presentation">
      <tr><th scope="row">Afficher la fenêtre</th><td><label><input type="checkbox" name="on" value="1" <?php checked($s['on']); ?>> Oui, inviter les visiteurs à recevoir nos arrivages</label></td></tr>
      <tr><th scope="row">Comment vous écrivez aux clients</th><td>
        <label><input type="radio" name="mode" value="list" <?php checked($s['mode'] !== 'group'); ?>> Liste de diffusion (WhatsApp Business)</label><br>
        <label><input type="radio" name="mode" value="group" <?php checked($s['mode'] === 'group'); ?>> Groupe WhatsApp avec lien d’invitation</label>
      </td></tr>
      <tr><th scope="row"><label for="wag-link">Lien d’invitation du groupe (mode groupe seulement)</label></th><td>
        <input id="wag-link" type="url" name="link" class="regular-text" value="<?php echo esc_attr($s['link']); ?>" placeholder="https://chat.whatsapp.com/…">
        <p class="description">Dans WhatsApp : ouvrez le groupe, touchez son nom, puis « Inviter via un lien », et copiez le lien ici.<br>Avec un lien, le client rejoint le groupe lui-même. Sans lien, le numéro est enregistré ici et vous l’ajoutez vous-même.<br>Astuce : réglez le groupe pour que seuls les administrateurs puissent écrire (« Paramètres du groupe »), pour que les membres ne reçoivent que vos annonces.</p>
      </td></tr>
    </table>
    <?php submit_button('Enregistrer'); ?>
  </form>

  <h2>Numéros reçus <?php $form('csv'); ?><button class="button">Exporter (CSV)</button></form> <?php $form('gcsv'); ?><button class="button">Exporter pour Google Contacts</button></form></h2>
  <table class="widefat striped">
    <thead><tr><th>Numéro</th><th>Prénom</th><th>Langue</th><th>Date</th><th><?php echo $list ? 'Liste de diffusion' : 'Groupe'; ?></th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows) : ?><tr><td colspan="6">Aucun numéro pour l’instant.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r) : ?>
      <tr>
        <td><a href="<?php echo esc_url('https://wa.me/' . $r->phone); ?>" target="_blank" rel="noopener"><?php echo esc_html(chk_wag_pretty($r->phone)); ?></a></td>
        <td><?php echo esc_html($r->name); ?></td>
        <td><?php echo esc_html(strtoupper($r->lang)); ?></td>
        <td><?php echo esc_html(wp_date('j M Y H:i', strtotime($r->consent_at . ' UTC'), function_exists('chk_store_tz') ? chk_store_tz() : null)); ?></td>
        <td><?php if ($r->added_at) : ?><?php echo $list && isset($batch[(int) $r->id]) ? 'Ajouté · Arrivages ' . (int) (intdiv($batch[(int) $r->id], 256) + 1) : 'Ajouté'; ?><?php else : $form('added', ['id' => $r->id]); ?><button class="button button-small">Marquer comme ajouté</button></form><?php endif; ?></td>
        <td><?php $form('delete', ['id' => $r->id]); ?><button class="button-link button-link-delete" onclick="return confirm('Supprimer ce numéro ?')">Supprimer</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
    <?php
}
