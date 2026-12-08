<?php
/**
 * قالب مؤسسة أبو العز.
 * البيانات (الأرقام، الحسابات، القطاعات، الفريق...) من إضافة Abo Elezz Core.
 * إن عُطّلت الإضافة يبقى القالب يعمل بقيم احتياطية ولا يتعطّل الموقع.
 */
if (!defined('ABSPATH')) {
    exit;
}

define('ABZ_THEME_VERSION', '1.0.0');

require_once get_template_directory() . '/inc/icons.php';
require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/content.php';
require_once get_template_directory() . '/inc/i18n-fixes.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('responsive-embeds');
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-lightbox');
    add_image_size('abz-card', 720, 420, true);
    register_nav_menus(['footer' => 'روابط التذييل']);
});

add_action('wp_enqueue_scripts', function () {
    $dir = get_template_directory();
    $uri = get_template_directory_uri();
    $ver = fn(string $file) => file_exists($dir . $file) ? (string) filemtime($dir . $file) : ABZ_THEME_VERSION;
    wp_enqueue_style('abz-fonts', $uri . '/assets/fonts/fonts.css', [], $ver('/assets/fonts/fonts.css'));
    wp_enqueue_style('abz-app', $uri . '/assets/app.css', ['abz-fonts'], $ver('/assets/app.css'));
    wp_enqueue_script('abz-app', $uri . '/assets/app.js', [], $ver('/assets/app.js'), ['strategy' => 'defer', 'in_footer' => true]);
    if (is_page('games') || is_page_template('page-games.php')) {
        wp_enqueue_script('abz-games', $uri . '/assets/games.js', [], $ver('/assets/games.js'), ['strategy' => 'defer', 'in_footer' => true]);
    }
    if (is_singular('post') && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
});

/* خطّا الموقع مُحمّلان مسبقاً — يقلّل وميض الخط عند فتح الصفحة */
add_action('wp_head', function () {
    $uri = get_template_directory_uri() . '/assets/fonts/';
    foreach (['cairo-400-arabic.woff2', 'tajawal-800-arabic.woff2'] as $font) {
        printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($uri . $font));
    }
    echo '<meta name="theme-color" content="#11293a">' . "\n";
}, 1);

/* تنظيف رأس الصفحة */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');

add_filter('excerpt_length', fn() => 28);
add_filter('excerpt_more', fn() => '…');

/* WooCommerce: غلاف القالب بدل غلاف الإضافة، وبلا شريط جانبي */
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
add_filter('loop_shop_columns', fn() => 3);
add_filter('loop_shop_per_page', fn() => 24);
add_filter('woocommerce_show_page_title', '__return_false');

/* الصفحات الخاصة لا تُفهرس */
add_filter('wp_robots', function ($robots) {
    if (is_search() || is_404()) {
        $robots['noindex'] = true;
    }
    return $robots;
});

/* ── صور المتجر: منتج بلا صورة يأخذ صورة قسمه بدل المربّع الرمادي ── */
add_filter('woocommerce_placeholder_img', function ($html, $size, $dimensions) {
    global $product;
    $photo = $product instanceof WC_Product ? abz_product_photo($product->get_parent_id() ?: $product->get_id()) : 'lawbooks';
    return '<img src="' . esc_url(abz_img($photo)) . '" alt="' . esc_attr($product instanceof WC_Product ? $product->get_name() : '') . '" width="1200" height="750" loading="lazy" class="abz-product-photo woocommerce-placeholder wp-post-image">';
}, 10, 3);
add_filter('woocommerce_placeholder_img_src', function ($src) {
    global $product;
    return abz_img($product instanceof WC_Product ? abz_product_photo($product->get_parent_id() ?: $product->get_id()) : 'lawbooks');
});

/* ملخّص قصير تحت اسم المنتج في شبكة المتجر */
add_action('woocommerce_after_shop_loop_item_title', function () {
    global $product;
    $summary = $product ? wp_strip_all_tags($product->get_short_description()) : '';
    if ($summary !== '') {
        echo '<p class="abz-loop-summary">' . esc_html(wp_trim_words($summary, 16, '…')) . '</p>';
    }
}, 4);

/* صفحة المنتج: ما يطمئن المشتري بعد زر الشراء */
add_action('woocommerce_single_product_summary', function () {
    global $product;
    if (!$product) {
        return;
    }
    $abz_pl = abz_foreign_lang_of($product->get_id());
    if ($abz_pl) {
        abz_foreign_buybox($product, $abz_pl);
        return;
    }
    $wa = abz_wa_link('السلام عليكم، لديّ سؤال عن: ' . $product->get_name());
    echo '<div class="abz-buybox"><ul>';
    foreach (['نطاق العمل والسعر معلومان قبل الدفع', $product->is_downloadable() ? 'رابط التحميل يصلك فور تأكيد الدفع' : 'نتواصل معك خلال يوم عمل لبدء التنفيذ', 'سرّية كاملة لبياناتك ومستنداتك', 'الأعضاء يحصلون على خصم حتى 30% تلقائياً'] as $line) {
        echo '<li>' . abz_icon('check', 'h-4 w-4') . '<span>' . esc_html($line) . '</span></li>';
    }
    echo '</ul><p><a class="abz-buybox-wa" target="_blank" rel="noopener" href="' . esc_url($wa) . '">' . abz_icon('message-circle', 'h-4 w-4') . ' لديك سؤال قبل الشراء؟ راسلنا على واتساب</a> · <a href="' . esc_url(abz_url('memberships')) . '">تعرّف على العضويات</a></p></div>';
}, 35);

/* وسم الرابط الأساسي يولّده ووردبريس/إضافة SEO — لا نكرّره. وبيانات منظَّمة للمؤسسة في الرئيسية. */
add_action('wp_head', function () {
    if (!is_front_page()) {
        return;
    }
    $same = array_values(array_filter(array_map(fn($l) => $l['url'], abz_social_links())));
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'LegalService',
        'name' => get_bloginfo('name'),
        'alternateName' => 'Abo Elezz Law Firm',
        'url' => home_url('/'),
        'logo' => get_template_directory_uri() . '/assets/logo.png',
        'image' => abz_img('lawbooks'),
        'email' => (string) abz_setting('email', ''),
        'telephone' => '+' . preg_replace('/\D+/', '', (string) abz_setting('whatsapp', '201157844664')),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => (string) abz_setting('address', ''), 'addressLocality' => '6th of October City', 'addressRegion' => 'Giza', 'addressCountry' => 'EG'],
        'areaServed' => 'Worldwide',
        'founder' => ['@type' => 'Person', 'name' => 'أحمد أبو العز', 'alternateName' => 'Ahmed Abo Elezz'],
        'sameAs' => $same,
    ];
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>' . "\n";
    echo '<meta property="og:image" content="' . esc_url(abz_img('lawbooks')) . '">' . "\n";
}, 20);

/* إضافة SEO تولّد وسم الرابط الأساسي: لا يُكرَّر بوسم ووردبريس الافتراضي */
add_action('wp', function () {
    if (function_exists('aioseo') || defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION')) {
        remove_action('wp_head', 'rel_canonical');
    }
});

/* English home: render the bilingual front-page template for the /en/ page */
add_filter('template_include', function ($template) { // abz_en_home_template
    if (is_page() && get_queried_object_id() === 1339) {
        $f = get_theme_file_path('front-page.php');
        if (file_exists($f)) { return $f; }
    }
    return $template;
}, 99);

/* abz_en_fixes: English title suffix and booking links */
add_filter('document_title_parts', function ($parts) {
    if (function_exists('abz_is_english') && abz_is_english()) {
        $parts['site'] = 'Abo Elezz Law Firm';
    }
    return $parts;
}, 99);
add_action('template_redirect', function () {
    if (!function_exists('abz_is_english') || !abz_is_english() || is_admin()) { return; }
    ob_start(function ($html) {
        $to = home_url('/en/book-a-consultation/');
        $html = str_replace('href="' . home_url('/booking/') . '"', 'href="' . $to . '"', $html); $html = strtr($html, ['إضافة إلى السلة' => 'Add to cart', 'الكمية' => 'Quantity', 'كمية' => 'Quantity', 'الوصف' => 'Description', 'المراجعات' => 'Reviews']);
        $ar = 'مؤسسة أبو العز للمحاماة والاستشارات والخدمات القانونية';
        $html = preg_replace_callback('#<(title|meta)\b[^>]*>(?:[^<]*</title>)?#u', function ($m) use ($ar) {
            return str_replace($ar, 'Abo Elezz Law Firm', $m[0]);
        }, $html);
        return $html;
    });
}, 1);

