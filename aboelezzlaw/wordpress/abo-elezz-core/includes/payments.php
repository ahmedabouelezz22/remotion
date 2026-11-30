<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * الدفع على الموقع.
 *
 * PayPal: لا يقبل الجنيه المصري، فيُحوَّل مبلغ الطلب إلى الدولار بسعر اليوم.
 *  - الوضع الآلي (رمز التاجر مضبوط): يدفع العميل في صفحة PayPal بالمبلغ الدقيق لحساب
 *    المؤسسة التجاري، ويتأكد الطلب تلقائياً حين يصل إشعار PayPal (IPN) ويُتحقَّق منه لدى
 *    PayPal نفسه: المستلم حساب المؤسسة، والعملة والمبلغ مطابقان، والمعاملة غير مكرّرة.
 *    إن لم يصل الإشعار يبقى الطلب كما هو ويؤكده المالك بنفسه؛ لا تأكيد بلا تحقّق.
 *  - الوضع اليدوي (بلا رمز تاجر): رابط paypal.me بالمبلغ، ويؤكد المالك الطلب بنفسه.
 *
 * Paymob: خانات البطاقة (Pixel) تظهر للعملاء حتى قبل التفعيل الحي، بقرار المالك، مع
 * عبارة «قيد التفعيل». أي «دفعة» في الوضع التجريبي ليست مالاً حقيقياً ويبقى طلبها معلّقاً.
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

/** رمز التاجر في PayPal (13 حرفاً ورقماً، من «معلومات النشاط التجاري») أو '' */
function abz_paypal_merchant_id(): string
{
    $id = strtoupper(trim((string) (abz_paypal_settings()['merchant_id'] ?? '')));
    return preg_match('/^[A-Z0-9]{13}$/', $id) ? $id : '';
}

/** رابط صفحة الدفع في PayPal لطلب بمبلغه بالدولار المحفوظ معه. '' إن تعذّر. */
function abz_paypal_checkout_url(WC_Order $order): string
{
    $merchant = abz_paypal_merchant_id();
    $usd = (string) $order->get_meta('_abz_paypal_usd');
    if ($merchant === '' || $usd === '') {
        return '';
    }
    $args = array_filter([
        'cmd' => '_xclick',
        'business' => $merchant,
        'item_name' => mb_substr('طلب رقم ' . $order->get_order_number() . ' — مؤسسة أبو العز للمحاماة', 0, 120),
        'item_number' => (string) $order->get_order_number(),
        'amount' => $usd,
        'currency_code' => 'USD',
        'quantity' => '1',
        'invoice' => 'ABZ-' . $order->get_id(),
        'custom' => $order->get_id() . '|' . $order->get_order_key(),
        'notify_url' => add_query_arg('wc-api', 'abz_paypal_ipn', home_url('/')),
        'return' => $order->get_checkout_order_received_url(),
        'cancel_return' => $order->get_cancel_order_url_raw(),
        'rm' => '1',
        'no_shipping' => '1',
        'no_note' => '1',
        'charset' => 'utf-8',
        'email' => $order->get_billing_email(),
        'first_name' => $order->get_billing_first_name(),
        'last_name' => $order->get_billing_last_name(),
    ], fn($v) => $v !== '');
    return 'https://www.paypal.com/cgi-bin/webscr?' . http_build_query($args, '', '&', PHP_QUERY_RFC3986);
}

/**
 * ما يُفعل بإشعار PayPal بعد أن يؤكد PayPal أنه منه. دالة نقية (تُختبر بلا ووردبريس).
 * $order: exists, key_ok, method, usd (المبلغ المطلوب بالدولار), paid, txn (رقم معاملة مسجّل).
 * يعيد [الإجراء، الملاحظة]؛ الإجراء: complete | hold | fail | refund | note | ignore.
 */
