<?php
/**
 * Chick Commerce > Promotions: campaigns (percent, quantity deal, kit), "promo de la semaine",
 * and the promo flyer for WhatsApp / Facebook / Instagram.
 */
defined('ABSPATH') || exit;

add_action('admin_menu', function () {
    add_submenu_page('chk', 'Promotions', 'Promotions', 'chk_manage_promos', 'chk-promos', 'chk_render_promos_page');
}, 22);

add_action('admin_enqueue_scripts', function ($hook) {
    if (!str_contains((string) $hook, 'chk-promos')) {
        return;
    }
    wp_enqueue_script('wc-enhanced-select');
    wp_enqueue_style('woocommerce_admin_styles');
});

/** Admin page address, with extra arguments. */
function chk_promos_admin_url(array $args = []): string
{
    return add_query_arg($args, admin_url('admin.php?page=chk-promos'));
}

add_action('admin_post_chk_promo_save', function () {
    if (!current_user_can('chk_manage_promos')) {
        wp_die('Accès refusé');
    }
    check_admin_referer('chk_promo_save');
    $in = wp_unslash($_POST);
    $res = chk_promo_upsert($in);
    if (is_wp_error($res)) {
        $e = $res->get_error_data();
        set_transient('chk_promo_notice', ['error', $res->get_error_message(), $e['c'] + ['id' => $e['id']]], 120);
        wp_safe_redirect(chk_promos_admin_url(['edit' => $e['old'] ? $e['id'] : 'new']));
        exit;
    }
    $saved = chk_promos()[$res] ?? [];
    $type = $saved['type'] ?? 'percent';
    set_transient('chk_promo_notice', ['success', chk_promo_where($saved) === 'store' ? 'Promotion en magasin enregistrée. Les prix du site ne changent pas ; imprimez la feuille de prix pour la caisse.' : ($type === 'percent' ? 'Promotion enregistrée. Les prix sont mis à jour en arrière-plan (quelques secondes à quelques minutes).' : 'Offre enregistrée. Elle s’applique dans le panier pendant ses dates.')], 120);
    wp_safe_redirect(chk_promos_admin_url());
    exit;
});

add_action('admin_post_chk_promo_delete', function () {
    if (!current_user_can('chk_manage_promos')) {
        wp_die('Accès refusé');
    }
    $id = sanitize_key(wp_unslash($_GET['id'] ?? ''));
    check_admin_referer('chk_promo_delete_' . $id);
    if (chk_promo_remove($id)) {
        set_transient('chk_promo_notice', ['success', 'Promotion supprimée. Les prix d’origine sont remis.'], 120);
    }
    wp_safe_redirect(chk_promos_admin_url());
    exit;
});