/* abz_fr: French version (draft pages under /fr/). Translates the shared header and footer text. */
add_action('template_redirect', function () {
    if (!function_exists('abz_page_lang') || is_admin()) { return; }
    $abz_lc = abz_page_lang();
    if ($abz_lc === '') { return; }
    $abz_cfg = abz_langs()[$abz_lc];
    ob_start(function ($html) use ($abz_lc, $abz_cfg) {
        $abz_mf = 'abz_' . $abz_lc . '_map';
        $map = function_exists($abz_mf) ? $abz_mf() : [];
        $abz_keep = []; $html = preg_replace_callback('#<nav class="abz-flags".*?</nav>#s', function ($m) use (&$abz_keep) { $abz_keep[] = $m[0]; return '<!--ABZFLAGS' . (count($abz_keep) - 1) . '-->'; }, $html); if ($map) { $html = strtr($html, $map); } foreach ($abz_keep as $abz_i => $abz_n) { $html = str_replace('<!--ABZFLAGS' . $abz_i . '-->', $abz_n, $html); }
        $html = str_replace('<html lang="en" dir="ltr">', '<html lang="' . $abz_cfg['html'] . '" dir="ltr">', $html);
        return $html;
    });
}, 2);
function abz_fr_map(): array
{
    return [
        // abz_fr_map_start
        'An international legal platform, online' => 'Une plateforme juridique internationale, en ligne',
        'Requests received around the clock; replies within one working day' => 'Demandes reçues 24 h/24 ; réponse sous un jour ouvré',
        'Skip to content' => 'Aller au contenu',
        'My account' => 'Mon compte',
        'Specialist legal services, delivered remotely' => 'Services juridiques spécialisés, à distance',
        '>Book a consultation<' => '>Réserver une consultation<',
        'Book a consultation' => 'Réserver une consultation',
        'Search the site' => 'Rechercher sur le site',
        '>Search<' => '>Rechercher<',
        'aria-label="Search"' => 'aria-label="Rechercher"',
        'Abo Elezz Law Firm — Home' => 'Cabinet Abo Elezz : accueil',
        'Abo Elezz Law Firm logo' => 'Logo du cabinet Abo Elezz',
        'NEWSLETTER' => 'LETTRE D\'INFORMATION',
        'Selected legislative updates and analysis in your inbox' => 'Une sélection d\'actualités législatives et d\'analyses dans votre boîte mail',
        'Your email address' => 'Votre adresse e-mail',
        'Subscribe to the newsletter' => 'S\'abonner à la lettre d\'information',
        'Selected legal analysis and legislative updates. Unsubscribe at any time.' => 'Une sélection d\'analyses juridiques et d\'actualités législatives. Désabonnement possible à tout moment.',
        '>Abo Elezz Law Firm<' => '>Cabinet Abo Elezz<',
        'An international legal platform: a team and a network of specialists, with services worldwide, in person and online. Scope of work and fees are set in writing before we start.' => 'Une plateforme juridique internationale : une équipe et un réseau de spécialistes, au service de clients dans le monde entier, en présentiel et en ligne. L\'étendue de la mission et les honoraires sont fixés par écrit avant de commencer.',
        'Follow us' => 'Suivez-nous',
        '>The Firm<' => '>Le cabinet<',
        '>About the firm<' => '>À propos du cabinet<',
        '>Mission and values<' => '>Mission et valeurs<',
        '>Our team<' => '>Notre équipe (en arabe)<',
        '>Our clients<' => '>Nos clients<',
        '>Join the network<' => '>Rejoignez-nous<',
        '>Memberships<' => '>Adhésions<',
        '>Blog<' => '>Blog<',
        '>Legal library<' => '>Bibliothèque juridique<',
        '>Videos<' => '>Vidéos<',
        '>Contact us<' => '>Nous contacter<',
        '>Sectors<' => '>Secteurs<',
        '>Practice areas<' => '>Domaines de pratique<',
        '>Store<' => '>Boutique<',
        '>Lawyers\' marketplace<' => '>Place de marché des avocats<',
        '>Lawyers&#039; marketplace<' => '>Place de marché des avocats<',
        '>Get in touch<' => '>Contact<',
        '>Address<' => '>Adresse<',
        '>View on map<' => '>Voir sur la carte<',
        'Services available remotely worldwide' => 'Services disponibles à distance dans le monde entier',
        'Requests received around the clock; replies within one working day' => 'Demandes reçues 24 h/24 ; réponse sous un jour ouvré',
        'Message us on WhatsApp' => 'Écrivez-nous sur WhatsApp',
        '>Privacy policy<' => '>Politique de confidentialité<',
        '>Terms and conditions<' => '>Conditions générales<',
        'Disclaimer: the content published on this website, including the articles and the legal library, is of a general informational nature, is not legal advice on a specific matter, and creates no professional relationship between the visitor and the firm.' => 'Avertissement : le contenu publié sur ce site, y compris les articles et la bibliothèque juridique, a un caractère informatif général, ne constitue pas un conseil juridique sur une affaire précise et ne crée aucune relation professionnelle entre le visiteur et le cabinet.',
        'Support the platform' => 'Soutenir la plateforme',
        'indexOf(\'en\')===0;' => 'match(/^(en|fr)/)!==null;',
        't:\'Your privacy\'' => 't:\'Votre vie privée\'',
        'd:\'We use essential cookies to run the site. With your permission we also use analytics and marketing cookies to understand visits and improve our services.\'' => 'd:\'Nous utilisons des cookies essentiels pour faire fonctionner le site. Avec votre accord, nous utilisons aussi des cookies d\\\'analyse et de marketing pour comprendre les visites et améliorer nos services.\'',
        'a:\'Accept all\'' => 'a:\'Tout accepter\'',
        'r:\'Reject all\'' => 'r:\'Tout refuser\'',
        'c:\'Customize\'' => 'c:\'Personnaliser\'',
        's:\'Save choices\'' => 's:\'Enregistrer mes choix\'',
        'n:\'Essential (always on)\'' => 'n:\'Essentiels (toujours actifs)\'',
        'an:\'Analytics\'' => 'an:\'Analyse\'',
        'ma:\'Marketing\'' => 'ma:\'Marketing\'',
        'm:\'Cookie settings\'' => 'm:\'Paramètres des cookies\'',
        'Do you have a matter that needs a legal opinion?' => 'Une question juridique à trancher ?',
        'Book a consultation or message us directly. We will set out the scope, the fees and the timeline before any commitment from you.' => 'Réservez une consultation ou écrivez-nous directement. Nous précisons l\'étendue de la mission, les honoraires et le calendrier avant tout engagement de votre part.',
        '"https://aboelezzlaw.com/booking/"' => '"https://aboelezzlaw.com/fr/reserver-une-consultation/"',
        '"https://aboelezzlaw.com/contact/?topic=%D8%B7%D9%84%D8%A8%20%D8%B9%D8%B1%D8%B6%20%D8%B3%D8%B9%D8%B1"' => '"https://aboelezzlaw.com/fr/nous-contacter/"',
        'Full name' => 'Nom complet',
        'Phone / WhatsApp' => 'Téléphone / WhatsApp',
        '>Email<' => '>E-mail<',
        'Message subject' => 'Objet du message',
        'Your request details' => 'Détail de votre demande',
        '>privacy policy<' => '>politique de confidentialité<',
        'Send message' => 'Envoyer le message',
        'Or message us on WhatsApp' => 'Ou écrivez-nous sur WhatsApp',
        'Consultation type' => 'Type de consultation',
        '— Select —' => '— Choisir —',
        'General legal consultation' => 'Consultation juridique générale',
        'Contract review or drafting' => 'Révision ou rédaction de contrat',
        'Companies and incorporation' => 'Sociétés et création d\'entreprise',
        'Employment and HR' => 'Travail et ressources humaines',
        'Dispute or arbitration' => 'Litige ou arbitrage',
        'Zakat and tax' => 'Zakat et fiscalité',
        'Compliance and data protection' => 'Conformité et protection des données',
        '>Other<' => '>Autre<',
        'Consultation channel' => 'Moyen de consultation',
        'Phone call' => 'Appel téléphonique',
        'Video call (Zoom / Google Meet)' => 'Visioconférence (Zoom / Google Meet)',
        'At the firm’s office' => 'Au cabinet',
        'Preferred date' => 'Date souhaitée',
        'Preferred time (Cairo time)' => 'Heure souhaitée (heure du Caire)',
        'Summary of the matter' => 'Résumé de la question',
        'Send booking request' => 'Envoyer la demande de réservation',
        'I agree to the processing of my data to respond to my request under the ' => 'J\'accepte le traitement de mes données pour répondre à ma demande conformément à la ',
        '. Sending a request does not mean accepting the engagement before the scope and fees are agreed in writing.' => '. L\'envoi d\'une demande ne vaut pas acceptation de la mission tant que l\'étendue du travail et les honoraires n\'ont pas été convenus par écrit.',
        '>Website<' => '>Site web<',
        '"https://aboelezzlaw.com/en/"' => '"https://aboelezzlaw.com/fr/"',
        '"https://aboelezzlaw.com/en/book-a-consultation/"' => '"https://aboelezzlaw.com/fr/reserver-une-consultation/"',
        '"https://aboelezzlaw.com/en/about-us/"' => '"https://aboelezzlaw.com/fr/a-propos/"',
        '"https://aboelezzlaw.com/mission-values/"' => '"https://aboelezzlaw.com/fr/mission-et-valeurs/"',
        '"https://aboelezzlaw.com/careers/"' => '"https://aboelezzlaw.com/fr/rejoignez-nous/"',
        '"https://aboelezzlaw.com/en/membership-plans/"' => '"https://aboelezzlaw.com/fr/offres-d-adhesion/"',
        '"https://aboelezzlaw.com/en/videos/"' => '"https://aboelezzlaw.com/fr/videos-de-la-chaine/"',
        '"https://aboelezzlaw.com/en/get-in-touch/"' => '"https://aboelezzlaw.com/fr/nous-contacter/"',
        '"https://aboelezzlaw.com/en/privacy-policy/"' => '"https://aboelezzlaw.com/fr/politique-de-confidentialite/"',
        '"https://aboelezzlaw.com/en/terms-of-use/"' => '"https://aboelezzlaw.com/fr/conditions-generales/"',
        'Hello%2C%20I%20would%20like%20to%20ask%20about%20your%20legal%20services.' => 'Bonjour%2C%20je%20souhaite%20poser%20une%20question%20sur%20vos%20services%20juridiques.',
        'content="ar_AR"' => 'content="fr_FR"',
        'All rights reserved' => 'Tous droits réservés',
        'Cookie settings' => 'Paramètres des cookies',
        'النسخة العربية' => 'Version arabe',
        // abz_fr_map_end
    ];
}

