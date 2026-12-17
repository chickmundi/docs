<?php
/**
 * "Chick Commerce" menu: store, hours, delivery, pickup and announcement settings, and the expiry list.
 */
defined('ABSPATH') || exit;

const CHK_DAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

add_action('admin_menu', function () {
    add_menu_page('Chick Commerce', 'Chick Commerce', 'chk_manage_shop', 'chk', 'chk_render_settings_page', 'dashicons-store', 56);
    add_submenu_page('chk', 'Paramètres du commerce', 'Paramètres', 'chk_manage_shop', 'chk', 'chk_render_settings_page');
    add_submenu_page('chk', 'Péremption', 'Péremption', 'chk_manage_shop', 'chk-expiry', 'chk_render_expiry_page');
});

function chk_settings_tabs(): array
{
    return ['store' => 'Commerce', 'brand' => 'Marque', 'hours' => 'Heures du magasin', 'delivery' => 'Livraison', 'pickup' => 'Retrait en magasin', 'announcement' => 'Bandeau d’annonce', 'home' => 'Page d’accueil'];
}

add_action('admin_post_chk_save_settings', function () {
    $group = sanitize_key($_POST['group'] ?? '');
    if (!current_user_can('chk_manage_shop') || !array_key_exists($group, chk_settings_tabs())) {
        wp_die('Accès refusé.');
    }
    check_admin_referer("chk_settings_{$group}");
    $in = wp_unslash($_POST['chk'] ?? []);
    $current = chk_setting($group);
    $errors = [];

    switch ($group) {
        case 'store':
            foreach (['name', 'phone', 'email', 'whatsapp_display', 'street', 'city', 'region', 'postal_code', 'tagline_fr', 'tagline_en', 'topbar_note_fr', 'topbar_note_en'] as $k) {
                $current[$k] = sanitize_text_field($in[$k] ?? '');
            }
            foreach (['blurb_fr', 'blurb_en'] as $k) {
                $current[$k] = sanitize_textarea_field($in[$k] ?? '');
            }
            $new_type = array_key_exists($in['type'] ?? '', chk_store_types()) ? $in['type'] : 'grocery';
            // Changing the type resets the modules to that type's list; otherwise the boxes are kept.
            $current['modules'] = $new_type !== ($current['type'] ?? '') ? null : array_values(array_intersect(array_keys(chk_module_labels()), array_map('sanitize_key', (array) ($in['modules'] ?? []))));
            $current['type'] = $new_type;
            $current['live_domain'] = strtolower(preg_replace(['#^https?://#', '#^www\.#', '#/.*$#'], '', sanitize_text_field($in['live_domain'] ?? '')));
            $current['whatsapp'] = preg_replace('/\D/', '', (string) ($in['whatsapp'] ?? ''));
            foreach (['facebook', 'instagram'] as $k) {
                $current[$k] = esc_url_raw($in[$k] ?? '');
            }
            foreach (['lat', 'lon'] as $k) {
                $current[$k] = (float) str_replace(',', '.', (string) ($in[$k] ?? $current[$k]));
            }
            $current['coupons_enabled'] = !empty($in['coupons_enabled']);
            $current['wa_expire_hours'] = max(0, min(720, (int) ($in['wa_expire_hours'] ?? 48)));
            break;
        case 'brand':
            $current['preset'] = array_key_exists($in['preset'] ?? '', chk_brand_presets()) ? $in['preset'] : 'forest';
            foreach (['primary', 'accent', 'gold'] as $k) {
                $current[$k] = (string) (sanitize_hex_color($in[$k] ?? '') ?: '');
            }
            $current['font_display'] = array_key_exists($in['font_display'] ?? '', chk_brand_fonts()['display']) ? $in['font_display'] : 'fraunces';
            $current['font_body'] = array_key_exists($in['font_body'] ?? '', chk_brand_fonts()['body']) ? $in['font_body'] : 'jakarta';
            $current['photos'] = implode(',', array_filter(array_map('intval', preg_split('/[\s,]+/', (string) ($in['photos'] ?? '')))));
            break;
        case 'hours':
            foreach (CHK_DAYS as $d => $_) {
                $current[$d] = [
                    'open' => preg_match('/^\d{2}:\d{2}$/', $in[$d]['open'] ?? '') ? $in[$d]['open'] : '08:30',
                    'close' => preg_match('/^\d{2}:\d{2}$/', $in[$d]['close'] ?? '') ? $in[$d]['close'] : '22:00',
                    'closed' => !empty($in[$d]['closed']),
                ];
            }
            break;
        case 'delivery':
            $current['enabled'] = !empty($in['enabled']);
            $current['days'] = array_values(array_map('intval', array_intersect(array_keys(CHK_DAYS), array_map('intval', (array) ($in['days'] ?? [])))));
            foreach (['start', 'end'] as $k) {
                $current[$k] = preg_match('/^\d{2}:\d{2}$/', $in[$k] ?? '') ? $in[$k] : $current[$k];
            }
            $current['distance_method'] = in_array($in['distance_method'] ?? '', ['road', 'straight_line', 'manual'], true) ? $in['distance_method'] : 'road';
            foreach (['straight_line_factor', 'max_km', 'free_radius_km'] as $k) {
                $current[$k] = max(0, (float) str_replace(',', '.', (string) ($in[$k] ?? 0)));
            }
            $current['free_min_subtotal'] = ($in['free_min_subtotal'] ?? '') === '' ? null : max(0, (float) str_replace(',', '.', (string) $in['free_min_subtotal']));
            $current['prep_minutes'] = max(0, (int) ($in['prep_minutes'] ?? 0));
            foreach (['eta_fr', 'eta_en', 'instructions_fr', 'instructions_en'] as $k) {
                $current[$k] = sanitize_textarea_field($in[$k] ?? '');
            }
            $tiers = [];
            foreach ((array) ($in['tiers'] ?? []) as $t) {
                if (($t['to_km'] ?? '') === '' || !empty($t['remove'])) {
                    continue;
                }
                $tiers[] = ['from_km' => (float) str_replace(',', '.', $t['from_km']), 'to_km' => (float) str_replace(',', '.', $t['to_km']), 'fee' => round((float) str_replace(',', '.', $t['fee']), 2)];
            }
            usort($tiers, fn($a, $b) => $a['from_km'] <=> $b['from_km']);
            foreach ($tiers as $i => $t) {
                if ($t['to_km'] <= $t['from_km']) {
                    $errors[] = sprintf('Palier %d : la fin doit dépasser le début.', $i + 1);
                }
                if ($i > 0 && abs($t['from_km'] - $tiers[$i - 1]['to_km']) > 0.001) {
                    $errors[] = sprintf('Palier %d : devrait commencer à %s km.', $i + 1, $tiers[$i - 1]['to_km']);
                }
            }
            if ($tiers && abs(end($tiers)['to_km'] - $current['max_km']) > 0.001) {
                $errors[] = 'Le dernier palier doit se terminer à la distance maximale.';
            }
            $current['tiers'] = $tiers;
            break;
        case 'pickup':
            $current['enabled'] = !empty($in['enabled']);
            $current['use_store_hours'] = !empty($in['use_store_hours']);
            $current['slots_enabled'] = !empty($in['slots_enabled']);
            $current['prep_minutes'] = max(0, (int) ($in['prep_minutes'] ?? 0));
            $current['slot_minutes'] = in_array((int) ($in['slot_minutes'] ?? 60), [30, 60, 120], true) ? (int) $in['slot_minutes'] : 60;
            $current['days_ahead'] = max(1, min(14, (int) ($in['days_ahead'] ?? 4)));
            $current['slot_capacity'] = max(0, (int) ($in['slot_capacity'] ?? 0));
            foreach (['instructions_fr', 'instructions_en'] as $k) {
                $current[$k] = sanitize_textarea_field($in[$k] ?? '');
            }
            break;
        case 'home':
            foreach (['hero_eyebrow_fr', 'hero_eyebrow_en', 'hero_title_fr', 'hero_highlight_fr', 'hero_title_en', 'hero_highlight_en'] as $k) {
                $current[$k] = sanitize_text_field($in[$k] ?? '');
            }
            $current['newsletter_shortcode'] = sanitize_text_field($in['newsletter_shortcode'] ?? '');
            foreach (['about_fr', 'about_en'] as $k) {
                $current[$k] = sanitize_textarea_field($in[$k] ?? '');
            }
            $banners = [];
            foreach ((array) ($in['banners'] ?? []) as $bn) {
                $row = ['on' => !empty($bn['on']), 'tone' => in_array($bn['tone'] ?? '', ['green', 'terracotta', 'gold', 'sage'], true) ? $bn['tone'] : 'green', 'cat' => sanitize_title($bn['cat'] ?? ''), 'url' => esc_url_raw($bn['url'] ?? ''), 'image' => esc_url_raw($bn['image'] ?? '')];
                foreach (['eyebrow', 'title', 'text', 'cta'] as $f) {
                    foreach (['fr', 'en'] as $l) {
                        $row["{$f}_{$l}"] = sanitize_text_field($bn["{$f}_{$l}"] ?? '');
                    }
                }
                $banners[] = $row;
            }
            $current['banners'] = $banners;
            foreach (['hero_lead_fr', 'hero_lead_en', 'hero_rotate_fr', 'hero_rotate_en'] as $k) {
                $current[$k] = sanitize_textarea_field($in[$k] ?? '');
            }
            foreach (['hero_slogan_fr', 'hero_slogan_en'] as $k) {
                $current[$k] = sanitize_text_field($in[$k] ?? '');
            }
            $rows = [];
            foreach ((array) ($in['sections'] ?? []) as $r) {
                $type = sanitize_key($r['type'] ?? '');
                if (!array_key_exists($type, chk_home_section_types())) {
                    continue;
                }
                $row = ['type' => $type, 'on' => !empty($r['on']), 'pos' => (float) ($r['pos'] ?? 99)];
                if ($type === 'category') {
                    $row['slug'] = sanitize_title($r['slug'] ?? '');
                    if ($row['slug'] === '') {
                        continue; // empty "new row"
                    }
                    if (!get_term_by('slug', $row['slug'], 'product_cat')) {
                        $errors[] = "La catégorie « {$row['slug']} » n’existe pas.";
                    }
                    foreach (['title_fr', 'eyebrow_fr', 'title_en', 'eyebrow_en'] as $k) {
                        $row[$k] = sanitize_text_field($r[$k] ?? '');
                    }
                }
                $rows[] = $row;
            }
            usort($rows, fn($a, $b) => $a['pos'] <=> $b['pos']);
            $current['sections'] = array_map(function ($r) {
                unset($r['pos']);
                return $r;
            }, $rows);
            break;
        case 'announcement':
            $current['enabled'] = !empty($in['enabled']);
            foreach (['text_fr', 'text_en'] as $k) {
                $current[$k] = sanitize_text_field($in[$k] ?? '');
            }
            break;
    }

    if ($errors) {
        set_transient('chk_settings_errors', $errors, 60);
    } else {
        update_option("chk_{$group}", $current);
        set_transient('chk_settings_saved', 1, 60);
    }
    wp_safe_redirect(admin_url("admin.php?page=chk&tab={$group}"));
    exit;
});

