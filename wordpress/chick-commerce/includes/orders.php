<?php
/**
 * Order steps for the store team. Payment status stays WooCommerce's own
 * (Paiement en attente, En cours = payée, Remboursée…); these steps follow
 * the order after payment:
 *   En cours → En préparation → Prête au retrait / En livraison → Terminée.
 * The customer receives a short email (in their language) at "Prête au
 * retrait" and "En livraison".
 */
defined('ABSPATH') || exit;

function chk_order_steps(): array
{
    return [
        'wc-chk-preparing' => ['fr' => 'En préparation', 'en' => 'Being prepared'],
        'wc-chk-ready' => ['fr' => 'Prête au retrait', 'en' => 'Ready for pickup'],
        'wc-chk-out' => ['fr' => 'En livraison', 'en' => 'Out for delivery'],
    ];
}

add_action('init', function () {
    foreach (chk_order_steps() as $key => $label) {
        register_post_status($key, [
            'label' => $label['fr'],
            'public' => false,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            /* translators: %s: number of orders */
            'label_count' => _n_noop($label['fr'] . ' <span class="count">(%s)</span>', $label['fr'] . ' <span class="count">(%s)</span>'),
        ]);
    }
});

// Insert the steps right after "En cours" (processing).
add_filter('wc_order_statuses', function ($statuses) {
    $en = !is_admin() && chk_is_en();
    $out = [];
    foreach ($statuses as $k => $v) {
        $out[$k] = $v;
        if ($k === 'wc-processing') {
            foreach (chk_order_steps() as $key => $label) {
                $out[$key] = $en ? $label['en'] : $label['fr'];
            }
        }
    }
    return $out;
});

// The steps come after payment: count them as paid (reports, stock, downloads).
add_filter('woocommerce_order_is_paid_statuses', fn($s) => array_merge($s, ['chk-preparing', 'chk-ready', 'chk-out']));
add_filter('woocommerce_reports_order_statuses', function ($s) {
    return is_array($s) && in_array('processing', $s, true) ? array_merge($s, ['chk-preparing', 'chk-ready', 'chk-out']) : $s;
});
add_filter('woocommerce_analytics_actionable_order_statuses', fn($s) => array_merge((array) $s, ['chk-preparing']));
add_filter('woocommerce_valid_order_statuses_for_order_again', fn($s) => array_merge((array) $s, ['chk-ready', 'chk-out']));

// Bulk actions in the orders list ("Changer l'état : …").
foreach (['bulk_actions-edit-shop_order', 'bulk_actions-woocommerce_page_wc-orders'] as $hook) {
    add_filter($hook, function ($actions) {
        foreach (chk_order_steps() as $key => $label) {
            $actions['mark_' . substr($key, 3)] = 'Changer l’état : ' . $label['fr'];
        }
        return $actions;
    }, 20);
}

// Quick buttons in the orders list, for the next step only.
add_filter('woocommerce_admin_order_actions', function ($actions, WC_Order $order) {
    $mode = function_exists('chk_order_fulfilment') ? chk_order_fulfilment($order) : '';
    $next = [];
    if ($order->has_status(['processing', 'on-hold'])) {
        $next[] = 'chk-preparing';
    }
    if ($order->has_status(['processing', 'chk-preparing'])) {
        $next[] = $mode === 'pickup' ? 'chk-ready' : 'chk-out';
    }
    if ($order->has_status(['chk-ready', 'chk-out'])) {
        $next[] = 'completed';
    }
    if (!$next) {
        return $actions;
    }
    unset($actions['processing'], $actions['complete']);
    $labels = ['chk-preparing' => 'En préparation', 'chk-ready' => 'Prête au retrait', 'chk-out' => 'En livraison', 'completed' => $mode === 'pickup' ? 'Récupérée (terminée)' : 'Livrée (terminée)'];
    foreach ($next as $st) {
        $actions[$st] = [
            'url' => wp_nonce_url(admin_url('admin-ajax.php?action=woocommerce_mark_order_status&status=' . $st . '&order_id=' . $order->get_id()), 'woocommerce-mark-order-status'),
            'name' => $labels[$st],
            'action' => $st === 'completed' ? 'complete' : $st,
        ];
    }
    return $actions;
}, 10, 2);