/* abz_zh: Chinese version (draft pages under /zh/, root page 1406). English header/footer text => Chinese. */
function abz_zh_map(): array
{
    return [
        // abz_zh_map_start
        '>Home<' => '>首页<',
        'An international legal platform, online' => '国际化在线法律平台',
        'Requests received around the clock; replies within one working day' => '全天候接收委托；一个工作日内回复',
        'Skip to content' => '跳到正文',
        'My account' => '我的账户',
        'Specialist legal services, delivered remotely' => '专业法律服务，远程提供',
        '>Book a consultation<' => '>预约咨询<',
        'Book a consultation' => '预约咨询',
        'Search the site' => '搜索网站',
        '>Search<' => '>搜索<',
        'aria-label="Search"' => 'aria-label="搜索"',
        'Abo Elezz Law Firm — Home' => '阿布·埃勒兹律师事务所：首页',
        'Abo Elezz Law Firm logo' => '阿布·埃勒兹律师事务所标志',
        'NEWSLETTER' => '邮件简报',
        'Selected legislative updates and analysis in your inbox' => '精选立法动态与分析，直达您的邮箱',
        'Your email address' => '您的电子邮箱',
        'Subscribe to the newsletter' => '订阅邮件简报',
        'Selected legal analysis and legislative updates. Unsubscribe at any time.' => '精选法律分析与立法动态。可随时退订。',
        '>Abo Elezz Law Firm<' => '>阿布·埃勒兹律师事务所<',
        'An international legal platform: a team and a network of specialists, with services worldwide, in person and online. Scope of work and fees are set in writing before we start.' => '国际化法律平台：团队与专业人士网络，面向全球，提供现场和在线服务。开始之前，工作范围和费用以书面形式确定。',
        'Follow us' => '关注我们',
        '>The Firm<' => '>关于机构<',
        '>About the firm<' => '>关于我们<',
        '>Mission and values<' => '>使命与价值观<',
        '>Our team<' => '>我们的团队<',
        '>Our clients<' => '>我们的客户<',
        '>Join the network<' => '>加入我们<',
        '>Memberships<' => '>会员<',
        '>Blog<' => '>博客<',
        '>Legal library<' => '>法律资料库<',
        '>Videos<' => '>视频<',
        '>Contact us<' => '>联系我们<',
        '>Sectors<' => '>行业<',
        '>Practice areas<' => '>业务领域<',
        '>Store<' => '>商店<',
        '>Lawyers\' marketplace<' => '>律师用品市场<',
        '>Lawyers&#039; marketplace<' => '>律师用品市场<',
        '>Get in touch<' => '>联系<',
        '>Address<' => '>地址<',
        '>View on map<' => '>查看地图<',
        'Services available remotely worldwide' => '服务面向全球，可远程提供',
        'Message us on WhatsApp' => '通过 WhatsApp 联系我们',
        '>Privacy policy<' => '>隐私政策<',
        '>Terms and conditions<' => '>使用与购买条款<',
        'Disclaimer: the content published on this website, including the articles and the legal library, is of a general informational nature, is not legal advice on a specific matter, and creates no professional relationship between the visitor and the firm.' => '免责声明：本网站发布的内容，包括文章和法律资料库，属于一般性介绍，不构成针对具体事项的法律意见，也不会在访问者与本所之间建立任何职业关系。',
        'Support the platform' => '支持平台',
        'indexOf(\'en\')===0;' => 'match(/^(en|fr|zh)/)!==null;',
        't:\'Your privacy\'' => 't:\'您的隐私\'',
        'd:\'We use essential cookies to run the site. With your permission we also use analytics and marketing cookies to understand visits and improve our services.\'' => 'd:\'我们使用必要的 Cookie 来运行本网站。经您许可，我们还会使用分析和营销 Cookie，以了解访问情况并改进服务。\'',
        'a:\'Accept all\'' => 'a:\'全部接受\'',
        'r:\'Reject all\'' => 'r:\'全部拒绝\'',
        'c:\'Customize\'' => 'c:\'自定义\'',
        's:\'Save choices\'' => 's:\'保存选择\'',
        'n:\'Essential (always on)\'' => 'n:\'必要（始终开启）\'',
        'an:\'Analytics\'' => 'an:\'分析\'',
        'ma:\'Marketing\'' => 'ma:\'营销\'',
        'm:\'Cookie settings\'' => 'm:\'Cookie 设置\'',
        'Do you have a matter that needs a legal opinion?' => '您有需要法律意见的事务吗？',
        'Book a consultation or message us directly. We will set out the scope, the fees and the timeline before any commitment from you.' => '预约咨询或直接给我们留言。在您作出任何承诺之前，我们会先说明工作范围、费用和时间安排。',
        '"https://aboelezzlaw.com/booking/"' => '"https://aboelezzlaw.com/zh/book-a-consultation/"',
        '"https://aboelezzlaw.com/contact/?topic=%D8%B7%D9%84%D8%A8%20%D8%B9%D8%B1%D8%B6%20%D8%B3%D8%B9%D8%B1"' => '"https://aboelezzlaw.com/zh/get-in-touch/"',
        'Full name' => '姓名',
        'Phone / WhatsApp' => '电话 / WhatsApp',
        '>Email<' => '>电子邮箱<',
        'Message subject' => '留言主题',
        'Your request details' => '您的需求详情',
        '>privacy policy<' => '>隐私政策<',
        'Send message' => '发送留言',
        'Or message us on WhatsApp' => '或通过 WhatsApp 联系我们',
        'Consultation type' => '咨询类型',
        '— Select —' => '— 请选择 —',
        'General legal consultation' => '一般法律咨询',
        'Contract review or drafting' => '合同审阅或起草',
        'Companies and incorporation' => '公司与设立',
        'Employment and HR' => '劳动与人力资源',
        'Dispute or arbitration' => '纠纷或仲裁',
        'Zakat and tax' => '天课与税务',
        'Compliance and data protection' => '合规与数据保护',
        '>Other<' => '>其他<',
        'Consultation channel' => '咨询方式',
        'Phone call' => '电话',
        'Video call (Zoom / Google Meet)' => '视频通话（Zoom / Google Meet）',
        'At the firm’s office' => '机构办公室面谈',
        'Preferred date' => '希望的日期',
        'Preferred time (Cairo time)' => '希望的时间（开罗时间）',
        'Summary of the matter' => '事务摘要',
        'Send booking request' => '发送预约申请',
        'I agree to the processing of my data to respond to my request under the ' => '我同意为答复我的申请而处理我的数据，依据',
        '. Sending a request does not mean accepting the engagement before the scope and fees are agreed in writing.' => '。发送申请不代表接受委托，须先以书面形式就工作范围和费用达成一致。',
        '>Website<' => '>网站<',
        '"https://aboelezzlaw.com/en/"' => '"https://aboelezzlaw.com/zh/"',
        '"https://aboelezzlaw.com/en/book-a-consultation/"' => '"https://aboelezzlaw.com/zh/book-a-consultation/"',
        '"https://aboelezzlaw.com/en/about-us/"' => '"https://aboelezzlaw.com/zh/about-us/"',
        '"https://aboelezzlaw.com/mission-values/"' => '"https://aboelezzlaw.com/zh/our-mission/"',
        '"https://aboelezzlaw.com/careers/"' => '"https://aboelezzlaw.com/zh/join-us/"',
        '"https://aboelezzlaw.com/en/membership-plans/"' => '"https://aboelezzlaw.com/zh/membership-plans/"',
        '"https://aboelezzlaw.com/en/videos/"' => '"https://aboelezzlaw.com/zh/channel-videos/"',
        '"https://aboelezzlaw.com/en/get-in-touch/"' => '"https://aboelezzlaw.com/zh/get-in-touch/"',
        '"https://aboelezzlaw.com/en/privacy-policy/"' => '"https://aboelezzlaw.com/zh/privacy-policy/"',
        '"https://aboelezzlaw.com/en/terms-of-use/"' => '"https://aboelezzlaw.com/zh/terms-of-use/"',
        
        '"https://aboelezzlaw.com/clients/"' => '"https://aboelezzlaw.com/zh/our-clients/"',
        '"https://aboelezzlaw.com/library/"' => '"https://aboelezzlaw.com/zh/legal-library/"',
        '"https://aboelezzlaw.com/store/"' => '"https://aboelezzlaw.com/zh/legal-store/"',
        '"https://aboelezzlaw.com/practice-areas/"' => '"https://aboelezzlaw.com/zh/our-practice-areas/"',
        'Hello%2C%20I%20would%20like%20to%20ask%20about%20your%20legal%20services.' => '%E4%BD%A0%E5%A5%BD%EF%BC%8C%E6%88%91%E6%83%B3%E5%92%A8%E8%AF%A2%E8%B4%B5%E6%89%80%E7%9A%84%E6%B3%95%E5%BE%8B%E6%9C%8D%E5%8A%A1%E3%80%82',
        'content="ar_AR"' => 'content="zh_CN"',
        '>Cookie settings<' => '>Cookie 设置<',
        'اسأل الذكاء الاصطناعي' => '询问 AI',
        'aria-label="Breadcrumb"' => 'aria-label="面包屑"',
        'Register my interest' => '登记我的意向',
        'Request a quote' => '索取报价',
        'You have sent many requests in a short time. Try again in an hour, or message us directly on WhatsApp.' => '您在短时间内发送了太多请求。请一小时后再试，或直接通过 WhatsApp 联系我们。',
        'The form has expired. Refresh the page and submit again.' => '表单已过期。请刷新页面后重新提交。',
        'Your request has arrived, thank you.' => '您的请求已收到，谢谢。',
        'We will review it and reply within one working day by email or phone. Sending a request does not mean the service has started or that we have accepted the engagement before the scope and fees are agreed in writing.' => '我们会审阅并在一个工作日内通过电子邮件或电话回复您。发送请求不代表服务已经开始，也不代表在就工作范围和费用达成书面一致之前我们已接受委托。',
        'Follow up with us on WhatsApp' => '在 WhatsApp 上与我们跟进',
        'Please check the fields marked below and send again.' => '请检查下面标出的字段后重新发送。',
        'About: ' => '关于：',
        'Notes (optional)' => '备注（可选）',
        'الموافقة على سياسة الخصوصية مطلوبة لمعالجة طلبك.' => '需要同意隐私政策才能处理您的请求。',
        'اكتب الاسم كاملاً.' => '请填写完整姓名。',
        'البريد الإلكتروني غير صحيح.' => '电子邮箱格式不正确。',
        'رقم الهاتف غير صحيح — اكتبه بالأرقام مع مفتاح الدولة إن كنت خارج مصر.' => '电话号码不正确：请只填数字；如果您在埃及境外，请加上国家代码。',
        'اكتب موضوع الرسالة.' => '请填写留言主题。',
        'اكتب ملخّصاً للموضوع في 20 حرفاً على الأقل.' => '请至少用 20 个字概述您的事项。',
        'اشرح طلبك في 20 حرفاً على الأقل حتى نستطيع إفادتك.' => '请至少用 20 个字说明您的请求，以便我们给出有用答复。',
        'اختر نوع الاستشارة.' => '请选择咨询类型。',
        'اختر وسيلة التواصل.' => '请选择咨询方式。',
        'اختر تاريخاً قادماً.' => '请选择未来的日期。',
        'الرسالة طويلة جداً — أرسل ملخصاً وسنتواصل معك.' => '留言太长：请发送摘要，我们会与您联系。',
        'راجع الحقول المشار إليها ثم أعد الإرسال.' => '请检查标出的字段后重新发送。',
        'انتهت صلاحية النموذج. حدّث الصفحة وأعد الإرسال.' => '表单已过期：请刷新页面后重新发送。',
        'أرسلت طلبات كثيرة خلال وقت قصير. حاول بعد ساعة، أو راسلنا مباشرة على واتساب.' => '您在短时间内发送了太多请求：请一小时后再试，或直接通过 WhatsApp 联系我们。',
        '%D8%A7%D9%84%D8%B3%D9%84%D8%A7%D9%85%20%D8%B9%D9%84%D9%8A%D9%83%D9%85%D8%8C%20%D8%A3%D8%B1%D8%B3%D9%84%D8%AA%20%D8%B7%D9%84%D8%A8%D8%A7%D9%8B%20%D8%B9%D8%A8%D8%B1%20%D8%A7%D9%84%D9%85%D9%88%D9%82%D8%B9%20%D9%88%D8%A3%D9%88%D8%AF%D9%91%20%D8%A7%D9%84%D9%85%D8%AA%D8%A7%D8%A8%D8%B9%D8%A9.' => '%E4%BD%A0%E5%A5%BD%EF%BC%8C%E6%88%91%E5%9C%A8%E7%BD%91%E7%AB%99%E4%B8%8A%E6%8F%90%E4%BA%A4%E4%BA%86%E8%AF%B7%E6%B1%82%EF%BC%8C%E6%83%B3%E8%B7%9F%E8%BF%9B%E4%B8%80%E4%B8%8B%E3%80%82',
        'Hello%2C%20I%20sent%20a%20request%20through%20the%20website%20and%20would%20like%20to%20follow%20up.' => '%E4%BD%A0%E5%A5%BD%EF%BC%8C%E6%88%91%E5%9C%A8%E7%BD%91%E7%AB%99%E4%B8%8A%E6%8F%90%E4%BA%A4%E4%BA%86%E8%AF%B7%E6%B1%82%EF%BC%8C%E6%83%B3%E8%B7%9F%E8%BF%9B%E4%B8%80%E4%B8%8B%E3%80%82',
        '阿布·埃尔兹' => '阿布·埃勒兹',
        'Second District, Eighth Neighborhood, 6th of October City, Giza, Egypt' => '埃及吉萨省，十月六日城，第二区，第八街区',
                '>Services<' => '>服务<',
        'Abo Elezz Law Firm. All rights reserved.' => '阿布·埃勒兹律师事务所 版权所有',
        'Log in / Create account' => '登录 / 创建账户',
        'الصفحة غير موجودة.' => '页面未找到',
        'البحث' => '搜索',
        'نتائج البحث عن: ' => '搜索结果：',
        'لم نجد نتائج. جرّب كلمات أخرى أو تصفّح ' => '未找到结果。请尝试其他关键词，或浏览 ',
        '>المدونة<' => '>博客<',
// abz_zh_map_end
    ];
}
function abz_nav_zh(): array
{
    return [
        ['label' => '首页', 'href' => home_url('/zh/')],
        ['label' => '关于我们', 'href' => home_url('/zh/about-us/')],
        ['label' => '业务领域', 'href' => home_url('/zh/our-practice-areas/')],
        ['label' => '会员', 'href' => home_url('/zh/membership-plans/')],
        ['label' => '联系我们', 'href' => home_url('/zh/get-in-touch/')],
        ['label' => '内容', 'items' => [
            ['博客', home_url('/zh/legal-insights/')],
            ['视频', home_url('/zh/channel-videos/')],
            ['法律资料库', home_url('/zh/legal-library/')],
            ['判决', home_url('/zh/court-judgments/')],
            ['立法', home_url('/zh/legislation-database/')],
            ['法律游戏', home_url('/zh/legal-games/')],
            ['法律学院', home_url('/zh/legal-academy/')],
            ['常见问题', home_url('/zh/faq/')],
        ]],
        ['label' => '机构', 'items' => [
            ['我们的团队（阿拉伯语）', home_url('/team/')],
            ['我们的客户', home_url('/zh/our-clients/')],
            ['使命与价值观', home_url('/zh/our-mission/')],
            ['加入我们', home_url('/zh/join-us/')],
        ]],
        ['label' => '服务与合作', 'items' => [
            ['法律服务', home_url('/zh/our-services/')],
            ['律所与公司（外包法律工作）', home_url('/zh/services-for-law-firms/')],
            ['律师转委托', home_url('/zh/lawyer-delegation/')],
            ['创建账户', home_url('/zh/create-account/')],
            ['律师用品市场', home_url('/zh/lawyers-supplies/')],
            ['商店', home_url('/zh/legal-store/')],
        ]],
        ['label' => '支持', 'items' => [
            ['支持平台', home_url('/zh/support-the-platform/')],
            ['PayPal（所有国家）', 'https://paypal.me/ahmedaboelezz'],
            ['Patreon（按月）', 'https://patreon.com/AboElezzLawFirm'],
        ]],
    ];
}

/* abz_prod_lang: منتجات النسخ الأجنبية (fr/zh/en) تحمل _abz_lang ولا تظهر في قوائم المتجر والبحث العربية. لا علاقة له بالدفع. */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || (defined('DOING_CRON') && DOING_CRON) || (defined('WP_CLI') && WP_CLI)) {
        return;
    }
    $pt = $q->get('post_type');
    $pts = is_array($pt) ? $pt : [$pt];
    $is_prod = ($q->is_main_query() && $q->is_tax('product_cat')) || in_array('product', $pts, true) || ($q->is_main_query() && $q->is_search() && empty($pt));
    if (!$is_prod && !($q->is_main_query() && $q->is_search())) {
        return;
    }
    if ($q->get('p') || $q->get('name') || $q->get('pagename') || $q->get('post__in') || $q->get('abz_all_langs')) {
        return;
    }
    $mq = (array) $q->get('meta_query');
    $mq[] = ['key' => '_abz_lang', 'compare' => 'NOT EXISTS'];
    $q->set('meta_query', $mq);
}, 20);

/* abz_prod_lang2: صندوق الشراء والنصوص للمنتجات الأجنبية. عرض فقط، لا علاقة له بالدفع. */
function abz_foreign_lang_of($pid) { return $pid ? (string) get_post_meta($pid, '_abz_lang', true) : ''; }
function abz_foreign_buybox($product, $pl) {
    $T = [
        'fr' => ['Le périmètre et le prix sont connus avant le paiement', 'Le lien de téléchargement arrive dès la confirmation du paiement', 'Nous vous contactons sous un jour ouvré pour démarrer', 'Confidentialité totale de vos données et documents', 'Une question avant d\'acheter ? Écrivez-nous sur WhatsApp', 'Découvrir les abonnements', '/fr/'],
        'zh' => ['付款前即明确服务范围和价格', '确认付款后立即收到下载链接', '我们将在一个工作日内联系您开始办理', '您的资料和文件完全保密', '购买前有疑问？通过 WhatsApp 联系我们', '了解会员方案', '/zh/'],
        'en' => ['Scope and price are clear before you pay', 'Your download link arrives right after payment is confirmed', 'We contact you within one business day to start', 'Full confidentiality for your data and documents', 'A question before buying? Message us on WhatsApp', 'Learn about memberships', '/en/'],
    ];
    $t = $T[$pl] ?? $T['en'];
    $wa = abz_wa_link($product->get_name());
    echo '<div class="abz-buybox"><ul>';
    foreach ([$t[0], $product->is_downloadable() ? $t[1] : $t[2], $t[3]] as $line) {
        echo '<li>' . abz_icon('check', 'h-4 w-4') . '<span>' . esc_html($line) . '</span></li>';
    }
    echo '</ul><p><a class="abz-buybox-wa" target="_blank" rel="noopener" href="' . esc_url($wa) . '">' . abz_icon('message-circle', 'h-4 w-4') . ' ' . esc_html($t[4]) . '</a></p></div>';
}
add_filter('gettext', function ($tr, $text, $domain) {
    if ($domain !== 'woocommerce' || is_admin() || !is_singular('product')) { return $tr; }
    $pl = abz_foreign_lang_of(get_queried_object_id());
    if (!$pl) { return $tr; }
    $M = [
        'fr' => ['Description' => 'Description', 'Category:' => 'Catégorie :', 'Categories:' => 'Catégories :', 'Add to cart' => 'Ajouter au panier', 'Related products' => 'Produits similaires', 'Additional information' => 'Informations complémentaires', 'Reviews' => 'Avis', 'Category' => 'Catégorie', 'Quantity' => 'Quantité', 'Product quantity' => 'Quantité', '%s quantity' => 'Quantité : %s'],
        'zh' => ['Description' => '说明', 'Category:' => '分类：', 'Categories:' => '分类：', 'Add to cart' => '加入购物车', 'Related products' => '相关产品', 'Additional information' => '补充信息', 'Reviews' => '评价', 'Category' => '分类', 'Quantity' => '数量', 'Product quantity' => '数量', '%s quantity' => '数量：%s'],
        'en' => [],
    ];
    return $M[$pl][$text] ?? $tr;
}, 20, 3);

