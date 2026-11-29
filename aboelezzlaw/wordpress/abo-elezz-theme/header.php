<?php
if (!defined('ABSPATH')) {
    exit;
}
$nav = array_values(array_filter(abz_nav(), function ($i) { return !in_array(isset($i['label']) ? $i['label'] : '', ['English', 'العربية'], true); }));
$abz_en = function_exists('abz_is_english') && abz_is_english();
$email = (string) abz_setting('email', 'ahmed@aboelezzlaw.com');
$hours = (string) abz_setting('hours', '');
$cart_count = function_exists('WC') && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
if (!$abz_en) { $abz_pu = function ($slug) { return home_url('/product/' . $slug . '/'); }; foreach ($nav as $abz_k => $abz_i) { if (isset($abz_i['label']) && $abz_i['label'] === 'العضويات' && !empty($abz_i['href'])) { $nav[$abz_k] = ['label' => 'العضويات', 'wide' => true, 'columns' => [
 ['title' => 'نظرة عامة', 'items' => [['كل العضويات والمقارنة بينها', $abz_i['href']]]],
 ['title' => 'الأفراد', 'pfx' => 1, 'items' => [['بلس', $abz_pu('membership-individuals-plus')], ['بريميوم', $abz_pu('membership-individuals-premium')], ['النخبة', $abz_pu('membership-individuals-elite')]]],
 ['title' => 'المحامون', 'pfx' => 1, 'items' => [['المحترف', $abz_pu('membership-lawyers-professional')], ['الخبير', $abz_pu('membership-lawyers-expert')]]],
 ['title' => 'مكاتب وشركات المحاماة', 'pfx' => 1, 'items' => [['الفريق', $abz_pu('membership-law-firms-team')], ['المؤسسة', $abz_pu('membership-law-firms-firm')]]],
 ['title' => 'باقات الشركات', 'items' => [['الباقة الأساسية', $abz_pu('package-basic')], ['باقة الأعمال', $abz_pu('package-business')], ['الباقة المميزة', $abz_pu('package-premium')]]],
 ['title' => 'السياح والزائرون', 'items' => [['باقة الزائر', $abz_pu('membership-tourists-visitor')], ['باقة المسافر بلس', $abz_pu('membership-tourists-traveller')], ['باقة الإقامة الممتدة', $abz_pu('membership-tourists-resident')]]],
]]; } } }
$link = 'inline-flex h-full items-center gap-1 px-3 text-[0.95rem] font-bold text-navy-900 transition-colors hover:text-gold-600 xl:px-3.5';
?><!doctype html>
<?php if ($abz_en) : ?><html lang="en" dir="ltr"><?php else : ?><html <?php language_attributes(); ?>><?php endif; ?>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="google-site-verification" content="WP7Sybjj9U9GiRGVZ7aFmpmit5UrXF6JgOxUQbfhv1U" />
<?php wp_head(); ?>
</head>
<body <?php body_class('flex min-h-dvh flex-col antialiased'); ?>>
<?php wp_body_open(); ?>
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-gold-500 focus:px-4 focus:py-2 focus:font-bold focus:text-navy-950"><?php echo $abz_en ? 'Skip to content' : 'تخطَّ إلى المحتوى'; ?></a>

