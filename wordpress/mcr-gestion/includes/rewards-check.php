<?php
/**
 * Gift check at order time (wheel and referral gifts are for one person, once).
 *
 * The spin is not verified by SMS, so the store checks when the gift is used:
 *  - every order using a wheel or referral gift is marked "Cadeau à confirmer": staff call the
 *    number before preparing, then click "Cadeau confirmé";
 *  - signs of a repeat are listed in red on the order: same name as an earlier customer with another
 *    number, or same internet connection or device as another winner who already used a gift;
 *  - pickup orders get a reminder to check the name and number at the counter (no delivery
 *    address to compare with earlier orders);
 *  - the admin "new order" email says the same.
 * Nothing is refused automatically here (two different people can share a name or a connection):
 * staff decide, and can remove the gift or cancel the order.
 */
defined('ABSPATH') || exit;

/** Lower-case, no accents, letters only: "Marie-Ève  Tremblay" -> "marieevetremblay". */
function mcr_gc_name(string $first, string $last): string
{
    return preg_replace('/[^a-z]/', '', remove_accents(strtolower($first . $last)));
}

/** The reward coupons used by an order: [code => kind]. */
function mcr_gc_gifts(WC_Order $o): array
{
    $out = [];
    foreach ($o->get_coupon_codes() as $code) {
        $id = wc_get_coupon_id_by_code($code);
        $kind = $id ? (string) get_post_meta($id, '_mcr_reward', true) : '';
        if (in_array($kind, ['wheel', 'friend'], true)) {
            $out[$code] = $kind;
        }
    }
    return $out;
}

/** Signs that this gift may go to someone who already had one or already ordered. */
function mcr_gc_risks(WC_Order $o, array $gifts): array
{
    global $wpdb;
    $risks = [];
    $digits = mcr_phone_digits($o->get_billing_phone());
    $statuses = mcr_real_order_statuses();

    // 1. Same name as an earlier customer who ordered with another phone number.
    $name = mcr_gc_name($o->get_billing_first_name(), $o->get_billing_last_name());
    if (strlen($name) >= 6) {
        $prev = wc_get_orders([
            'status' => $statuses, 'type' => 'shop_order', 'limit' => 20, 'exclude' => [$o->get_id()],
            'billing_last_name' => $o->get_billing_last_name(),
        ]);
        foreach ($prev as $p) {
            if (mcr_gc_name($p->get_billing_first_name(), $p->get_billing_last_name()) === $name && mcr_phone_digits($p->get_billing_phone()) !== $digits) {
                $risks[] = sprintf('Même nom qu’une commande précédente : n° %d (%s, %s).', $p->get_id(), $p->get_billing_phone(), wc_format_datetime($p->get_date_created()));
                break;
            }
        }
    }

    // 2. Wheel: same connection or device as another winner whose gift was already used.
    if (in_array('wheel', $gifts, true) && function_exists('mcr_rw_table')) {
        $row = mcr_rw_row_by('phone', $digits);
        if ($row) {
            $others = $wpdb->get_results($wpdb->prepare( // phpcs:ignore
                'SELECT phone, coupon FROM ' . mcr_rw_table() . " WHERE id <> %d AND coupon <> '' AND ((ip <> '' AND ip = %s) OR (device <> '' AND device = %s)) LIMIT 10",
                $row->id, (string) $row->ip, (string) $row->device
            ));
            foreach ((array) $others as $x) {
                $cid = wc_get_coupon_id_by_code($x->coupon);
                if ($cid && (new WC_Coupon($cid))->get_usage_count() > 0) {
                    $risks[] = sprintf('Roue tournée depuis la même connexion internet ou le même appareil qu’un autre gagnant qui a déjà utilisé son cadeau (+%s).', $x->phone);
                    break;
                }
            }
        }
    }

    return $risks;
}

/** Mark an order that uses a gift (once). */
function mcr_gc_mark($order_id): void
{
    $o = $order_id instanceof WC_Order ? $order_id : wc_get_order($order_id);
    if (!$o || $o->get_meta('_mcr_gift_check')) {
        return;
    }
    $gifts = mcr_gc_gifts($o);
    if (!$gifts) {
        return;
    }
    $risks = mcr_gc_risks($o, $gifts);
    $pickup = function_exists('mcr_order_fulfilment') && mcr_order_fulfilment($o) === 'pickup';
    $o->update_meta_data('_mcr_gift_check', wp_json_encode(['state' => 'todo', 'codes' => array_keys($gifts), 'risks' => $risks, 'pickup' => $pickup, 'at' => time()]));
    $o->save();
    $o->add_order_note(
        'Cadeau de bienvenue utilisé (' . strtoupper(implode(', ', array_keys($gifts))) . ') : appelez le ' . $o->get_billing_phone() . ' pour confirmer avant de préparer la commande.'
        . ($pickup ? "\nRetrait en magasin : vérifiez le nom et le numéro au comptoir." : '')
        . ($risks ? "\nÀ vérifier :\n- " . implode("\n- ", $risks) : '')
    );
}
add_action('woocommerce_checkout_order_processed', 'mcr_gc_mark', 30);
add_action('woocommerce_order_status_processing', 'mcr_gc_mark', 30);
add_action('woocommerce_order_status_on-hold', 'mcr_gc_mark', 30);

