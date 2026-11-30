<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * وسيلة «PayPal» بالدولار. يُحسب المبلغ بالدولار عند تقديم الطلب ويُحفظ معه.
 * مع رمز التاجر: يدفع العميل في صفحة PayPal ويتأكد الطلب بإشعار PayPal الموثّق (payments.php).
 * بدونه: رابط paypal.me ويبقى الطلب «معلّقاً» حتى يتحقّق المالك من وصول المبلغ.
 */
class ABZ_Gateway_PayPal extends WC_Payment_Gateway
{
    public function __construct()
    {
        $this->id = 'abz_paypal';
        $this->method_title = 'PayPal (بالدولار)';
        $this->method_description = 'يحوّل قيمة الطلب إلى الدولار بسعر اليوم. مع «رمز التاجر» يدفع العميل في صفحة PayPal لحسابك التجاري، '
            . 'ويتأكد الطلب تلقائياً حين يصل إشعار PayPal ويُتحقَّق منه. إن لم يصل الإشعار يبقى الطلب «بانتظار الدفع» فتؤكده بنفسك بعد مراجعة حسابك. '
            . 'بلا رمز التاجر يُعطى العميل رابط paypal.me ويبقى الطلب «معلّقاً» حتى تؤكده.';
        $this->has_fields = false;
        $this->supports = ['products'];
        $this->init_form_fields();
        $this->init_settings();
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields()
    {
        $saved = get_option('abz_usd_rate');
        $auto = is_array($saved) && !empty($saved['rate'])
            ? sprintf('السعر التلقائي الحالي: %s ج.م للدولار (بتاريخ %s).', $saved['rate'], $saved['date'] ?: wp_date('Y-m-d', (int) $saved['at']))
            : 'لم يُجلب السعر التلقائي بعد.';
        $this->form_fields = [
            'enabled' => [
                'title' => 'التفعيل',
                'type' => 'checkbox',
                'label' => 'إظهار PayPal في صفحة الدفع',
                'default' => 'yes',
            ],
            'title' => [
                'title' => 'الاسم الظاهر للعميل',
                'type' => 'text',
                'default' => 'PayPal (بالدولار الأمريكي)',
            ],
            'description' => [
                'title' => 'الوصف في صفحة الدفع',
                'type' => 'textarea',
                'default' => 'تُحوَّل قيمة الطلب إلى الدولار الأمريكي بسعر اليوم، وتدفع من حسابك على PayPal في صفحة PayPal الآمنة. نؤكد طلبك فور وصول المبلغ.',
            ],
            'merchant_id' => [
                'title' => 'رمز التاجر في PayPal (Merchant ID)',
                'type' => 'text',
                'default' => '',
                'description' => 'من حسابك التجاري على PayPal: الإعدادات ← معلومات النشاط التجاري. معه يدفع العميل في صفحة PayPal ويتأكد الطلب تلقائياً. اتركه فارغاً لاستخدام رابط paypal.me.',
            ],
            'username' => [
                'title' => 'اسم حسابك على paypal.me',
                'type' => 'text',
                'default' => 'ahmedaboelezz',
                'description' => 'الجزء الذي يلي paypal.me/ في رابطك. يُستخدم فقط إن لم يُضبط رمز التاجر.',
            ],
            'manual_rate' => [
                'title' => 'سعر الدولار يدوياً (اختياري)',
                'type' => 'text',
                'default' => '',
                'description' => 'كم جنيهاً مصرياً يساوي دولاراً واحداً. اتركه فارغاً لاستخدام السعر التلقائي (يُحدَّث مرتين يومياً). ' . $auto,
            ],
            'margin' => [
                'title' => 'هامش إضافي %',
                'type' => 'text',
                'default' => '0',
                'description' => 'نسبة تضاف إلى مبلغ الدولار لتغطية رسوم PayPal وفروق التحويل، من 0 إلى 30.',
            ],
        ];
    }

    public function is_available()
    {
        if (!parent::is_available() || (abz_paypal_merchant_id() === '' && abz_paypal_link('1.00') === '')) {
            return false;
        }
        $currency = get_woocommerce_currency();
        return $currency === 'USD' || ($currency === 'EGP' && abz_usd_rate() > 0);
    }

    public function payment_fields()
    {
        $description = $this->get_description();
        if ($description) {
            echo wp_kses_post(wpautop(wptexturize($description)));
        }
        $cart = function_exists('WC') ? WC()->cart : null;
        $usd = $cart ? abz_usd_amount((float) $cart->get_total('edit'), get_woocommerce_currency()) : '';
        if ($usd !== '') {
            echo '<p><strong>يعادل نحو <span dir="ltr">' . esc_html($usd) . ' USD</span></strong></p>';
        }
    }

    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);
        $usd = $order ? abz_usd_amount((float) $order->get_total(), $order->get_currency()) : '';
        $automatic = abz_paypal_merchant_id() !== '';
        $link = $automatic ? '' : abz_paypal_link($usd);
        if (!$order || $usd === '' || (!$automatic && $link === '')) {
            wc_add_notice('تعذّر حساب المبلغ بالدولار الآن. اختر وسيلة دفع أخرى أو حاول بعد قليل.', 'error');
            return ['result' => 'failure'];
        }
        $rate = $order->get_currency() === 'USD' ? 1.0 : abz_usd_rate();
        $order->update_meta_data('_abz_paypal_usd', $usd);
        $order->update_meta_data('_abz_paypal_rate', (string) $rate);
        if ($automatic) {
            // يبقى الطلب «بانتظار الدفع» حتى يؤكده إشعار PayPal الموثّق
            $order->update_meta_data('_abz_paypal_mode', 'checkout');
            $order->add_order_note(sprintf(
                'حُوّل العميل إلى PayPal لدفع %1$s USD (سعر الدولار %2$s ج.م، والهامش %3$s%%). يتأكد الطلب تلقائياً حين يصل إشعار PayPal ويُتحقَّق منه.',
                $usd,
                $rate,
                abz_paypal_margin()
            ));
            $order->save();
            return ['result' => 'success', 'redirect' => abz_paypal_checkout_url($order)];
        }
        $order->update_meta_data('_abz_paypal_link', $link);
        $order->update_status('on-hold', sprintf(
            'بانتظار دفع %1$s USD عبر PayPal (سعر الدولار %2$s ج.م، والهامش %3$s%%). لا تغيّر الحالة إلى «قيد التنفيذ» إلا بعد التأكد من وصول المبلغ في حسابك على PayPal.',
            $usd,
            $rate,
            abz_paypal_margin()
        ));
        if (WC()->cart) {
            WC()->cart->empty_cart();
        }
        return ['result' => 'success', 'redirect' => $this->get_return_url($order)];
    }
}
