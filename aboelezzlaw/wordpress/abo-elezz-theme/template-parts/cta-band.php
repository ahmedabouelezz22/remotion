<?php
if (!defined('ABSPATH')) {
    exit;
}
$abz_en = function_exists('abz_is_english') && abz_is_english();
?>
<section class="relative isolate overflow-hidden bg-navy-950 py-16 text-white sm:py-24">
  <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
    <div class="abz-drift absolute top-0 start-1/4 h-[28rem] w-[28rem] rounded-full bg-forest-600/40 blur-[110px]"></div>
    <div class="abz-grid absolute inset-0"></div>
  </div>
  <div class="mx-auto max-w-3xl px-5 text-center sm:px-8">
    <h2 class="text-2xl text-white sm:text-4xl"><?php echo $abz_en ? 'Do you have a matter that needs a legal opinion?' : 'لديك مسألة تحتاج رأياً قانونياً؟'; ?></h2>
    <p class="mx-auto mt-5 max-w-xl leading-9 text-navy-100"><?php echo $abz_en ? 'Book a consultation or message us directly. We will set out the scope, the fees and the timeline before any commitment from you.' : 'اطلب استشارتك القانونية أو أرسل تفاصيل طلبك لدراسة نطاق الخدمة وتحديد الأتعاب. نوضّح لك كل شيء كتابةً قبل أي التزام.'; ?></p>
    <div class="mt-9 flex flex-wrap justify-center gap-3">
      <?php echo abz_button(abz_url('booking'), $abz_en ? 'Book a consultation' : 'احجز موعداً مع مستشار', 'gold', 'lg'); ?>
      <?php echo abz_button(abz_url('contact') . '?topic=' . rawurlencode('طلب عرض سعر'), ($abz_en ? 'Contact us' : 'احصل على عرض سعر'), 'outline-light', 'lg'); ?>
    </div>
  </div>
</section>