<!-- الشريط العلوي: وسائل التواصل -->
<div class="hidden bg-navy-950 text-[0.82rem] text-navy-100 lg:block">
  <div class="mx-auto flex h-10 max-w-7xl items-center justify-between gap-6 px-8">
    <ul class="flex items-center gap-5 whitespace-nowrap">
      <li class="flex items-center gap-1.5 font-semibold text-gold-300"><?php echo abz_icon('globe', 'h-3.5 w-3.5'); ?><?php echo $abz_en ? 'An international legal platform, online' : 'منصّة قانونية دولية عن بُعد'; ?></li>
      <?php if ($hours) : ?><li class="hidden items-center gap-1.5 2xl:flex"><?php echo abz_icon('clock', 'h-3.5 w-3.5 text-gold-400'); ?><?php echo esc_html($abz_en ? 'Requests received around the clock; replies within one working day' : $hours); ?></li><?php endif; ?>
      <li><a class="flex items-center gap-1.5 hover:text-gold-300" target="_blank" rel="noopener" href="<?php echo esc_url(abz_wa_link($abz_en ? 'Hello, I would like to ask about your legal services.' : 'السلام عليكم، أودّ الاستفسار عن خدماتكم القانونية.')); ?>"><?php echo abz_icon('message-circle', 'h-3.5 w-3.5 text-gold-400'); ?><?php echo $abz_en ? 'WhatsApp' : 'واتساب'; ?> <span dir="ltr" class="numeric">+<?php echo esc_html(abz_digits((string) abz_setting('whatsapp', '201157844664'))); ?></span></a></li>
      <li class="hidden items-center gap-1.5 xl:flex"><?php echo abz_icon('mail', 'h-3.5 w-3.5 text-gold-400'); ?><a dir="ltr" class="hover:text-gold-300" href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></li>
    </ul>
    <div class="flex shrink-0 items-center gap-4 whitespace-nowrap [&_ul]:flex-nowrap">
      <?php abz_social_icons('dark', 'h-7 w-7'); ?>
      <a class="flex items-center gap-1.5 font-bold text-white hover:text-gold-300" href="<?php echo esc_url(is_user_logged_in() ? abz_account_url() : abz_url('register')); ?>"><?php echo abz_icon(is_user_logged_in() ? 'user' : 'log-in', 'h-3.5 w-3.5'); ?><?php echo $abz_en ? (is_user_logged_in() ? 'My account' : 'Log in / Create account') : (is_user_logged_in() ? 'حسابي' : 'دخول / حساب جديد'); ?></a>
    </div>
  </div>
</div>

