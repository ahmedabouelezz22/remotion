<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
the_post();
$members = get_posts(['post_type' => 'abz_team', 'numberposts' => 50, 'orderby' => 'menu_order', 'order' => 'ASC']);
// abz_team_lang: the same template serves /team/ (Arabic, the original) and its English, French and Chinese versions.
$abz_tl = function_exists('abz_fx_lang') ? abz_fx_lang() : '';
$abz_ti = ['en' => 0, 'fr' => 1, 'zh' => 2][$abz_tl] ?? -1;
$abz_t = function (string $abz_ar, array $abz_tr = []) use ($abz_ti) { return ($abz_ti >= 0 && isset($abz_tr[$abz_ti])) ? $abz_tr[$abz_ti] : $abz_ar; };
$abz_ti18n = ($abz_ti >= 0 && function_exists('abz_team_i18n')) ? abz_team_i18n() : [];
$abz_tu = function (string $abz_slug) use ($abz_tl) {
    $abz_m = ['about' => ['en' => 'about-us', 'fr' => 'a-propos', 'zh' => 'about-us'], 'booking' => ['en' => 'book-a-consultation', 'fr' => 'reserver-une-consultation', 'zh' => 'book-a-consultation'], 'blog' => ['en' => 'legal-insights', 'fr' => 'blog', 'zh' => 'legal-insights'], 'careers' => ['en' => 'join-us', 'fr' => 'rejoignez-nous', 'zh' => 'join-us']];
    return ($abz_tl !== '' && isset($abz_m[$abz_slug][$abz_tl])) ? home_url('/' . $abz_tl . '/' . $abz_m[$abz_slug][$abz_tl] . '/') : abz_url($abz_slug);
};
abz_page_hero($abz_t('من نحن', ['About us', 'À propos', '关于我们']), $abz_t('فريقنا', ['Our team', 'Notre équipe', '我们的团队']), $abz_t('قيادة قانونية، وإدارات مساندة، وشبكة مختصّين مرخَّصين تعمل عن بُعد من دول متعدّدة — يُسنَد إليها كل ملف بحسب النظام واجب التطبيق وقطاع العميل.', ['Legal leadership, support departments and a network of licensed specialists working remotely from several countries: each case is assigned according to the applicable law and the client’s sector.', 'Une direction juridique, des services de soutien et un réseau de spécialistes agréés qui travaillent à distance depuis plusieurs pays : chaque dossier est confié selon le droit applicable et le secteur du client.', '法律领导层、支持部门，以及在多个国家远程工作的持牌专业人士网络：每个案件都根据适用法律和客户所在行业进行分配。']), [[$abz_t('عن المؤسسة', ['About the firm', 'Le cabinet', '关于本所']), $abz_tu('about')], [$abz_t('فريقنا', ['Our team', 'Notre équipe', '我们的团队']), '']], 'team');
?>
<section class="py-14 sm:py-20">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading($abz_t('القيادة', ['Leadership', 'Direction', '领导层']), $abz_t('المؤسس والشركاء', ['Founder and partners', 'Le fondateur et les associés', '创始人与合伙人'])); ?>
    <div class="mt-12 grid gap-8">
      <?php foreach ($members as $i => $member) :
          $role = (string) get_post_meta($member->ID, 'abz_role', true);
          $highlights = abz_lines($member->ID, 'abz_highlights');
          $specialties = abz_lines($member->ID, 'abz_specialties');
          $abz_name = $member->post_title;
          $abz_excerpt = $member->post_excerpt;
          $abz_mt = $abz_ti18n['members'][$member->post_name] ?? null;
          if ($abz_mt) {
              $abz_name = $abz_mt['name'][$abz_ti] ?? $abz_name;
              $role = $abz_mt['role'][$abz_ti] ?? $role;
              $abz_excerpt = $abz_mt['excerpt'][$abz_ti] ?? $abz_excerpt;
              $highlights = array_map(function ($abz_r) use ($abz_ti) { return $abz_r[$abz_ti]; }, $abz_mt['highlights']);
              $specialties = array_map(function ($abz_r) use ($abz_ti) { return $abz_r[$abz_ti]; }, $abz_mt['specialties']);
          } ?>
        <article id="<?php echo esc_attr($member->post_name); ?>" class="abz-reveal scroll-mt-28 overflow-hidden rounded-3xl border border-sand-200 bg-white lg:grid lg:grid-cols-[22rem_1fr]">
          <div class="relative bg-navy-950">
            <?php if (has_post_thumbnail($member)) : ?>
              <?php echo get_the_post_thumbnail($member, 'large', ['class' => 'aspect-square h-full w-full object-cover lg:aspect-auto', 'alt' => esc_attr($abz_name)]); ?>
            <?php else : ?>
              <div class="flex aspect-square h-full w-full items-center justify-center bg-gradient-to-br from-navy-900 to-forest-800 lg:aspect-auto"><span class="font-display text-6xl font-black text-gold-400"><?php echo esc_html(abz_initials($abz_name)); ?></span></div>
            <?php endif; ?>
            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy-950/95 to-transparent p-6 pt-16 text-white">
              <h2 class="text-2xl text-white"><?php echo esc_html($abz_name); ?></h2>
              <p class="mt-1 font-bold text-gold-300"><?php echo esc_html($role); ?></p>
            </div>
          </div>
          <div class="p-6 sm:p-8">
            <p class="text-lg leading-9 text-navy-900"><?php echo esc_html($abz_excerpt); ?></p>
            <?php if ($highlights) : ?>
              <h3 class="mt-6 text-base text-navy-900"><?php echo esc_html($abz_t('المؤهلات والخبرات', ['Qualifications and experience', 'Qualifications et expérience', '资历与经验'])); ?></h3>
              <ul class="mt-3 grid gap-2.5">
                <?php foreach ($highlights as $line) : ?><li class="flex gap-3 leading-8 text-slate-700"><span class="mt-2 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-forest-600 text-white"><?php echo abz_icon('check', 'h-3 w-3'); ?></span><?php echo esc_html($line); ?></li><?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <?php if ($specialties) : ?>
              <details class="group mt-6 rounded-2xl border border-sand-200 bg-sand-50 p-5">
                <summary class="flex cursor-pointer list-none items-center justify-between font-extrabold text-navy-900 [&::-webkit-details-marker]:hidden"><span><?php echo esc_html($abz_t('مجالات التخصّص', ['Areas of specialisation', 'Domaines de spécialité', '专业领域'])); ?> (<span class="numeric"><?php echo esc_html((string) count($specialties)); ?></span>)</span><?php echo abz_icon('chevron-down', 'h-4 w-4 text-gold-600 transition-transform group-open:rotate-180'); ?></summary>
                <ul class="mt-4 grid gap-2 sm:grid-cols-2"><?php foreach ($specialties as $line) : ?><li class="flex gap-2 text-sm leading-7 text-slate-700"><?php echo abz_icon('scale', 'mt-1 h-4 w-4 shrink-0 text-gold-600'); ?><?php echo esc_html($line); ?></li><?php endforeach; ?></ul>
              </details>
            <?php endif; ?>
            <div class="mt-6 flex flex-wrap gap-3">
              <?php echo abz_button($abz_tu('booking') . '?topic=' . rawurlencode($abz_t('استشارة مع ', ['Consultation with ', 'Consultation avec ', '咨询：']) . $abz_name), $abz_t('احجز استشارة', ['Book a consultation', 'Réserver une consultation', '预约咨询']), 'primary', 'sm'); ?>
              <?php if ($i === 0) { echo abz_button($abz_tu('blog'), $abz_mt ? $abz_mt['articles'][$abz_ti] : 'مقالاته', 'outline', 'sm'); } ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

  </div>