// Colors for the steps in the orders list, and icons for the quick buttons.
add_action('admin_head', function () {
    echo '<style>
.order-status.status-chk-preparing{background:#fde9c8;color:#7a4d00}
.order-status.status-chk-ready{background:#d8f0dc;color:#1d5c2a}
.order-status.status-chk-out{background:#dbe4ff;color:#26368f}
.wc-action-button-chk-preparing::after{content:"\f464"!important;font-family:dashicons!important}
.wc-action-button-chk-ready::after{content:"\f312"!important;font-family:dashicons!important}
.wc-action-button-chk-out::after{content:"\f17c"!important;font-family:dashicons!important}
</style>';
});

// ---------------------------------------------------------------- Delivery or pickup, impossible to miss
// Blue = delivery, orange = pickup: a "Mode" column with the address or the pickup time, a coloured edge on
// the row, "Livraisons / Retraits" filters above the list, and a banner at the top of each order.

/** Short details for an order: city (delivery) or pickup time. */
function chk_order_mode_detail(WC_Order $o, string $mode): string
{
    if ($mode === 'pickup') {
        $slot = (string) $o->get_meta('_chk_pickup_slot');
        return $slot !== '' && function_exists('chk_order_slot_text') ? chk_order_slot_text($o, false) : ($slot !== '' ? $slot : 'Heure non choisie');
    }
    $city = trim($o->get_shipping_city() ?: $o->get_billing_city());
    $street = trim($o->get_shipping_address_1() ?: $o->get_billing_address_1());
    return trim($street . ($city ? ', ' . $city : ''), ', ');
}

function chk_order_mode_pill(WC_Order $o, bool $big = false): string
{
    $mode = chk_order_fulfilment($o);
    if (!$mode) {
        return '';
    }
    $pick = $mode === 'pickup';
    $detail = chk_order_mode_detail($o, $mode);
    return '<span class="chk-mode chk-mode--' . $mode . ($big ? ' chk-mode--big' : '') . '" title="' . esc_attr(($pick ? 'Retrait' : 'Livraison') . ($detail !== '' ? ' : ' . $detail : '')) . '"><span class="dashicons dashicons-' . ($pick ? 'store' : 'car') . '"></span><span><b>' . ($pick ? 'RETRAIT' : 'LIVRAISON') . '</b>'
        . ($detail !== '' ? '<small>' . esc_html($detail) . '</small>' : '') . '</span></span>';
}

add_action('admin_head', function () {
    echo '<style>
.chk-mode{display:inline-flex;align-items:center;gap:6px;padding:4px 10px 4px 6px;border-radius:8px;line-height:1.15;max-width:100%;box-sizing:border-box;overflow:hidden}
.chk-mode > span:last-child{min-width:0}
.chk-mode .dashicons{font-size:20px;width:20px;height:20px}
.chk-mode b{display:block;font-size:12px;letter-spacing:.06em}
.chk-mode small{display:block;font-size:11px;opacity:.85;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.chk-mode--delivery{background:#dbe7ff;color:#1e3a8a}
.chk-mode--pickup{background:#ffe7cc;color:#8a4200}
.chk-mode--big{display:flex;gap:14px;padding:14px 18px;border-radius:12px;margin:14px 0 6px;font-size:15px}
.chk-mode--big .dashicons{font-size:34px;width:34px;height:34px}
.chk-mode--big b{font-size:20px;letter-spacing:.04em}
.chk-mode--big small{font-size:14px;max-width:none;white-space:normal}
.column-chk_mode{width:230px}
.subsubsub .dashicons{font-size:16px;width:16px;height:16px;vertical-align:-3px}
tr:has(.chk-mode--delivery) > *:first-child{box-shadow:inset 5px 0 0 #2563eb}
tr:has(.chk-mode--pickup) > *:first-child{box-shadow:inset 5px 0 0 #f08a24}
.subsubsub .chk-v-delivery{color:#1e3a8a;font-weight:600}.subsubsub .chk-v-pickup{color:#8a4200;font-weight:600}
</style>';
});

// "Mode" column right after the order number.
foreach (['manage_edit-shop_order_columns', 'manage_woocommerce_page_wc-orders_columns'] as $hook) {
    add_filter($hook, function ($cols) {
        $out = [];
        foreach ($cols as $k => $v) {
            $out[$k] = $v;
            if ($k === 'order_number') {
                $out['chk_mode'] = 'Livraison / retrait';
            }
        }
        return isset($out['chk_mode']) ? $out : $cols + ['chk_mode' => 'Livraison / retrait'];
    }, 20);
}
foreach (['manage_shop_order_posts_custom_column' => 2, 'manage_woocommerce_page_wc-orders_custom_column' => 2] as $hook => $args) {
    add_action($hook, function ($column, $order) {
        if ($column !== 'chk_mode') {
            return;
        }
        $order = $order instanceof WC_Order ? $order : wc_get_order($order);
        if ($order && function_exists('chk_order_fulfilment')) {
            echo chk_order_mode_pill($order); // phpcs:ignore WordPress.Security.EscapeOutput
        }
    }, 20, $args);
}

// Filters "Livraisons (n) | Retraits (n)" above the list (?chk_mode=delivery|pickup).
function chk_order_mode_filter(): string
{
    $m = sanitize_key(wp_unslash($_GET['chk_mode'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification
    return in_array($m, ['delivery', 'pickup'], true) ? $m : '';
}
foreach (['views_woocommerce_page_wc-orders', 'views_edit-shop_order'] as $hook) {
    add_filter($hook, function ($views) {
        $cur = chk_order_mode_filter();
        $count = function ($mode) {
            $key = 'chk_mode_count_' . $mode;
            $n = get_transient($key);
            if ($n === false) {
                $n = (int) wc_get_orders(['limit' => 1, 'paginate' => true, 'return' => 'ids', 'status' => array_keys(wc_get_order_statuses()), 'meta_key' => '_chk_fulfilment', 'meta_value' => $mode])->total;
                set_transient($key, $n, 5 * MINUTE_IN_SECONDS);
            }
            return (int) $n;
        };
        foreach (['delivery' => 'Livraisons', 'pickup' => 'Retraits'] as $mode => $label) {
            $url = add_query_arg('chk_mode', $mode, remove_query_arg(['chk_mode', 'paged']));
            $views['chk_' . $mode] = '<a href="' . esc_url($url) . '" class="chk-v-' . $mode . ($cur === $mode ? ' current' : '') . '">' . '<span class="dashicons dashicons-' . ($mode === 'pickup' ? 'store' : 'car') . '"></span> ' . $label . ' <span class="count">(' . $count($mode) . ')</span></a>';
        }
        if ($cur) {
            foreach ($views as $k => $v) {
                if (!str_starts_with($k, 'chk_')) {
                    $views[$k] = str_replace(' class="current"', '', $v);
                }
            }
        }
        return $views;
    });
}
add_filter('woocommerce_order_list_table_prepare_items_query_args', function ($args) {
    if ($m = chk_order_mode_filter()) {
        $args['meta_query'] = array_merge((array) ($args['meta_query'] ?? []), [['key' => '_chk_fulfilment', 'value' => $m]]);
    }
    return $args;
});
add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() && $q->is_main_query() && $q->get('post_type') === 'shop_order' && ($m = chk_order_mode_filter())) {
        $q->set('meta_query', array_merge((array) $q->get('meta_query'), [['key' => '_chk_fulfilment', 'value' => $m]]));
    }
});
add_action('woocommerce_new_order', function () {
    delete_transient('chk_mode_count_delivery');
    delete_transient('chk_mode_count_pickup');
});

// Big banner at the top of an order (inside the order box, under the title).
add_action('woocommerce_admin_order_data_after_payment_info', function ($o) {
    if (!$o instanceof WC_Order || !function_exists('chk_order_fulfilment')) {
        return;
    }
    $pill = chk_order_mode_pill($o, true);
    if ($pill) {
        $hint = chk_order_fulfilment($o) === 'pickup' ? 'Le client vient chercher sa commande' . (chk_store_address() !== '' ? ' au ' . chk_store_address() : ' au magasin') . '.' : 'À livrer à l’adresse du client.';
        echo str_replace('</span></span>', '<small>' . esc_html($hint) . '</small></span></span>', $pill); // phpcs:ignore
    }
});

// Orders saved before this existed: record delivery or pickup once, so the filters count them.
add_action('admin_init', function () {
    if (get_option('chk_mode_backfill_v1') || !current_user_can('manage_woocommerce') || !function_exists('chk_order_fulfilment')) {
        return;
    }
    $ids = wc_get_orders(['limit' => 400, 'return' => 'ids', 'status' => array_keys(wc_get_order_statuses()), 'meta_key' => '_chk_fulfilment', 'meta_compare' => 'NOT EXISTS']);
    foreach ($ids as $id) {
        $o = wc_get_order($id);
        $m = $o ? chk_order_fulfilment($o) : '';
        if ($m) {
            $o->update_meta_data('_chk_fulfilment', $m);
            $o->save_meta_data();
        }
    }
    if (count($ids) < 400) {
        update_option('chk_mode_backfill_v1', 1, false);
    }
});

// ---------------------------------------------------------------- Customer emails

add_action('woocommerce_order_status_changed', function ($order_id, $from, $to, $order) {
    if (!in_array($to, ['chk-ready', 'chk-out'], true) || !$order instanceof WC_Order) {
        return;
    }
    $email = $order->get_billing_email();
    if (!$email || $order->get_meta('_chk_notified_' . $to)) {
        return;
    }
    $en = $order->get_meta('_chk_lang') === 'en';
    $store = chk_setting('store');
    $num = $order->get_order_number();
    $name = $order->get_billing_first_name();
    if ($to === 'chk-ready') {
        $subject = $en ? "Your order #{$num} is ready for pickup" : "Votre commande n° {$num} est prête au retrait";
        $lines = $en
            ? ["Hello {$name},", "Your order #{$num} is ready. You can pick it up at {$store['street']}, {$store['city']}.", (string) chk_setting('pickup', 'instructions_en')]
            : ["Bonjour {$name},", "Votre commande n° {$num} est prête. Vous pouvez la récupérer au {$store['street']}, {$store['city']}.", (string) chk_setting('pickup', 'instructions_fr')];
    } else {
        $subject = $en ? "Your order #{$num} is on its way" : "Votre commande n° {$num} est en route";
        $lines = $en
            ? ["Hello {$name},", "Your order #{$num} has left the store and is on its way to you.", (string) chk_setting('delivery', 'instructions_en')]
            : ["Bonjour {$name},", "Votre commande n° {$num} a quitté le magasin et est en route vers vous.", (string) chk_setting('delivery', 'instructions_fr')];
    }
    if ($to === 'chk-ready') {
        $lines = apply_filters('chk_ready_email_lines', $lines, $order, $en);
    }
    $lines[] = $en ? "Questions? Call us at {$store['phone']} or write on WhatsApp." : "Une question ? Appelez-nous au {$store['phone']} ou écrivez-nous sur WhatsApp.";
    $lines[] = $store['name'];
    $mailer = WC()->mailer();
    $body = $mailer->wrap_message($subject, wpautop(esc_html(implode("\n\n", array_filter($lines)))));
    $mailer->send($email, $subject, $body);
    $order->update_meta_data('_chk_notified_' . $to, time());
    $order->add_order_note(($to === 'chk-ready' ? 'Courriel « prête au retrait »' : 'Courriel « en livraison »') . ' envoyé au client.');
    $order->save();
}, 10, 4);

// Show the "Actions" column (quick step buttons) in the orders list by default.
add_filter('default_hidden_columns', function ($hidden, $screen) {
    if ($screen && in_array($screen->id, ['woocommerce_page_wc-orders', 'edit-shop_order'], true)) {
        $hidden = array_values(array_diff((array) $hidden, ['wc_actions']));
    }
    return $hidden;
}, 20, 2);