function mcr_gc_data(WC_Order $o): ?array
{
    $d = json_decode((string) $o->get_meta('_mcr_gift_check'), true);
    return is_array($d) ? $d : null;
}

// Order screen: a box under the delivery / pickup banner, with a "confirmed" button.
add_action('woocommerce_admin_order_data_after_payment_info', function ($o) {
    if (!$o instanceof WC_Order || !($d = mcr_gc_data($o))) {
        return;
    }
    $ok = $d['state'] === 'ok';
    $risky = !empty($d['risks']);
    echo '<div class="mcr-gc mcr-gc--' . ($ok ? 'ok' : ($risky ? 'risk' : 'todo')) . '"><strong>' . ($ok ? '✓ Cadeau confirmé' : '🎁 Cadeau à confirmer par téléphone') . '</strong>';
    echo '<p>Code : ' . esc_html(strtoupper(implode(', ', (array) $d['codes']))) . ($ok ? '' : ' · Appelez le <a href="tel:' . esc_attr($o->get_billing_phone()) . '">' . esc_html($o->get_billing_phone()) . '</a> avant de préparer.') . '</p>';
    if (!$ok && !empty($d['pickup'])) {
        echo '<p>Retrait en magasin : vérifiez le nom et le numéro au comptoir (pas d’adresse à comparer).</p>';
    }
    if (!$ok && $risky) {
        echo '<ul>';
        foreach ((array) $d['risks'] as $r) {
            echo '<li>' . esc_html($r) . '</li>';
        }
        echo '</ul>';
    }
    if (!$ok) {
        $url = wp_nonce_url(admin_url('admin-post.php?action=mcr_gc_ok&order=' . $o->get_id()), 'mcr_gc_ok_' . $o->get_id());
        echo '<p><a class="button button-primary" href="' . esc_url($url) . '">Cadeau confirmé</a> <span class="description">Si ce n’est pas une première commande : retirez le code dans « Articles » ou annulez la commande.</span></p>';
    }
    echo '</div>';
}, 20);

add_action('admin_post_mcr_gc_ok', function () {
    $id = absint($_GET['order'] ?? 0); // phpcs:ignore WordPress.Security.NonceVerification
    check_admin_referer('mcr_gc_ok_' . $id);
    if (!current_user_can('edit_shop_orders')) {
        wp_die('', 403);
    }
    $o = wc_get_order($id);
    if ($o && ($d = mcr_gc_data($o))) {
        $d['state'] = 'ok';
        $o->update_meta_data('_mcr_gift_check', wp_json_encode($d));
        $o->save();
        $o->add_order_note('Cadeau confirmé par ' . wp_get_current_user()->display_name . '.');
    }
    wp_safe_redirect(wp_get_referer() ?: admin_url('admin.php?page=wc-orders&action=edit&id=' . $id));
    exit;
});

// Orders list: a small badge under the delivery / pickup pill.
foreach (['manage_shop_order_posts_custom_column' => 2, 'manage_woocommerce_page_wc-orders_custom_column' => 2] as $hook => $args) {
    add_action($hook, function ($column, $order) {
        if ($column !== 'mcr_mode') {
            return;
        }
        $order = $order instanceof WC_Order ? $order : wc_get_order($order);
        $d = $order ? mcr_gc_data($order) : null;
        if ($d && $d['state'] !== 'ok') {
            echo '<span class="mcr-gc-badge' . (!empty($d['risks']) ? ' is-risk' : '') . '">🎁 Cadeau à confirmer</span>';
        }
    }, 21, $args);
}

add_action('admin_head', function () {
    echo '<style>.mcr-gc{clear:both;margin:12px 0 0;padding:10px 12px;border-radius:6px;border:1px solid #e6b74f;background:#fff8e5}.mcr-gc p{margin:4px 0}.mcr-gc ul{margin:4px 0 4px 18px;list-style:disc;color:#a1281e}.mcr-gc--risk{border-color:#d63638;background:#fcf0f1}.mcr-gc--ok{border-color:#00a32a;background:#edfaef}'
        . '.mcr-gc-badge{display:inline-block;margin-top:4px;padding:2px 8px;border-radius:10px;background:#fff1c7;color:#6b4a00;font-size:11px;font-weight:600}.mcr-gc-badge.is-risk{background:#fcdcdc;color:#8a1f17}</style>';
});

// Admin "new order" email.
add_action('woocommerce_email_order_meta', function ($o, $sent_to_admin) {
    if (!$sent_to_admin || !$o instanceof WC_Order || !($d = mcr_gc_data($o)) || $d['state'] === 'ok') {
        return;
    }
    echo '<p style="padding:10px;border:1px solid #e6b74f;background:#fff8e5"><strong>🎁 Cadeau de bienvenue utilisé (' . esc_html(strtoupper(implode(', ', (array) $d['codes']))) . ')</strong><br>Appelez le ' . esc_html($o->get_billing_phone()) . ' pour confirmer avant de préparer.'
        . ($d['risks'] ? '<br><span style="color:#a1281e">À vérifier : ' . esc_html(implode(' ', (array) $d['risks'])) . '</span>' : '') . '</p>';
}, 20, 2);
