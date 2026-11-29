<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * الدفع على الموقع.
 *
 * PayPal: لا يقبل الجنيه المصري. وسيلة «PayPal» تحوّل قيمة الطلب إلى الدولار بسعر اليوم
 * وتعطي العميل رابط paypal.me بالمبلغ الدقيق، والطلب يبقى «معلّقاً» حتى يتحقّق المالك من
 * وصول المبلغ إلى حسابه. لا يُعلَّم أي طلب مدفوعاً تلقائياً.
 *
 * Paymob: لا يُعرض للعملاء إلا في الوضع الحي. الوضع التجريبي يقبل بطاقات اختبار منشورة
 * للعامة، فأي «دفعة» فيه ليست مالاً حقيقياً ويبقى طلبها معلّقاً.
 *
 * InstaPay: عبر «التحويل المصرفي المباشر» في WooCommerce (إعدادات فقط، لا كود).
 */

function abz_paypal_settings(): array
{
    $settings = get_option('woocommerce_abz_paypal_settings', []);
    return is_array($settings) ? $settings : [];
}

/** رقم من نصّ يكتبه المالك: يقبل الأرقام العربية والفاصلة العشرية العربية */
function abz_decimal(string $value): float
{
    $value = strtr(trim($value), [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '٫' => '.', ',' => '.',
    ]);
    return is_numeric($value) ? (float) $value : 0.0;
}

/**
 * الجنيهات المصرية مقابل دولار واحد: السعر اليدوي إن ضبطه المالك، وإلا آخر سعر محفوظ
 * (يُحدَّث في الخلفية إن مضى عليه نصف يوم). سعر أقدم من ثلاثة أيام لا يُعتمد. 0 = غير متاح.
 */
function abz_usd_rate(): float
{
    $manual = abz_decimal((string) (abz_paypal_settings()['manual_rate'] ?? ''));
    if ($manual > 0) {
        return $manual;
    }
    $saved = get_option('abz_usd_rate');
    if (!is_array($saved) || empty($saved['rate'])) {
        return abz_refresh_usd_rate();
    }
    $age = time() - (int) ($saved['at'] ?? 0);
    if ($age > 3 * DAY_IN_SECONDS) {
        return abz_refresh_usd_rate();
    }
    if ($age > 12 * HOUR_IN_SECONDS && !wp_next_scheduled('abz_refresh_usd_rate')) {
        wp_schedule_single_event(time(), 'abz_refresh_usd_rate');
    }
    return (float) $saved['rate'];
}

/** يجلب السعر من مصدر مجاني مفتوح (رخصة CC0) ومرآته، ويحفظه. يعيد 0 عند الفشل. */
function abz_refresh_usd_rate(): float
{
    if (get_transient('abz_usd_rate_wait')) {
        return 0.0;
    }
    set_transient('abz_usd_rate_wait', 1, 10 * MINUTE_IN_SECONDS);
    foreach ([
        'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.min.json',
        'https://latest.currency-api.pages.dev/v1/currencies/usd.min.json',
    ] as $url) {
        $response = wp_remote_get($url, ['timeout' => 6]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            continue;
        }
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        $rate = is_array($body) ? (float) ($body['usd']['egp'] ?? 0) : 0.0;
        if ($rate < 10 || $rate > 1000) {
            continue;
        }
        $rate = round($rate, 4);
        update_option('abz_usd_rate', [
            'rate' => $rate,
            'at' => time(),
            'date' => sanitize_text_field((string) ($body['date'] ?? '')),
            'source' => (string) wp_parse_url($url, PHP_URL_HOST),
        ], false);
        delete_transient('abz_usd_rate_wait');
        return $rate;
    }
    return 0.0;
}
add_action('abz_refresh_usd_rate', 'abz_refresh_usd_rate');

/** هامش يضيفه المالك على مبلغ الدولار (رسوم PayPal وفروق التحويل)، بين 0 و30% */
function abz_paypal_margin(): float
{
    return max(0.0, min(30.0, abz_decimal((string) (abz_paypal_settings()['margin'] ?? '0'))));
}

/**
 * مبلغ الدولار المقابل لقيمة بعملة المتجر، مقرَّباً لأعلى سنت حتى لا يقل ما يصل عن السعر
 * المعلن. '' عند التعذّر. الحساب نفسه في assets/paypal-blocks.js.
 */
function abz_usd_amount(float $total, string $currency): string
{
    if ($total <= 0) {
        return '';
    }
    if ($currency === 'USD') {
        return number_format($total, 2, '.', '');
    }
    $rate = $currency === 'EGP' ? abz_usd_rate() : 0.0;
    if ($rate <= 0) {
        return '';
    }
    $cents = ceil(round($total / $rate * (1 + abz_paypal_margin() / 100) * 100, 6));
    return number_format(max(1, $cents) / 100, 2, '.', '');
}