function chk_input(string $name, $value, string $type = 'text', array $attrs = []): string
{
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . esc_attr($k) . '="' . esc_attr($v) . '"';
    }
    return sprintf('<input type="%s" name="chk[%s]" value="%s" class="%s"%s>', esc_attr($type), esc_attr($name), esc_attr((string) $value), $type === 'text' || $type === 'email' || $type === 'url' ? 'regular-text' : 'small-text', $extra);
}

function chk_render_settings_page(): void
{
    $tabs = chk_settings_tabs();
    $tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'store';
    $s = chk_setting($tab);
    echo '<div class="wrap"><h1>Chick Commerce : paramètres</h1><nav class="nav-tab-wrapper">';
    foreach ($tabs as $k => $label) {
        printf('<a class="nav-tab%s" href="%s">%s</a>', $k === $tab ? ' nav-tab-active' : '', esc_url(admin_url("admin.php?page=chk&tab={$k}")), esc_html($label));
    }
    echo '</nav>';
    if (get_transient('chk_settings_saved')) {
        delete_transient('chk_settings_saved');
        echo '<div class="notice notice-success is-dismissible"><p>Enregistré.</p></div>';
    }
    if ($errs = get_transient('chk_settings_errors')) {
        delete_transient('chk_settings_errors');
        echo '<div class="notice notice-error"><p>' . implode('<br>', array_map('esc_html', $errs)) . '</p><p>Rien n’a été enregistré.</p></div>';
    }
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="chk_save_settings"><input type="hidden" name="group" value="' . esc_attr($tab) . '">';
    wp_nonce_field("chk_settings_{$tab}");
    echo '<table class="form-table" role="presentation">';
    $row = fn(string $label, string $html, string $help = '') => printf('<tr><th scope="row">%s</th><td>%s%s</td></tr>', esc_html($label), $html, $help ? '<p class="description">' . esc_html($help) . '</p>' : '');

    switch ($tab) {
        case 'store':
            $row('Nom', chk_input('name', $s['name']), 'Vide : le titre du site WordPress.');
            $types = '<select name="chk[type]">';
            foreach (chk_store_types() as $k => $t) {
                $types .= sprintf('<option value="%s"%s>%s</option>', esc_attr($k), selected($s['type'] ?? 'grocery', $k, false), esc_html($t['label']));
            }
            $row('Type de commerce', $types . '</select>', 'Donne les textes de départ de la page d’accueil (modifiables dans l’onglet Page d’accueil).');
            $mods = '';
            foreach (chk_module_labels() as $k => $label) {
                $mods .= sprintf('<label style="display:block;margin:3px 0"><input type="checkbox" name="chk[modules][]" value="%s"%s> %s</label>', esc_attr($k), checked(in_array($k, chk_store_modules(), true), true, false), esc_html($label));
            }
            $row('Modules', $mods, 'Au changement de type, les modules reprennent ceux du type choisi.');
            $row('Description courte (FR / EN)', chk_input('tagline_fr', $s['tagline_fr'] ?? '', 'text', ['class' => 'regular-text', 'placeholder' => 'ex. épicerie fine']) . '<br>' . chk_input('tagline_en', $s['tagline_en'] ?? '', 'text', ['class' => 'regular-text', 'placeholder' => 'e.g. African grocery']), 'Utilisée dans les messages de partage et les textes pour Google : « Nom, l’épicerie fine à Ville ».');
            $row('Présentation (FR / EN)', '<textarea name="chk[blurb_fr]" rows="2" class="large-text">' . esc_textarea($s['blurb_fr'] ?? '') . '</textarea><textarea name="chk[blurb_en]" rows="2" class="large-text">' . esc_textarea($s['blurb_en'] ?? '') . '</textarea>', 'Une ou deux phrases sur le commerce (pied de page, Google).');
            $row('Note en haut du site (FR / EN)', chk_input('topbar_note_fr', $s['topbar_note_fr'] ?? '', 'text', ['class' => 'regular-text']) . '<br>' . chk_input('topbar_note_en', $s['topbar_note_en'] ?? '', 'text', ['class' => 'regular-text']), 'Facultatif, ex. un service offert en magasin.');
            $row('Adresse du site', chk_input('live_domain', $s['live_domain'] ?? '', 'text', ['placeholder' => 'monmagasin.com']), 'Le domaine final. Google n’indexe le site qu’à cette adresse (jamais sur la copie de test).');
            $row('Téléphone', chk_input('phone', $s['phone']));
            $row('Courriel', chk_input('email', $s['email'], 'email'));
            $row('WhatsApp (chiffres, avec indicatif)', chk_input('whatsapp', $s['whatsapp']), 'Ex. 15145550123. Vide = boutons WhatsApp masqués.');
            $row('WhatsApp (affichage)', chk_input('whatsapp_display', $s['whatsapp_display']));
            $row('Adresse', chk_input('street', $s['street']));
            $row('Ville', chk_input('city', $s['city']));
            $row('Province', chk_input('region', $s['region']));
            $row('Code postal', chk_input('postal_code', $s['postal_code']));
            $row('Point de départ des livraisons', chk_input('lat', $s['lat'], 'text', ['size' => 12]) . ' ' . chk_input('lon', $s['lon'], 'text', ['size' => 12]), 'Latitude et longitude du magasin (clic droit sur le magasin dans Google Maps, puis copiez les deux nombres). À changer seulement si le magasin déménage.');
            $row('Facebook', chk_input('facebook', $s['facebook'], 'url'));
            $row('Instagram', chk_input('instagram', $s['instagram'], 'url'));
            $row('Codes promo', '<label><input type="checkbox" name="chk[coupons_enabled]" value="1" ' . checked(!empty($s['coupons_enabled']), true, false) . '> Accepter les codes promo au panier et à la caisse</label>', 'Désactivé : le champ « Code promo » n’apparaît plus et aucun code n’est accepté.');
            $row('Commandes WhatsApp', '<label><input type="number" min="0" max="720" step="1" class="small-text" name="chk[wa_expire_hours]" value="' . esc_attr((string) ($s['wa_expire_hours'] ?? 48)) . '"> heures</label>', 'Une commande WhatsApp qui n’est pas confirmée dans ce délai est annulée automatiquement. 0 = jamais.');
            break;
        case 'brand':
            $presets = chk_brand_presets();
            $sw = '<div style="display:flex;flex-wrap:wrap;gap:10px">';
            foreach ($presets as $k => $p) {
                $sw .= sprintf('<label style="display:flex;align-items:center;gap:8px;border:1px solid #dcdcde;border-radius:8px;padding:8px 10px;background:#fff"><input type="radio" name="chk[preset]" value="%s"%s><span style="display:inline-flex"><i style="width:22px;height:22px;border-radius:50%%;background:%s"></i><i style="width:22px;height:22px;border-radius:50%%;background:%s;margin-left:-6px"></i><i style="width:22px;height:22px;border-radius:50%%;background:%s;margin-left:-6px"></i></span>%s</label>', esc_attr($k), checked($s['preset'] ?? 'forest', $k, false), esc_attr($p['primary']), esc_attr($p['accent']), esc_attr($p['gold']), esc_html($p['label']));
            }
            $row('Palette', $sw . '</div>', 'Choisissez une palette, puis ajustez une couleur au besoin ci-dessous.');
            foreach (['primary' => 'Couleur principale (en-tête, boutons)', 'accent' => 'Couleur d’accent (promotions, badges)', 'gold' => 'Couleur de mise en valeur'] as $k => $label) {
                $row($label, '<input type="color" name="chk[' . $k . ']" value="' . esc_attr(chk_brand()[$k]) . '"> <label><input type="checkbox" onclick="this.parentNode.previousElementSibling.disabled=this.checked"' . (($s[$k] ?? '') === '' ? ' checked' : '') . '> celle de la palette</label>');
            }
            $fonts = chk_brand_fonts();
            $sel = function (string $name, array $opts, string $cur): string {
                $h = '<select name="chk[' . $name . ']">';
                foreach ($opts as $k => [$label]) {
                    $h .= sprintf('<option value="%s"%s>%s</option>', esc_attr($k), selected($cur, $k, false), esc_html($label));
                }
                return $h . '</select>';
            };
            $row('Police des titres', $sel('font_display', $fonts['display'], $s['font_display'] ?? 'fraunces'));
            $row('Police du texte', $sel('font_body', $fonts['body'], $s['font_body'] ?? 'jakarta'));
            $row('Logo', '<a href="' . esc_url(admin_url('customize.php?autofocus[section]=title_tagline')) . '">Apparence › Personnaliser › Identité du site</a>', 'Logo et icône du site (favicon). Sans logo, le nom du commerce s’affiche.');
            $row('Photos du magasin', chk_input('photos', $s['photos'] ?? '', 'text', ['class' => 'regular-text', 'placeholder' => 'ex. 120, 121, 125']), 'Numéros (ID) des photos dans la Médiathèque, séparés par des virgules. Elles servent de fond aux en-têtes et à la galerie À propos. Vide : pas de photo de fond.');
            echo '<script>document.querySelectorAll(\'input[type=color]\').forEach(function(c){var b=c.nextElementSibling&&c.nextElementSibling.querySelector(\'input\');if(b&&b.checked){c.disabled=true;}});</script>';
            break;
        case 'hours':
            echo '<tr><td colspan="2"><p class="description">Heures d’ouverture du magasin. Les heures de livraison se règlent dans l’onglet Livraison.</p></td></tr>';
            foreach (CHK_DAYS as $d => $day) {
                $h = $s[$d] ?? ['open' => '', 'close' => '', 'closed' => false];
                $row($day, sprintf('<input type="time" name="chk[%1$d][open]" value="%2$s"> à <input type="time" name="chk[%1$d][close]" value="%3$s"> <label><input type="checkbox" name="chk[%1$d][closed]" value="1" %4$s> fermé</label>', $d, esc_attr($h['open']), esc_attr($h['close']), checked($h['closed'], true, false)));
            }
            break;
        case 'delivery':
            $row('Livraison', '<label><input type="checkbox" name="chk[enabled]" value="1" ' . checked($s['enabled'], true, false) . '> Offrir la livraison</label>');
            $days = '';
            foreach (CHK_DAYS as $d => $day) {
                $days .= sprintf('<label style="margin-right:12px"><input type="checkbox" name="chk[days][]" value="%d" %s> %s</label>', $d, checked(in_array($d, (array) $s['days'], true), true, false), esc_html($day));
            }
            $row('Jours de livraison', $days);
            $row('Heures de livraison', '<input type="time" name="chk[start]" value="' . esc_attr($s['start']) . '"> à <input type="time" name="chk[end]" value="' . esc_attr($s['end']) . '">');
            $methods = ['road' => 'Distance par la route (recommandé)', 'straight_line' => 'Ligne droite × facteur', 'manual' => 'Manuelle : frais confirmés par l’équipe'];
            $sel = '<select name="chk[distance_method]">';
            foreach ($methods as $k => $l) {
                $sel .= '<option value="' . esc_attr($k) . '" ' . selected($s['distance_method'], $k, false) . '>' . esc_html($l) . '</option>';
            }
            $row('Calcul de la distance', $sel . '</select>', 'Par la route : adresse trouvée avec OpenStreetMap, trajet calculé avec OSRM (services gratuits, sans garantie). Si l’adresse est introuvable ou le service indisponible, la commande est acceptée avec « frais à confirmer » et l’équipe fixe les frais. Ligne droite : toujours disponible mais sous-estime le trajet, d’où le facteur.');
            $row('Facteur ligne droite', chk_input('straight_line_factor', $s['straight_line_factor'], 'number', ['step' => '0.05', 'min' => '1']));
            $row('Distance maximale (km)', chk_input('max_km', $s['max_km'], 'number', ['step' => '0.5', 'min' => '1']), 'Au-delà : pas de livraison, le client choisit le retrait.');
            $tiers = '<table class="widefat" style="max-width:520px"><thead><tr><th>De (km, inclus)</th><th>À (km)</th><th>Frais ($)</th><th></th></tr></thead><tbody>';
            $list = $s['tiers'];
            $list[] = ['from_km' => end($s['tiers'])['to_km'] ?? 0, 'to_km' => '', 'fee' => ''];
            foreach ($list as $i => $t) {
                $tiers .= sprintf('<tr><td><input type="number" step="0.5" name="chk[tiers][%1$d][from_km]" value="%2$s" class="small-text"></td><td><input type="number" step="0.5" name="chk[tiers][%1$d][to_km]" value="%3$s" class="small-text"></td><td><input type="number" step="0.01" name="chk[tiers][%1$d][fee]" value="%4$s" class="small-text"></td><td>%5$s</td></tr>', $i, esc_attr($t['from_km']), esc_attr($t['to_km']), esc_attr($t['fee']), $t['to_km'] === '' ? '<em>nouveau</em>' : '<label><input type="checkbox" name="chk[tiers][' . $i . '][remove]" value="1"> retirer</label>');
            }
            $row('Tarifs selon la distance', $tiers . '</tbody></table>', 'Chaque palier va de « De » (inclus) à « À » (exclu), sauf le dernier qui inclut sa fin. La distance est arrondie au 0,1 km.');
            $row('Livraison gratuite dès ($)', chk_input('free_min_subtotal', $s['free_min_subtotal'] ?? '', 'number', ['step' => '0.01', 'min' => '0']), 'Vide = jamais gratuite.');
            $row('… dans un rayon de (km)', chk_input('free_radius_km', $s['free_radius_km'], 'number', ['step' => '0.5', 'min' => '0']));
            $row('Préparation minimum (min)', chk_input('prep_minutes', $s['prep_minutes'], 'number', ['min' => '0']));
            $row('Délai annoncé (FR / EN)', '<textarea name="chk[eta_fr]" rows="2" class="large-text">' . esc_textarea($s['eta_fr']) . '</textarea><textarea name="chk[eta_en]" rows="2" class="large-text">' . esc_textarea($s['eta_en']) . '</textarea>');
            $row('Instructions (FR / EN)', '<textarea name="chk[instructions_fr]" rows="2" class="large-text">' . esc_textarea($s['instructions_fr']) . '</textarea><textarea name="chk[instructions_en]" rows="2" class="large-text">' . esc_textarea($s['instructions_en']) . '</textarea>');
            break;
        case 'pickup':
            $row('Retrait en magasin', '<label><input type="checkbox" name="chk[enabled]" value="1" ' . checked($s['enabled'], true, false) . '> Offrir le retrait (gratuit)</label>');
            $row('Heures de retrait', '<label><input type="checkbox" name="chk[use_store_hours]" value="1" ' . checked($s['use_store_hours'], true, false) . '> Mêmes heures que le magasin</label>');
            $row('Préparation (minutes)', chk_input('prep_minutes', $s['prep_minutes'], 'number', ['min' => '0']));
            $row('Plages horaires', '<label><input type="checkbox" name="chk[slots_enabled]" value="1" ' . checked($s['slots_enabled'], true, false) . '> Le client choisit une plage de retrait</label> <select name="chk[slot_minutes]">' . implode('', array_map(fn($m) => '<option value="' . $m . '" ' . selected((int) $s['slot_minutes'], $m, false) . '>' . $m . ' min</option>', [30, 60, 120])) . '</select>');
            $row('Jours proposés', chk_input('days_ahead', $s['days_ahead'] ?? 4, 'number', ['min' => '1', 'max' => '14']), 'Nombre de jours d’ouverture proposés au client (aujourd’hui compris). Les plages suivent les heures du magasin (onglet « Heures du magasin ») et commencent après le temps de préparation.');
            $row('Commandes par plage', chk_input('slot_capacity', $s['slot_capacity'] ?? 0, 'number', ['min' => '0']), '0 = sans limite. Une plage pleine s’affiche « Complet ».');
            $row('Instructions (FR / EN)', '<textarea name="chk[instructions_fr]" rows="2" class="large-text">' . esc_textarea($s['instructions_fr']) . '</textarea><textarea name="chk[instructions_en]" rows="2" class="large-text">' . esc_textarea($s['instructions_en']) . '</textarea>');
            break;
        case 'home':
            $row('Petit titre (FR / EN)', chk_input('hero_eyebrow_fr', $s['hero_eyebrow_fr'] ?? '', 'text', ['class' => 'large-text']) . '<br>' . chk_input('hero_eyebrow_en', $s['hero_eyebrow_en'] ?? '', 'text', ['class' => 'large-text']));
            $row('Titre (français)', chk_input('hero_title_fr', $s['hero_title_fr'], 'text', ['class' => 'large-text']) . '<br>' . chk_input('hero_highlight_fr', $s['hero_highlight_fr'], 'text', ['class' => 'large-text']), 'Deuxième ligne : partie en couleur.');
            $row('Titre (anglais)', chk_input('hero_title_en', $s['hero_title_en'], 'text', ['class' => 'large-text']) . '<br>' . chk_input('hero_highlight_en', $s['hero_highlight_en'], 'text', ['class' => 'large-text']));
            $row('Texte d’accueil (français)', '<textarea name="chk[hero_lead_fr]" rows="3" class="large-text">' . esc_textarea($s['hero_lead_fr']) . '</textarea>', 'Laisser vide pour le texte automatique (avec le nombre de produits).');
            $row('Texte d’accueil (anglais)', '<textarea name="chk[hero_lead_en]" rows="3" class="large-text">' . esc_textarea($s['hero_lead_en']) . '</textarea>');
            $row('Mots qui défilent (FR / EN)', '<textarea name="chk[hero_rotate_fr]" rows="6" class="large-text">' . esc_textarea($s['hero_rotate_fr'] ?? '') . '</textarea><textarea name="chk[hero_rotate_en]" rows="6" class="large-text">' . esc_textarea($s['hero_rotate_en'] ?? '') . '</textarea>', 'Un par ligne. Ils s’affichent à tour de rôle après « Vous trouverez ici : ».');
            $row('Phrase signature (FR / EN)', chk_input('hero_slogan_fr', $s['hero_slogan_fr'] ?? '', 'text', ['class' => 'large-text']) . '<br>' . chk_input('hero_slogan_en', $s['hero_slogan_en'] ?? '', 'text', ['class' => 'large-text']), 'ex. « Un seul endroit, une multitude de choix ! » Vide : le texte du type de commerce.');
            $row('À propos (FR / EN)', '<textarea name="chk[about_fr]" rows="5" class="large-text">' . esc_textarea($s['about_fr'] ?? '') . '</textarea><textarea name="chk[about_en]" rows="5" class="large-text">' . esc_textarea($s['about_en'] ?? '') . '</textarea>', 'Histoire du commerce : page À propos et bloc « Qui sommes-nous » de l’accueil. Laissez une ligne vide entre deux paragraphes.');
            $row('Infolettre', chk_input('newsletter_shortcode', $s['newsletter_shortcode'] ?? '', 'text', ['class' => 'large-text', 'placeholder' => '[formulaire-infolettre id="…"]']), 'Code court du formulaire d’inscription (Hostinger Reach, Contact Form 7…). Vide : la section invite à recevoir les promotions sur WhatsApp.');
            echo '</table><h2>Bannières promotionnelles</h2><p>Trois bannières sous les catégories. Le lien et l’image viennent de la catégorie choisie, sauf si vous indiquez une adresse ou une image (copiez l’adresse d’une image de la Médiathèque).</p>';
            $cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name']);
            $banners = array_values((array) ($s['banners'] ?? []));
            while (count($banners) < 3) {
                $banners[] = ['on' => false, 'tone' => 'sage', 'cat' => '', 'url' => '', 'image' => ''];
            }
            echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px;margin-bottom:20px">';
            foreach (array_slice($banners, 0, 3) as $i => $bn) {
                $n = "chk[banners][{$i}]";
                echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px">';
                printf('<p><label><input type="checkbox" name="%s[on]" value="1" %s> <strong>Bannière %d</strong></label> &nbsp; Couleur : <select name="%s[tone]">', $n, checked(!empty($bn['on']), true, false), $i + 1, $n);
                foreach (['green' => 'Vert forêt', 'terracotta' => 'Terre cuite', 'gold' => 'Or doux', 'sage' => 'Sauge'] as $k => $l) {
                    printf('<option value="%s"%s>%s</option>', $k, selected($bn['tone'] ?? '', $k, false), $l);
                }
                printf('</select></p><p>Catégorie : <select name="%s[cat]"><option value="">—</option>', $n);
                foreach ($cats as $c) {
                    printf('<option value="%s"%s>%s</option>', esc_attr($c->slug), selected($bn['cat'] ?? '', $c->slug, false), esc_html($c->name));
                }
                echo '</select></p>';
                foreach (['eyebrow' => 'Sur-titre', 'title' => 'Titre', 'text' => 'Texte', 'cta' => 'Bouton'] as $f => $label) {
                    printf('<p style="margin:6px 0">%s<br><input type="text" name="%s[%s_fr]" value="%s" placeholder="FR" style="width:100%%"><input type="text" name="%s[%s_en]" value="%s" placeholder="EN" style="width:100%%;margin-top:3px"></p>', esc_html($label), $n, $f, esc_attr($bn["{$f}_fr"] ?? ''), $n, $f, esc_attr($bn["{$f}_en"] ?? ''));
                }
                printf('<p style="margin:6px 0">Lien (facultatif)<br><input type="url" name="%s[url]" value="%s" style="width:100%%"></p>', $n, esc_attr($bn['url'] ?? ''));
                printf('<p style="margin:6px 0">Image (facultatif)<br><input type="url" name="%s[image]" value="%s" style="width:100%%"></p>', $n, esc_attr($bn['image'] ?? ''));
                echo '</div>';
            }
            echo '</div><table class="form-table" role="presentation">';
            echo '</table><h2>Sections de la page</h2><p>Changez l’ordre avec les numéros, décochez pour masquer. Une rangée de catégorie montre les 12 produits les plus récents en stock de cette catégorie.</p>';
            echo '<table class="widefat striped chk-home"><thead><tr><th style="width:60px">Ordre</th><th style="width:70px">Afficher</th><th>Section</th><th>Catégorie</th><th>Titre FR / sur-titre FR</th><th>Titre EN / sur-titre EN</th></tr></thead><tbody>';
            $cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name']);
            $types = chk_home_section_types();
            $sections = array_values((array) $s['sections']);
            for ($i = 0; $i < 3; $i++) {
                $sections[] = ['type' => 'category', 'on' => true, 'slug' => '', 'title_fr' => '', 'eyebrow_fr' => '', 'title_en' => '', 'eyebrow_en' => '', 'new' => true];
            }
            foreach ($sections as $i => $sec) {
                $n = "chk[sections][{$i}]";
                echo '<tr><td><input type="number" step="1" name="' . $n . '[pos]" value="' . esc_attr(($i + 1) * 10) . '" class="small-text"><input type="hidden" name="' . $n . '[type]" value="' . esc_attr($sec['type']) . '"></td>';
                echo '<td><input type="checkbox" name="' . $n . '[on]" value="1" ' . checked(!empty($sec['on']), true, false) . '></td>';
                echo '<td>' . esc_html(!empty($sec['new']) ? 'Nouvelle rangée de catégorie' : $types[$sec['type']]) . '</td>';
                if ($sec['type'] === 'category') {
                    echo '<td><select name="' . $n . '[slug]"><option value="">' . (!empty($sec['new']) ? '— choisir —' : '— retirer —') . '</option>';
                    foreach ($cats as $c) {
                        printf('<option value="%s"%s>%s</option>', esc_attr($c->slug), selected($sec['slug'], $c->slug, false), esc_html(($c->parent ? '— ' : '') . $c->name));
                    }
                    echo '</select></td>';
                    foreach (['fr', 'en'] as $l) {
                        echo '<td><input type="text" name="' . $n . '[title_' . $l . ']" value="' . esc_attr($sec['title_' . $l]) . '" placeholder="Nom de la catégorie" style="width:100%"><br><input type="text" name="' . $n . '[eyebrow_' . $l . ']" value="' . esc_attr($sec['eyebrow_' . $l]) . '" placeholder="Sur-titre (facultatif)" style="width:100%"></td>';
                    }
                } else {
                    echo '<td colspan="3"></td>';
                }
                echo '</tr>';
            }
            echo '</tbody>';
            break;
        case 'announcement':
            $row('Bandeau', '<label><input type="checkbox" name="chk[enabled]" value="1" ' . checked($s['enabled'], true, false) . '> Afficher en haut du site</label>');
            $row('Texte (français)', chk_input('text_fr', $s['text_fr'], 'text', ['class' => 'large-text']));
            $row('Texte (anglais)', chk_input('text_en', $s['text_en'], 'text', ['class' => 'large-text']));
            break;
    }
    echo '</table>';
    submit_button('Enregistrer');
    echo '</form></div>';
}