// Price sheet for the cash register: products, regular price and promo price (in-store campaigns).
add_action('admin_post_chk_promo_print', function () {
    if (!current_user_can('chk_manage_promos')) {
        wp_die('Accès refusé');
    }
    $id = sanitize_key(wp_unslash($_GET['id'] ?? ''));
    check_admin_referer('chk_promo_print_' . $id);
    $c = chk_promos()[$id] ?? null;
    if (!$c) {
        wp_die('Promotion introuvable.');
    }
    $money = fn($v) => html_entity_decode(wp_strip_all_tags(wc_price((float) $v)));
    $ids = ($c['type'] ?? '') === 'bundle' ? array_map('absint', (array) $c['products']) : chk_promo_target_ids($c);
    $rows = [];
    foreach ($ids as $pid) {
        $p = wc_get_product($pid);
        if (!$p) {
            continue;
        }
        $reg = (float) ($p->is_type('variable') ? $p->get_variation_regular_price('min') : $p->get_regular_price('edit'));
        $promo = match ($c['type'] ?? '') {
            'percent', 'fixed' => $reg > 0 ? ($p->is_type('variable') ? 'dès ' : '') . $money(chk_promo_percent_price($p, $c)) : '—',
            'qty' => chk_promo_label($c, false),
            default => '',
        };
        $rows[] = [$p->get_name(), $p->get_sku(), $reg > 0 ? ($p->is_type('variable') ? 'dès ' : '') . $money($reg) : '—', $promo];
    }
    usort($rows, fn($a, $b) => strcoll($a[0], $b[0]));
    [$from, $to] = chk_promo_range($c);
    $tz = chk_store_tz();
    $dates = ($from ? 'Du ' . wp_date('j F Y', $from, $tz) : 'Dès maintenant') . ($to ? ' au ' . wp_date('j F Y', $to, $tz) : ', sans date de fin');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>' . esc_html(chk_promo_title($c, false)) . ' — feuille de prix</title><style>body{font:14px/1.4 system-ui,sans-serif;margin:24px;color:#1d1d1b}h1{margin:0 0 4px;font-size:22px}p{margin:0 0 4px;color:#555}.deal{display:inline-block;margin:8px 0 16px;padding:4px 12px;border:2px solid #174b35;border-radius:99px;font-weight:700;color:#174b35}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:7px 8px;border-bottom:1px solid #ddd}th{font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:#666;border-bottom:2px solid #174b35}td.n{text-align:right;white-space:nowrap}td.p{font-weight:700;color:#174b35}.no{margin-top:16px}@media print{.no{display:none}body{margin:10mm}}</style></head><body>';
    echo '<h1>' . esc_html(chk_promo_title($c, false)) . '</h1><p>' . esc_html($dates) . ' · ' . esc_html(chk_promo_where_label($c, false)) . '</p>';
    echo '<span class="deal">' . esc_html(chk_promo_label($c, false)) . (($c['type'] ?? '') === 'bundle' ? ' pour les ' . count($rows) . ' produits ensemble' : '') . '</span>';
    echo '<table><thead><tr><th>Produit</th><th>Code</th><th class="n">Prix régulier</th>' . (($c['type'] ?? '') === 'bundle' ? '' : '<th class="n">Prix promo</th>') . '</tr></thead><tbody>';
    foreach ($rows as [$n, $sku, $reg, $promo]) {
        echo '<tr><td>' . esc_html($n) . '</td><td>' . esc_html($sku) . '</td><td class="n">' . esc_html($reg) . '</td>' . (($c['type'] ?? '') === 'bundle' ? '' : '<td class="n p">' . esc_html($promo) . '</td>') . '</tr>';
    }
    echo '</tbody></table><p>' . count($rows) . ' produit' . (count($rows) > 1 ? 's' : '') . '</p><p class="no"><button onclick="print()">Imprimer</button></p></body></html>';
    exit;
});

add_action('admin_post_chk_promo_week', function () {
    if (!current_user_can('chk_manage_promos')) {
        wp_die('Accès refusé');
    }
    check_admin_referer('chk_promo_week');
    update_option('chk_promo_week', absint($_POST['week'] ?? 0));
    set_transient('chk_promo_notice', ['success', 'Promo de la semaine enregistrée.'], 120);
    wp_safe_redirect(chk_promos_admin_url());
    exit;
});

/** <option>s of products already chosen (for the search box). */
function chk_promo_product_options(array $ids): string
{
    $out = '';
    foreach ($ids as $id) {
        $p = wc_get_product($id);
        if ($p) {
            $out .= '<option value="' . (int) $id . '" selected>' . esc_html(wp_strip_all_tags($p->get_formatted_name())) . '</option>';
        }
    }
    return $out;
}

function chk_render_promos_page(): void
{
    $notice = get_transient('chk_promo_notice');
    delete_transient('chk_promo_notice');
    $edit = sanitize_key(wp_unslash($_GET['edit'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification
    $all = chk_promos();
    $tab = sanitize_key(wp_unslash($_GET['tab'] ?? 'list')); // phpcs:ignore WordPress.Security.NonceVerification
    echo '<div class="wrap chk-promos"><h1 class="wp-heading-inline">Promotions</h1>';
    if (!$edit && $tab === 'list') {
        echo ' <a class="page-title-action" href="' . esc_url(chk_promos_admin_url(['edit' => 'new'])) . '">Nouvelle promotion</a>';
    }
    echo '<hr class="wp-header-end">';
    if (is_array($notice)) {
        printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr($notice[0]), esc_html($notice[1]));
    }
    echo '<nav class="nav-tab-wrapper">';
    foreach (['list' => 'Promotions et offres', 'flyer' => 'Affiche à partager'] as $k => $label) {
        printf('<a class="nav-tab%s" href="%s">%s</a>', $tab === $k ? ' nav-tab-active' : '', esc_url(chk_promos_admin_url(['tab' => $k])), esc_html($label));
    }
    echo '</nav>';
    if ($tab === 'flyer') {
        chk_render_promo_flyer();
        echo '</div>';
        return;
    }
    if ($edit) {
        $c = ($notice[0] ?? '') === 'error' && !empty($notice[2]) ? $notice[2] : ($all[$edit] ?? ['type' => 'percent', 'percent' => 15, 'qty' => 2, 'banner' => true, 'skip_existing' => true, 'where' => 'both', 'start' => wp_date('Y-m-d', null, chk_store_tz()), 'end' => wp_date('Y-m-d', strtotime('+14 days'), chk_store_tz())]);
        chk_render_promo_form($edit === 'new' ? '' : $edit, $c);
        echo '</div>';
        return;
    }
    $states = ['active' => ['En cours', '#13693a', '#d9f7e3'], 'scheduled' => ['Programmée', '#8a5a00', '#fdf0c8'], 'ended' => ['Terminée', '#555', '#eee']];
    $types = ['percent' => 'Rabais en %', 'fixed' => 'Prix promo', 'qty' => 'Prix par quantité', 'bundle' => 'Kit'];
    echo '<p style="max-width:780px">Créez une promotion en quelques secondes : un rabais en % sur une catégorie ou des produits (les prix changent seuls au début et reviennent seuls à la fin), une offre « 2 pour 5 $ », ou un kit de produits à prix fixe. Choisissez où elle s’applique : en ligne, en magasin ou les deux. Les promotions apparaissent sur la page <a href="' . esc_url(chk_promotions_url()) . '" target="_blank">Promotions</a>, sur l’accueil et sur les fiches produits.</p>';
    echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Promotion</th><th>Type</th><th>Offre</th><th>Ciblage</th><th>Où</th><th>Dates</th><th>État</th><th></th></tr></thead><tbody>';
    if (!$all) {
        echo '<tr><td colspan="8">Aucune promotion pour le moment. <a href="' . esc_url(chk_promos_admin_url(['edit' => 'new'])) . '">Créer la première</a>.</td></tr>';
    }
    uasort($all, fn($a, $b) => ($b['created'] ?? 0) <=> ($a['created'] ?? 0));
    foreach ($all as $id => $c) {
        if (!empty($c['deleted'])) {
            continue;
        }
        $st = $states[chk_promo_state($c)];
        $target = [];
        foreach ((array) $c['cats'] as $cid) {
            $t = get_term($cid, 'product_cat');
            if ($t && !is_wp_error($t)) {
                $target[] = $t->name;
            }
        }
        if ($c['products']) {
            $target[] = count($c['products']) . ' produit' . (count($c['products']) > 1 ? 's' : '');
        }
        $job = $c['job'] ?? null;
        $progress = chk_promo_where($c) === 'store' ? '' : ($job && empty($job['finished']) ? sprintf(' · mise à jour %d/%d', $job['done'], $job['total']) : (($c['type'] === 'percent' && isset($c['applied'])) ? sprintf(' · %d produit%s en promo', $c['applied'], $c['applied'] > 1 ? 's' : '') : ''));
        printf(
            '<tr><td><strong><a href="%s">%s</a></strong>%s</td><td>%s</td><td><strong>%s</strong></td><td>%s</td><td>%s</td><td>%s</td><td><span style="padding:2px 8px;border-radius:99px;background:%s;color:%s;font-weight:600">%s</span><br><small>%s</small></td><td><a href="%s">Modifier</a> · <a href="%s" onclick="return confirm(\'Supprimer cette promotion ?\')" style="color:#b32d2e">Supprimer</a></td></tr>',
            esc_url(chk_promos_admin_url(['edit' => $id])),
            esc_html(chk_promo_title($c, false)),
            !empty($c['banner']) ? '<br><small>Bannière affichée</small>' : '',
            esc_html($types[$c['type']] ?? ''),
            esc_html(chk_promo_label($c, false)),
            esc_html(implode(', ', $target)),
            esc_html(chk_promo_where_label($c, false)) . (chk_promo_where($c) !== 'online' ? '<br><a href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=chk_promo_print&id=' . $id), 'chk_promo_print_' . $id)) . '" target="_blank">Feuille de prix</a>' : ''),
            esc_html(($c['start'] ? wp_date('j M Y', chk_promo_range($c)[0], chk_store_tz()) : 'Dès maintenant') . ' → ' . ($c['end'] ? wp_date('j M Y', chk_promo_range($c)[1], chk_store_tz()) : 'sans fin')),
            esc_attr($st[2]),
            esc_attr($st[1]),
            esc_html($st[0]),
            esc_html(ltrim($progress, ' ·')),
            esc_url(chk_promos_admin_url(['edit' => $id])),
            esc_url(wp_nonce_url(admin_url('admin-post.php?action=chk_promo_delete&id=' . $id), 'chk_promo_delete_' . $id))
        );
    }
    echo '</tbody></table>';

    // Promo de la semaine
    $week = (int) get_option('chk_promo_week', 0);
    $wp = $week ? wc_get_product($week) : null;
    echo '<h2 style="margin-top:32px">Promo de la semaine</h2><p>Un produit mis en vedette en grand sur l’accueil et en haut de la page Promotions. Il ne s’affiche que s’il est vraiment en promotion (ou dans une offre) et en stock.</p>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">';
    wp_nonce_field('chk_promo_week');
    echo '<input type="hidden" name="action" value="chk_promo_week">';
    echo '<select class="wc-product-search" name="week" style="width:420px" data-placeholder="Rechercher un produit…" data-action="woocommerce_json_search_products" data-allow_clear="true">' . ($wp ? chk_promo_product_options([$week]) : '') . '</select>';
    submit_button('Enregistrer', 'secondary', 'submit', false);
    if ($wp) {
        echo $wp->is_on_sale() || chk_product_deals($wp) ? ' <span style="color:#13693a">✓ affichée</span>' : ' <span style="color:#b32d2e">Ce produit n’est pas en promotion : il n’est pas affiché.</span>';
    }
    echo '</form>';
    echo '<script>jQuery(function($){$(document.body).trigger("wc-enhanced-select-init");});</script>';
}