/* abz_prod_lang3: ترجمة غلاف صفحة المنتج الأجنبي بنفس خرائط fr/zh. عرض فقط. */
add_action('template_redirect', function () {
    if (is_admin() || !is_singular('product')) { return; }
    $pl = abz_foreign_lang_of(get_queried_object_id());
    if (!in_array($pl, ['fr', 'zh'], true)) { return; }
    ob_start(function ($html) use ($pl) {
        $mf = 'abz_' . $pl . '_map';
        $map = function_exists($mf) ? $mf() : [];
        $extra = $pl === 'fr'
            ? ['بعد إتمام الدفع تختار موعد الاستشارة ووسيلتها من صفحة الحجز، ويصلك التأكيد خلال يوم عمل.' => 'Après le paiement, vous choisissez la date et le mode de la consultation sur la page de réservation ; la confirmation vous parvient sous un jour ouvré.']
            : ['بعد إتمام الدفع تختار موعد الاستشارة ووسيلتها من صفحة الحجز، ويصلك التأكيد خلال يوم عمل.' => '付款后，请在预约页面选择咨询的时间和方式，我们将在一个工作日内确认。'];
        $map = $extra + $map;
        $html = strtr($html, $map);
        return str_replace('<html lang="en" dir="ltr">', '<html lang="' . $pl . '" dir="ltr">', $html);
    });
}, 3);

/* abz_prod_lang4: فئات المنتجات الأجنبية لا تظهر في فلاتر المتجر العربي. عرض فقط. */
add_filter('get_terms', function ($terms, $taxonomies, $args) {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || !is_array($terms) || !in_array('product_cat', (array) $taxonomies, true)) { return $terms; }
    if (is_tax('product_cat', ['svc-fr', 'svc-zh', 'svc-en'])) { return $terms; }
    return array_values(array_filter($terms, function ($t) { return !is_object($t) || !in_array($t->slug, ['svc-fr', 'svc-zh', 'svc-en'], true); }));
}, 20, 3);

/* abz_prod_lang5: تنويه "قريباً" للمنتجات الأجنبية. عرض فقط. */
add_action('template_redirect', function () {
    if (is_admin() || !is_singular('product')) { return; }
    $pl = abz_foreign_lang_of(get_queried_object_id());
    if (!in_array($pl, ['fr', 'zh'], true)) { return; }
    ob_start(function ($html) use ($pl) {
        $new = $pl === 'fr'
            ? '<p class="abz-notice">Bientôt disponible : ce produit n\'est pas encore lancé. <a href="' . esc_url(home_url('/fr/nous-contacter/')) . '">Me prévenir dès sa disponibilité</a></p>'
            : '<p class="abz-notice">即将推出：该产品尚未上线。<a href="' . esc_url(home_url('/zh/get-in-touch/')) . '">上线时通知我</a></p>';
        return preg_replace('#<p class="abz-notice">قريباً[\s\S]*?</p>#u', $new, $html);
    });
}, 4);

/* abz_post_lang: مقالات النسخ الأجنبية تحمل _abz_lang ولا تظهر في المدونة والبحث العربيين. عرض فقط. */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || (defined('DOING_CRON') && DOING_CRON) || (defined('WP_CLI') && WP_CLI)) { return; }
    $pt = $q->get('post_type');
    $pts = is_array($pt) ? $pt : [$pt];
    $is_post = in_array('post', $pts, true) || ($q->is_main_query() && ($q->is_home() || $q->is_feed() || $q->is_search() || ($q->is_archive() && empty($pt))));
    if (!$is_post) { return; }
    if ($q->get('p') || $q->get('name') || ($q->get('pagename') && !$q->is_home()) || $q->get('post__in') || $q->get('abz_all_langs')) { return; }
    $mq = (array) $q->get('meta_query');
    $mq[] = ['key' => '_abz_lang', 'compare' => 'NOT EXISTS'];
    $q->set('meta_query', $mq);
}, 21);
add_action('template_redirect', function () {
    if (is_admin() || !is_singular('post')) { return; }
    $pl = abz_foreign_lang_of(get_queried_object_id());
    if (!in_array($pl, ['fr', 'zh'], true)) { return; }
    ob_start(function ($html) use ($pl) {
        $mf = 'abz_' . $pl . '_map';
        $map = function_exists($mf) ? $mf() : [];
        $html = strtr($html, $map);
        return str_replace('<html lang="en" dir="ltr">', '<html lang="' . $pl . '" dir="ltr">', $html);
    });
}, 3);

/* abz_post_lang_meta: تسجيل وسم لغة المقال للتحرير عبر REST. */
add_action('init', function () {
    register_post_meta('post', '_abz_lang', ['show_in_rest' => true, 'single' => true, 'type' => 'string', 'auth_callback' => function () { return current_user_can('edit_posts'); }]);
});

/* abz_prod_lang8: نصوص ثابتة بالإنجليزية في قالب المقال والمنتج الأجنبيين. عرض فقط. */
add_action('template_redirect', function () {
    if (is_admin() || !is_singular(['product', 'post'])) { return; }
    $pl = abz_foreign_lang_of(get_queried_object_id());
    if (!in_array($pl, ['fr', 'zh'], true)) { return; }
    ob_start(function ($html) use ($pl) {
        $fr = ['>Home<' => '>Accueil<', '>About<' => '>À propos<', '>Services<' => '>Services<', '>Contact<' => '>Contact<', '>Knowledge<' => '>Savoir<', '>Support<' => '>Soutenir<', '>Articles (English)<' => '>Articles<', '>Articles<' => '>Articles<',
            'Does your matter need specialist advice?' => 'Votre dossier nécessite-t-il un avis spécialisé ?', 'Do you need legal advice on your matter?' => 'Avez-vous besoin d\'un avis juridique sur votre dossier ?',
            '>Book an appointment with an adviser<' => '>Prendre rendez-vous avec un conseiller<', '>Contact an adviser on WhatsApp<' => '>Écrire à un conseiller sur WhatsApp<', '>Book an appointment<' => '>Prendre rendez-vous<', '>Contact us on WhatsApp<' => '>Nous écrire sur WhatsApp<',
            'Share this article' => 'Partager cet article', '>Copy link<' => '>Copier le lien<', 'In this article' => 'Dans cet article', 'Available to talk' => 'Disponible pour échanger', 'Your matter needs an adviser' => 'Votre dossier mérite un conseiller'];
        $zh = ['>Home<' => '>首页<', '>About<' => '>关于<', '>Services<' => '>服务<', '>Contact<' => '>联系<', '>Knowledge<' => '>知识<', '>Support<' => '>支持<', '>Articles (English)<' => '>文章<', '>Articles<' => '>文章<',
            'Does your matter need specialist advice?' => '您的事项需要专业意见吗？', 'Do you need legal advice on your matter?' => '您的事项需要法律意见吗？',
            '>Book an appointment with an adviser<' => '>预约顾问<', '>Contact an adviser on WhatsApp<' => '>通过 WhatsApp 联系顾问<', '>Book an appointment<' => '>预约<', '>Contact us on WhatsApp<' => '>通过 WhatsApp 联系我们<',
            'Share this article' => '分享本文', '>Copy link<' => '>复制链接<', 'In this article' => '本文目录', 'Available to talk' => '欢迎咨询', 'Your matter needs an adviser' => '您的事项需要一位顾问'];
        $html = strtr($html, $pl === 'fr' ? $fr : $zh);
        $html = preg_replace('/(\d+) min read/', $pl === 'fr' ? '$1 min de lecture' : '阅读约 $1 分钟', $html);
        return $html;
    });
}, 4);

/* abz_prod_lang9: بقايا نصوص إنجليزية (قائمة، تاريخ). عرض فقط. */
add_action('template_redirect', function () {
    if (is_admin() || !is_singular(['product', 'post'])) { return; }
    $pl = abz_foreign_lang_of(get_queried_object_id());
    if (!in_array($pl, ['fr', 'zh'], true)) { return; }
    ob_start(function ($html) use ($pl) {
        $fr = [' Knowledge <svg' => ' Savoir <svg', ' Support <svg' => ' Soutenir <svg', ' Contact an adviser on WhatsApp</a>' => ' Écrire à un conseiller sur WhatsApp</a>', ' Contact us on WhatsApp</a>' => ' Nous écrire sur WhatsApp</a>'];
        $zh = [' Knowledge <svg' => ' 知识 <svg', ' Support <svg' => ' 支持 <svg', ' Contact an adviser on WhatsApp</a>' => ' 通过 WhatsApp 联系顾问</a>', ' Contact us on WhatsApp</a>' => ' 通过 WhatsApp 联系我们</a>'];
        $html = strtr($html, $pl === 'fr' ? $fr : $zh);
        $mo = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        $frm = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        return preg_replace_callback('#(<time[^>]*>)(\d{1,2}) (' . implode('|', $mo) . ') (\d{4})(</time>)#', function ($m) use ($pl, $mo, $frm) {
            $i = array_search($m[3], $mo, true);
            return $m[1] . ($pl === 'fr' ? $m[2] . ' ' . $frm[$i] . ' ' . $m[4] : $m[4] . '年' . ($i + 1) . '月' . $m[2] . '日') . $m[5];
        }, $html);
    });
}, 5);

/* abz_prod_lang10: قائمة المعرفة والدعم بلغة الصفحة الأجنبية. عرض فقط. */
add_action('template_redirect', function () {
    if (is_admin() || !is_singular(['product', 'post'])) { return; }
    $pl = abz_foreign_lang_of(get_queried_object_id());
    if (!in_array($pl, ['fr', 'zh'], true)) { return; }
    ob_start(function ($html) use ($pl) {
        $k = $pl === 'fr' ? ['Savoir', 'Soutenir'] : ['知识', '支持'];
        $html = preg_replace('#>\s*Knowledge\s*<#', '>' . $k[0] . '<', $html);
        return preg_replace('#>\s*Support\s*<#', '>' . $k[1] . '<', $html);
    });
}, 6);