/** رابط paypal.me بالمبلغ والعملة. '' إن لم يُضبط اسم الحساب. */
function abz_paypal_link(string $usd): string
{
    $user = preg_replace('/[^A-Za-z0-9]/', '', (string) (abz_paypal_settings()['username'] ?? ''));
    return $user !== '' && $usd !== '' ? 'https://www.paypal.com/paypalme/' . $user . '/' . $usd . 'USD' : '';
}

/** عملات يقبلها PayPal (قائمة إضافة WooCommerce PayPal Payments نفسها) */
function abz_paypal_currencies(): array
{
    return (array) apply_filters('woocommerce_paypal_payments_supported_currencies', ['AUD', 'BRL', 'CAD', 'CHF', 'CZK', 'DKK', 'EUR', 'HKD', 'GBP', 'HUF', 'ILS', 'JPY', 'MXN', 'NOK', 'NZD', 'PHP', 'PLN', 'SGD', 'SEK', 'THB', 'TWD', 'USD']);
}

add_filter('woocommerce_payment_gateways', function ($gateways) {
    if (class_exists('WC_Payment_Gateway')) {
        require_once __DIR__ . '/gateway-paypal.php';
        $gateways[] = 'ABZ_Gateway_PayPal';
    }
    return $gateways;
});

add_action('woocommerce_blocks_payment_method_type_registration', function ($registry) {
    if (class_exists('Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
        require_once __DIR__ . '/gateway-paypal-blocks.php';
        $registry->register(new ABZ_Gateway_PayPal_Blocks());
    }
});

/* ── تعليمات الدفع للعميل: صفحة الشكر، وصفحة الطلب في حسابه، والبريد ── */
function abz_paypal_instructions(WC_Order $order, bool $plain = false): string
{
    $usd = (string) $order->get_meta('_abz_paypal_usd');
    $link = (string) $order->get_meta('_abz_paypal_link');
    if ($usd === '' || $link === '' || !$order->has_status(['on-hold', 'pending'])) {
        return '';
    }
    $number = $order->get_order_number();
    if ($plain) {
        return "\nأكمل الدفع عبر PayPal\nالمبلغ المطلوب: {$usd} USD\nرابط الدفع: {$link}\n"
            . "اكتب رقم الطلب ({$number}) في ملاحظة الدفع. يبقى الطلب معلّقاً حتى نتحقّق من وصول المبلغ، ثم نؤكده ونراسلك.\n\n";
    }
    return '<section class="abz-pay-box" style="border:1px solid #d9c9a3;border-radius:12px;padding:16px 20px;margin:0 0 24px;background:#fffaf0">'
        . '<h2 style="margin:0 0 8px;font-size:1.2em">أكمل الدفع عبر PayPal</h2>'
        . '<p style="margin:0 0 12px">المبلغ المطلوب: <strong dir="ltr">' . esc_html($usd) . ' USD</strong></p>'
        . '<p style="margin:0 0 12px"><a href="' . esc_url($link) . '" target="_blank" rel="noopener" style="display:inline-block;background:#0070ba;color:#fff;padding:10px 22px;border-radius:24px;text-decoration:none;font-weight:700">ادفع ' . esc_html($usd) . ' USD عبر PayPal</a></p>'
        . '<p style="margin:0">اكتب رقم الطلب <strong>' . esc_html($number) . '</strong> في ملاحظة الدفع. يبقى الطلب «معلّقاً» حتى نتحقّق من وصول المبلغ، ثم نؤكده ونراسلك.</p>'
        . '</section>';
}

add_action('woocommerce_thankyou_abz_paypal', function ($order_id) {
    $order = wc_get_order($order_id);
    if ($order) {
        echo abz_paypal_instructions($order); // phpcs:ignore -- مُهرَّب في الدالة
    }
}, 5);

add_action('woocommerce_view_order', function ($order_id) {
    $order = wc_get_order($order_id);
    if ($order && $order->get_payment_method() === 'abz_paypal') {
        echo abz_paypal_instructions($order); // phpcs:ignore
    }
}, 5);

add_action('woocommerce_email_before_order_table', function ($order, $sent_to_admin, $plain_text = false) {
    if (!$sent_to_admin && $order instanceof WC_Order && $order->get_payment_method() === 'abz_paypal') {
        echo abz_paypal_instructions($order, (bool) $plain_text); // phpcs:ignore
    }
}, 10, 3);

/* ── من يرى أي وسيلة دفع ── */
function abz_paymob_is_live(): bool
{
    $settings = get_option('woocommerce_paymob-main_settings');
    if (!is_array($settings)) {
        return false;
    }
    return ($settings['mode'] ?? '') === 'live' && strpos((string) ($settings['sec_key'] ?? ''), '_live_') !== false;
}

add_filter('woocommerce_available_payment_gateways', function ($gateways) {
    if (!is_array($gateways)) {
        return $gateways;
    }
    $staff = current_user_can('manage_woocommerce');
    // Paymob التجريبي للمالك وحده (للاختبار)
    if (!$staff && !abz_paymob_is_live()) {
        foreach (array_keys($gateways) as $id) {
            if (strpos((string) $id, 'paymob') === 0) {
                unset($gateways[$id]);
            }
        }
    }
    // الدفع الآلي عبر PayPal Payments يرفض الجنيه المصري؛ لا يُعرض للعملاء قبل تحويل العملة
    $currency_ok = in_array(get_woocommerce_currency(), abz_paypal_currencies(), true);
    if (!$staff && !$currency_ok) {
        foreach (array_keys($gateways) as $id) {
            if (strpos((string) $id, 'ppcp-') === 0) {
                unset($gateways[$id]);
            }
        }
    }
    // حين يعمل الدفع الآلي يُستغنى عن رابط paypal.me
    if ($currency_ok && isset($gateways['ppcp-gateway'], $gateways['abz_paypal'])) {
        unset($gateways['abz_paypal']);
    }
    return $gateways;
}, 1000);

/*
 * نقاط Paymob العامة لدفع «Pixel» تُنشئ الطلب خارج فحص وسائل الدفع في WooCommerce؛
 * تُغلق أمام غير المالك ما دام Paymob تجريبياً.
 */
function abz_paymob_block_test_ajax(): void
{
    if (!abz_paymob_is_live() && !current_user_can('manage_woocommerce')) {
        wp_send_json_error(['message' => 'الدفع عبر Paymob غير متاح حالياً.'], 403);
    }
}
foreach (['create_order', 'update_pixel_data', 'paymob_sync_pixel_intention'] as $abz_action) {
    add_action('wp_ajax_' . $abz_action, 'abz_paymob_block_test_ajax', 0);
    add_action('wp_ajax_nopriv_' . $abz_action, 'abz_paymob_block_test_ajax', 0);
}
unset($abz_action);

/* «دفعة» Paymob في الوضع التجريبي ليست مالاً حقيقياً: يبقى الطلب معلّقاً بملاحظة واضحة */
add_filter('woocommerce_payment_complete_order_status', function ($status, $order_id, $order = null) {
    $order = $order instanceof WC_Order ? $order : wc_get_order($order_id);
    if ($order && strpos((string) $order->get_payment_method(), 'paymob') === 0 && !abz_paymob_is_live()) {
        $order->add_order_note('Paymob في الوضع التجريبي: هذه دفعة اختبار ولم يُحصَّل أي مبلغ حقيقي، فبقي الطلب «معلّقاً».');
        return 'on-hold';
    }
    return $status;
}, PHP_INT_MAX, 3);

/*
 * عنوان إشعار الدفع والرجوع مع كل دفعة: إعدادات التكامل في حساب Paymob قد تبقى على نطاق قديم
 * (كما كانت على نطاق التجربة)، والإضافة لا ترسل عنواناً مع الدفعة، فيضيع تأكيد الدفع.
 */
add_filter('paymob_intention_data', function ($data) {
    if (is_array($data)) {
        $url = add_query_arg(['wc-api' => 'paymob_callback'], home_url('/'));
        $data['notification_url'] = $url;
        $data['redirection_url'] = $url;
    }
    return $data;
}, 20);

/*
 * خلل في Paymob 4.1.16: معالج الرجوع بعد الدفع (?wc-api=paymob_callback) ينشئ Paymob_Gateway،
 * وهذه لا تُحمَّل بعد «الإعداد اليدوي» لأنه يحذف بوابتها القديمة، فيتوقف تأكيد الدفع بخطأ فادح.
 */
add_action('woocommerce_api_paymob_callback', function () {
    if (class_exists('Paymob_Gateway', false)) {
        return;
    }
    $dir = WP_PLUGIN_DIR . '/paymob-for-woocommerce/includes/gateways/';
    if (!is_readable($dir . 'class-gateway-paymob.php') || !is_readable($dir . 'class-paymob-payment.php')) {
        return;
    }
    if (!class_exists('Paymob_Payment', false)) {
        require_once $dir . 'class-paymob-payment.php';
    }
    require_once $dir . 'class-gateway-paymob.php';
}, 1);