function abz_paypal_ipn_decide(array $ipn, array $order, string $merchant): array
{
    $txn = (string) ($ipn['txn_id'] ?? '');
    $status = (string) ($ipn['payment_status'] ?? '');
    if (!empty($ipn['test_ipn'])) {
        return ['ignore', 'إشعار من بيئة PayPal التجريبية'];
    }
    if ($merchant === '' || strcasecmp((string) ($ipn['receiver_id'] ?? ''), $merchant) !== 0) {
        return ['ignore', 'المستلم ليس حساب المؤسسة'];
    }
    if (empty($order['exists']) || empty($order['key_ok']) || ($order['method'] ?? '') !== 'abz_paypal') {
        return ['ignore', 'طلب غير معروف'];
    }
    $usd = (string) ($order['usd'] ?? '');
    $gross = number_format(abs((float) ($ipn['mc_gross'] ?? 0)), 2, '.', '');
    $currency = strtoupper((string) ($ipn['mc_currency'] ?? ''));
    switch ($status) {
        case 'Completed':
            if (!empty($order['paid'])) {
                return ['ignore', 'الطلب مدفوع من قبل'];
            }
            if ($txn !== '' && $txn === (string) ($order['txn'] ?? '')) {
                return ['ignore', 'معاملة مكرّرة'];
            }
            if ($currency !== 'USD' || $usd === '' || $gross !== $usd) {
                return ['hold', sprintf('وصلت دفعة PayPal بمبلغ %s %s والمطلوب %s USD (المعاملة %s). راجع حسابك على PayPal قبل تأكيد الطلب.', $gross, $currency, $usd ?: '?', $txn)];
            }
            return ['complete', sprintf('تم الدفع عبر PayPal: %s USD — رقم المعاملة %s.', $gross, $txn)];
        case 'Pending':
            $reasons = [
                'multi_currency' => 'يلزم قبول الدفعة يدوياً من حسابك على PayPal لأنها بعملة غير مفعّلة فيه',
                'paymentreview' => 'الدفعة قيد مراجعة PayPal',
                'unilateral' => 'الحساب المستلم غير مكتمل التسجيل',
                'verify' => 'يلزم توثيق حسابك على PayPal لاستلام الدفعة',
                'echeck' => 'الدفع بشيك إلكتروني لم يُصرف بعد',
                'intl' => 'يلزم قبول الدفعة الدولية يدوياً من حسابك على PayPal',
            ];
            $reason = $reasons[(string) ($ipn['pending_reason'] ?? '')] ?? ('السبب: ' . sanitize_key((string) ($ipn['pending_reason'] ?? 'غير مذكور')));
            return ['hold', sprintf('دفعة PayPal معلّقة (%s USD): %s. المعاملة %s.', $gross, $reason, $txn)];
        case 'Denied':
        case 'Failed':
        case 'Expired':
        case 'Voided':
            return empty($order['paid'])
                ? ['fail', sprintf('لم تكتمل دفعة PayPal (%s). المعاملة %s.', $status, $txn)]
                : ['note', sprintf('إشعار PayPal بحالة %s لطلب مدفوع. المعاملة %s.', $status, $txn)];
        case 'Refunded':
            return (float) $gross >= (float) $usd && $usd !== ''
                ? ['refund', sprintf('رُدّ المبلغ كاملاً عبر PayPal (%s USD). المعاملة %s.', $gross, $txn)]
                : ['note', sprintf('رُدّ جزء من المبلغ عبر PayPal (%s USD). المعاملة %s.', $gross, $txn)];
        case 'Reversed':
            return ['hold', sprintf('سحب العميل الدفعة أو فتح نزاعاً في PayPal (%s USD). المعاملة %s. راجع حسابك.', $gross, $txn)];
        case 'Canceled_Reversal':
            return ['note', sprintf('أُغلق النزاع وعاد المبلغ (%s USD). المعاملة %s.', $gross, $txn)];
    }
    return ['note', sprintf('إشعار PayPal بحالة «%s». المعاملة %s.', sanitize_text_field($status), $txn)];
}

/*
 * إشعار الدفع من PayPal (IPN): يُعاد إلى PayPal كما وصل ليؤكد أنه منه (VERIFIED)، ثم يُطبَّق
 * القرار. تعذّر الاتصال بـ PayPal يُرجع 503 فيعيد PayPal الإرسال لاحقاً؛ الإشعار المزوّر يُهمل.
 */