/* abz_lang_links1: روابط القائمة والتذييل في الصفحات الأجنبية تذهب لنسخة اللغة نفسها إن وُجدت (وإلا تبقى عربية). عرض فقط. */
function abz_lang_link_table() {
    return [
        'legal-academy' => ['en' => 'legal-academy', 'fr' => 'academie', 'zh' => 'legal-academy'],
        'videos' => ['en' => 'videos', 'fr' => 'videos-de-la-chaine', 'zh' => 'channel-videos'],
        'store' => ['en' => 'legal-store', 'fr' => 'boutique', 'zh' => 'legal-store'],
        'cart' => ['en' => 'cart', 'fr' => 'panier', 'zh' => 'cart'],
        'blog' => ['en' => 'legal-insights', 'fr' => 'blog', 'zh' => 'legal-insights'],
        'library' => ['en' => 'legal-library', 'fr' => 'bibliotheque', 'zh' => 'legal-library'],
        'marketplace' => ['en' => 'lawyers-supplies', 'fr' => 'fournitures-pour-avocats', 'zh' => 'lawyers-supplies'],
        'practice-areas' => ['en' => 'our-services', 'fr' => 'nos-services', 'zh' => 'our-practice-areas'],
        'clients' => ['en' => 'our-clients', 'fr' => 'nos-clients', 'zh' => 'our-clients'],
        'register' => ['en' => 'create-account', 'fr' => 'creer-un-compte', 'zh' => 'create-account'],
        'support' => ['en' => 'support-the-platform', 'fr' => 'soutenir-la-plateforme', 'zh' => 'support-the-platform'],
        'games' => ['en' => 'legal-games', 'fr' => 'jeux-juridiques', 'zh' => 'legal-games'],
        'judgments' => ['en' => 'court-judgments', 'fr' => 'decisions-de-justice', 'zh' => 'court-judgments'],
        'legislation' => ['en' => 'legislation-database', 'fr' => 'base-de-legislation', 'zh' => 'legislation-database'],
        'e-delegate' => ['en' => 'lawyer-delegation', 'fr' => 'delegation-entre-avocats', 'zh' => 'lawyer-delegation'],
        'law-firms' => ['en' => 'services-for-law-firms', 'fr' => 'services-pour-cabinets-d-avocats', 'zh' => 'services-for-law-firms'],
        'memberships' => ['en' => 'membership-plans', 'fr' => 'offres-d-adhesion', 'zh' => 'membership-plans'],
        'about' => ['en' => 'about-us', 'fr' => 'a-propos', 'zh' => 'about-us'],
        'mission-values' => ['en' => 'our-mission', 'fr' => 'mission-et-valeurs', 'zh' => 'our-mission'],
        'careers' => ['en' => 'join-us', 'fr' => 'rejoignez-nous', 'zh' => 'join-us'],
        'contact' => ['en' => 'get-in-touch', 'fr' => 'nous-contacter', 'zh' => 'get-in-touch'],
        'booking' => ['en' => 'book-a-consultation', 'fr' => 'reserver-une-consultation', 'zh' => 'book-a-consultation'],
        'terms' => ['en' => 'terms-of-use', 'fr' => 'conditions-generales', 'zh' => 'terms-of-use'],
        'privacy' => ['en' => 'privacy-policy', 'fr' => 'politique-de-confidentialite', 'zh' => 'privacy-policy'],
        'services' => ['en' => 'our-services', 'fr' => 'nos-services', 'zh' => 'our-services'],
        'sectors' => ['en' => 'sectors', 'fr' => 'secteurs', 'zh' => 'sectors'],
        'team' => ['en' => 'our-team', 'fr' => 'notre-equipe', 'zh' => 'our-team'],
        'delete-account' => ['en' => 'delete-account', 'fr' => 'supprimer-le-compte', 'zh' => 'delete-account'],
        'faqs' => ['en' => 'frequently-asked-questions', 'fr' => 'questions-frequentes', 'zh' => 'faq'],
    ];
}
function abz_lang_service_table() {
    return [
        'regulatory-compliance' => ['en' => 'regulatory-compliance', 'fr' => 'conformite-reglementaire', 'zh' => 'regulatory-compliance'],
        'disputes-arbitration' => ['en' => 'disputes-arbitration', 'fr' => 'litiges-et-arbitrage', 'zh' => 'disputes-arbitration'],
        'labour-law' => ['en' => 'labour-law', 'fr' => 'droit-du-travail', 'zh' => 'labour-law'],
        'zakat-tax' => ['en' => 'zakat-tax', 'fr' => 'zakat-et-fiscalite', 'zh' => 'zakat-tax'],
        'contract-review' => ['en' => 'contract-review', 'fr' => 'revision-redaction-contrats', 'zh' => 'contract-review'],
        'corporate-advisory' => ['en' => 'corporate-advisory', 'fr' => 'conseil-aux-entreprises', 'zh' => 'corporate-advisory'],
    ];
}
function abz_lang_page_ok($lang, $path) {
    static $c = [];
    $k = $lang . '/' . $path;
    if (!isset($c[$k])) {
        $p = get_page_by_path($k);
        $c[$k] = ($p && $p->post_status === 'publish');
    }
    return $c[$k];
}
add_action('template_redirect', function () {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) { return; }
    $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $lang = '';
    if (preg_match('#^/(en|fr|zh)(/|$)#', $path, $m)) { $lang = $m[1]; }
    elseif (is_singular(['product', 'post']) && function_exists('abz_foreign_lang_of')) { $pl = abz_foreign_lang_of(get_queried_object_id()); if (in_array($pl, ['en', 'fr', 'zh'], true)) { $lang = $pl; } }
    if ($lang === '') { return; }
    ob_start(function ($html) use ($lang) {
        $keep = [];
        $html = preg_replace_callback('#<nav class="abz-flags".*?</nav>#s', function ($m) use (&$keep) { $keep[] = $m[0]; return '<!--abzflags' . (count($keep) - 1) . '-->'; }, $html);
        $t = abz_lang_link_table(); $sv = abz_lang_service_table(); $home = home_url('/');
        $html = preg_replace_callback('#<a\b[^>]*>#i', function ($m) use ($lang, $t, $sv, $home) {
            $tag = $m[0];
            if (!preg_match('#href="' . preg_quote($home, '#') . '([a-z0-9\-]+)(?:/([a-z0-9\-]+))?/?(\?[^"\#]*)?(\#[^"]*)?"#i', $tag, $h)) { return $tag; }
            $slug = $h[1]; $sub = isset($h[2]) ? $h[2] : ''; $qs = (isset($h[3]) ? $h[3] : '') . (isset($h[4]) ? $h[4] : '');
            $to = '';
            if ($slug === 'services' && $sub !== '' && isset($sv[$sub][$lang]) && abz_lang_page_ok($lang, $t['services'][$lang] . '/' . $sv[$sub][$lang])) { $to = $t['services'][$lang] . '/' . $sv[$sub][$lang]; }
            elseif ($sub === '' && isset($t[$slug][$lang]) && abz_lang_page_ok($lang, $t[$slug][$lang])) { $to = $t[$slug][$lang]; }
            elseif ($slug === 'product' && $sub !== '' && !preg_match('#-(en|fr|zh)$#', $sub)) {
                $pp = get_page_by_path($sub . '-' . $lang, OBJECT, 'product');
                if ($pp && $pp->post_status === 'publish') { return str_replace($h[0], 'href="' . esc_url(home_url('/product/' . $sub . '-' . $lang . '/') . $qs) . '"', $tag); }
                return $tag;
            }
            if ($to === '') { return $tag; }
            return str_replace($h[0], 'href="' . esc_url(home_url('/' . $lang . '/' . $to . '/') . $qs) . '"', $tag);
        }, $html);
        return preg_replace_callback('#<!--abzflags(\d+)-->#', function ($m) use ($keep) { return $keep[(int) $m[1]]; }, $html);
    });
}, 20);

/* abz_flag_urls1: روابط الأعلام الأربعة تذهب للصفحة المقابلة بكل لغة إن وُجدت. عرض فقط. */
function abz_flag_urls() {
    if (function_exists('abz_fx_family') && did_action('wp')) { $abz_ff = abz_fx_family(); if ($abz_ff) { $abz_fc = function_exists('abz_foreign_lang_of') ? abz_foreign_lang_of(get_queried_object_id()) : ''; return ['cur' => in_array($abz_fc, ['en', 'fr', 'zh'], true) ? $abz_fc : 'ar', 'en' => $abz_ff['en'] ?? home_url('/en/'), 'fr' => $abz_ff['fr'] ?? home_url('/fr/'), 'zh' => $abz_ff['zh'] ?? home_url('/zh/'), 'ar' => $abz_ff['ar'] ?? home_url('/')]; } } // abz_fx_flags: an article or product links to the same item in each language
    $t = abz_lang_link_table(); $sv = abz_lang_service_table();
    $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $home = home_url('/'); $cur = 'ar'; $seg = ''; $sub = ''; $prod = ''; $arSlug = ''; $arSub = '';
    if (preg_match('#^/(en|fr|zh)(?:/([^/]+))?(?:/([^/]+))?#', $path, $m)) { $cur = $m[1]; $seg = isset($m[2]) ? $m[2] : ''; $sub = isset($m[3]) ? $m[3] : ''; }
    elseif (preg_match('#^/product/(.+)-(en|fr|zh)/?$#', $path, $m)) { $cur = $m[2]; $prod = $m[1]; }
    elseif (preg_match('#^/([^/]+)(?:/([^/]+))?#', $path, $m)) { $seg = $m[1]; $sub = isset($m[2]) ? $m[2] : ''; }
    if ($prod === '') {
        if ($cur === 'ar') {
            if (isset($t[$seg])) { $arSlug = $seg; }
            if ($seg === 'services' && $sub !== '' && isset($sv[$sub])) { $arSlug = 'services'; $arSub = $sub; }
            if ($seg === 'sectors' && $sub !== '' && preg_match('#^[a-z0-9\-]+$#', $sub)) { $arSlug = 'sectors'; $arSub = $sub; }
        } else {
            foreach ($t as $k => $v) { if (isset($v[$cur]) && $v[$cur] === $seg) { $arSlug = $k; break; } }
            if ($arSlug === 'practice-areas' && $cur !== 'zh') { $arSlug = 'services'; } // the English and French service pages match /services/
            if ($arSlug === 'services' && $sub !== '') { foreach ($sv as $k => $v) { if (isset($v[$cur]) && $v[$cur] === $sub) { $arSub = $k; } } }
            if ($arSlug === 'sectors' && $sub !== '' && preg_match('#^[a-z0-9\-]+$#', $sub)) { $arSub = $sub; }
        }
    }
    $out = ['cur' => $cur];
    foreach (['en', 'fr', 'zh'] as $L) {
        $u = $home . $L . '/';
        if ($L === $cur && $prod === '') { $u = $home . ltrim($path, '/'); }
        elseif ($prod !== '') { $pp = get_page_by_path($prod . '-' . $L, OBJECT, 'product'); if ($pp && $pp->post_status === 'publish') { $u = home_url('/product/' . $prod . '-' . $L . '/'); } }
        elseif ($arSlug !== '' && isset($t[$arSlug][$L])) {
            $p = $t[$arSlug][$L];
            if ($arSlug === 'services' && $arSub !== '' && isset($sv[$arSub][$L])) { $p .= '/' . $sv[$arSub][$L]; }
            if ($arSlug === 'sectors' && $arSub !== '') { $p .= '/' . $arSub; }
            if (abz_lang_page_ok($L, $p)) { $u = $home . $L . '/' . $p . '/'; }
        }
        $out[$L] = $u;
    }
    $out['ar'] = $home;
    if ($prod !== '') { $pa = get_page_by_path($prod, OBJECT, 'product'); if ($pa && $pa->post_status === 'publish') { $out['ar'] = home_url('/product/' . $prod . '/'); } }
    elseif ($arSlug !== '' && ($arSlug !== 'faqs' || (function_exists('abz_fx_ar_live') && abz_fx_ar_live('faqs')))) { $out['ar'] = $home . $arSlug . '/' . ($arSub !== '' ? $arSub . '/' : ''); }
    elseif ($cur === 'ar') { $out['ar'] = $home . ltrim($path, '/'); }
    return $out;
}

/* abz_price_sr_text: display only. Translates WooCommerce screen-reader price text on foreign product pages. */
add_action('template_redirect', function () {
    if (is_admin() || !is_singular('product')) { return; }
    $pl = get_post_meta(get_queried_object_id(), '_abz_lang', true);
    if (!in_array($pl, ['en', 'fr', 'zh'], true)) { return; }
    ob_start(function ($html) use ($pl) {
        $m = [
            'en' => ['السعر الأصلي هو:' => 'Original price was:', 'السعر الحالي هو:' => 'Current price is:', 'تخفيض!' => 'Sale!', 'بعد إتمام الدفع تختار موعد الاستشارة ووسيلتها من صفحة الحجز، ويصلك التأكيد خلال يوم عمل.' => 'After payment you choose the date and format of the consultation on the booking page, and you receive confirmation within one business day.', 'قريباً — هذا المنتج لم يُطرح بعد.' => 'Coming soon. This product has not been released yet.', 'أبلغني عند التوفّر' => 'Notify me when available', '%D8%A5%D8%A8%D9%84%D8%A7%D8%BA%D9%8A%20%D8%B9%D9%86%D8%AF%20%D8%AA%D9%88%D9%81%D9%91%D8%B1%3A' => 'Notify%20me%20when%20available%3A'],
            'fr' => ['السعر الأصلي هو:' => 'Le prix initial était :', 'السعر الحالي هو:' => 'Le prix actuel est :', 'تخفيض!' => 'Promo !'],
            'zh' => ['“مُفيد”（Mufid）' => '“Mufid”', 'مُفيد' => 'Mufid', 'السعر الأصلي هو:' => '原价：', 'السعر الحالي هو:' => '现价：', 'تخفيض!' => '特价！'],
        ];
        return strtr($html, $m[$pl]);
    });
}, 99);