function chk_render_expiry_page(): void
{
    $days = (int) ($_GET['days'] ?? 14);
    $days = in_array($days, [7, 14, 30, 90], true) ? $days : 14;
    $lots = chk_expiring_lots($days);
    echo '<div class="wrap"><h1>Péremption</h1><p>Lots en stock qui expirent dans les ' . esc_html($days) . ' prochains jours ou déjà expirés. ';
    foreach ([7, 14, 30, 90] as $d) {
        printf('<a class="button%s" href="%s">%d jours</a> ', $d === $days ? ' button-primary' : '', esc_url(admin_url("admin.php?page=chk-expiry&days={$d}")), $d);
    }
    echo '</p><table class="widefat striped"><thead><tr><th>Produit</th><th>Lot</th><th>Péremption</th><th>Quantité</th></tr></thead><tbody>';
    if (!$lots) {
        echo '<tr><td colspan="4">Aucun lot dans cette période. Les lots se saisissent dans la fiche des produits périssables.</td></tr>';
    }
    foreach ($lots as $l) {
        printf(
            '<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s <strong style="color:%s">(%s)</strong></td><td>%s</td></tr>',
            esc_url(get_edit_post_link($l['product_id'])),
            esc_html($l['name']),
            esc_html($l['lot'] ?: '—'),
            esc_html(date_i18n('j F Y', strtotime($l['expiry']))),
            $l['days_left'] < 0 ? '#b32d2e' : '#996800',
            $l['days_left'] < 0 ? 'expiré' : esc_html($l['days_left'] . ' j'),
            esc_html($l['qty'])
        );
    }
    echo '</tbody></table></div>';
}

