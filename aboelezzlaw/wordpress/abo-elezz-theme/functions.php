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
        $html = str_replace('href="' . home_url('/booking/') . '"', 'href="' . $to . '"', $html);
        $ar = 'مؤسسة أبو العز للمحاماة والاستشارات القانونية';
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
        if ($map) { $html = strtr($html, $map); }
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
        '>Our clients<' => '>Nos clients (en arabe)<',
        '>Join the network<' => '>Rejoignez-nous<',
        '>Memberships<' => '>Adhésions<',
        '>Blog<' => '>Blog (en arabe)<',
        '>Legal library<' => '>Bibliothèque juridique (en arabe)<',
        '>Videos<' => '>Vidéos (en arabe)<',
        '>Contact us<' => '>Nous contacter<',
        '>Sectors<' => '>Secteurs (en arabe)<',
        '>Practice areas<' => '>Domaines de pratique (en arabe)<',
        '>Store<' => '>Boutique (en arabe)<',
        '>Lawyers\' marketplace<' => '>Place de marché des avocats (en arabe)<',
        '>Lawyers&#039; marketplace<' => '>Place de marché des avocats (en arabe)<',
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
        '"https://aboelezzlaw.com/en/videos/"' => '"https://aboelezzlaw.com/videos/"',
        '"https://aboelezzlaw.com/en/get-in-touch/"' => '"https://aboelezzlaw.com/fr/nous-contacter/"',
        '"https://aboelezzlaw.com/en/privacy-policy/"' => '"https://aboelezzlaw.com/fr/politique-de-confidentialite/"',
        '"https://aboelezzlaw.com/en/terms-of-use/"' => '"https://aboelezzlaw.com/fr/conditions-generales/"',
        'Hello%2C%20I%20would%20like%20to%20ask%20about%20your%20legal%20services.' => 'Bonjour%2C%20je%20souhaite%20poser%20une%20question%20sur%20vos%20services%20juridiques.',
        'content="ar_AR"' => 'content="fr_FR"',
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
        '>Blog<' => '>博客（阿拉伯语）<',
        '>Legal library<' => '>法律资料库<',
        '>Videos<' => '>视频（阿拉伯语）<',
        '>Contact us<' => '>联系我们<',
        '>Sectors<' => '>行业（阿拉伯语）<',
        '>Practice areas<' => '>业务领域<',
        '>Store<' => '>商店<',
        '>Lawyers\' marketplace<' => '>律师用品市场（阿拉伯语）<',
        '>Lawyers&#039; marketplace<' => '>律师用品市场（阿拉伯语）<',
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
        '"https://aboelezzlaw.com/en/videos/"' => '"https://aboelezzlaw.com/videos/"',
        '"https://aboelezzlaw.com/en/get-in-touch/"' => '"https://aboelezzlaw.com/zh/get-in-touch/"',
        '"https://aboelezzlaw.com/en/privacy-policy/"' => '"https://aboelezzlaw.com/zh/privacy-policy/"',
        '"https://aboelezzlaw.com/en/terms-of-use/"' => '"https://aboelezzlaw.com/zh/terms-of-use/"',
        '"https://aboelezzlaw.com/team/"' => '"https://aboelezzlaw.com/zh/our-team/"',
        '"https://aboelezzlaw.com/clients/"' => '"https://aboelezzlaw.com/zh/our-clients/"',
        '"https://aboelezzlaw.com/library/"' => '"https://aboelezzlaw.com/zh/legal-library/"',
        '"https://aboelezzlaw.com/store/"' => '"https://aboelezzlaw.com/zh/legal-store/"',
        '"https://aboelezzlaw.com/practice-areas/"' => '"https://aboelezzlaw.com/zh/our-practice-areas/"',
        'Hello%2C%20I%20would%20like%20to%20ask%20about%20your%20legal%20services.' => '%E4%BD%A0%E5%A5%BD%EF%BC%8C%E6%88%91%E6%83%B3%E5%92%A8%E8%AF%A2%E8%B4%B5%E6%89%80%E7%9A%84%E6%B3%95%E5%BE%8B%E6%9C%8D%E5%8A%A1%E3%80%82',
        'content="ar_AR"' => 'content="zh_CN"',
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
        ['label' => '了解更多', 'items' => [
            ['我们的团队', home_url('/zh/our-team/')],
            ['我们的客户', home_url('/zh/our-clients/')],
            ['使命与价值观', home_url('/zh/our-mission/')],
            ['法律资料库', home_url('/zh/legal-library/')],
            ['商店', home_url('/zh/legal-store/')],
            ['加入我们', home_url('/zh/join-us/')],
            ['视频（阿拉伯语）', home_url('/videos/')],
        ]],
        ['label' => '支持', 'items' => [
            ['所有支持方式（阿拉伯语页面）', abz_url('support')],
            ['PayPal（所有国家）', 'https://paypal.me/ahmedaboelezz'],
            ['Patreon（按月）', 'https://patreon.com/AboElezzLawFirm'],
        ]],
    ];
}
