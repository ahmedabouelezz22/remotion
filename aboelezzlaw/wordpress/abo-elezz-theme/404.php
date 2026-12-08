<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$abz_404_lang = function_exists('abz_page_lang') ? abz_page_lang() : '';
if ($abz_404_lang === '' && function_exists('abz_is_english') && abz_is_english()) { $abz_404_lang = 'en'; } // abz_404_en
if ($abz_404_lang === 'fr') {
    abz_page_hero('', 'Page introuvable', 'Le lien que vous avez ouvert est incorrect ou la page a été déplacée. Essayez l’une de ces sections.');
} elseif ($abz_404_lang === 'zh') {
    abz_page_hero('', '页面未找到', '您打开的链接不正确，或页面已被移动。请从下面的栏目继续。');
} elseif ($abz_404_lang === 'en') {
    abz_page_hero('', 'Page not found', 'The link you opened is incorrect or the page has moved. Try one of these sections.');
} else {
    abz_page_hero('', 'الصفحة غير موجودة', 'الرابط الذي فتحته غير صحيح أو أن الصفحة نُقلت. جرّب أحد الأقسام التالية.');
}
?>
<section class="py-14">
  <div class="mx-auto flex max-w-3xl flex-wrap justify-center gap-3 px-5">
    <?php if ($abz_404_lang === 'fr') : ?>
      <?php echo abz_button(home_url('/fr/'), 'Retour à l’accueil', 'primary'); ?>
      <?php echo abz_button(home_url('/fr/blog/'), 'Articles juridiques', 'outline'); ?>
      <?php echo abz_button(home_url('/fr/boutique/'), 'Boutique', 'outline'); ?>
      <?php echo abz_button(home_url('/fr/nous-contacter/'), 'Nous contacter', 'outline'); ?>
    <?php elseif ($abz_404_lang === 'zh') : ?>
      <?php echo abz_button(home_url('/zh/'), '返回首页', 'primary'); ?>
      <?php echo abz_button(home_url('/zh/legal-insights/'), '法律文章', 'outline'); ?>
      <?php echo abz_button(home_url('/zh/legal-store/'), '商店', 'outline'); ?>
      <?php echo abz_button(home_url('/zh/get-in-touch/'), '联系我们', 'outline'); ?>
    <?php elseif ($abz_404_lang === 'en') : ?>
      <?php echo abz_button(home_url('/en/'), 'Back to home', 'primary'); ?>
      <?php echo abz_button(home_url('/en/legal-insights/'), 'Articles', 'outline'); ?>
      <?php echo abz_button(home_url('/en/legal-store/'), 'Store', 'outline'); ?>
      <?php echo abz_button(home_url('/en/get-in-touch/'), 'Contact us', 'outline'); ?>
    <?php else : ?>
      <?php echo abz_button(home_url('/'), 'العودة إلى الرئيسية', 'primary'); ?>
      <?php echo abz_button(abz_url('blog'), 'المدونة', 'outline'); ?>
      <?php echo abz_button(abz_shop_url(), 'المتجر', 'outline'); ?>
      <?php echo abz_button(abz_url('contact'), 'اتصل بنا', 'outline'); ?>
    <?php endif; ?>
  </div>
</section>
<?php get_footer();
