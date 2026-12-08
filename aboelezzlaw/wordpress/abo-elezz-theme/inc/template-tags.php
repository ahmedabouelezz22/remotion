<?php
if (!defined('ABSPATH')) {
    exit;
}

/* بدائل آمنة إن لم تكن إضافة Abo Elezz Core مفعّلة */
if (!function_exists('abz_setting')) {
    function abz_setting(string $key, $default = '') { return $default; }
}
if (!function_exists('abz_data')) {
    function abz_data(string $path, $default = null) { return $default; }
}
if (!function_exists('abz_wa_link')) {
    function abz_wa_link(string $message = '', string $number = ''): string
    {
        return 'https://wa.me/' . preg_replace('/\D+/', '', $number ?: '201157844664') . ($message ? '?text=' . rawurlencode($message) : '');
    }
}
if (!function_exists('abz_social_links')) {
    function abz_social_links(): array { return []; }
}
if (!function_exists('abz_lines')) {
    function abz_lines(int $post_id, string $key): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) get_post_meta($post_id, $key, true))), 'strlen'));
    }
}

/** أيقونة SVG من مجموعة القالب */
function abz_icon(string $name, string $class = 'h-5 w-5'): string
{
    $paths = abz_icon_paths();
    $inner = $paths[$name] ?? $paths['info'];
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . esc_attr($class) . '" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

/** سهم «إلى الأمام» — يشير يساراً في العربية */
function abz_arrow(string $class = 'h-4 w-4'): string
{
    return abz_icon(is_rtl() ? 'arrow-left' : 'arrow-right', $class);
}

function abz_url(string $slug): string
{
    return home_url('/' . trim($slug, '/') . '/');
}

function abz_shop_url(string $category = ''): string
{
    if ($category !== '' && taxonomy_exists('product_cat')) {
        $term = get_term_by('slug', $category, 'product_cat');
        if ($term) {
            return (string) get_term_link($term);
        }
    }
    return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : abz_url('shop');
}

/** زرّ رابط بأنماط ثابتة */
function abz_button(string $href, string $label, string $variant = 'primary', string $size = 'md', string $extra = '', bool $external = false): string
{
    $variants = [
        'primary' => 'bg-navy-900 text-white hover:bg-navy-800 shadow-sm',
        'gold' => 'bg-gold-500 text-navy-950 hover:bg-gold-400 shadow-sm',
        'outline' => 'border-2 border-navy-900 text-navy-900 hover:bg-navy-900 hover:text-white',
        'outline-light' => 'border-2 border-white text-white hover:bg-white hover:text-navy-900',
        'ghost' => 'text-navy-900 hover:bg-navy-50',
        'whatsapp' => 'bg-whatsapp-600 text-white hover:bg-whatsapp-700 shadow-sm',
    ];
    $sizes = [
        'sm' => 'min-h-[44px] px-4 py-2 text-sm',
        'md' => 'min-h-[48px] px-6 py-3 text-[0.95rem]',
        'lg' => 'min-h-[56px] px-8 py-4 text-base',
    ];
    $class = 'inline-flex items-center justify-center gap-2 rounded-xl font-bold transition-all duration-200 ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . $extra;
    $rel = $external ? ' target="_blank" rel="noopener"' : '';
    return '<a href="' . esc_url($href) . '" class="' . esc_attr($class) . '"' . $rel . '>' . $label . '</a>';
}

function abz_section_heading(string $eyebrow, string $title, string $description = '', string $align = 'center', bool $inverted = false, string $tag = 'h2'): void
{
    $wrap = $align === 'center' ? 'mx-auto max-w-2xl text-center' : 'max-w-2xl text-start';
    echo '<div class="' . esc_attr($wrap) . '">';
    if ($eyebrow) {
        echo '<p class="mb-3 text-sm font-bold tracking-[0.18em] ' . ($inverted ? 'text-gold-300' : 'text-gold-600') . '">' . esc_html($eyebrow) . '</p>';
    }
    printf('<%1$s class="text-2xl sm:text-3xl lg:text-[2.1rem] %2$s">%3$s</%1$s>', tag_escape($tag), $inverted ? 'text-white' : 'text-navy-900', esc_html($title));
    if ($description) {
        echo '<p class="mt-4 text-[1.02rem] leading-9 ' . ($inverted ? 'text-navy-100' : 'text-slate-600') . '">' . esc_html($description) . '</p>';
    }
    echo '</div>';
}

/** رأس الصفحات الداخلية */
function abz_page_hero(string $eyebrow, string $title, string $lead = '', array $crumbs = [], string $photo = ''): void
{
    ?>
    <section class="relative isolate overflow-hidden bg-navy-950 text-white">
      <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
        <?php if ($photo) : ?>
          <img src="<?php echo esc_url(abz_img($photo)); ?>" alt="" class="absolute inset-0 h-full w-full object-cover opacity-35" fetchpriority="high">
          <div class="absolute inset-0 bg-gradient-to-l from-navy-950 via-navy-950/85 to-navy-950/55"></div>
        <?php endif; ?>
        <div class="abz-drift absolute top-0 start-[-8%] h-[26rem] w-[26rem] rounded-full bg-forest-600/40 blur-[110px]"></div>
        <div class="abz-grid absolute inset-0"></div>
      </div>
      <div class="mx-auto w-full max-w-7xl px-5 py-14 sm:px-8 sm:py-20">
        <?php
$abz_cr_lang = function_exists('abz_page_lang') ? abz_page_lang() : '';
$abz_cr_cfg  = ($abz_cr_lang !== '' && function_exists('abz_langs')) ? (abz_langs()[$abz_cr_lang] ?? []) : [];
$abz_cr_en   = function_exists('abz_is_english') && abz_is_english();
$abz_cr_home = $abz_cr_cfg['home'] ?? ($abz_cr_en ? 'Home' : 'الرئيسية');
$abz_cr_aria = $abz_cr_cfg['crumb'] ?? ($abz_cr_en ? 'Breadcrumb' : 'مسار التصفّح');
$abz_cr_href = $abz_cr_lang !== '' ? home_url('/' . $abz_cr_lang . '/') : home_url($abz_cr_en ? '/en/' : '/');
$abz_cr_list = array_values(array_filter($crumbs, function ($abz_c) use ($abz_cr_home) { return !(empty($abz_c[1]) && trim((string) $abz_c[0]) === $abz_cr_home); }));
?>
<?php if ($abz_cr_list) : ?>
          <nav aria-label="<?php echo esc_attr($abz_cr_aria); ?>" class="mb-5 text-sm text-navy-100">
            <a class="hover:text-gold-300" href="<?php echo esc_url($abz_cr_href); ?>"><?php echo esc_html($abz_cr_home); ?></a>
<?php foreach ($abz_cr_list as [$label, $href]) : ?>
              <span class="mx-1.5 opacity-60">/</span>
              <?php if ($href) : ?><a class="hover:text-gold-300" href="<?php echo esc_url($href); ?>"><?php echo esc_html($label); ?></a><?php else : ?><span aria-current="page"><?php echo esc_html($label); ?></span><?php endif; ?>
            <?php endforeach; ?>
          </nav>
        <?php endif; ?>
        <?php if ($eyebrow) : ?><p class="mb-3 text-sm font-bold tracking-[0.18em] text-gold-300"><?php echo esc_html($eyebrow); ?></p><?php endif; ?>
        <h1 class="max-w-4xl text-3xl leading-[1.35] sm:text-4xl lg:text-[2.9rem]"><?php echo esc_html($title); ?></h1>
        <?php if ($lead) : ?><p class="mt-5 max-w-3xl text-[1.05rem] leading-9 text-navy-100"><?php echo esc_html($lead); ?></p><?php endif; ?>
      </div>
    </section>
    <?php
}

/** رابط صورة من مجموعة صور القالب */
function abz_img(string $key): string
{
    if (strpos($key, 'http') === 0 && strpos($key, home_url('/wp-content/uploads/')) === 0) { return $key; }
    return get_template_directory_uri() . '/assets/img/' . $key . '.webp';
}

/** صورة بغلاف متدرّج وأيقونة — تُستخدم في بطاقات الخدمات والقطاعات والمتجر */
function abz_cover(string $photo, string $icon = '', string $ratio = 'aspect-[16/10]', string $extra = ''): string
{
    $html = '<span class="abz-cover relative block overflow-hidden ' . esc_attr($ratio . ' ' . $extra) . '">';
    $html .= '<img src="' . esc_url(abz_img($photo ?: 'lawbooks')) . '" alt="" loading="lazy" decoding="async" width="1200" height="750" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">';
    $html .= '<span class="absolute inset-0 bg-gradient-to-t from-navy-950/80 via-navy-950/20 to-transparent"></span>';
    if ($icon) {
        $html .= '<span class="absolute bottom-3 start-3 flex h-11 w-11 items-center justify-center rounded-xl bg-gold-500 text-navy-950 shadow-lg">' . abz_icon($icon, 'h-5 w-5') . '</span>';
    }
    return $html . '</span>';
}

function abz_sector_photo(string $slug): string
{
    return (string) (abz_data('platform.sectorPhotos', [])[$slug] ?? 'meeting');
}

function abz_service_photo(string $slug): string
{
    return (string) (abz_data('platform.servicePhotos', [])[$slug] ?? 'lawbooks');
}

function abz_category_photo(string $slug): string
{
    $slug = preg_replace('/^market-/', '', $slug);
    return (string) (abz_data('platform.categoryPhotos', [])[$slug] ?? 'lawbooks');
}

/** صورة المنتج: من فئته */
function abz_product_photo(int $product_id): string
{
    $terms = function_exists('wc_get_product') ? wp_get_post_terms($product_id, 'product_cat') : [];
    return $terms && !is_wp_error($terms) ? abz_category_photo($terms[0]->slug) : 'lawbooks';
}

/** القطاعات مرتّبة في مجموعاتها: [ [title, photo, WP_Post[]], ... ] */
function abz_sector_groups(): array
{
    $posts = [];
    foreach (get_posts(['post_type' => 'abz_sector', 'numberposts' => 60, 'orderby' => 'menu_order', 'order' => 'ASC']) as $sector) {
        $posts[$sector->post_name] = $sector;
    }
    $groups = [];
    foreach ((array) abz_data('platform.sectorGroups', []) as $group) {
        $items = [];
        foreach ($group['slugs'] as $slug) {
            if (isset($posts[$slug])) {
                $items[] = $posts[$slug];
                unset($posts[$slug]);
            }
        }
        if ($items) {
            $groups[] = ['title' => $group['title'], 'photo' => $group['photo'], 'key' => $group['key'], 'items' => $items];
        }
    }
    if ($posts) {
        $groups[] = ['title' => 'قطاعات أخرى', 'photo' => 'meeting', 'key' => 'other', 'items' => array_values($posts)];
    }
    return $groups;
}

function abz_account_url(string $type = ''): string
{
    $url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : wp_registration_url();
    return $type ? add_query_arg('type', $type, $url) : $url;
}

/** هيكل القائمة الرئيسية بقوائمها المنسدلة */
/** هل الصفحة الحالية جزء من النسخة الإنجليزية؟ */
/** abz_fr: is the current page part of the French version (draft root page 1421)? */
/** abz_langs: extra-language versions (draft or published). Add a language = one line here + abz_XX_map() in functions.php + abz_nav_XX() (optional). */
function abz_langs(): array
{
    return [
        'fr' => ['root' => 1421, 'html' => 'fr', 'home' => 'Accueil', 'crumb' => 'Fil d’Ariane'],
        'zh' => ['root' => 1406, 'html' => 'zh-CN'],
    ];
}
/** Language code of the current page ('' = Arabic or English site). */
function abz_page_lang(): string
{
    if (is_page()) {
        $abz_pid = get_queried_object_id();
        if ($abz_pid) {
            foreach (abz_langs() as $abz_code => $abz_cfg) {
                if ($abz_pid === $abz_cfg['root'] || in_array($abz_cfg['root'], get_post_ancestors($abz_pid), true)) { return $abz_code; }
            }
        }
    }
    // abz_lang_by_path: also cover URLs under a language prefix that are not pages (404, search, archives)
    $abz_path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($abz_path !== '') {
        foreach (abz_langs() as $abz_code => $abz_cfg) {
            if (preg_match('#^/' . preg_quote($abz_code, '#') . '(/|$)#', $abz_path)) { return $abz_code; }
        }
    }
    return '';
}
function abz_is_french(): bool
{
    return abz_page_lang() === 'fr';
}

function abz_is_english(): bool
{
    $abz_en_p = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    if ($abz_en_p === 'en' || strpos($abz_en_p, 'en/') === 0) { return true; } // abz_en_path
    if (is_single() && has_category('english')) { return true; } // abz_en_post
    if (abz_page_lang() !== '') { return true; }
    if (is_page(['en'])) { return true; }
    if (is_singular(['product','post']) && function_exists('abz_foreign_lang_of') && abz_foreign_lang_of(get_queried_object_id())) { return true; }
    $abz_id = get_queried_object_id();
    return is_page() && $abz_id && in_array(1339, get_post_ancestors($abz_id), true);
}

function abz_nav(): array
{
    $abz_nl = abz_page_lang();
    if ($abz_nl === '' && function_exists('abz_foreign_lang_of') && is_singular(['product', 'post'])) { $abz_fl = abz_foreign_lang_of(get_queried_object_id()); if (in_array($abz_fl, ['fr', 'zh'], true)) { $abz_nl = $abz_fl; } } // abz_fx_nav: French and Chinese products and articles use their own menu
    if ($abz_nl !== '' && $abz_nl !== 'fr' && function_exists('abz_nav_' . $abz_nl)) { return ('abz_nav_' . $abz_nl)(); }
    if ($abz_nl === 'fr') {
        return [
            ['label' => 'Accueil', 'href' => home_url('/fr/')],
            ['label' => 'À propos', 'href' => home_url('/fr/a-propos/')],
            ['label' => 'Services', 'href' => home_url('/fr/nos-services/')],
            ['label' => 'Adhésions', 'href' => home_url('/fr/offres-d-adhesion/')],
            ['label' => 'Contact', 'href' => home_url('/fr/nous-contacter/')],
            ['label' => 'Ressources', 'items' => [
                ['Vidéos', home_url('/fr/videos-de-la-chaine/')],
                ['Articles juridiques', home_url('/fr/blog/')],
                ['Bibliothèque juridique', home_url('/fr/bibliotheque/')],
                ['Questions fréquentes', home_url('/fr/questions-frequentes/')],
                ['Nos clients', home_url('/fr/nos-clients/')],
                ['Notre équipe', home_url('/fr/notre-equipe/')],
                ['Mission et valeurs', home_url('/fr/mission-et-valeurs/')],
                ['Rejoignez-nous', home_url('/fr/rejoignez-nous/')],
            ]],
            ['label' => 'Soutenir', 'items' => [
                ['Toutes les façons de soutenir', home_url('/fr/soutenir-la-plateforme/')],
                ['InstaPay (en Égypte)', 'https://ipn.eg/S/abouelezz1/instapay/4JsRhc'],
                ['PayPal (tous pays)', 'https://paypal.me/ahmedaboelezz'],
                ['Patreon (mensuel)', 'https://patreon.com/AboElezzLawFirm'],
            ]],
        ];
    }

    if (abz_is_english()) {
        return [
            ['label' => 'Home', 'href' => abz_url('en')],
            ['label' => 'About', 'href' => home_url('/en/about-us/')],
            ['label' => 'Services', 'href' => home_url('/en/our-services/')],
            ['label' => 'Memberships', 'href' => home_url('/en/membership-plans/')],
            ['label' => 'Contact', 'href' => home_url('/en/get-in-touch/')],
            ['label' => 'Knowledge', 'items' => [
                ['Videos', home_url('/en/videos/')],
                ['Frequently asked questions', home_url('/en/frequently-asked-questions/')],
                ['Legal academy', home_url('/en/legal-academy/'), 'Coming soon'],
            ]],
            ['label' => 'Support', 'items' => [
                ['All ways to support', abz_url('support')],
                ['InstaPay (inside Egypt)', 'https://ipn.eg/S/abouelezz1/instapay/4JsRhc'],
                ['PayPal (any country)', 'https://paypal.me/ahmedaboelezz'],
                ['Patreon (monthly)', 'https://patreon.com/AboElezzLawFirm'],
            ]],
            ['label' => 'العربية', 'href' => home_url('/')],
        ];
    }

    $services = get_posts(['post_type' => 'abz_service', 'numberposts' => 12, 'orderby' => 'menu_order', 'order' => 'ASC']);
    $store = [['المتجر كله', abz_shop_url()]];
    foreach (['consultations' => 'الاستشارات', 'legal-services' => 'الخدمات القانونية', 'templates' => 'نماذج ووثائق — تحميل فوري', 'digital-compliance' => 'الامتثال الرقمي', 'books' => 'كتب وأبحاث', 'retainers' => 'باقات الشركات', 'tourist-plans' => 'باقات السياح'] as $slug => $label) {
        $store[] = [$label, abz_shop_url($slug)];
    }
    $store = array_values(array_filter($store, fn($e) => strpos($e[0], 'باقات') === false));
    $mkt = abz_url('marketplace');
    $store[] = ['سوق مستلزمات المحامين', $mkt, '', [
        ['أرواب المحاماة', $mkt . '#robes'],
        ['بدل وملابس رسمية رجال', $mkt . '#mens-wear'],
        ['ملابس رسمية نساء', $mkt . '#womens-wear'],
        ['الأجهزة الإلكترونية للمكاتب', $mkt . '#electronics'],
        ['الأدوات المكتبية والكتب', $mkt . '#office-supplies'],
        ['المطبوعات والأختام', $mkt . '#printing-stamps'],
        ['أثاث المكاتب', $mkt . '#furniture'],
        ['سيارات للمحامين', $mkt . '#cars'],
    ]];

    return [
        ['label' => 'من نحن', 'items' => [
            ['عن المؤسسة', abz_url('about')],
            ['رسالتنا وقيمنا وأهدافنا', abz_url('mission-values')],
            ['فريقنا', abz_url('team')],
            ['عملاؤنا', abz_url('clients')],
        ]],
        ['label' => 'الخدمات', 'wide' => true, 'columns' => [
            ['title' => 'خدماتنا الأساسية', 'items' => array_merge(array_map(fn($p) => [$p->post_title, get_permalink($p)], $services), [['كل الخدمات', get_post_type_archive_link('abz_service') ?: abz_url('services')]])],
            ['title' => 'حلول بحسب العميل', 'items' => [
                ['للأفراد — استشارة بموعد', abz_url('booking')],
                ['للشركات — إدارة قانونية خارجية', abz_shop_url('retainers')],
                ['لمكاتب وشركات المحاماة — إسناد الأعمال', abz_url('law-firms')],
                ['للمحامين — إنابة', abz_url('e-delegate')],
                ['للسياح والزائرين — باقات الحماية القانونية', abz_url('memberships') . '#tourists'],
                ['للموردين — انضم إلى سوق المستلزمات', abz_url('register') . '#supplier'],
                ['فروع القانون التي نعمل فيها', abz_url('practice-areas')],
            ]],
        ]],
        ['label' => 'القطاعات', 'wide' => true, 'groups' => abz_sector_groups()],
        ['label' => 'المتجر', 'items' => $store],
        ['label' => 'المعرفة', 'items' => array_merge([
            ['المدونة', abz_url('blog')],
            ['فيديوهات القناة', abz_url('videos')],
            ['المكتبة القانونية', abz_url('library')],
            ['قاعدة الأحكام القضائية', abz_url('judgments')],
            ['قاعدة التشريعات', abz_url('legislation')],
        ], (function_exists('abz_fx_ar_live') && abz_fx_ar_live('faqs')) ? [['الأسئلة الشائعة', abz_url('faqs')]] : [])],
        ['label' => 'العضويات', 'href' => abz_url('memberships')],
        ['label' => 'ركن الترفيه', 'items' => [
            ['كل الألعاب', abz_url('games')],
            ['اختبر معلوماتك', abz_url('games') . '#quiz'],
            ['رتّب الحروف', abz_url('games') . '#scramble'],
            ['طابق المصطلح بمعناه', abz_url('games') . '#match'],
        ]],
        ['label' => 'ادعم المنصّة', 'items' => [
            ['كل طرق الدعم', abz_url('support')],
            ['InstaPay — من داخل مصر', 'https://ipn.eg/S/abouelezz1/instapay/4JsRhc'],
            ['PayPal — من أي دولة', 'https://paypal.me/ahmedaboelezz'],
            ['Patreon — دعم شهري', 'https://patreon.com/AboElezzLawFirm'],
        ]],
        ['label' => 'الأكاديمية', 'href' => home_url('/legal-academy/')],
        ['label' => 'إنابة', 'href' => abz_url('e-delegate')],
        ['label' => 'اتصل بنا', 'href' => abz_url('contact')],
        ['label' => 'English', 'href' => abz_url('en')],
    ];
}

/** أيقونات حسابات التواصل */
function abz_social_icons(string $variant = 'dark', string $size = 'h-10 w-10'): void
{
    $icons = ['facebook' => 'facebook', 'instagram' => 'instagram', 'tiktok' => 'tiktok', 'x' => 'x-brand', 'youtube' => 'youtube', 'telegram' => 'telegram', 'whatsapp_channel' => 'message-circle', 'linkedin' => 'linkedin', 'snapchat' => 'ghost', 'threads' => 'at-sign'];
    $links = abz_social_links();
    if (!$links) {
        return;
    }
    $class = $variant === 'dark'
        ? 'border-white/15 text-navy-100 hover:border-gold-400 hover:text-gold-300'
        : 'border-sand-200 bg-white text-navy-900 hover:border-gold-500 hover:text-gold-600';
    echo '<ul class="flex flex-wrap gap-2">';
    foreach ($links as $link) {
        if (($link['key'] ?? '') === 'youtube') { // abz_yt_personal
            $link['label'] = (function_exists('abz_is_english') && abz_is_english()) ? 'YouTube: personal channel' : 'يوتيوب: القناة الشخصية';
        }
        printf(
            '<li><a href="%1$s" target="_blank" rel="noopener me" class="inline-flex %2$s items-center justify-center rounded-full border transition-colors %3$s" aria-label="%4$s" title="%4$s">%5$s</a></li>',
            esc_url($link['url']),
            esc_attr($size),
            esc_attr($class),
            esc_attr($link['label']),
            abz_icon($icons[$link['key']] ?? 'link', 'h-[18px] w-[18px]') // phpcs:ignore
        );
        if (($link['key'] ?? '') === 'youtube') { // abz_yt_firm: second YouTube link for the firm channel
            $abz_en = function_exists('abz_is_english') && abz_is_english();
            $abz_lbl = $abz_en ? 'YouTube: firm channel' : 'يوتيوب: قناة المكتب';
            printf(
                '<li><a href="%1$s" target="_blank" rel="noopener me" class="inline-flex %2$s items-center justify-center rounded-full border transition-colors %3$s" aria-label="%4$s" title="%4$s">%5$s</a></li>',
                esc_url('https://www.youtube.com/@aboelezzlawfirm'),
                esc_attr($size),
                esc_attr($class),
                esc_attr($abz_lbl),
                abz_icon('youtube', 'h-[18px] w-[18px]') // phpcs:ignore
            );
        }
    }
    echo '</ul>';
}

function abz_phone_link(string $local, string $class = ''): string
{
    $digits = preg_replace('/\D+/', '', $local);
    $intl = str_starts_with($digits, '0') ? '+20' . substr($digits, 1) : '+' . $digits;
    return '<a class="numeric ' . esc_attr($class) . '" dir="ltr" href="tel:' . esc_attr($intl) . '">' . esc_html($intl) . '</a>';
}

/** صورة رمزية بالأحرف الأولى حين لا صورة */
function abz_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name));
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return $first . ($last ? ' ' . $last : '');
}