/* abz_zh_redirects: /zh/<service>/ و /zh/<sector>/ بلا بادئة القسم → الصفحة الصحيحة. عرض فقط، بلا أي كتابة. */
add_action('template_redirect', function () {
    if (is_admin()) { return; }
    $abz_p = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
    if (strpos($abz_p, 'zh/') !== 0) { return; }
    $abz_s = substr($abz_p, 3);
    if ($abz_s === '' || strpos($abz_s, '/') !== false) { return; }
    $abz_svc = ['corporate-advisory', 'contract-review', 'zakat-tax', 'labour-law', 'disputes-arbitration', 'regulatory-compliance'];
    $abz_sec = ['professional-services', 'logistics', 'defense-security', 'startups', 'fashion-beauty', 'water-utilities', 'environment', 'nonprofit', 'public-sector', 'insurance', 'education', 'sports-entertainment', 'hospitality', 'retail', 'agriculture-food', 'manufacturing', 'aviation', 'maritime', 'marketing-creators', 'art-luxury', 'technology', 'banking-finance', 'real-estate', 'healthcare', 'energy', 'construction', 'automotive'];
    $abz_to = '';
    if (in_array($abz_s, $abz_svc, true)) { $abz_to = 'zh/our-services/' . $abz_s; }
    elseif (in_array($abz_s, $abz_sec, true)) { $abz_to = 'zh/sectors/' . $abz_s; }
    if ($abz_to === '') { return; }
    $abz_page = get_page_by_path($abz_to);
    if (!$abz_page || $abz_page->post_status !== 'publish') { return; }
    wp_safe_redirect(home_url('/' . $abz_to . '/'), 301);
    exit;
}, 1);

/* abz_hreflang: links the four language versions of the same page (AR, EN, FR, ZH + x-default). Add a page group here when a new translation is added. */
function abz_hreflang_paths(): array
{
    $abz_g = [
        ['/', '/en/', '/fr/', '/zh/'],
        ['/about/', '/en/about-us/', '/fr/a-propos/', '/zh/about-us/'],
        ['/team/', '/en/our-team/', '/fr/notre-equipe/', '/zh/our-team/'],
        ['/delete-account/', '/en/delete-account/', '/fr/supprimer-le-compte/', '/zh/delete-account/'],
        ['/mission-values/', '/en/our-mission/', '/fr/mission-et-valeurs/', '/zh/our-mission/'],
        ['/clients/', '/en/our-clients/', '/fr/nos-clients/', '/zh/our-clients/'],
        ['/careers/', '/en/join-us/', '/fr/rejoignez-nous/', '/zh/join-us/'],
        ['/contact/', '/en/get-in-touch/', '/fr/nous-contacter/', '/zh/get-in-touch/'],
        ['/booking/', '/en/book-a-consultation/', '/fr/reserver-une-consultation/', '/zh/book-a-consultation/'],
        ['/memberships/', '/en/membership-plans/', '/fr/offres-d-adhesion/', '/zh/membership-plans/'],
        ['/services/', '/en/our-services/', '/fr/nos-services/', '/zh/our-services/'],
        ['/practice-areas/', '', '', '/zh/our-practice-areas/'],
        ['/marketplace/', '/en/lawyers-supplies/', '/fr/fournitures-pour-avocats/', '/zh/lawyers-supplies/'],
        ['/library/', '/en/legal-library/', '/fr/bibliotheque/', '/zh/legal-library/'],
        ['/privacy/', '/en/privacy-policy/', '/fr/politique-de-confidentialite/', '/zh/privacy-policy/'],
        ['/terms/', '/en/terms-of-use/', '/fr/conditions-generales/', '/zh/terms-of-use/'],
        ['/blog/', '/en/legal-insights/', '/fr/blog/', '/zh/legal-insights/'],
        ['/law-firms/', '/en/services-for-law-firms/', '/fr/services-pour-cabinets-d-avocats/', '/zh/services-for-law-firms/'],
        ['/register/', '/en/create-account/', '/fr/creer-un-compte/', '/zh/create-account/'],
        ['/support/', '/en/support-the-platform/', '/fr/soutenir-la-plateforme/', '/zh/support-the-platform/'],
        ['/games/', '/en/legal-games/', '/fr/jeux-juridiques/', '/zh/legal-games/'],
        ['/e-delegate/', '/en/lawyer-delegation/', '/fr/delegation-entre-avocats/', '/zh/lawyer-delegation/'],
        ['/judgments/', '/en/court-judgments/', '/fr/decisions-de-justice/', '/zh/court-judgments/'],
        ['/legislation/', '/en/legislation-database/', '/fr/base-de-legislation/', '/zh/legislation-database/'],
        ['/store/', '/en/legal-store/', '/fr/boutique/', '/zh/legal-store/'],
        ['/videos/', '/en/videos/', '/fr/videos-de-la-chaine/', '/zh/channel-videos/'],
        ['/legal-academy/', '/en/legal-academy/', '/fr/academie/', '/zh/legal-academy/'],
        [(function_exists('abz_fx_ar_live') && abz_fx_ar_live('faqs')) ? '/faqs/' : '', '/en/frequently-asked-questions/', '/fr/questions-frequentes/', '/zh/faq/'],
        ['/sectors/', '/en/sectors/', '/fr/secteurs/', '/zh/sectors/'],
        ['/services/disputes-arbitration/', '/en/our-services/disputes-arbitration/', '/fr/nos-services/litiges-et-arbitrage/', '/zh/our-services/disputes-arbitration/'],
        ['/services/labour-law/', '/en/our-services/labour-law/', '/fr/nos-services/droit-du-travail/', '/zh/our-services/labour-law/'],
        ['/services/regulatory-compliance/', '/en/our-services/regulatory-compliance/', '/fr/nos-services/conformite-reglementaire/', '/zh/our-services/regulatory-compliance/'],
        ['/services/zakat-tax/', '/en/our-services/zakat-tax/', '/fr/nos-services/zakat-et-fiscalite/', '/zh/our-services/zakat-tax/'],
        ['/services/corporate-advisory/', '/en/our-services/corporate-advisory/', '/fr/nos-services/conseil-aux-entreprises/', '/zh/our-services/corporate-advisory/'],
        ['/services/contract-review/', '/en/our-services/contract-review/', '/fr/nos-services/revision-redaction-contrats/', '/zh/our-services/contract-review/'],
    ];
    $abz_svc = [
        ['disputes-arbitration', 'litiges-et-arbitrage', 'disputes-arbitration'],
        ['labour-law', 'droit-du-travail', 'labour-law'],
        ['regulatory-compliance', 'conformite-reglementaire', 'regulatory-compliance'],
        ['zakat-tax', 'zakat-et-fiscalite', 'zakat-tax'],
        ['corporate-advisory', 'conseil-aux-entreprises', 'corporate-advisory'],
        ['contract-review', 'revision-redaction-contrats', 'contract-review'],
    ];
    foreach ($abz_svc as $abz_s) { $abz_g[] = ['/services/' . $abz_s[0] . '/', '/en/our-services/' . $abz_s[0] . '/', '/fr/nos-services/' . $abz_s[1] . '/', '/zh/our-services/' . $abz_s[2] . '/']; }
    $abz_sec = [
        'agriculture-food', 'art-luxury', 'automotive', 'aviation', 'banking-finance', 'construction', 'defense-security', 'education', 'energy', 'environment', 'fashion-beauty', 'healthcare', 'hospitality', 'insurance', 'logistics', 'manufacturing', 'maritime', 'marketing-creators', 'nonprofit', 'professional-services', 'public-sector', 'real-estate', 'retail', 'sports-entertainment', 'startups', 'technology', 'water-utilities'
    ];
    foreach ($abz_sec as $abz_s) { $abz_g[] = ['/sectors/' . $abz_s . '/', '/en/sectors/' . $abz_s . '/', '/fr/secteurs/' . $abz_s . '/', '/zh/sectors/' . $abz_s . '/']; }
    return $abz_g;
}
add_action('wp_head', function () {
    $abz_cur = trailingslashit(strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?'));
    $abz_codes = ['ar', 'en', 'fr', 'zh-CN'];
    foreach (abz_hreflang_paths() as $abz_grp) {
        if (!in_array($abz_cur, $abz_grp, true)) { continue; }
        $abz_def = '';
        foreach ($abz_grp as $abz_i => $abz_p) {
            if ($abz_p === '') { continue; }
            if ($abz_i === 0) { $abz_def = $abz_p; }
            echo '<link rel="alternate" hreflang="' . esc_attr($abz_codes[$abz_i]) . '" href="' . esc_url(home_url($abz_p)) . '">' . "\n";
        }
        if ($abz_def === '') { $abz_def = $abz_grp[1] !== '' ? $abz_grp[1] : $abz_grp[2]; }
        if ($abz_def !== '') { echo '<link rel="alternate" hreflang="x-default" href="' . esc_url(home_url($abz_def)) . '">' . "\n"; }
        break;
    }
}, 1);


/* abz_cart_lang2 marker; abz_cart_lang: نصوص صفحة السلة في النسخ الأجنبية (عرض فقط) */
add_action("template_redirect", function () {
    $path = trim((string) parse_url(isset($_SERVER["REQUEST_URI"]) ? $_SERVER["REQUEST_URI"] : "", PHP_URL_PATH), "/");
    $langs = ["fr/panier" => "fr", "zh/cart" => "zh", "en/cart" => "en"];
    if (!isset($langs[$path])) {
        return;
    }
    $lang = $langs[$path];
    $sets = [
        "en" => [
            "المنتجات في عربة التسوق" => "Products in your cart",
            "إضافة قسيمة" => "Add coupon",
            "الإجمالي المقدر" => "Estimated total",
            "السلة — " => "Cart — ",
            " عناصر" => " items",
            "دخول أو حساب جديد" => "Log in / Create account",
            "خفض كمية" => "Decrease quantity of",
            "زيادة كمية" => "Increase quantity of",
            "إزالة" => "Remove",
            "من عربة التسوق" => "from cart",
            "عربة التسوق لديك فارغة" => "Your cart is currently empty.",
            "العودة إلى المتجر" => "Return to the store",
            "جديد في المتجر" => "New in the store",
            "إضافة إلى عربة التسوق:" => "Add to cart:",
            "تحديد الخيارات لـ" => "Select options for",
            "تحديد أحد الخيارات" => "Select an option",
        ],
        "fr" => [
            "المنتجات في عربة التسوق" => "Produits dans votre panier",
            "إضافة قسيمة" => "Ajouter un code promo",
            "الإجمالي المقدر" => "Total estimé",
            "السلة — " => "Panier — ",
            " عناصر" => " articles",
            "دخول أو حساب جديد" => "Connexion / Créer un compte",
            "خفض كمية" => "Diminuer la quantité de",
            "زيادة كمية" => "Augmenter la quantité de",
            "إزالة" => "Retirer",
            "من عربة التسوق" => "du panier",
            "عربة التسوق لديك فارغة" => "Votre panier est actuellement vide.",
            "العودة إلى المتجر" => "Retour à la boutique",
            "جديد في المتجر" => "Nouveautés de la boutique",
            "إضافة إلى عربة التسوق:" => "Ajouter au panier :",
            "تحديد الخيارات لـ" => "Choisir les options pour",
            "تحديد أحد الخيارات" => "Choisir une option",
        ],
        "zh" => [
            "المنتجات في عربة التسوق" => "购物车中的商品",
            "إضافة قسيمة" => "添加优惠券",
            "الإجمالي المقدر" => "预计总计",
            "السلة — " => "购物车 — ",
            " عناصر" => " 件商品",
            "دخول أو حساب جديد" => "登录 / 创建账户",
            "خفض كمية" => "减少数量：",
            "زيادة كمية" => "增加数量：",
            "إزالة" => "移除",
            "من عربة التسوق" => "（从购物车）",
            "عربة التسوق لديك فارغة" => "您的购物车目前是空的。",
            "العودة إلى المتجر" => "返回商店",
            "جديد في المتجر" => "商店新品",
            "إضافة إلى عربة التسوق:" => "加入购物车：",
            "تحديد الخيارات لـ" => "选择选项：",
            "تحديد أحد الخيارات" => "选择一个选项",
        ],
    ];
    ob_start(function ($html) use ($sets, $lang) {
        return strtr($html, $sets[$lang]);
    });
}, 1);


/* abz_cart_block_i18n: start (cart block strings, display only) */
if (!function_exists("abz_cart_block_i18n")) {
    function abz_cart_block_i18n() {
        $path = trim((string) parse_url(isset($_SERVER["REQUEST_URI"]) ? $_SERVER["REQUEST_URI"] : "", PHP_URL_PATH), "/");
        $langs = array("fr/panier" => "fr", "zh/cart" => "zh", "en/cart" => "en");
        if (!isset($langs[$path])) { return; }
        $maps = array(
            "en" => array("المنتجات في عربة التسوق" => "Products in your cart", "إضافة قسيمة" => "Add coupon", "الإجمالي المقدر" => "Estimated total", "خفض كمية" => "Decrease quantity of", "زيادة كمية" => "Increase quantity of", "الموجودة في سلة التسوق الخاصة بك." => "in your cart.", "كمية" => "Quantity of", "إزالة" => "Remove", "من عربة التسوق" => "from cart"),
            "fr" => array("المنتجات في عربة التسوق" => "Produits dans votre panier", "إضافة قسيمة" => "Ajouter un code promo", "الإجمالي المقدر" => "Total estimé", "خفض كمية" => "Diminuer la quantité de", "زيادة كمية" => "Augmenter la quantité de", "الموجودة في سلة التسوق الخاصة بك." => "dans votre panier.", "كمية" => "Quantité de", "إزالة" => "Retirer", "من عربة التسوق" => "du panier"),
            "zh" => array("المنتجات في عربة التسوق" => "购物车中的商品", "إضافة قسيمة" => "添加优惠券", "الإجمالي المقدر" => "预计总计", "خفض كمية" => "减少数量：", "زيادة كمية" => "增加数量：", "الموجودة في سلة التسوق الخاصة بك." => "（购物车中）", "كمية" => "数量：", "إزالة" => "移除", "من عربة التسوق" => "（从购物车）")
        );
        $json = wp_json_encode($maps[$langs[$path]]);
        echo "<script>(function(){var M=" . $json . ";var K=Object.keys(M).sort(function(a,b){return b.length-a.length;});function tr(s){if(!s||!/[\u0600-\u06FF]/.test(s))return s;K.forEach(function(k){if(s.indexOf(k)>-1){s=s.split(k).join(M[k]);}});return s;}function run(root){try{var w=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,null);var n;while((n=w.nextNode())){var p=n.parentNode;if(p&&(p.tagName==\"SCRIPT\"||p.tagName==\"STYLE\"))continue;var t=tr(n.nodeValue);if(t!==n.nodeValue)n.nodeValue=t;}root.querySelectorAll(\"[aria-label]\").forEach(function(e){var a=e.getAttribute(\"aria-label\");var b=tr(a);if(b!==a)e.setAttribute(\"aria-label\",b);});}catch(e){}}var busy=false;function go(){if(busy)return;busy=true;var m=document.querySelector(\"main\")||document.body;run(m);busy=false;}document.addEventListener(\"DOMContentLoaded\",go);new MutationObserver(function(){go();}).observe(document.documentElement,{childList:true,subtree:true});go();})();</script>";
    }
    add_action("wp_footer", "abz_cart_block_i18n", 99);
}
/* abz_cart_block_i18n: end */

/* abz_zh_search: البحث في النسخة الصينية يعمل ويعرض صفحاتها فقط، وبلا 404 عند عدم وجود نتائج. عرض فقط. */
add_action('parse_request', function ($wp) {
    if (is_admin() || empty($wp->query_vars['s'])) { return; }
    $abz_path = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    if ($abz_path !== 'zh') { return; }
    unset($wp->query_vars['pagename'], $wp->query_vars['page'], $wp->query_vars['name'], $wp->query_vars['attachment'], $wp->query_vars['error']);
}, 5);

add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->is_search()) { return; }
    if (!function_exists('abz_page_lang') || abz_page_lang() !== 'zh') { return; }
    $abz_ids = [];
    foreach ((array) get_posts(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids']) as $abz_id) {
        if ((int) $abz_id === 1406 || in_array(1406, get_post_ancestors((int) $abz_id), true)) { $abz_ids[] = (int) $abz_id; }
    }
    $q->set('post_type', 'page');
    $q->set('post__in', $abz_ids ? $abz_ids : [0]);
}, 30);