</section>

<section class="bg-sand-100 py-14 sm:py-20">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading($abz_t('إدارات المؤسسة', ['The firm’s departments', 'Les services du cabinet', '机构部门']), $abz_t('فريق يعمل خلف كل ملف', ['A team behind every case', 'Une équipe derrière chaque dossier', '每个案件背后的团队']), $abz_ti18n ? $abz_ti18n['departments_note'][$abz_ti] : (string) abz_data('platform.departmentsNote', '')); ?>
    <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
      <?php foreach ((array) abz_data('platform.departments', []) as $dept) : ?>
        <?php $dept_photo = (string) ($dept['photo'] ?? ''); if (!$dept_photo && ($dept['title'] ?? '') === 'الإدارة المالية') { $dept_photo = home_url('/wp-content/uploads/2026/11/dept-finance.webp'); } ?>
        <?php if ($abz_ti18n && isset($abz_ti18n['departments'][$dept['title'] ?? ''])) { [$dept['title'], $dept['body']] = $abz_ti18n['departments'][$dept['title']][$abz_ti]; } ?>
        <div class="abz-reveal group rounded-3xl border border-sand-200 bg-white <?php echo $dept_photo ? 'p-3' : 'p-6'; ?>" data-abz-tilt>
          <?php if ($dept_photo) : ?>
            <?php echo abz_cover($dept_photo, $dept['icon'], 'aspect-[4/3]', 'rounded-2xl'); ?>
            <div class="px-3 pb-3 pt-4">
              <h3 class="text-lg leading-8 text-navy-900"><?php echo esc_html($dept['title']); ?></h3>
              <p class="mt-2 text-sm leading-7 text-slate-600"><?php echo esc_html($dept['body']); ?></p>
            </div>
          <?php else : ?>
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-navy-900 text-gold-300"><?php echo abz_icon($dept['icon'], 'h-6 w-6'); ?></span>
            <h3 class="mt-5 text-lg leading-8 text-navy-900"><?php echo esc_html($dept['title']); ?></h3>
            <p class="mt-2 text-sm leading-7 text-slate-600"><?php echo esc_html($dept['body']); ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="mt-6 text-xs text-slate-500"><?php echo esc_html($abz_t('الصور تعبيرية لإدارات المؤسسة.', ['Photos are illustrative of the firm’s departments.', 'Photos d’illustration des services du cabinet.', '图片仅为机构部门的示意。'])); ?></p>
  </div>