<style>
@media(min-width:1180px){header .abz-nav .grid.gap-8:has(a[href*="/product/"]){grid-template-columns:repeat(6,minmax(0,1fr)) !important;gap:1rem !important}}
header .abz-nav .group\/menu>div>div{background:#fff !important;max-height:calc(100vh - 150px);overflow-y:auto}
header .abz-tg{display:block !important;white-space:nowrap;font-size:.7rem;line-height:1.25;margin-top:2px}
header>div>a:first-child{flex-shrink:0 !important}
header .abz-bn{white-space:nowrap !important}
@media(min-width:1024px) and (max-width:1179px){header .abz-nav{display:none !important}header details[data-abz-menu]{display:block !important}}
@media(min-width:1024px) and (max-width:1399px){header .abz-bk{display:none !important}}
header .abz-nav a,header .abz-nav button{white-space:nowrap}
@media(min-width:1024px){header .abz-nav a,header .abz-nav button{padding-inline:.45rem !important;font-size:.88rem !important}}
@media(max-width:639px){header .abz-tg{font-size:.56rem !important;white-space:normal !important;line-height:1.2 !important;max-width:112px}header .abz-bn{font-size:.95rem;line-height:1.2}header .abz-sw{height:36px !important;padding:0 9px !important;font-size:13px !important}}
header .abz-search>summary{list-style:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:12px;color:#0b1f3a}
header .abz-search>summary::-webkit-details-marker{display:none}
header .abz-search>summary:hover{background:#f3efe4}
@media(max-width:639px){header>div{padding-inline:12px !important;gap:8px !important}header .abz-bn{font-size:.8rem !important;white-space:normal !important;line-height:1.15 !important;max-width:100px}header a[href*='/cart']{width:34px !important;height:40px !important}header .abz-search>summary{width:34px;height:40px}header .abz-search>form{position:fixed !important;inset-inline-start:12px !important;inset-inline-end:12px !important;top:80px !important;width:auto !important}}
</style>
<header class="sticky top-0 z-50 border-b border-sand-200 bg-sand-50/95 shadow-[0_1px_0_rgba(11,31,58,0.04)] supports-[backdrop-filter]:bg-sand-50/90 supports-[backdrop-filter]:backdrop-blur">
  <div class="relative mx-auto flex h-[72px] max-w-7xl items-center justify-between gap-4 px-5 sm:px-8">
    <a href="<?php echo esc_url(home_url($abz_en ? '/en/' : '/')); ?>" class="flex items-center gap-3" style="min-width:0;flex-shrink:1" aria-label="<?php echo esc_attr($abz_en ? 'Abo Elezz Law Firm — Home' : get_bloginfo('name') . ' — الرئيسية'); ?>">
      <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-navy-950 p-1.5"><img src="<?php echo esc_url(get_template_directory_uri() . '/assets/logo-256.png'); ?>" alt="<?php echo esc_attr($abz_en ? 'Abo Elezz Law Firm logo' : 'شعار مؤسسة أبو العز للمحاماة والاستشارات القانونية'); ?>" width="48" height="43" class="h-full w-full object-contain"></span>
      <span class="leading-tight" style="min-width:0">
        <span class="abz-bn block font-display text-[1.05rem] font-black text-navy-900"><?php echo $abz_en ? 'Abo Elezz Law Firm' : 'مؤسسة أبو العز'; ?></span>
        <span class="abz-tg block text-[0.72rem] font-semibold text-slate-600"><?php echo $abz_en ? 'Specialist legal services, delivered remotely' : 'للمحاماة والاستشارات والخدمات القانونية'; ?></span>
      </span>
    </a>

    <!-- التنقّل على الحاسب -->
    <nav aria-label="التنقّل الرئيسي" class="abz-nav hidden h-full lg:block">
      <ul class="flex h-full items-center">
        <?php foreach ($nav as $item) : ?>
          <?php if (!empty($item['href'])) : ?>
            <li class="h-full"><a class="<?php echo esc_attr($link); ?>" href="<?php echo esc_url($item['href']); ?>"><?php echo esc_html($item['label']); ?></a></li>
          <?php else : $wide = !empty($item['wide']); ?>
            <li class="group/menu h-full <?php echo $wide ? 'static' : 'relative'; ?>" data-abz-dropdown>
              <button type="button" aria-haspopup="true" class="<?php echo esc_attr($link); ?>">
                <?php echo esc_html($item['label']); ?>
                <?php echo abz_icon('chevron-down', 'h-3.5 w-3.5 transition-transform duration-200 group-hover/menu:rotate-180 group-focus-within/menu:rotate-180'); ?>
              </button>
              <div class="invisible absolute top-full z-50 pt-2 opacity-0 transition duration-200 group-hover/menu:visible group-hover/menu:opacity-100 group-focus-within/menu:visible group-focus-within/menu:opacity-100 <?php echo $wide ? 'inset-x-5 sm:inset-x-8' : 'start-0 w-72'; ?>">
                <div class="rounded-2xl border border-sand-200 bg-white p-5 shadow-[0_24px_60px_rgba(11,31,58,0.18)]">
                  <?php if (!empty($item['columns'])) : ?>
                    <div class="grid gap-8 md:grid-cols-2">
                      <?php foreach ($item['columns'] as $column) : ?>
                        <div>
                          <p class="mb-3 text-xs font-bold tracking-[0.15em] text-gold-600"><?php echo esc_html($column['title']); ?></p>
                          <ul class="grid gap-0.5">
                            <?php foreach ($column['items'] as [$label, $href]) : ?>
                              <li><a class="flex min-h-[40px] items-center rounded-lg px-3 text-[0.92rem] font-semibold text-navy-900 hover:bg-sand-100 hover:text-gold-600" href="<?php echo esc_url($href); ?>"><?php echo esc_html($label); ?></a></li>
                            <?php endforeach; ?>
                          </ul>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php elseif (!empty($item['groups'])) : ?>
                    <div class="grid gap-x-6 gap-y-5 md:grid-cols-2 xl:grid-cols-4">
                      <?php foreach ($item['groups'] as $group) : ?>
                        <div>
                          <p class="mb-2 border-b border-sand-200 pb-2 text-xs font-bold tracking-[0.08em] text-gold-600"><?php echo esc_html($group['title']); ?></p>
                          <ul class="grid gap-0.5">
                            <?php foreach ($group['items'] as $sector) : ?>
                              <li><a class="flex min-h-[36px] items-center gap-2.5 rounded-lg px-2 text-[0.88rem] font-semibold text-navy-900 hover:bg-sand-100 hover:text-gold-600" href="<?php echo esc_url(get_permalink($sector)); ?>"><?php echo abz_icon((string) get_post_meta($sector->ID, 'abz_icon', true), 'h-4 w-4 shrink-0 text-gold-600'); ?><?php echo esc_html($sector->post_title); ?></a></li>
                            <?php endforeach; ?>
                          </ul>
                        </div>
                      <?php endforeach; ?>
                    </div>
                    <a class="mt-4 inline-flex min-h-[40px] items-center gap-1.5 px-2 font-bold text-navy-900 hover:text-gold-600" href="<?php echo esc_url(get_post_type_archive_link('abz_sector') ?: abz_url('sectors')); ?>">كل القطاعات <?php echo abz_arrow('h-3.5 w-3.5'); ?></a>
                  <?php else : ?>
                    <ul class="grid gap-0.5">
                      <?php foreach ($item['items'] as $entry) : [$label, $href] = $entry; $soon = $entry[2] ?? ''; ?>
                        <li>
                          <?php if ($href) : ?>
                            <a class="flex min-h-[40px] items-center rounded-lg px-3 text-[0.92rem] font-semibold text-navy-900 hover:bg-sand-100 hover:text-gold-600" href="<?php echo esc_url($href); ?>"><?php echo esc_html($label); ?></a>
                            <?php if (!empty($entry[3])) : ?><ul class="mb-1 grid gap-0 border-s-2 border-gold-400 ms-4 ps-2"><?php foreach ($entry[3] as $kid) : ?><li><a class="flex min-h-[34px] items-center rounded-lg px-2 text-[0.85rem] font-semibold text-slate-700 hover:bg-sand-100 hover:text-gold-600" href="<?php echo esc_url($kid[1]); ?>"><?php echo esc_html($kid[0]); ?></a></li><?php endforeach; ?></ul><?php endif; ?>
                          <?php else : ?>
                            <span class="flex min-h-[40px] items-center justify-between gap-2 px-3 text-[0.92rem] font-semibold text-slate-500"><?php echo esc_html($label); ?><span class="rounded-full bg-sand-100 px-2 py-0.5 text-[0.7rem] font-bold text-slate-600"><?php echo esc_html($soon); ?></span></span>
                          <?php endif; ?>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </div>
              </div>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
    </nav>

<?php
$abz_pairs = ['about' => 'about-us', 'memberships' => 'membership-plans', 'contact' => 'get-in-touch', 'privacy' => 'privacy-policy', 'terms' => 'terms-of-use', 'videos' => 'videos', 'booking' => 'book-a-consultation'];
$abz_cur = untrailingslashit((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH));
$abz_sw = $abz_en ? home_url('/') : home_url('/en/');
if ($abz_en) {
    foreach ($abz_pairs as $ar => $en) { if ($abz_cur === untrailingslashit((string) wp_parse_url(home_url('/en/' . $en . '/'), PHP_URL_PATH))) { $abz_sw = abz_url($ar); } }
    if ($abz_cur === untrailingslashit((string) wp_parse_url(home_url('/en/our-services/'), PHP_URL_PATH))) { $abz_sw = home_url('/services/'); }
    $abz_ss = ['disputes-arbitration', 'labour-law', 'regulatory-compliance', 'zakat-tax', 'corporate-advisory', 'contract-review']; foreach ($abz_ss as $abz_s1) { if ($abz_cur === untrailingslashit((string) wp_parse_url(home_url('/en/our-services/' . $abz_s1 . '/'), PHP_URL_PATH))) { $abz_sw = home_url('/services/' . $abz_s1 . '/'); } }
} else {
    foreach ($abz_pairs as $ar => $en) { if ($abz_cur === untrailingslashit((string) wp_parse_url(abz_url($ar), PHP_URL_PATH))) { $abz_sw = home_url('/en/' . $en . '/'); } }
    if ($abz_cur === untrailingslashit((string) wp_parse_url(home_url('/services/'), PHP_URL_PATH))) { $abz_sw = home_url('/en/our-services/'); }
    $abz_ss = ['disputes-arbitration', 'labour-law', 'regulatory-compliance', 'zakat-tax', 'corporate-advisory', 'contract-review']; foreach ($abz_ss as $abz_s1) { if ($abz_cur === untrailingslashit((string) wp_parse_url(home_url('/services/' . $abz_s1 . '/'), PHP_URL_PATH))) { $abz_sw = home_url('/en/our-services/' . $abz_s1 . '/'); } }
}
?>
    <div class="flex items-center gap-1.5">
      <details class="abz-search" style="position:relative"><summary aria-label="<?php echo $abz_en ? 'Search' : 'بحث'; ?>"><?php echo abz_icon('search', 'h-5 w-5'); ?></summary><form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" style="position:absolute;inset-inline-end:0;top:calc(100% + 10px);z-index:60;display:flex;gap:8px;width:min(88vw,340px);padding:10px;background:#fff;border:1px solid #e6dfcc;border-radius:14px;box-shadow:0 18px 44px rgba(11,31,58,.18)"><input type="search" name="s" required placeholder="<?php echo $abz_en ? 'Search the site' : 'ابحث في الموقع'; ?>" style="flex:1;min-width:0;height:42px;padding:0 12px;border:1px solid #d9d2bd;border-radius:10px;font-size:15px;color:#0b1f3a"><button type="submit" style="height:42px;padding:0 14px;border-radius:10px;background:#0b1f3a;color:#fff;font-weight:800;font-size:14px"><?php echo $abz_en ? 'Search' : 'بحث'; ?></button></form></details>
      <a class="abz-sw" href="<?php echo esc_url($abz_sw); ?>" hreflang="<?php echo $abz_en ? 'ar' : 'en'; ?>" lang="<?php echo $abz_en ? 'ar' : 'en'; ?>" style="display:inline-flex;align-items:center;gap:6px;height:38px;padding:0 11px;border:2px solid #c9a24a;border-radius:999px;font-weight:800;font-size:14px;line-height:1;color:#0b1f3a;background:#fff;white-space:nowrap;text-decoration:none" aria-label="<?php echo $abz_en ? 'التبديل إلى العربية' : 'Switch to English'; ?>"><?php echo abz_icon('globe', 'h-4 w-4'); ?><?php echo $abz_en ? 'العربية' : 'English'; ?></a>
      <details class="abz-lang" style="position:relative"><summary aria-label="Français / 中文" style="display:inline-flex;align-items:center;gap:5px;height:38px;padding:0 11px;border:2px solid #c9a24a;border-radius:999px;font-weight:800;font-size:13px;line-height:1;color:#0b1f3a;background:#fff;white-space:nowrap;cursor:pointer;list-style:none">FR · 中文</summary><div style="position:absolute;inset-inline-end:0;top:calc(100% + 10px);z-index:60;display:grid;gap:4px;min-width:150px;padding:8px;background:#fff;border:1px solid #e6dfcc;border-radius:14px;box-shadow:0 18px 44px rgba(11,31,58,.18)"><a href="<?php echo esc_url(home_url('/fr/')); ?>" hreflang="fr" lang="fr" style="padding:9px 12px;border-radius:10px;font-weight:700;font-size:15px;color:#0b1f3a;text-decoration:none">Français</a><a href="<?php echo esc_url(home_url('/zh/')); ?>" hreflang="zh-CN" lang="zh-CN" style="padding:9px 12px;border-radius:10px;font-weight:700;font-size:15px;color:#0b1f3a;text-decoration:none">中文</a></div></details>
      <?php if (function_exists('wc_get_cart_url')) : ?>
        <a href="<?php echo esc_url(wc_get_cart_url()); ?>" class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl text-navy-900 hover:bg-sand-100" aria-label="السلة<?php echo $cart_count ? ' — ' . esc_attr((string) $cart_count) . ' عناصر' : ''; ?>">
          <?php echo abz_icon('shopping-cart'); ?>
          <?php if ($cart_count) : ?><span class="numeric absolute -top-0.5 -end-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-gold-500 px-1 text-[0.7rem] font-black text-navy-950"><?php echo esc_html((string) $cart_count); ?></span><?php endif; ?>
        </a>
        <a href="<?php echo esc_url(is_user_logged_in() ? wc_get_page_permalink('myaccount') : abz_url('register')); ?>" class="hidden h-11 w-11 items-center justify-center rounded-xl text-navy-900 hover:bg-sand-100 sm:inline-flex" aria-label="<?php echo is_user_logged_in() ? 'حسابي' : 'دخول أو حساب جديد'; ?>"><?php echo abz_icon('user'); ?></a>
      <?php endif; ?>
      <span class="abz-bk hidden xl:block" style="white-space:nowrap"><?php echo abz_button($abz_en ? home_url('/en/book-a-consultation/') : abz_url('booking'), $abz_en ? 'Book a consultation' : 'احجز استشارة', 'primary', 'sm'); ?></span>

      <!-- قائمة الهاتف: تعمل بلا جافاسكربت -->
      <details class="group/mm lg:hidden" data-abz-menu>
        <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-xl text-navy-900 hover:bg-sand-100 [&::-webkit-details-marker]:hidden" aria-label="القائمة"><?php echo abz_icon('menu', 'h-6 w-6'); ?></summary>
        <div class="absolute inset-x-0 top-full hidden h-[calc(100dvh-72px)] group-open/mm:block overflow-y-auto border-t border-sand-200 bg-sand-50 px-5 pb-10 pt-4">
          <nav aria-label="قائمة الجوال">
            <ul class="grid gap-1">
              <?php foreach ($nav as $item) : ?>
                <?php if (!empty($item['href'])) : ?>
                  <li><a class="flex min-h-[52px] items-center rounded-xl px-3 text-[1.02rem] font-extrabold text-navy-900 hover:bg-sand-100" href="<?php echo esc_url($item['href']); ?>"><?php echo esc_html($item['label']); ?></a></li>
                <?php else : ?>
                  <li>
                    <details class="group/m">
                      <summary class="flex min-h-[52px] cursor-pointer list-none items-center justify-between rounded-xl px-3 text-[1.02rem] font-extrabold text-navy-900 hover:bg-sand-100 [&::-webkit-details-marker]:hidden"><?php echo esc_html($item['label']); ?><?php echo abz_icon('chevron-down', 'h-4 w-4 text-gold-600 transition-transform group-open/m:rotate-180'); ?></summary>
                      <ul class="mb-2 grid gap-0.5 border-s-2 border-gold-400 ps-3 ms-3">
                        <?php
                        $entries = $item['items'] ?? [];
                        if (!empty($item['columns'])) {
                            $entries = array_merge(...array_map(fn($c) => !empty($c['pfx']) ? array_map(fn($e) => [$c['title'] . ' — ' . $e[0], $e[1]], $c['items']) : $c['items'], $item['columns']));
                        }
                        if (!empty($item['groups'])) {
                            $entries = [['كل القطاعات (' . array_sum(array_map(fn($g) => count($g['items']), $item['groups'])) . ')', get_post_type_archive_link('abz_sector') ?: abz_url('sectors')]];
                            foreach ($item['groups'] as $g) {
                                $entries[] = [$g['title'], (get_post_type_archive_link('abz_sector') ?: abz_url('sectors')) . '#' . $g['key']];
                            }
                        }
                        $abz_flat = []; foreach ($entries as $abz_e) { $abz_flat[] = $abz_e; if (!empty($abz_e[3])) { foreach ($abz_e[3] as $abz_k) { $abz_flat[] = ['— ' . $abz_k[0], $abz_k[1]]; } } } $entries = $abz_flat;
                        foreach ($entries as $entry) : [$label, $href] = $entry;
                            if (!$href) { continue; } ?>
                          <li><a class="flex min-h-[44px] items-center rounded-lg px-3 font-semibold text-navy-800 hover:bg-sand-100" href="<?php echo esc_url($href); ?>"><?php echo esc_html($label); ?></a></li>
                        <?php endforeach; ?>
                      </ul>
                    </details>
                  </li>
                <?php endif; ?>
              <?php endforeach; ?>
            </ul>
          </nav>
          <div class="mt-6 grid gap-3">
            <?php echo abz_button($abz_en ? home_url('/en/book-a-consultation/') : abz_url('booking'), $abz_en ? 'Book a consultation' : 'احجز استشارة', 'primary', 'md', 'w-full'); ?>
            <?php echo abz_button(is_user_logged_in() ? abz_account_url() : abz_url('register'), $abz_en ? (is_user_logged_in() ? 'My account' : 'Log in / Create account') : (is_user_logged_in() ? 'حسابي' : 'دخول / حساب جديد'), 'outline', 'md', 'w-full'); ?>
            <?php echo abz_button(abz_wa_link($abz_en ? 'Hello, I would like to ask about your legal services.' : 'السلام عليكم، أودّ الاستفسار عن خدماتكم القانونية.'), abz_icon('message-circle', 'h-4 w-4') . ($abz_en ? ' WhatsApp' : ' واتساب'), 'whatsapp', 'md', 'w-full', true); ?>
          </div>
          <div class="mt-6"><?php abz_social_icons('light', 'h-11 w-11'); ?></div>
        </div>
      </details>
    </div>
  </div>
</header>
<main id="main" class="flex-1">