function chk_render_promo_form(string $id, array $c): void
{
    $cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name']);
    $byParent = [];
    foreach ((array) $cats as $t) {
        $byParent[$t->parent][] = $t;
    }
    $opts = '';
    $walk = function ($parent, $depth) use (&$walk, $byParent, $c, &$opts) {
        foreach ($byParent[$parent] ?? [] as $t) {
            if (in_array($t->slug, ['uncategorized', 'non-classe'], true)) {
                continue;
            }
            $opts .= sprintf('<option value="%d"%s>%s%s (%d)</option>', $t->term_id, in_array($t->term_id, (array) ($c['cats'] ?? []), true) ? ' selected' : '', str_repeat('— ', $depth), esc_html($t->name), $t->count);
            $walk($t->term_id, $depth + 1);
        }
    };
    $walk(0, 0);
    $type = $c['type'] ?? 'percent';
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="chk-promo-form" style="max-width:820px">
      <?php wp_nonce_field('chk_promo_save'); ?>
      <input type="hidden" name="action" value="chk_promo_save"><input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
      <h2><?php echo $id ? 'Modifier la promotion' : 'Nouvelle promotion'; ?></h2>
      <table class="form-table" role="presentation">
        <tr><th>Type d’offre</th><td>
          <?php foreach (['percent' => ['Rabais en %', 'ex. -15 % sur les crochets. Les prix changent sur tout le site.'], 'fixed' => ['Prix promo', 'ex. Huile de palme 2 L à 15,99 $ : choisissez un ou plusieurs produits et tapez leur prix promo.'], 'qty' => ['Prix par quantité', 'ex. 2 pour 5 $. Appliqué au panier.'], 'bundle' => ['Kit', 'ex. Kit fufu à 24,99 $ (plusieurs produits ensemble). Appliqué au panier.']] as $k => [$l, $h]) : ?>
            <label style="display:block;margin-bottom:6px"><input type="radio" name="type" value="<?php echo esc_attr($k); ?>" <?php checked($type, $k); ?>> <strong><?php echo esc_html($l); ?></strong> <span class="description"><?php echo esc_html($h); ?></span></label>
          <?php endforeach; ?>
        </td></tr>
        <tr><th>Où</th><td>
          <?php $where = chk_promo_where($c); foreach (['both' => ['En ligne et en magasin', 'Le même rabais sur le site et à la caisse.'], 'online' => ['En ligne seulement', 'Seulement pour les commandes sur le site.'], 'store' => ['En magasin seulement', 'Les prix du site ne changent pas. La promo est affichée « En magasin seulement » et une feuille de prix est prête pour la caisse.']] as $k => [$l, $h]) : ?>
            <label style="display:block;margin-bottom:6px"><input type="radio" name="where" value="<?php echo esc_attr($k); ?>" <?php checked($where, $k); ?>> <strong><?php echo esc_html($l); ?></strong> <span class="description"><?php echo esc_html($h); ?></span></label>
          <?php endforeach; ?>
        </td></tr>
        <tr><th><label for="t_fr">Nom</label></th><td><input id="t_fr" class="regular-text" name="title_fr" value="<?php echo esc_attr($c['title_fr'] ?? ''); ?>" placeholder="ex. Semaine des crochets" required> <input class="regular-text" name="title_en" value="<?php echo esc_attr($c['title_en'] ?? ''); ?>" placeholder="English (optional)"></td></tr>
        <tr><th><label for="x_fr">Phrase d’accroche</label></th><td><input id="x_fr" class="large-text" name="text_fr" value="<?php echo esc_attr($c['text_fr'] ?? ''); ?>" placeholder="ex. Tous les crochets à -15 % pour les fêtes"><br><input class="large-text" name="text_en" value="<?php echo esc_attr($c['text_en'] ?? ''); ?>" placeholder="English (optional)" style="margin-top:6px"></td></tr>
        <tr data-for="percent"><th><label for="pc">Rabais</label></th><td><input id="pc" type="number" min="1" max="90" name="percent" value="<?php echo esc_attr((string) ($c['percent'] ?? 15)); ?>" class="small-text"> %
          <p><label><input type="checkbox" name="skip_existing" value="1" <?php checked(!empty($c['skip_existing'])); ?>> Ne pas toucher les produits qui ont déjà leur propre promotion</label></p></td></tr>
        <tr data-for="qty"><th>Offre</th><td><input type="number" min="2" max="20" name="qty" value="<?php echo esc_attr((string) ($c['qty'] ?? 2)); ?>" class="small-text"> pour <input name="price" value="<?php echo esc_attr((string) ($c['price'] ?? '')); ?>" class="small-text" inputmode="decimal" data-price> $ <span class="description">par produit (ex. 2 boîtes du même produit pour 5 $)</span></td></tr>
        <tr data-for="bundle"><th>Prix du kit</th><td><input name="price" value="<?php echo esc_attr((string) ($c['price'] ?? '')); ?>" class="small-text" inputmode="decimal" data-price> $ <span class="description">pour un exemplaire de chaque produit du kit</span></td></tr>
        <tr data-for="percent qty"><th><label for="cats">Catégories</label></th><td><select id="cats" name="cats[]" multiple class="wc-enhanced-select" style="width:100%" data-placeholder="Toutes les catégories choisies (et leurs sous-catégories)"><?php echo $opts; // phpcs:ignore ?></select></td></tr>
        <tr><th><label for="prods">Produits</label></th><td><select id="prods" class="wc-product-search" multiple name="products[]" style="width:100%" data-placeholder="Rechercher des produits…" data-action="woocommerce_json_search_products"><?php echo chk_promo_product_options((array) ($c['products'] ?? [])); // phpcs:ignore ?></select>
          <p class="description" data-for="percent qty">En plus des catégories (facultatif).</p><p class="description" data-for="bundle">Les produits du kit (au moins deux).</p><p class="description" data-for="fixed">Choisissez les produits, puis tapez le prix promo de chacun ci-dessous.</p></td></tr>
        <tr data-for="fixed"><th>Prix promo</th><td>
          <table class="widefat striped chk-fixed" style="max-width:640px"><thead><tr><th>Produit</th><th style="width:130px">Prix régulier</th><th style="width:150px">Prix promo</th></tr></thead><tbody data-fixed-rows>
            <?php foreach ((array) ($c['products'] ?? []) as $pid) : $fp = wc_get_product($pid); if (!$fp) { continue; } $freg = (float) ($fp->is_type('variable') ? $fp->get_variation_regular_price('min') : $fp->get_regular_price('edit')); ?>
              <tr data-pid="<?php echo (int) $pid; ?>"><td><?php echo esc_html($fp->get_name()); ?></td><td><?php echo $freg > 0 ? wp_kses_post(($fp->is_type('variable') ? 'dès ' : '') . wc_price($freg)) : '—'; ?></td><td><input name="prices[<?php echo (int) $pid; ?>]" value="<?php echo esc_attr(isset($c['prices'][$pid]) ? wc_format_localized_decimal($c['prices'][$pid]) : ''); ?>" class="small-text" inputmode="decimal" style="width:90px"> $</td></tr>
            <?php endforeach; ?>
          </tbody></table>
          <p class="description">Le prix promo doit être plus bas que le prix régulier. Pour un produit avec options (couleurs, tailles), il s’applique à toutes les options plus chères.</p>
        </td></tr>
        <tr><th>Dates</th><td>du <input type="date" name="start" value="<?php echo esc_attr($c['start'] ?? ''); ?>"> au <input type="date" name="end" value="<?php echo esc_attr($c['end'] ?? ''); ?>">
          <p class="description">Le premier jour à 0 h jusqu’au dernier jour à 23 h 59. Les prix d’origine reviennent seuls à la fin. Un compte à rebours s’affiche seulement quand il y a une date de fin.</p></td></tr>
        <tr><th>Mise en avant</th><td><label><input type="checkbox" name="banner" value="1" <?php checked(!empty($c['banner'])); ?>> Afficher une bannière sur l’accueil et la page Promotions</label></td></tr>
      </table>
      <?php submit_button($id ? 'Enregistrer' : 'Créer la promotion'); ?>
      <a href="<?php echo esc_url(chk_promos_admin_url()); ?>">Annuler</a>
    </form>
    <script>
    jQuery(function ($) {
      var $f = $('.chk-promo-form');
      function sync() {
        var t = $f.find('[name=type]:checked').val();
        $f.find('[data-for]').each(function () { var on = (' ' + this.getAttribute('data-for') + ' ').indexOf(' ' + t + ' ') > -1; $(this).toggle(on).find('input,select').prop('disabled', !on); });
      }
      $f.on('change', '[name=type]', sync); sync();
      // Fixed prices: one row per chosen product.
      $f.on('change', '#prods', function () {
        var rows = $f.find('[data-fixed-rows]'), keep = {};
        $(this).find('option:selected').each(function () {
          var id = this.value; keep[id] = true;
          if (!rows.find('tr[data-pid="' + id + '"]').length) {
            rows.append($('<tr>').attr('data-pid', id).append($('<td>').text($(this).text()), $('<td>').text('—'), $('<td>').append($('<input>', { name: 'prices[' + id + ']', 'class': 'small-text', inputmode: 'decimal', style: 'width:90px' }), ' $')));
          }
        });
        rows.find('tr').each(function () { if (!keep[this.getAttribute('data-pid')]) $(this).remove(); });
      });
      $(document.body).trigger('wc-enhanced-select-init');
    });
    </script>
    <?php
}

function chk_render_promo_flyer(): void
{
    $file = CHK_DIR . 'includes/promo-flyer.php';
    if (is_readable($file)) {
        require $file;
    }
}