/** تاريخ قراءة تقديري بالدقائق */
function abz_reading_minutes(string $content): int
{
    $words = count(preg_split('/\s+/u', trim(wp_strip_all_tags($content))) ?: []);
    return max(1, (int) round($words / 180));
}

/* abz_en_post: English layout strings for posts in the english category */
function abz_en_post_html(string $html): string
{
    $map = [
        'مسألتك تحتاج رأياً مختصاً؟' => 'Does your matter need specialist advice?', // abz_en_post2
        'المقال يشرح القاعدة العامة، والحلّ يتوقّف على وقائعك ومستنداتك.' => 'This article explains the general rule. The right answer depends on your facts and documents.',
        'أرسل تفاصيل مسألتك لدراسة نطاق الخدمة وتحديد الأتعاب، أو احجز موعداً مع مستشار قانوني.' => 'Send us the details of your matter so we can study the scope and set the fee, or book an appointment with a legal adviser.',
        'تواصل عبر واتساب' => 'Contact us on WhatsApp',
        'اسأل الذكاء الاصطناعي' => 'Ask the AI assistant',
        'الإحالات استرشادية: ارجع إلى النص النافذ المنشور في الجريدة الرسمية أو البوابة النظامية المختصّة قبل البناء عليه في واقعة بعينها.' => 'References are for guidance. Check the text in force published in the official gazette or the competent official portal before relying on it in a specific case.',
        'أرسل تفاصيل طلبك لدراسة نطاق الخدمة وتحديد الأتعاب، أو احجز موعداً مباشرة. إرسال الطلب لا يعني بدء الخدمة قبل الاتفاق كتابةً.' => 'Send us the details of your request so we can study the scope and set the fee, or book an appointment directly. Sending a request does not start the service before we agree in writing.',
        'هذا المحتوى تثقيفي عام لا يُغني عن استشارة قانونية مختصّة بكل واقعة على حدة.' => 'This is general educational content. It does not replace specialist legal advice on your own facts.',
        'تواصل معنا لدراسة مسألتك بسرّية وتحديد النطاق والأتعاب قبل البدء.' => 'Contact us to review your matter in confidence and agree the scope and fee before we start.',
        'راجع وضعك القانوني مع مستشار مختص واتّخذ الخطوة الصحيحة في وقتها' => 'Review your legal position with a specialist adviser and take the right step in time',
        'هل تحتاج استشارة قانونية في مسألتك؟' => 'Do you need legal advice on your matter?',
        'تواصل مع المستشار عبر واتساب' => 'Contact an adviser on WhatsApp',
        'تابعنا على وسائل التواصل' => 'Follow us',
        'قضيتك تتطلّب رأي مستشار' => 'Your matter needs an adviser',
        'احجز موعداً مع مستشار' => 'Book an appointment with an adviser',
        'محتويات المقال' => 'In this article',
        'متاحون للتواصل' => 'Available to talk',
        'أحمد أبو العز' => 'Ahmed Abo Elezz',
        'مسار التصفّح' => 'Breadcrumb',
        'شارك المقال' => 'Share this article',
        'احجز موعداً' => 'Book an appointment',
        'نسخ الرابط' => 'Copy link',
        'شارك عبر ' => 'Share on ',
        'حُدِّث في' => 'Updated',
        'الرئيسية' => 'Home',
        'تيليجرام' => 'Telegram',
        'المدونة' => 'Articles',
        'المصادر' => 'Sources',
        'لينكدإن' => 'LinkedIn',
        'واتساب' => 'WhatsApp',
        'فيسبوك' => 'Facebook',
        'إكس' => 'X',
    ];
    $html = strtr($html, $map);
    $months = [
        'يناير' => 'January',
        'فبراير' => 'February',
        'مارس' => 'March',
        'أبريل' => 'April',
        'ابريل' => 'April',
        'مايو' => 'May',
        'يونيو' => 'June',
        'يوليو' => 'July',
        'أغسطس' => 'August',
        'سبتمبر' => 'September',
        'أكتوبر' => 'October',
        'نوفمبر' => 'November',
        'ديسمبر' => 'December',
    ];
    $html = strtr($html, $months);
    $html = preg_replace('/(\d+)\s*دقائق قراءة/u', '$1 min read', $html);
    $html = preg_replace('/(\d+)\s*دقيقة قراءة/u', '$1 min read', $html);
    return $html;
}