add_action('woocommerce_api_abz_paypal_ipn', 'abz_paypal_ipn');
function abz_paypal_ipn(): void
{
    $raw = (string) file_get_contents('php://input');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $raw === '') {
        status_header(200);
        exit;
    }
    $log = function_exists('wc_get_logger') ? wc_get_logger() : null;
    $ctx = ['source' => 'abz-paypal'];
    $check = wp_safe_remote_post('https://ipnpb.paypal.com/cgi-bin/webscr', [
        'timeout' => 30,
        'httpversion' => '1.1',
        'headers' => ['Content-Type' => 'application/x-www-form-urlencoded', 'Connection' => 'Close'],
        'body' => 'cmd=_notify-validate&' . $raw,
    ]);
    parse_str($raw, $ipn);
    $txn = sanitize_text_field((string) ($ipn['txn_id'] ?? ''));
    if (is_wp_error($check) || (int) wp_remote_retrieve_response_code($check) !== 200) {
        $log && $log->warning('تعذّر التحقق من إشعار PayPal الآن، سيعيده PayPal. txn=' . $txn, $ctx);
        status_header(503);
        exit;
    }
    if (trim((string) wp_remote_retrieve_body($check)) !== 'VERIFIED') {
        $log && $log->warning('إشعار PayPal غير موثّق فأُهمل. txn=' . $txn, $ctx);
        status_header(200);
        exit;
    }
    [$order_id, $key] = array_pad(explode('|', (string) ($ipn['custom'] ?? ''), 2), 2, '');
    $order = wc_get_order(absint($order_id));
    $facts = [
        'exists' => (bool) $order,
        'key_ok' => $order && $key !== '' && hash_equals($order->get_order_key(), (string) $key),
        'method' => $order ? $order->get_payment_method() : '',
        'usd' => $order ? (string) $order->get_meta('_abz_paypal_usd') : '',
        'paid' => $order ? $order->is_paid() : false,
        'txn' => $order ? (string) $order->get_transaction_id() : '',
    ];
    [$action, $note] = abz_paypal_ipn_decide($ipn, $facts, abz_paypal_merchant_id());
    $log && $log->info(sprintf('إشعار PayPal موثّق: الطلب %d، المعاملة %s، الحالة %s ← %s (%s)', absint($order_id), $txn, sanitize_text_field((string) ($ipn['payment_status'] ?? '')), $action, $note), $ctx);
    // قفل ذرّي يمنع معالجة الإشعار نفسه مرتين إن أعاده PayPal في اللحظة نفسها
    $lock = 'abz_ipn_' . md5($txn . '|' . ($ipn['payment_status'] ?? ''));
    if ($order && $action !== 'ignore' && add_option($lock, time(), '', false)) {
        try {
            if ($action === 'complete') {
                $order->payment_complete($txn);
                $order->add_order_note($note);
            } elseif ($action === 'hold') {
                $order->update_status('on-hold', $note);
            } elseif ($action === 'fail') {
                $order->update_status('failed', $note);
            } elseif ($action === 'refund') {
                $order->update_status('refunded', $note);
            } else {
                $order->add_order_note($note);
            }
        } finally {
            delete_option($lock);
        }
    }
    status_header(200);
    exit;
}

/** للعميل بعد الرجوع من PayPal: إن لم يتأكد الدفع بعد، رابط لإكماله */
function abz_paypal_checkout_box(WC_Order $order): string
{
    if ($order->get_meta('_abz_paypal_mode') !== 'checkout') {
        return '';
    }
    $usd = (string) $order->get_meta('_abz_paypal_usd');
    if ($order->has_status('on-hold')) {
        return '<section class="abz-pay-box" style="border:1px solid #d9c9a3;border-radius:12px;padding:16px 20px;margin:0 0 24px;background:#fffaf0">'
            . '<p style="margin:0">وصلنا إشعار دفعتك عبر PayPal وهو قيد المراجعة، وسنؤكد طلبك ونراسلك فور اكتمالها.</p></section>';
    }
    $link = $order->needs_payment() ? abz_paypal_checkout_url($order) : '';
    if ($link === '') {
        return '';
    }
    return '<section class="abz-pay-box" style="border:1px solid #d9c9a3;border-radius:12px;padding:16px 20px;margin:0 0 24px;background:#fffaf0">'
        . '<h2 style="margin:0 0 8px;font-size:1.2em">الدفع عبر PayPal</h2>'
        . '<p style="margin:0 0 12px">إن كنت أتممت الدفع فسيتأكد طلبك تلقائياً خلال دقائق ويصلك بريد بذلك. وإن لم تُتمّه بعد:</p>'
        . '<p style="margin:0"><a href="' . esc_url($link) . '" rel="noopener" style="display:inline-block;background:#0070ba;color:#fff;padding:10px 22px;border-radius:24px;text-decoration:none;font-weight:700">ادفع <span dir="ltr">' . esc_html($usd) . ' USD</span> عبر PayPal</a></p>'
        . '</section>';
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
        echo abz_paypal_instructions($order) . abz_paypal_checkout_box($order); // phpcs:ignore -- مُهرَّب في الدالتين
    }
}, 5);

