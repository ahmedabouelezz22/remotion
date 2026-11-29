<?php
if (!defined('ABSPATH')) {
    exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/** ظهور وسيلة «PayPal» في صفحة الدفع الحديثة (Checkout block) */
final class ABZ_Gateway_PayPal_Blocks extends AbstractPaymentMethodType
{
    protected $name = 'abz_paypal';

    public function initialize()
    {
        $this->settings = get_option('woocommerce_abz_paypal_settings', []);
    }

    public function is_active()
    {
        return ($this->settings['enabled'] ?? 'yes') === 'yes';
    }

    public function get_payment_method_script_handles()
    {
        $file = ABZ_CORE_DIR . 'assets/paypal-blocks.js';
        wp_register_script(
            'abz-paypal-blocks',
            ABZ_CORE_URL . 'assets/paypal-blocks.js',
            ['wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities'],
            (string) (file_exists($file) ? filemtime($file) : ABZ_CORE_VERSION),
            true
        );
        return ['abz-paypal-blocks'];
    }

    public function get_payment_method_data()
    {
        $currency = get_woocommerce_currency();
        return [
            'title' => (string) ($this->settings['title'] ?? 'PayPal'),
            'description' => (string) ($this->settings['description'] ?? ''),
            'currency' => $currency,
            'rate' => $currency === 'USD' ? 1 : abz_usd_rate(),
            'margin' => abz_paypal_margin(),
            'supports' => ['products'],
        ];
    }
}