// Dashboard widget: expiring lots.
add_action('wp_dashboard_setup', function () {
    if (!current_user_can('chk_manage_shop')) {
        return;
    }
    wp_add_dashboard_widget('chk_expiry_widget', 'Péremption proche (14 jours)', function () {
        $lots = array_slice(chk_expiring_lots(14), 0, 8);
        if (!$lots) {
            echo '<p>Aucun lot n’expire dans les 14 prochains jours.</p>';
            return;
        }
        echo '<ul>';
        foreach ($lots as $l) {
            printf('<li><a href="%s">%s</a> · lot %s · %s</li>', esc_url(get_edit_post_link($l['product_id'])), esc_html($l['name']), esc_html($l['lot'] ?: '—'), $l['days_left'] < 0 ? '<strong>expiré</strong>' : esc_html($l['days_left'] . ' j'));
        }
        echo '</ul><p><a href="' . esc_url(admin_url('admin.php?page=chk-expiry')) . '">Voir tous les lots</a></p>';
    });
});

function chk_home_section_types(): array
{
    return [
        'deals' => 'Les offres du moment (produits en promotion)',
        'categories' => 'Nos catégories (tuiles)',
        'banners' => 'Bannières promotionnelles (ci-dessous)',
        'popular' => 'Vos produits préférés (meilleurs vendeurs, par catégorie)',
        'collections' => 'Faites vos courses selon vos besoins',
        'new' => 'Nouveautés',
        'community' => 'Les saveurs qui nous rapprochent (magasin, adresse, heures)',
        'trust' => 'Nos engagements (livraison, cueillette…)',
        'newsletter' => 'Infolettre ou promotions WhatsApp',
        'category' => 'Rangée de catégorie',
    ];
}


