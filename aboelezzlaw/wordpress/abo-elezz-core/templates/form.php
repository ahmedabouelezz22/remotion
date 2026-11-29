<?php
/**
 * نموذج موحّد للتواصل والحجز وتسجيل الاهتمام وطلب عرض السعر.
 * المتغيّرات من الشورت كود: $type, $topic, $sent, $errors, $old, $atts
 */
if (!defined('ABSPATH')) {
    exit;
}
$abz_e = function_exists('abz_is_english') && abz_is_english();
$t = fn(string $ar, string $en) => $abz_e ? $en : $ar;
$en_ct = ['استشارة قانونية عامة' => 'General legal consultation', 'مراجعة أو صياغة عقد' => 'Contract review or drafting', 'شركات وتأسيس' => 'Companies and incorporation', 'عمل وموارد بشرية' => 'Employment and HR', 'نزاع أو تحكيم' => 'Dispute or arbitration', 'زكاة وضرائب' => 'Zakat and tax', 'امتثال وحماية بيانات' => 'Compliance and data protection', 'أخرى' => 'Other'];
$en_ch = ['whatsapp' => 'WhatsApp', 'phone' => 'Phone call', 'video' => 'Video call (Zoom / Google Meet)', 'office' => 'At the firm’s office'];
$en_err = ['اكتب الاسم كاملاً.' => 'Enter your full name.', 'البريد الإلكتروني غير صحيح.' => 'The email address is not valid.', 'رقم الهاتف غير صحيح — اكتبه بالأرقام مع مفتاح الدولة إن كنت خارج مصر.' => 'The phone number is not valid. Enter digits with the country code if you are outside Egypt.', 'اكتب موضوع الرسالة.' => 'Enter the subject of your message.', 'اشرح طلبك في 20 حرفاً على الأقل حتى نستطيع إفادتك.' => 'Describe your request in at least 20 characters so we can help you.', 'اختر نوع الاستشارة.' => 'Choose the consultation type.', 'اختر وسيلة التواصل.' => 'Choose a contact method.', 'اختر تاريخاً قادماً.' => 'Choose an upcoming date.', 'اكتب ملخّصاً للموضوع في 20 حرفاً على الأقل.' => 'Write a summary of the matter in at least 20 characters.', 'الرسالة طويلة جداً — أرسل ملخّصاً وسنتواصل معك.' => 'The message is too long. Send a summary and we will get in touch.', 'الموافقة على سياسة الخصوصية مطلوبة لمعالجة طلبك.' => 'Agreeing to the privacy policy is required to process your request.'];
$val = fn(string $key) => esc_attr((string) ($old[$key] ?? ''));
$err = function (string $key) use ($errors) {
    if (!empty($errors[$key])) {
        printf('<p class="mt-1.5 text-sm font-semibold text-red-700" id="err-%1$s">%2$s</p>', esc_attr($key), esc_html($abz_e ? ($en_err[$errors[$key]] ?? $errors[$key]) : $errors[$key]));
    }
};
$described = fn(string $key) => !empty($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . esc_attr($key) . '"' : '';
$input = 'block w-full rounded-xl border border-sand-200 bg-white px-4 py-3 text-navy-900 placeholder:text-slate-500 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/30';
$label = 'mb-1.5 block text-sm font-bold text-navy-900';
$buttons = [
    'contact' => $t('أرسل الرسالة', 'Send message'),
    'booking' => $t('أرسل طلب الحجز', 'Send booking request'),
    'interest' => $t('سجّل اهتمامي', 'Register my interest'),
    'quote' => $t('اطلب عرض السعر', 'Request a quote'),
];
$general = '';
if (($_GET['abz_err'] ?? '') === 'rate') {
    $general = $t('أرسلت طلبات كثيرة خلال وقت قصير. حاول بعد ساعة، أو راسلنا مباشرة على واتساب.', 'You have sent many requests in a short time. Try again in an hour, or message us directly on WhatsApp.');
} elseif (($_GET['abz_err'] ?? '') === 'expired') {
    $general = $t('انتهت صلاحية النموذج. حدّث الصفحة وأعد الإرسال.', 'The form has expired. Refresh the page and submit again.');
}
?>
<div id="abz-form" class="scroll-mt-28">
<?php if ($sent) : ?>
  <div class="rounded-2xl border border-forest-100 bg-forest-50 p-6 text-forest-900" role="status">
    <p class="text-lg font-extrabold"><?php echo $t('وصل طلبك، شكراً لك.', 'Your request has arrived, thank you.'); ?></p>
    <p class="mt-2 leading-8"><?php echo $t('نراجعه ونردّ عليك خلال يوم عمل على بريدك أو هاتفك. إرسال الطلب لا يعني بدء الخدمة أو قبول التكليف قبل الاتفاق على النطاق والأتعاب كتابةً.', 'We will review it and reply within one working day by email or phone. Sending a request does not mean the service has started or that we have accepted the engagement before the scope and fees are agreed in writing.'); ?></p>
    <a class="mt-4 inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-whatsapp-600 px-5 font-bold text-white hover:bg-whatsapp-700" href="<?php echo esc_url(abz_wa_link($t('السلام عليكم، أرسلت طلباً عبر الموقع وأودّ المتابعة.', 'Hello, I sent a request through the website and would like to follow up.'))); ?>" target="_blank" rel="noopener"><?php echo $t('تابع معنا على واتساب', 'Follow up with us on WhatsApp'); ?></a>
  </div>
<?php else : ?>
  <?php if ($general) : ?>
    <p class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 font-semibold text-red-800" role="alert"><?php echo esc_html($general); ?></p>
  <?php elseif ($errors) : ?>
    <p class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 font-semibold text-red-800" role="alert"><?php echo $t('راجع الحقول المشار إليها ثم أعد الإرسال.', 'Please check the fields marked below and send again.'); ?></p>
  <?php endif; ?>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="grid gap-5 sm:grid-cols-2" novalidate>
    <input type="hidden" name="action" value="abz_form">
    <input type="hidden" name="abz_type" value="<?php echo esc_attr($type); ?>">
    <input type="hidden" name="abz_t" value="<?php echo esc_attr((string) time()); ?>">
    <?php wp_nonce_field('abz_form_' . $type, '_abz_nonce'); ?>
    <div class="hidden" aria-hidden="true"><label><?php echo $t('الموقع', 'Website'); ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    <div>
      <label class="<?php echo $label; ?>" for="abz-name"><?php echo $t('الاسم الكامل', 'Full name'); ?></label>
      <input class="<?php echo $input; ?>" id="abz-name" name="name" autocomplete="name" required value="<?php echo $val('name'); ?>"<?php echo $described('name'); ?>>
      <?php $err('name'); ?>
    </div>
    <div>
      <label class="<?php echo $label; ?>" for="abz-phone"><?php echo $t('رقم الهاتف / واتساب', 'Phone / WhatsApp'); ?></label>
      <input class="<?php echo $input; ?>" id="abz-phone" name="phone" type="tel" dir="ltr" autocomplete="tel" required value="<?php echo $val('phone'); ?>"<?php echo $described('phone'); ?>>
      <?php $err('phone'); ?>
    </div>
    <div class="sm:col-span-2">
      <label class="<?php echo $label; ?>" for="abz-email"><?php echo $t('البريد الإلكتروني', 'Email'); ?></label>
      <input class="<?php echo $input; ?>" id="abz-email" name="email" type="email" dir="ltr" autocomplete="email" required value="<?php echo $val('email'); ?>"<?php echo $described('email'); ?>>
      <?php $err('email'); ?>
    </div>

    <?php if ($type === 'contact') : ?>
      <div class="sm:col-span-2">
        <label class="<?php echo $label; ?>" for="abz-subject"><?php echo $t('موضوع الرسالة', 'Message subject'); ?></label>
        <input class="<?php echo $input; ?>" id="abz-subject" name="subject" required value="<?php echo $val('subject') ?: esc_attr($topic); ?>"<?php echo $described('subject'); ?>>
        <?php $err('subject'); ?>
      </div>
    <?php else : ?>
      <input type="hidden" name="topic" value="<?php echo esc_attr($topic ?: ($old['topic'] ?? '')); ?>">
      <?php if ($topic) : ?>
        <p class="sm:col-span-2 rounded-xl bg-sand-100 px-4 py-3 text-sm font-semibold text-navy-900"><?php echo $t('بخصوص: ', 'About: '); ?><?php echo esc_html($topic); ?></p>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($type === 'booking') : ?>
      <div>
        <label class="<?php echo $label; ?>" for="abz-ctype"><?php echo $t('نوع الاستشارة', 'Consultation type'); ?></label>
        <select class="<?php echo $input; ?>" id="abz-ctype" name="consultation_type" required<?php echo $described('consultation_type'); ?>>
          <option value=""><?php echo $t('— اختر —', '— Select —'); ?></option>
          <?php foreach (abz_consultation_types() as $option) : ?>
            <option value="<?php echo esc_attr($option); ?>" <?php selected($old['consultation_type'] ?? '', $option); ?>><?php echo esc_html($abz_e ? ($en_ct[$option] ?? $option) : $option); ?></option>
          <?php endforeach; ?>
        </select>
        <?php $err('consultation_type'); ?>
      </div>
      <div>
        <label class="<?php echo $label; ?>" for="abz-channel"><?php echo $t('وسيلة الاستشارة', 'Consultation channel'); ?></label>
        <select class="<?php echo $input; ?>" id="abz-channel" name="channel" required<?php echo $described('channel'); ?>>
          <option value=""><?php echo $t('— اختر —', '— Select —'); ?></option>
          <?php foreach (abz_channels() as $key => $option) : ?>
            <option value="<?php echo esc_attr($key); ?>" <?php selected($old['channel'] ?? '', $key); ?>><?php echo esc_html($abz_e ? ($en_ch[$key] ?? $option) : $option); ?></option>
          <?php endforeach; ?>
        </select>
        <?php $err('channel'); ?>
      </div>
      <div>
        <label class="<?php echo $label; ?>" for="abz-date"><?php echo $t('التاريخ المفضّل', 'Preferred date'); ?></label>
        <input class="<?php echo $input; ?>" id="abz-date" name="preferred_date" type="date" min="<?php echo esc_attr(wp_date('Y-m-d')); ?>" required value="<?php echo $val('preferred_date'); ?>"<?php echo $described('preferred_date'); ?>>
        <?php $err('preferred_date'); ?>
      </div>
      <div>
        <label class="<?php echo $label; ?>" for="abz-time"><?php echo $t('الوقت المفضّل (بتوقيت القاهرة)', 'Preferred time (Cairo time)'); ?></label>
        <select class="<?php echo $input; ?>" id="abz-time" name="preferred_time">
          <?php foreach (['10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'] as $slot) : ?>
            <option <?php selected($old['preferred_time'] ?? '', $slot); ?>><?php echo esc_html($slot); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>

    <div class="sm:col-span-2">
      <label class="<?php echo $label; ?>" for="abz-message"><?php echo $type === 'booking' ? $t('ملخّص الموضوع', 'Summary of the matter') : ($type === 'interest' ? $t('ملاحظات (اختياري)', 'Notes (optional)') : $t('تفاصيل طلبك', 'Your request details')); ?></label>
      <textarea class="<?php echo $input; ?> min-h-[140px]" id="abz-message" name="message" rows="5"<?php echo $described('message'); ?>><?php echo esc_textarea((string) ($old['message'] ?? '')); ?></textarea>
      <?php $err('message'); ?>
    </div>

    <div class="sm:col-span-2">
      <label class="flex items-start gap-3 text-sm leading-7 text-slate-700">
        <input type="checkbox" name="consent" value="1" class="mt-1.5 h-5 w-5 accent-navy-900" required<?php echo $described('consent'); ?>>
        <span><?php if ($abz_e) : ?>I agree to the processing of my data to respond to my request under the <a class="font-bold text-navy-900 underline" href="<?php echo esc_url(home_url('/en/privacy-policy/')); ?>">privacy policy</a>. Sending a request does not mean accepting the engagement before the scope and fees are agreed in writing.<?php else : ?>أوافق على معالجة بياناتي للردّ على طلبي وفق <a class="font-bold text-navy-900 underline" href="<?php echo esc_url(home_url('/privacy/')); ?>">سياسة الخصوصية</a>. إرسال الطلب لا يعني قبول التكليف قبل الاتفاق على النطاق والأتعاب كتابةً.<?php endif; ?></span>
      </label>
      <?php $err('consent'); ?>
    </div>

    <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
      <button type="submit" class="inline-flex min-h-[52px] items-center justify-center gap-2 rounded-xl bg-navy-900 px-8 font-bold text-white transition hover:bg-navy-800"><?php echo esc_html($atts['button'] ?: $buttons[$type]); ?></button>
      <a class="inline-flex min-h-[52px] items-center gap-2 rounded-xl border-2 border-whatsapp-600 px-6 font-bold text-whatsapp-700 hover:bg-whatsapp-600 hover:text-white" href="<?php echo esc_url(abz_wa_link($t('السلام عليكم، أودّ الاستفسار عن خدماتكم القانونية.', 'Hello, I would like to ask about your legal services.'))); ?>" target="_blank" rel="noopener"><?php echo $t('أو راسلنا على واتساب', 'Or message us on WhatsApp'); ?></a>
    </div>
  </form>
<?php endif; ?>
</div>