add_action('woocommerce_view_order', function ($order_id) {
    $order = wc_get_order($order_id);
    if ($order && $order->get_payment_method() === 'abz_paypal') {
        echo abz_paypal_instructions($order) . abz_paypal_checkout_box($order); // phpcs:ignore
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
    // قبل التفعيل الحي: خيار Paymob واحد للعملاء هو خانات البطاقة (Pixel)، لا ثلاثة خيارات متكررة
    if (!$staff && !abz_paymob_is_live() && isset($gateways['paymob-pixel'])) {
        foreach (array_keys($gateways) as $id) {
            if (strpos((string) $id, 'paymob') === 0 && $id !== 'paymob-pixel') {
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
 * اسم خانات البطاقة للعملاء بالعربي، ومعه «قيد التفعيل» ما دام Paymob تجريبياً: البطاقات
 * الحقيقية لا تُقبل قبل التفعيل الحي، فلا يُفاجأ العميل بالرفض.
 */
add_filter('option_woocommerce_paymob-pixel_settings', function ($settings) {
    // في لوحة التحكم (ومنها admin-ajax) تبقى القيمة المحفوظة كما هي حتى لا تُحفظ هذه الصيغة فوقها
    if (!is_array($settings) || is_admin()) {
        return $settings;
    }
    $settings['title'] = 'بطاقة بنكية — فيزا / ماستركارد' . (abz_paymob_is_live() ? '' : ' (قيد التفعيل)');
    return $settings;
});

/*
 * «دفعة» Paymob في الوضع التجريبي ليست مالاً حقيقياً: يبقى الطلب معلّقاً بملاحظة واضحة.
 * هذا هو الحاجز الذي يمنع طلباً «مدفوعاً» ببطاقات الاختبار المنشورة، وخانات البطاقة ظاهرة للعملاء.
 */
function abz_paymob_test_payment(?WC_Order $order): bool
{
    return $order && strpos((string) $order->get_payment_method(), 'paymob') === 0 && !abz_paymob_is_live();
}

// الفلتر قد يُستدعى لمجرد معرفة الحالة المتوقعة، فلا أثر جانبياً فيه؛ الملاحظة تُكتب عند الدفع الفعلي فقط
add_filter('woocommerce_payment_complete_order_status', function ($status, $order_id, $order = null) {
    return abz_paymob_test_payment($order instanceof WC_Order ? $order : wc_get_order($order_id)) ? 'on-hold' : $status;
}, PHP_INT_MAX, 3);

add_action('woocommerce_payment_complete', function ($order_id) {
    $order = wc_get_order($order_id);
    if (abz_paymob_test_payment($order ?: null)) {
        $order->add_order_note('Paymob في الوضع التجريبي: هذه دفعة اختبار ولم يُحصَّل أي مبلغ حقيقي، فبقي الطلب «معلّقاً».');
    }
});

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
 * خلل في Paymob 4.1.16: الإضافة تنشئ Paymob_Gateway عند الدفع (PaymobOrder) وعند الرجوع بعد
 * الدفع (?wc-api=paymob_callback)، وهذه لا تُحمَّل بعد «الإعداد اليدوي» لأنه يحذف بوابتها القديمة،
 * فيتوقف الدفع وتأكيده بخطأ فادح (500). تُحمَّل هنا مع بوابات WooCommerce نفسها.
 */
function abz_paymob_load_gateway_class(): void
{
    if (class_exists('Paymob_Gateway', false) || !class_exists('WC_Payment_Gateway') || !class_exists('Paymob_WooCommerce', false)) {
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
}
add_filter('woocommerce_payment_gateways', function ($gateways) {
    abz_paymob_load_gateway_class();
    return $gateways;
}, 999);
add_action('woocommerce_api_paymob_callback', 'abz_paymob_load_gateway_class', 1);