</section>

<section class="py-14 sm:py-20">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading($abz_t('حوكمة الجودة', ['Quality governance', 'Gouvernance de la qualité', '质量管控']), $abz_t('كيف يمرّ ملفك داخل المؤسسة', ['How your case moves through the firm', 'Le parcours de votre dossier au sein du cabinet', '您的案件在机构内的处理流程']), $abz_t('ثلاث مراحل يمرّ بها كل عمل قبل أن يصل إليك.', ['Three stages every piece of work goes through before it reaches you.', 'Trois étapes par lesquelles passe chaque travail avant de vous parvenir.', '每项工作在交付给您之前都要经过三个阶段。'])); ?>
    <div class="mt-12 grid gap-5 md:grid-cols-3">
      <?php foreach ([['compass', $abz_t('الإسناد بحسب النظام والقطاع', ['Assignment by legal system and sector', 'Attribution selon le droit et le secteur', '按法律体系和行业分配']), $abz_t('يُحال الطلب إلى المختص بالنظام واجب التطبيق وبقطاع العميل.', ['The request is referred to the specialist in the applicable law and the client’s sector.', 'La demande est confiée au spécialiste du droit applicable et du secteur du client.', '请求会转交给熟悉适用法律和客户所在行业的专业人士。'])], ['pen-tool', $abz_t('الصياغة والتحليل', ['Drafting and analysis', 'Rédaction et analyse', '起草与分析']), $abz_t('يُفصَّل العمل على وقائعك ومستنداتك، لا على قالب عام.', ['The work is tailored to your facts and documents, not to a generic template.', 'Le travail est adapté à vos faits et à vos documents, et non à un modèle générique.', '工作依据您的事实和文件量身定制，而非套用通用模板。'])], ['badge-check', $abz_t('المراجعة والاعتماد', ['Review and approval', 'Révision et validation', '审核与批准']), $abz_t('يُراجَع المخرج مراجعة ثانية للصياغة واللغة والإحالات، ثم تعتمده الإدارة قبل التسليم.', ['The output is reviewed a second time for drafting, language and references, then approved by management before delivery.', 'Le livrable fait l’objet d’une seconde relecture de la rédaction, de la langue et des références, puis la direction le valide avant la remise.', '成果会就措辞、语言和引用进行二次审核，并在交付前由管理层批准。'])]] as $i => [$icon, $title, $body]) : ?>
        <div class="abz-reveal relative rounded-3xl bg-navy-900 p-7 text-white">
          <span class="numeric absolute end-6 top-5 font-display text-5xl font-black text-white/10" dir="ltr" aria-hidden="true"><?php echo esc_html('0' . ($i + 1)); ?></span>
          <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gold-500 text-navy-950"><?php echo abz_icon($icon, 'h-6 w-6'); ?></span>
          <h3 class="mt-5 text-lg text-white"><?php echo esc_html($title); ?></h3>
          <p class="mt-2 leading-8 text-navy-100"><?php echo esc_html($body); ?></p>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-12 grid gap-6 rounded-3xl bg-forest-900 p-8 text-white md:grid-cols-[1fr_auto] md:items-center">
      <div>
        <p class="text-sm font-bold tracking-[0.15em] text-gold-300"><?php echo esc_html($abz_t('انضم إلينا', ['Join us', 'Rejoignez-nous', '加入我们'])); ?></p>
        <h2 class="mt-2 text-2xl text-white"><?php echo esc_html($abz_t('محامٍ أو مستشار أو خبير أو مورّد؟ نرحّب بانضمامك', ['A lawyer, consultant, expert or supplier? You are welcome to join us', 'Avocat, conseiller, expert ou fournisseur ? Rejoignez-nous', '您是律师、顾问、专家还是供应商？欢迎加入我们'])); ?></h2>
        <p class="mt-2 leading-8 text-forest-100"><?php echo esc_html($abz_t('نوسّع شبكة المختصّين والموردين باستمرار، في مختلف الدول والتخصّصات.', ['We keep expanding our network of specialists and suppliers across countries and fields.', 'Nous élargissons en permanence notre réseau de spécialistes et de fournisseurs, dans de nombreux pays et domaines.', '我们持续扩大在各个国家和领域的专业人士与供应商网络。'])); ?></p>
      </div>
      <?php echo abz_button($abz_tu('careers'), $abz_t('الانضمام إلى الشبكة', ['Join the network', 'Rejoindre le réseau', '加入网络']), 'gold'); ?>
    </div>
  </div>
</section>
<?php get_template_part('template-parts/cta-band'); ?>
<?php get_footer();