add_filter('pre_handle_404', function ($pre, $wp_query) {
    if (!is_object($wp_query) || !method_exists($wp_query, 'is_search') || !$wp_query->is_search()) { return $pre; }
    if (!function_exists('abz_page_lang') || abz_page_lang() !== 'zh') { return $pre; }
    return true;
}, 10, 2);

/* abz_enfr_search: البحث في النسختين الإنجليزية والفرنسية يعمل ويعرض صفحات كل نسخة، وبلا 404 عند عدم وجود نتائج. عرض فقط. */
function abz_enfr_search_lang(): string {
    $abz_p = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    if ($abz_p === 'en' || strpos($abz_p, 'en/') === 0) { return 'en'; }
    if ($abz_p === 'fr' || strpos($abz_p, 'fr/') === 0) { return 'fr'; }
    return '';
}

add_action('parse_request', function ($wp) {
    if (is_admin() || empty($wp->query_vars['s']) || abz_enfr_search_lang() === '') { return; }
    unset($wp->query_vars['pagename'], $wp->query_vars['page'], $wp->query_vars['name'], $wp->query_vars['attachment'], $wp->query_vars['error']);
}, 5);

add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->is_search()) { return; }
    $abz_l = abz_enfr_search_lang();
    if ($abz_l === '') { return; }
    $abz_root = $abz_l === 'en' ? 1339 : 1421;
    $abz_ids = [];
    foreach ((array) get_posts(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids']) as $abz_id) {
        $abz_id = (int) $abz_id;
        if ($abz_id === $abz_root || in_array($abz_root, get_post_ancestors($abz_id), true)) { $abz_ids[] = $abz_id; }
    }
    if ($abz_l === 'en') {
        foreach ((array) get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'category_name' => 'english']) as $abz_id) { $abz_ids[] = (int) $abz_id; }
    } else {
        foreach ((array) get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_abz_lang', 'meta_value' => 'fr']) as $abz_id) { $abz_ids[] = (int) $abz_id; }
    }
    $q->set('post_type', ['page', 'post']);
    $q->set('post__in', $abz_ids ? $abz_ids : [0]);
    $q->set('meta_query', []);
}, 31);

add_filter('pre_handle_404', function ($pre, $wp_query) {
    if (!is_object($wp_query) || !method_exists($wp_query, 'is_search') || !$wp_query->is_search()) { return $pre; }
    if (abz_enfr_search_lang() === '') { return $pre; }
    return true;
}, 10, 2);

add_action('template_redirect', function () {
    if (is_admin() || !(is_search() || is_404())) { return; }
    $abz_l = abz_enfr_search_lang();
    if ($abz_l === '') { return; }
    ob_start(function ($html) use ($abz_l) {
        $abz_m = $abz_l === 'en'
            ? ['نتائج البحث عن: ' => 'Search results for: ', '>البحث<' => '>Search<', 'لم نجد نتائج. جرّب كلمات أخرى أو تصفّح ' => 'No results found. Try other words or browse ', '>المدونة<' => '>Blog<', ' دقائق قراءة' => ' min read']
            : ['نتائج البحث عن: ' => 'Résultats de recherche pour : ', '>البحث<' => '>Recherche<', 'لم نجد نتائج. جرّب كلمات أخرى أو تصفّح ' => 'Aucun résultat. Essayez d\'autres mots ou parcourez ', '>المدونة<' => '>Blog<', ' دقائق قراءة' => ' min de lecture'];
        $abz_m['الصفحة غير موجودة.'] = $abz_l === 'en' ? 'Page not found' : 'Page introuvable';
        return strtr($html, $abz_m);
    });
}, 6);


