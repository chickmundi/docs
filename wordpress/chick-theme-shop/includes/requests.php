<?php
/**
 * Requests sent from a product page (trial, purchase question, "notify me"):
 * POST /wp-json/chick/v1/trial, saved under "Demandes du shop" in the admin and emailed.
 */
defined('ABSPATH') || exit;

add_action('init', function () {
    register_post_type('chick_trial', [
        'labels' => ['name' => 'Demandes du shop', 'singular_name' => 'Demande', 'menu_name' => 'Demandes du shop', 'edit_item' => 'Demande', 'all_items' => 'Toutes les demandes'],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => 'edit.php?post_type=chick_item',
        'supports' => ['title', 'editor'],
        'capability_type' => 'post',
        'capabilities' => ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => true,
    ]);
});

add_filter('manage_chick_trial_posts_columns', fn($c) => ['cb' => $c['cb'], 'title' => 'Commerce', 'trial_product' => 'Produit', 'trial_name' => 'Nom', 'trial_email' => 'Courriel', 'trial_plan' => 'Forfait', 'date' => 'Reçue']);
add_action('manage_chick_trial_posts_custom_column', function ($col, $id) {
    $v = (string) get_post_meta($id, '_' . $col, true);
    if ($col === 'trial_email' && $v) {
        echo '<a href="mailto:' . esc_attr($v) . '">' . esc_html($v) . '</a>';
    } else {
        echo esc_html($v);
    }
}, 10, 2);

// The details of a request, shown under its message in the admin.
add_action('edit_form_after_editor', function ($post) {
    if ($post->post_type !== 'chick_trial') {
        return;
    }
    echo '<table class="widefat striped" style="margin-top:16px;max-width:720px"><tbody>';
    foreach (['trial_product' => 'Produit', 'trial_kind' => 'Demande', 'trial_name' => 'Nom', 'trial_email' => 'Courriel', 'trial_phone' => 'Téléphone', 'trial_site' => 'Site actuel', 'trial_type' => 'Type de commerce', 'trial_plan' => 'Forfait', 'trial_lang' => 'Langue'] as $k => $label) {
        echo '<tr><th style="width:180px">' . esc_html($label) . '</th><td>' . esc_html((string) get_post_meta($post->ID, '_' . $k, true)) . '</td></tr>';
    }
    echo '</tbody></table>';
});

function cts_notify_email(): string
{
    $s = function_exists('chick_lic_settings') ? chick_lic_settings() : [];
    return !empty($s['notify_email']) ? (string) $s['notify_email'] : (string) get_option('admin_email');
}

function cts_store_types(): array
{
    return [
        'grocery' => ['Grocery or market', 'Épicerie ou marché'],
        'restaurant' => ['Restaurant or take-out', 'Restaurant ou plats à emporter'],
        'retail' => ['Retail shop', 'Boutique de détail'],
        'showcase' => ['Showcase site, no shop', 'Site vitrine, sans boutique'],
        'other' => ['Other business', 'Autre entreprise'],
    ];
}

/** What a request on this product is: 'notify' (coming soon), 'trial', or 'get'. */
function cts_request_kind(WP_Post $item): string
{
    if (cts_meta($item, 'soon') === '1') {
        return 'notify';
    }
    return cts_item_trial_days($item) > 0 ? 'trial' : 'get';
}

add_action('rest_api_init', function () {
    register_rest_route('chick/v1', '/trial', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            // Bots: hidden field filled, or sent faster than a person can type.
            if (trim((string) $r->get_param('company_url_confirm')) !== '' || (time() - (int) $r->get_param('t')) < 3) {
                return ['ok' => true];
            }
            $ip = substr(md5((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 12);
            $n = (int) get_transient('cts_trial_' . $ip);
            if ($n >= 5) {
                return new WP_REST_Response(['code' => 'too_many'], 429);
            }
            $item = cts_item_by_slug(sanitize_title((string) ($r->get_param('product') ?: 'chick-commerce')));
            if (!$item) {
                return new WP_REST_Response(['code' => 'no_product'], 400);
            }
            $name = sanitize_text_field((string) $r->get_param('name'));
            $email = sanitize_email((string) $r->get_param('email'));
            $phone = sanitize_text_field((string) $r->get_param('phone'));
            $business = sanitize_text_field((string) $r->get_param('business'));
            $site = esc_url_raw(trim((string) $r->get_param('site')));
            $type = sanitize_key((string) $r->get_param('type'));
            $plan = sanitize_key((string) $r->get_param('plan'));
            $note = sanitize_textarea_field((string) $r->get_param('note'));
            $consent = (string) $r->get_param('consent') === '1';
            $lang = $r->get_param('lang') === 'fr' ? 'fr' : 'en';
            $kind = cts_request_kind($item);
            $types = cts_store_types();
            $is_commerce = cts_meta($item, 'layout') === 'commerce';
            $bad = array_values(array_filter([
                $name === '' ? 'name' : '',
                !is_email($email) ? 'email' : '',
                $kind !== 'notify' && $business === '' ? 'business' : '',
                $is_commerce && $kind !== 'notify' && !isset($types[$type]) ? 'type' : '',
                !$consent ? 'consent' : '',
            ]));
            if ($bad) {
                return new WP_REST_Response(['code' => 'invalid', 'fields' => $bad], 400);
            }
            $plans = $is_commerce ? cts_plans() : [];
            $type_label = isset($types[$type]) ? $types[$type][1] : '';
            $plan_label = isset($plans[$plan]) ? $plans[$plan]['name'] : '';
            $kind_label = ['notify' => 'Me prévenir', 'trial' => 'Essai gratuit', 'get' => 'Demande'][$kind];
            $product = get_the_title($item);
            $id = wp_insert_post([
                'post_type' => 'chick_trial',
                'post_status' => 'private',
                'post_title' => $business !== '' ? $business : $name,
                'post_content' => $note,
            ]);
            if (!$id || is_wp_error($id)) {
                return new WP_REST_Response(['code' => 'save_failed'], 500);
            }
            foreach (['trial_product' => $product, 'trial_kind' => $kind_label, 'trial_name' => $name, 'trial_email' => $email, 'trial_phone' => $phone, 'trial_site' => $site, 'trial_type' => $type_label, 'trial_plan' => $plan_label, 'trial_lang' => $lang] as $k => $v) {
                update_post_meta($id, '_' . $k, $v);
            }
            set_transient('cts_trial_' . $ip, $n + 1, HOUR_IN_SECONDS);
            wp_mail(
                cts_notify_email(),
                $kind_label . ' : ' . $product . ' (' . ($business !== '' ? $business : $name) . ')',
                "Produit : {$product}\nDemande : {$kind_label}\nCommerce : {$business}\nType : {$type_label}\nForfait : {$plan_label}\nNom : {$name}\nCourriel : {$email}\nTéléphone : {$phone}\nSite actuel : {$site}\nLangue : {$lang}\n\nMessage :\n{$note}\n\nToutes les demandes : " . admin_url('edit.php?post_type=chick_trial'),
                ['Reply-To: ' . $name . ' <' . $email . '>']
            );
            return ['ok' => true];
        },
    ]);
});
