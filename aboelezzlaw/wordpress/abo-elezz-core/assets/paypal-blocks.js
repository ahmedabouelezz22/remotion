/* وسيلة «PayPal» بالدولار في صفحة الدفع الحديثة. الحساب نفسه في abz_usd_amount() على الخادم. */
(function () {
    var wc = window.wc || {};
    var registry = wc.wcBlocksRegistry;
    var settings = wc.wcSettings;
    var wp = window.wp || {};
    if (!registry || !settings || !wp.element) {
        return;
    }
    var all = settings.getSetting('paymentMethodData', {}) || {};
    var data = all.abz_paypal || settings.getSetting('abz_paypal_data', {}) || {};
    var el = wp.element.createElement;
    var decode = (wp.htmlEntities && wp.htmlEntities.decodeEntities) || function (s) { return s; };
    var title = decode(data.title || 'PayPal');

    function usd(billing) {
        var total = billing && billing.cartTotal;
        var currency = billing && billing.currency;
        if (!total || !currency) {
            return '';
        }
        var amount = parseInt(total.value, 10) / Math.pow(10, currency.minorUnit || 0);
        if (!(amount > 0)) {
            return '';
        }
        if (currency.code === 'USD') {
            return amount.toFixed(2);
        }
        var rate = parseFloat(data.rate);
        if (currency.code !== data.currency || !(rate > 0)) {
            return '';
        }
        var margin = parseFloat(data.margin) || 0;
        var cents = Math.ceil(Math.round(amount / rate * (1 + margin / 100) * 100 * 1e6) / 1e6);
        return (Math.max(1, cents) / 100).toFixed(2);
    }

    function Content(props) {
        var amount = usd(props.billing);
        return el('div', null,
            data.description ? el('p', null, decode(data.description)) : null,
            amount ? el('p', null, el('strong', null, 'يعادل نحو ', el('span', { dir: 'ltr' }, amount + ' USD'))) : null
        );
    }

    function Label(props) {
        var Text = props.components && props.components.PaymentMethodLabel;
        return Text ? el(Text, { text: title }) : el('span', null, title);
    }

    registry.registerPaymentMethod({
        name: 'abz_paypal',
        label: el(Label),
        content: el(Content),
        edit: el(Content),
        canMakePayment: function () { return true; },
        ariaLabel: title,
        supports: { features: data.supports || ['products'] }
    });
})();
