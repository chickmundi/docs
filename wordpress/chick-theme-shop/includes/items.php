<?php
/**
 * Shop products ("Produits du shop" in the admin): one post per theme, plugin or bundle.
 * The post title is the English name, the post content the English description; everything
 * else (French texts, price, screenshots, links) is in the "Fiche produit" box below the editor.
 */
defined('ABSPATH') || exit;

// Featured image for products, even when the site theme does not turn it on.
add_action('after_setup_theme', function () {
    $s = get_theme_support('post-thumbnails');
    if ($s !== true) {
        add_theme_support('post-thumbnails', array_merge(is_array($s) ? (array) $s[0] : [], ['chick_item']));
    }
}, 20);

add_action('init', function () {
    register_post_type('chick_item', [
        'labels' => [
            'name' => 'Produits du shop', 'singular_name' => 'Produit', 'menu_name' => 'Produits du shop',
            'add_new' => 'Ajouter un produit', 'add_new_item' => 'Ajouter un produit', 'edit_item' => 'Modifier le produit',
            'all_items' => 'Tous les produits', 'search_items' => 'Chercher un produit', 'not_found' => 'Aucun produit',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => false,
        'menu_icon' => 'dashicons-cart',
        'menu_position' => 4,
        'supports' => ['title', 'editor', 'thumbnail', 'page-attributes'],
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ]);
});

/** Kinds of product: [English, French]. */
function cts_kinds(): array
{
    return [
        'theme' => ['Theme', 'Thème'],
        'plugin' => ['Plugin', 'Plugin'],
        'bundle' => ['Theme + plugin', 'Thème + plugin'],
    ];
}

/** Price periods: [English, French]. */
function cts_periods(): array
{
    return [
        'month' => ['CAD / month', 'CAD / mois'],
        'year' => ['CAD / year', 'CAD / an'],
        'once' => ['CAD, one-time', 'CAD, paiement unique'],
        'free' => ['Free', 'Gratuit'],
        'quote' => ['On quote', 'Sur devis'],
    ];
}

/** Fields of the "Fiche produit" box: key => [label, type, help]. */
function cts_item_fields(): array
{
    return [
        'name_fr' => ['Nom en français', 'text', 'Laisser vide si le nom est le même.'],
        'kind' => ['Type', 'kind', ''],
        'tagline_en' => ['Accroche (anglais)', 'text', 'Une phrase sous le nom, aussi utilisée sur la carte du catalogue et pour Google.'],
        'tagline_fr' => ['Accroche (français)', 'text', ''],
        'desc_fr' => ['Description (français)', 'textarea', 'La description anglaise est le texte principal de l’éditeur ci-dessus.'],
        'features_en' => ['Points forts (anglais)', 'textarea', 'Un par ligne.'],
        'features_fr' => ['Points forts (français)', 'textarea', 'Un par ligne.'],
        'price' => ['Prix', 'text', 'Ex. « 29 $ ». Laisser vide pour « Gratuit » ou « Sur devis ».'],
        'period' => ['Période', 'period', ''],
        'price_from' => ['Afficher « à partir de »', 'checkbox', 'Quand il y a plusieurs forfaits.'],
        'trial_days' => ['Jours d’essai gratuit', 'number', '0 = pas d’essai.'],
        'buy_url' => ['Lien d’achat', 'url', 'Ex. un lien de paiement Stripe. Vide : le bouton principal ouvre le formulaire de demande.'],
        'demo_url' => ['Lien de démonstration', 'url', 'Facultatif.'],
        'version' => ['Version', 'text', ''],
        'requires' => ['Exigences', 'text', 'Ex. « WordPress 6.5+, WooCommerce 9+, PHP 8.1+ ».'],
        'gallery' => ['Captures d’écran', 'gallery', 'L’image mise en avant est la première ; ajoutez ici les autres.'],
        'soon' => ['Bientôt disponible', 'checkbox', 'Visible dans le catalogue, mais le formulaire devient « Me prévenir ».'],
    ];
}

function cts_meta(WP_Post $item, string $key): string
{
    return (string) get_post_meta($item->ID, '_cts_' . $key, true);
}

/** Published products, in the admin order ("Ordre" field), then newest first. */
function cts_items(): array
{
    return get_posts(['post_type' => 'chick_item', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC']]);
}

function cts_item_by_slug(string $slug): ?WP_Post
{
    $p = get_page_by_path($slug, OBJECT, 'chick_item');
    return $p instanceof WP_Post && $p->post_status === 'publish' ? $p : null;
}

function cts_item_name(WP_Post $item): string
{
    $fr = cts_meta($item, 'name_fr');
    return cts_lang() === 'fr' && $fr !== '' ? $fr : get_the_title($item);
}

/** A French/English text field (tagline, features): the visitor's language, else the other one. */
function cts_item_text(WP_Post $item, string $key): string
{
    $en = cts_meta($item, $key . '_en');
    $fr = cts_meta($item, $key . '_fr');
    return cts_lang() === 'fr' ? ($fr !== '' ? $fr : $en) : ($en !== '' ? $en : $fr);
}

/** The long description as HTML: the editor content in English, the French field in French. */
function cts_item_description(WP_Post $item): string
{
    $fr = cts_meta($item, 'desc_fr');
    if (cts_lang() === 'fr' && $fr !== '') {
        return wpautop(esc_html($fr));
    }
    return apply_filters('the_content', $item->post_content);
}

function cts_item_features(WP_Post $item): array
{
    return array_values(array_filter(array_map('trim', explode("\n", cts_item_text($item, 'features')))));
}

function cts_item_trial_days(WP_Post $item): int
{
    return max(0, (int) cts_meta($item, 'trial_days'));
}

/** ['amount' => '29 $', 'from' => bool, 'period' => 'CAD / month'] for the visitor's language. */
function cts_item_price(WP_Post $item): array
{
    $period = cts_meta($item, 'period') ?: 'month';
    $label = cts_periods()[$period] ?? cts_periods()['month'];
    $amount = cts_meta($item, 'price');
    if ($period === 'free' || $period === 'quote' || $amount === '') {
        $p = $period === 'quote' ? cts_periods()['quote'] : cts_periods()['free'];
        return ['amount' => cts_t($p[0], $p[1]), 'from' => false, 'period' => ''];
    }
    return ['amount' => $amount, 'from' => cts_meta($item, 'price_from') === '1', 'period' => cts_t($label[0], $label[1])];
}

/**
 * Screenshots: the featured image, then the gallery, else the images shipped with this plugin
 * (assets/img, used by the products created on install). Each: src, srcset, w, h, alt.
 */
function cts_item_images(WP_Post $item, string $size = 'large'): array
{
    $out = [];
    $ids = array_filter(array_map('intval', explode(',', cts_meta($item, 'gallery'))));
    if (has_post_thumbnail($item)) {
        array_unshift($ids, (int) get_post_thumbnail_id($item));
    }
    foreach (array_unique($ids) as $id) {
        $src = wp_get_attachment_image_src($id, $size);
        if ($src) {
            $alt = (string) get_post_meta($id, '_wp_attachment_image_alt', true);
            $out[] = ['src' => $src[0], 'srcset' => (string) wp_get_attachment_image_srcset($id, $size), 'w' => (int) $src[1], 'h' => (int) $src[2], 'alt' => $alt !== '' ? $alt : cts_item_name($item)];
        }
    }
    if (!$out) {
        foreach (array_filter(array_map('trim', explode(',', cts_meta($item, 'assets')))) as $f) {
            $f = basename($f);
            $path = CTS_DIR . 'assets/img/' . $f;
            if (is_file($path)) {
                $dim = @getimagesize($path) ?: [1280, 800];
                $out[] = ['src' => CTS_URL . 'assets/img/' . $f, 'srcset' => '', 'w' => (int) $dim[0], 'h' => (int) $dim[1], 'alt' => cts_item_name($item)];
            }
        }
    }
    return $out;
}

function cts_item_image_url(WP_Post $item, string $size = 'large'): string
{
    $img = cts_item_images($item, $size);
    return $img ? $img[0]['src'] : '';
}

/** Structured data for a product page. */
function cts_item_schema(WP_Post $item, string $url): array
{
    $offers = [];
    if (cts_meta($item, 'layout') === 'commerce') {
        foreach (cts_plans() as $p) {
            $n = (float) str_replace(',', '.', preg_replace('/[^0-9.,]/', '', $p['price']));
            if ($n > 0) {
                $offers[] = ['@type' => 'Offer', 'name' => $p['name'], 'price' => $n, 'priceCurrency' => 'CAD', 'url' => $url . '#plans'];
            }
        }
    } else {
        $period = cts_meta($item, 'period');
        $n = (float) str_replace(',', '.', preg_replace('/[^0-9.,]/', '', cts_meta($item, 'price')));
        if ($period === 'free') {
            $offers[] = ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'CAD', 'url' => $url];
        } elseif ($n > 0 && $period !== 'quote') {
            $offers[] = ['@type' => 'Offer', 'price' => $n, 'priceCurrency' => 'CAD', 'url' => $url];
        }
    }
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => cts_item_name($item),
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'WordPress',
        'description' => cts_item_text($item, 'tagline'),
        'url' => $url,
        'inLanguage' => cts_lang(),
        'publisher' => ['@type' => 'Organization', 'name' => 'CHICK Service', 'url' => home_url('/')],
    ];
    if (($img = cts_item_image_url($item)) !== '') {
        $data['image'] = $img;
    }
    if (($v = cts_meta($item, 'version')) !== '') {
        $data['softwareVersion'] = $v;
    }
    if ($offers) {
        $data['offers'] = $offers;
    }
    return $data;
}

// ---------------------------------------------------------------- Chick Commerce plans

/**
 * Chick Commerce plans, read from the Chick Licences plugin when it runs on this site (so the
 * page always shows the prices set there), else its default prices.
 */
function cts_plans(): array
{
    $plans = [
        'essentiel' => ['name' => 'Essentiel', 'price' => '29 $', 'modules' => []],
        'croissance' => ['name' => 'Croissance', 'price' => '69 $', 'modules' => ['promotions', 'flash', 'fbt', 'reminders', 'wagroup', 'app_manage']],
        'premium' => ['name' => 'Premium', 'price' => '99 $', 'modules' => ['promotions', 'flash', 'fbt', 'reminders', 'wagroup', 'rewards', 'ai', 'app_manage', 'app_insights']],
    ];
    if (function_exists('chick_lic_settings')) {
        foreach ((array) (chick_lic_settings()['plans'] ?? []) as $id => $p) {
            if (isset($plans[$id])) {
                $plans[$id] = ['name' => (string) $p['name'], 'price' => (string) $p['price'], 'modules' => array_values((array) $p['modules'])];
            }
        }
    }
    return $plans;
}

/** What each Chick Commerce module does, as shown on the plan cards. */
function cts_module_labels(): array
{
    return [
        'promotions' => [cts_t('Promotions page, printable flyer and promo pop-up', 'Page promotions, affiche à imprimer et fenêtre promo')],
        'flash' => [cts_t('Flash sales with countdown and stock badges', 'Ventes éclair avec compte à rebours et badges de stock')],
        'fbt' => [cts_t('“Frequently bought together”, from your real orders', '« Souvent achetés ensemble », à partir de vos vraies commandes')],
        'reminders' => [cts_t('Automatic cart and back-in-stock reminders', 'Relances automatiques de panier et de retour en stock')],
        'wagroup' => [cts_t('WhatsApp group sign-up', 'Inscription au groupe WhatsApp')],
        'rewards' => [cts_t('Welcome wheel and referral rewards', 'Roue de bienvenue et récompenses de parrainage')],
        'ai' => [cts_t('AI product titles and descriptions, French and English', 'Titres et descriptions de produits par IA, français et anglais')],
        'app_manage' => [cts_t('Phone app: products, promotions and store settings', 'App mobile : produits, promotions et réglages de la boutique')],
        'app_insights' => [cts_t('Phone app: sales dashboard, best sellers, stock alerts', 'App mobile : ventes, meilleurs vendeurs, alertes de stock')],
    ];
}

// ---------------------------------------------------------------- First product, created once

add_action('init', function () {
    if (get_option('cts_seed') === '1') {
        return;
    }
    update_option('cts_seed', '1');
    if (get_page_by_path('chick-commerce', OBJECT, 'chick_item')) {
        return;
    }
    $id = wp_insert_post([
        'post_type' => 'chick_item',
        'post_status' => 'publish',
        'post_title' => 'Chick Commerce',
        'post_name' => 'chick-commerce',
        'menu_order' => 1,
        'post_content' => 'Chick Commerce is a WooCommerce theme and plugin built for local shops: French and English, delivery and pickup, WhatsApp orders, promotions and a phone app for your team. Add your logo, colours and products, and start selling.',
    ]);
    if (!$id || is_wp_error($id)) {
        return;
    }
    $meta = [
        'layout' => 'commerce',
        'kind' => 'bundle',
        'tagline_en' => 'A complete WooCommerce store for local shops: French and English, delivery and pickup, WhatsApp orders, promotions and a phone app.',
        'tagline_fr' => 'Une boutique WooCommerce complète pour les commerces de quartier : français et anglais, livraison et cueillette, commandes WhatsApp, promotions et app mobile.',
        'desc_fr' => 'Chick Commerce est un thème et un plugin WooCommerce pensés pour les commerces de quartier : français et anglais, livraison et cueillette, commandes WhatsApp, promotions et app mobile pour votre équipe. Ajoutez votre logo, vos couleurs et vos produits, et commencez à vendre.',
        'price' => '29 $',
        'period' => 'month',
        'price_from' => '1',
        'trial_days' => '30',
        'version' => '1.0.0',
        'requires' => 'WordPress 6.5+, WooCommerce 9+, PHP 8.1+',
        'assets' => 'demo-grocery.webp,demo-restaurant.webp,demo-retail.webp,demo-mobile.webp',
    ];
    foreach ($meta as $k => $v) {
        update_post_meta($id, '_cts_' . $k, $v);
    }
}, 30);

// ---------------------------------------------------------------- Admin: "Fiche produit" box

add_action('add_meta_boxes_chick_item', function () {
    add_meta_box('cts_item', 'Fiche produit', 'cts_render_item_box', 'chick_item', 'normal', 'high');
});

function cts_render_item_box(WP_Post $post): void
{
    wp_nonce_field('cts_item', 'cts_item_nonce');
    $item = $post;
    echo '<p style="margin-top:0">Nom anglais : le titre ci-dessus. Description anglaise : l’éditeur. Adresse de la page : ';
    if ($post->post_status === 'publish') {
        echo '<a href="' . esc_url(home_url('/shop/' . $post->post_name . '/')) . '" target="_blank">/shop/' . esc_html($post->post_name) . '/</a> et <a href="' . esc_url(home_url('/fr/boutique/' . $post->post_name . '/')) . '" target="_blank">/fr/boutique/' . esc_html($post->post_name) . '/</a>';
    } else {
        echo 'visible une fois publié';
    }
    echo '.</p>';
    if (cts_meta($item, 'layout') === 'commerce') {
        echo '<p><strong>Page spéciale :</strong> la page de Chick Commerce a sa propre mise en page (forfaits Essentiel, Croissance, Premium lus dans Chick Licences). Les champs ci-dessous servent au catalogue et à Google.</p>';
    }
    echo '<table class="form-table" role="presentation"><tbody>';
    foreach (cts_item_fields() as $key => [$label, $type, $help]) {
        $v = cts_meta($item, $key);
        $name = 'cts[' . $key . ']';
        echo '<tr><th scope="row"><label for="cts_' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        switch ($type) {
            case 'textarea':
                echo '<textarea class="large-text" rows="4" id="cts_' . esc_attr($key) . '" name="' . esc_attr($name) . '">' . esc_textarea($v) . '</textarea>';
                break;
            case 'checkbox':
                echo '<label><input type="checkbox" id="cts_' . esc_attr($key) . '" name="' . esc_attr($name) . '" value="1"' . checked($v, '1', false) . '> Oui</label>';
                break;
            case 'number':
                echo '<input type="number" min="0" max="365" class="small-text" id="cts_' . esc_attr($key) . '" name="' . esc_attr($name) . '" value="' . esc_attr($v) . '">';
                break;
            case 'kind':
            case 'period':
                $opts = $type === 'kind' ? cts_kinds() : cts_periods();
                echo '<select id="cts_' . esc_attr($key) . '" name="' . esc_attr($name) . '">';
                foreach ($opts as $k => $l) {
                    echo '<option value="' . esc_attr($k) . '"' . selected($v ?: ($type === 'kind' ? 'theme' : 'month'), $k, false) . '>' . esc_html($l[1]) . '</option>';
                }
                echo '</select>';
                break;
            case 'gallery':
                echo '<input type="hidden" id="cts_gallery" name="' . esc_attr($name) . '" value="' . esc_attr($v) . '"><div id="cts_gallery_list" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px">';
                foreach (array_filter(array_map('intval', explode(',', $v))) as $id) {
                    echo wp_get_attachment_image($id, [96, 96], false, ['style' => 'border-radius:6px']);
                }
                echo '</div><button type="button" class="button" id="cts_gallery_btn">Choisir les images</button> <button type="button" class="button-link" id="cts_gallery_clear">Vider</button>';
                break;
            default:
                echo '<input type="' . ($type === 'url' ? 'url' : 'text') . '" class="regular-text" style="width:100%;max-width:640px" id="cts_' . esc_attr($key) . '" name="' . esc_attr($name) . '" value="' . esc_attr($v) . '">';
        }
        if ($help !== '') {
            echo '<p class="description">' . esc_html($help) . '</p>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}

add_action('save_post_chick_item', function ($id) {
    if (!isset($_POST['cts_item_nonce']) || !wp_verify_nonce(sanitize_key($_POST['cts_item_nonce']), 'cts_item') || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $id)) {
        return;
    }
    $in = (array) wp_unslash($_POST['cts'] ?? []); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    foreach (cts_item_fields() as $key => [, $type]) {
        $raw = (string) ($in[$key] ?? '');
        $v = match ($type) {
            'textarea' => sanitize_textarea_field($raw),
            'checkbox' => $raw === '1' ? '1' : '',
            'number' => (string) max(0, min(365, (int) $raw)),
            'url' => esc_url_raw(trim($raw)),
            'kind' => array_key_exists($raw, cts_kinds()) ? $raw : 'theme',
            'period' => array_key_exists($raw, cts_periods()) ? $raw : 'month',
            'gallery' => implode(',', array_filter(array_map('intval', explode(',', $raw)))),
            default => sanitize_text_field($raw),
        };
        update_post_meta($id, '_cts_' . $key, $v);
    }
});

add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'chick_item' || !in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }
    wp_enqueue_media();
    wp_add_inline_script('jquery-core', <<<'JS'
jQuery(function ($) {
  var frame, $in = $('#cts_gallery'), $list = $('#cts_gallery_list');
  $('#cts_gallery_btn').on('click', function () {
    if (!frame) {
      frame = wp.media({ title: 'Captures d’écran', button: { text: 'Utiliser ces images' }, multiple: 'add', library: { type: 'image' } });
      frame.on('open', function () {
        var sel = frame.state().get('selection');
        ($in.val() || '').split(',').filter(Boolean).forEach(function (id) { var a = wp.media.attachment(id); a.fetch(); sel.add(a); });
      });
      frame.on('select', function () {
        var ids = [], html = '';
        frame.state().get('selection').each(function (a) {
          ids.push(a.id);
          var s = a.get('sizes'), u = (s && s.thumbnail ? s.thumbnail.url : a.get('url'));
          html += '<img src="' + u + '" width="96" height="96" style="object-fit:cover;border-radius:6px">';
        });
        $in.val(ids.join(',')); $list.html(html);
      });
    }
    frame.open();
  });
  $('#cts_gallery_clear').on('click', function () { $in.val(''); $list.empty(); });
});
JS);
});

// Admin list: kind, price, and a link to the page.
add_filter('manage_chick_item_posts_columns', fn($c) => ['cb' => $c['cb'], 'title' => 'Produit', 'cts_kind' => 'Type', 'cts_price' => 'Prix', 'cts_page' => 'Page', 'date' => $c['date']]);
add_action('manage_chick_item_posts_custom_column', function ($col, $id) {
    $p = get_post($id);
    if ($col === 'cts_kind') {
        echo esc_html(cts_kinds()[cts_meta($p, 'kind')][1] ?? '');
    } elseif ($col === 'cts_price') {
        $period = cts_meta($p, 'period');
        echo esc_html(in_array($period, ['free', 'quote'], true) ? cts_periods()[$period][1] : trim(cts_meta($p, 'price') . ' ' . (cts_periods()[$period][1] ?? '')));
    } elseif ($col === 'cts_page' && $p->post_status === 'publish') {
        echo '<a href="' . esc_url(home_url('/shop/' . $p->post_name . '/')) . '" target="_blank">Voir</a>';
    }
}, 10, 2);