/* ===== ABZ: تسجيل المحامين واعتمادهم من تيليجرام (أُضيف 2026-12-05) ===== */
if (!function_exists('abzlaw_govs')) {
    function abzlaw_govs(): array
    {
        if (defined('ABZ_GOVS')) {
            return (array) ABZ_GOVS;
        }
        return ['القاهرة', 'الجيزة', 'الإسكندرية', 'القليوبية', 'الدقهلية', 'الشرقية', 'الغربية', 'المنوفية', 'البحيرة', 'كفر الشيخ', 'دمياط', 'بورسعيد', 'الإسماعيلية', 'السويس', 'الفيوم', 'بني سويف', 'المنيا', 'أسيوط', 'سوهاج', 'قنا', 'الأقصر', 'أسوان', 'البحر الأحمر', 'الوادي الجديد', 'مطروح', 'شمال سيناء', 'جنوب سيناء'];
    }

    function abzlaw_review_types(): array
    {
        return ['lawyer', 'law-firm'];
    }

    function abzlaw_store(): string
    {
        $u = wp_upload_dir();
        $dir = $u['basedir'] . '/abz-lawyers';
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
            @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
            @file_put_contents($dir . '/index.php', "<?php\n// silence\n");
        }
        return $dir;
    }

    function abzlaw_request_type(): string
    {
        return sanitize_key(wp_unslash($_POST['abz_account_type'] ?? $_GET['type'] ?? ''));
    }

    function abzlaw_is_lawyer_request(): bool
    {
        return in_array(abzlaw_request_type(), abzlaw_review_types(), true);
    }

    /* حقول المحامي داخل نموذج التسجيل */
    add_action('woocommerce_register_form', function () {
        $govs = abzlaw_govs();
        $sel = sanitize_text_field(wp_unslash($_POST['abz_law_gov'] ?? ''));
        $v = function ($k) {
            return esc_attr(wp_unslash($_POST[$k] ?? ''));
        };
        echo '<div class="abz-law-fields" id="abz-law-fields" style="display:none">';
        echo '<p class="form-row form-row-wide"><label for="abz_law_name">الاسم الكامل <span class="required">*</span></label><input type="text" class="input-text" name="abz_law_name" id="abz_law_name" value="' . $v('abz_law_name') . '"></p>';
        echo '<p class="form-row form-row-first"><label for="abz_law_gov">المحافظة <span class="required">*</span></label><select name="abz_law_gov" id="abz_law_gov" class="input-text"><option value="">— اختر المحافظة —</option>';
        foreach ($govs as $g) {
            echo '<option value="' . esc_attr($g) . '" ' . selected($sel, $g, false) . '>' . esc_html($g) . '</option>';
        }
        echo '</select></p>';
        echo '<p class="form-row form-row-last"><label for="abz_law_city">المدينة <span class="required">*</span></label><input type="text" class="input-text" name="abz_law_city" id="abz_law_city" value="' . $v('abz_law_city') . '"></p>';
        echo '<p class="form-row form-row-wide"><label for="abz_law_address">العنوان <span class="required">*</span></label><input type="text" class="input-text" name="abz_law_address" id="abz_law_address" value="' . $v('abz_law_address') . '"></p>';
        echo '<p class="form-row form-row-wide"><label for="abz_law_bar">رقم القيد بالنقابة <span class="required">*</span></label><input type="text" class="input-text" name="abz_law_bar" id="abz_law_bar" value="' . $v('abz_law_bar') . '"></p>';
        echo '<p class="form-row form-row-first"><label for="abz_law_card">صورة كارنيه النقابة <span class="required">*</span></label><input type="file" name="abz_law_card" id="abz_law_card" accept="image/*,application/pdf"></p>';
        echo '<p class="form-row form-row-last"><label for="abz_law_photo">صورتك الشخصية <span class="required">*</span></label><input type="file" name="abz_law_photo" id="abz_law_photo" accept="image/*"></p>';
        echo '<p class="form-row form-row-wide" style="font-size:13px;color:#475569">هذه البيانات تُرى من إدارة المؤسسة فقط، ولا تُنشر على الموقع.</p>';
        echo '</div>';
        echo '<script>(function(){var f=document.querySelector("form.woocommerce-form-register");if(f){f.setAttribute("enctype","multipart/form-data");f.setAttribute("method","post");}var box=document.getElementById("abz-law-fields");function t(){var r=document.querySelector("input[name=abz_account_type]:checked");var val=r?r.value:"";if(box){box.style.display=(val==="lawyer"||val==="law-firm")?"block":"none";}}document.addEventListener("change",function(e){if(e.target&&e.target.name==="abz_account_type"){t();}});t();})();</script>';
    }, 20);

    /* التحقق من الحقول */
    add_filter('woocommerce_registration_errors', function ($errors) {
        if (!abzlaw_is_lawyer_request()) {
            return $errors;
        }
        $req = ['abz_law_name' => 'الاسم الكامل', 'abz_law_gov' => 'المحافظة', 'abz_law_city' => 'المدينة', 'abz_law_address' => 'العنوان', 'abz_law_bar' => 'رقم القيد بالنقابة'];
        foreach ($req as $k => $label) {
            if (trim((string) wp_unslash($_POST[$k] ?? '')) === '') {
                $errors->add($k, 'مطلوب: ' . $label);
            }
        }
        if (!in_array(sanitize_text_field(wp_unslash($_POST['abz_law_gov'] ?? '')), abzlaw_govs(), true)) {
            $errors->add('abz_law_gov', 'اختر محافظة صحيحة.');
        }
        foreach (['abz_law_card' => 'صورة كارنيه النقابة', 'abz_law_photo' => 'الصورة الشخصية'] as $k => $label) {
            if (empty($_FILES[$k]['name']) || (int) ($_FILES[$k]['error'] ?? 1) !== 0) {
                $errors->add($k, 'مطلوب: ' . $label);
            }
        }
        return $errors;
    }, 20);

    /* حفظ الحقول والصور ثم إشعار تيليجرام */
    add_action('woocommerce_created_customer', function ($user_id) {
        $type = abzlaw_request_type();
        if (!in_array($type, abzlaw_review_types(), true)) {
            return;
        }
        $map = ['abz_law_name' => 'abz_law_name', 'abz_law_gov' => 'abz_law_gov', 'abz_law_city' => 'abz_law_city', 'abz_law_address' => 'abz_law_address', 'abz_law_bar' => 'abz_law_bar'];
        foreach ($map as $field => $meta) {
            update_user_meta($user_id, $meta, sanitize_text_field(wp_unslash($_POST[$field] ?? '')));
        }
        $name = sanitize_text_field(wp_unslash($_POST['abz_law_name'] ?? ''));
        if ($name !== '') {
            wp_update_user(['ID' => $user_id, 'first_name' => $name, 'display_name' => $name]);
        }
        $dir = abzlaw_store();
        $files = [];
        foreach (['abz_law_card' => 'card', 'abz_law_photo' => 'photo'] as $field => $slug) {
            if (empty($_FILES[$field]['name'])) {
                continue;
            }
            $file = $_FILES[$field];
            if ((int) ($file['error'] ?? 1) !== 0 || (int) $file['size'] > 6 * 1024 * 1024) {
                continue;
            }
            $check = wp_check_filetype_and_ext($file['tmp_name'], $file['name'], ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf']);
            if (empty($check['ext'])) {
                continue;
            }
            $fn = $slug . '-' . (int) $user_id . '-' . wp_generate_password(10, false, false) . '.' . $check['ext'];
            if (@move_uploaded_file($file['tmp_name'], $dir . '/' . $fn)) {
                update_user_meta($user_id, '_' . $field, $fn);
                $files[$field] = $dir . '/' . $fn;
            }
        }
        if (function_exists('abzlaw_tg_new_lawyer')) {
            abzlaw_tg_new_lawyer((int) $user_id, $files, $type);
        }
    }, 20);

    function abzlaw_tg_settings(): array
    {
        $s = function_exists('abz_notify_settings') ? (array) abz_notify_settings() : [];
        return ['tg_token' => (string) ($s['tg_token'] ?? ''), 'tg_chat' => (string) ($s['tg_chat'] ?? '')];
    }

    function abzlaw_tg_call(string $method, array $params)
    {
        $s = abzlaw_tg_settings();
        if ($s['tg_token'] === '') {
            return null;
        }
        $r = wp_remote_post('https://api.telegram.org/bot' . $s['tg_token'] . '/' . $method, ['timeout' => 25, 'body' => $params]);
        if (is_wp_error($r)) {
            return null;
        }
        return json_decode((string) wp_remote_retrieve_body($r), true);
    }

    function abzlaw_tg_photo(string $chat, string $path, string $caption): bool
    {
        $s = abzlaw_tg_settings();
        if ($s['tg_token'] === '' || !function_exists('curl_init') || !class_exists('CURLFile')) {
            return false;
        }
        $ch = curl_init('https://api.telegram.org/bot' . $s['tg_token'] . '/sendPhoto');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_POSTFIELDS => ['chat_id' => $chat, 'caption' => mb_substr($caption, 0, 1000), 'photo' => new CURLFile($path)],
        ]);
        $out = curl_exec($ch);
        curl_close($ch);
        return $out !== false;
    }

    function abzlaw_tg_new_lawyer(int $user_id, array $files, string $type): void
    {
        $s = abzlaw_tg_settings();
        $user = get_userdata($user_id);
        if ($s['tg_chat'] === '' || !$user) {
            return;
        }
        $m = function ($k) use ($user_id) {
            return (string) get_user_meta($user_id, $k, true);
        };
        $title = $type === 'law-firm' ? 'مكتب محاماة' : 'محامٍ';
        $caption = "طلب اعتماد {$title}\n"
            . 'الاسم: ' . $m('abz_law_name') . "\n"
            . 'البريد: ' . $user->user_email . "\n"
            . 'المحافظة: ' . $m('abz_law_gov') . ' — ' . $m('abz_law_city') . "\n"
            . 'العنوان: ' . $m('abz_law_address') . "\n"
            . 'رقم القيد بالنقابة: ' . $m('abz_law_bar');
        $sent_photo = false;
        if (!empty($files['abz_law_card'])) {
            $sent_photo = abzlaw_tg_photo($s['tg_chat'], $files['abz_law_card'], $caption . "\n(كارنيه النقابة)");
        }
        if (!$sent_photo) {
            abzlaw_tg_call('sendMessage', ['chat_id' => $s['tg_chat'], 'text' => $caption]);
        }
        if (!empty($files['abz_law_photo'])) {
            abzlaw_tg_photo($s['tg_chat'], $files['abz_law_photo'], 'الصورة الشخصية — ' . $m('abz_law_name'));
        }
        abzlaw_tg_call('sendMessage', [
            'chat_id' => $s['tg_chat'],
            'text' => 'اعتماد الحساب؟ ' . $m('abz_law_name') . ' — ' . $user->user_email,
            'reply_markup' => wp_json_encode(['inline_keyboard' => [[
                ['text' => 'اعتماد', 'callback_data' => 'abzlaw|approve|' . $user_id],
                ['text' => 'رفض', 'callback_data' => 'abzlaw|reject|' . $user_id],
            ]]]),
        ]);
    }

    add_action('rest_api_init', function () {
        register_rest_route('abzlaw/v1', '/tg', [
            'methods' => 'POST',
            'permission_callback' => '__return_true',
            'callback' => 'abzlaw_tg_webhook',
        ]);
    });

    function abzlaw_tg_webhook($request)
    {
        $secret = (string) get_option('abzlaw_tg_secret', '');
        $hdr = (string) $request->get_header('x-telegram-bot-api-secret-token');
        if ($secret === '' || $hdr === '' || !hash_equals($secret, $hdr)) {
            return new WP_REST_Response(['ok' => false], 403);
        }
        $d = $request->get_json_params();
        if (empty($d['callback_query'])) {
            return new WP_REST_Response(['ok' => true], 200);
        }
        $cq = (array) $d['callback_query'];
        $s = abzlaw_tg_settings();
        $chat = (string) ($cq['message']['chat']['id'] ?? '');
        if ($chat === '' || $chat !== $s['tg_chat']) {
            return new WP_REST_Response(['ok' => false], 403);
        }
        $parts = explode('|', (string) ($cq['data'] ?? ''));
        if (count($parts) !== 3 || $parts[0] !== 'abzlaw') {
            return new WP_REST_Response(['ok' => true], 200);
        }
        $uid = (int) $parts[2];
        $act = $parts[1];
        $user = get_userdata($uid);
        $state = function_exists('abz_account_state') ? abz_account_state($uid) : ['citizen', 'active'];
        $type = (string) $state[0];
        $status = (string) $state[1];
        $msg = 'الحساب غير موجود';
        if ($user && $status === 'pending') {
            update_user_meta($uid, 'abz_account_status', $act === 'approve' ? 'approved' : 'rejected');
            if ($act === 'approve') {
                $roles = function_exists('abz_account_roles') ? abz_account_roles() : [];
                if (isset($roles[$type])) {
                    $user->add_role($roles[$type][0]);
                }
                $msg = 'تم اعتماد ' . $user->display_name;
                wp_mail($user->user_email, 'تم اعتماد حسابك — مؤسسة أبو العز للمحاماة', "مرحباً {$user->display_name},\n\nتم اعتماد حسابك، وخدمة إنابة متاحة لك الآن على الموقع.\n\n" . home_url('/e-delegate/'));
            } else {
                $msg = 'تم رفض ' . $user->display_name;
                wp_mail($user->user_email, 'بخصوص طلب حسابك — مؤسسة أبو العز للمحاماة', "مرحباً {$user->display_name},\n\nلم نتمكن من اعتماد بيانات حسابك. تواصل معنا لاستكمال البيانات.\n\n" . home_url('/contact/'));
            }
        } else {
            $msg = $status === 'approved' ? 'الحساب معتمد بالفعل' : ($status === 'rejected' ? 'الحساب مرفوض بالفعل' : 'حالة الحساب: ' . $status);
        }
        abzlaw_tg_call('answerCallbackQuery', ['callback_query_id' => (string) ($cq['id'] ?? ''), 'text' => $msg]);
        if (!empty($cq['message']['message_id'])) {
            abzlaw_tg_call('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => (int) $cq['message']['message_id'], 'reply_markup' => wp_json_encode(['inline_keyboard' => []])]);
        }
        abzlaw_tg_call('sendMessage', ['chat_id' => $chat, 'text' => $msg . ($user ? ' — ' . $user->user_email : '')]);
        return new WP_REST_Response(['ok' => true], 200);
    }

    /* ضبط الويب هوك مرة واحدة من لوحة التحكم */
    add_action('admin_init', function () {
        if (!current_user_can('manage_options') || !isset($_GET['abzlaw_setup'])) {
            return;
        }
        $secret = (string) get_option('abzlaw_tg_secret', '');
        if ($secret === '') {
            $secret = wp_generate_password(40, false, false);
            update_option('abzlaw_tg_secret', $secret, false);
        }
        $r = abzlaw_tg_call('setWebhook', ['url' => rest_url('abzlaw/v1/tg'), 'secret_token' => $secret, 'allowed_updates' => wp_json_encode(['callback_query'])]);
        echo '<pre style="direction:ltr">';
        echo esc_html(wp_json_encode($r));
        echo '</pre>';
        exit;
    });

    /* لوحة حساب المحامي */
    add_action('woocommerce_account_dashboard', function () {
        $uid = get_current_user_id();
        if (!$uid) {
            return;
        }
        $state = function_exists('abz_account_state') ? abz_account_state($uid) : ['citizen', 'active'];
        if (!in_array($state[0], abzlaw_review_types(), true)) {
            return;
        }
        $labels = ['pending' => 'قيد المراجعة', 'approved' => 'معتمد', 'rejected' => 'مرفوض', 'active' => 'مفعّل'];
        $m = function ($k) use ($uid) {
            return (string) get_user_meta($uid, $k, true);
        };
        echo '<div class="abz-account-card" style="border:1px solid #e2e8f0;border-radius:14px;padding:16px;margin:14px 0">';
        echo '<h3 style="margin:0 0 8px">حساب ' . ($state[0] === 'law-firm' ? 'مكتب محاماة' : 'محامٍ') . ' <small>(' . esc_html($labels[$state[1]] ?? $state[1]) . ')</small></h3>';
        echo '<p style="margin:0 0 6px">' . esc_html($m('abz_law_name')) . ' — ' . esc_html($m('abz_law_gov')) . ' — رقم القيد: ' . esc_html($m('abz_law_bar')) . '</p>';
        if ($state[1] === 'approved') {
            echo '<p style="margin:8px 0 0"><a class="button" href="' . esc_url(home_url('/e-delegate/')) . '">افتح إنابة</a> <a class="button" href="' . esc_url(home_url('/e-delegate/?view=settings')) . '">ملفي في إنابة</a></p>';
        } else {
            echo '<p style="margin:8px 0 0">' . ($state[1] === 'pending' ? 'بياناتك قيد المراجعة، وتُفعَّل إنابة فور الاعتماد.' : 'لم يُعتمد الحساب. راجع بياناتك أو تواصل معنا.') . '</p>';
        }
        echo '</div>';
    }, 20);
}

/* ===== ABZ: نصوص العضويات — ملف المتعاون داخل منصّة إنابة لا دليل على الموقع (2026-12-05) ===== */
function abz_mem_copy(): array
{
    return [
        'في دليل المتعاونين' => 'داخل منصّة إنابة',
        'in the directory' => 'in the Inaba platform',
        'dans l’annuaire des collaborateurs' => 'dans la plateforme Inaba',
        "dans l'annuaire des collaborateurs" => 'dans la plateforme Inaba',
        'dans l&#8217;annuaire des collaborateurs' => 'dans la plateforme Inaba',
        '在合作者名录中' => '在 Inaba 平台中',
    ];
}

add_action('template_redirect', function () {
    if (is_admin()) {
        return;
    }
    $p = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    if (!in_array($p, ['memberships', 'en/membership-plans', 'fr/offres-d-adhesion', 'zh/membership-plans'], true)) {
        return;
    }
    ob_start(function ($html) {
        return strtr($html, abz_mem_copy());
    });
}, 1);
