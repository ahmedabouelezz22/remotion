<?php
/**
 * abz_fx: language fixes for the English, French and Chinese versions (added 2026-12-08).
 * Display only: translates leftover Arabic labels, points links to the same language,
 * and fills missing meta descriptions. No content is deleted and nothing here touches payments.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Language of the current request: 'en', 'fr', 'zh' or '' (Arabic). Valid from template_redirect on. */
function abz_fx_lang(): string
{
    $abz_p = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
    if (preg_match('#^/(en|fr|zh)(/|$)#', $abz_p, $abz_m)) {
        return $abz_m[1];
    }
    if (function_exists('abz_foreign_lang_of') && did_action('wp') && is_singular(['product', 'post'])) {
        $abz_fl = abz_foreign_lang_of(get_queried_object_id());
        if (in_array($abz_fl, ['en', 'fr', 'zh'], true)) {
            return $abz_fl;
        }
    }
    return '';
}

/** Per-language slugs of shared pages. */
function abz_fx_slugs(string $abz_l): array
{
    $abz_t = [
        'en' => ['home' => '', 'blog' => 'legal-insights', 'store' => 'legal-store', 'sectors' => 'sectors', 'account' => 'create-account', 'team' => 'our-team'],
        'fr' => ['home' => '', 'blog' => 'blog', 'store' => 'boutique', 'sectors' => 'secteurs', 'account' => 'creer-un-compte', 'team' => 'notre-equipe'],
        'zh' => ['home' => '', 'blog' => 'legal-insights', 'store' => 'legal-store', 'sectors' => 'sectors', 'account' => 'create-account', 'team' => 'our-team'],
    ];
    return $abz_t[$abz_l] ?? [];
}

/** Is a page published at /<lang>/<path>/ ? */
function abz_fx_page_ok(string $abz_l, string $abz_path): bool
{
    if (function_exists('abz_lang_page_ok')) {
        return abz_lang_page_ok($abz_l, $abz_path);
    }
    $abz_pg = get_page_by_path($abz_l . '/' . $abz_path);
    return $abz_pg && $abz_pg->post_status === 'publish';
}

/** Is an Arabic page published at /<slug>/ ? */
function abz_fx_ar_live(string $abz_slug): bool
{
    static $abz_c = [];
    if (!isset($abz_c[$abz_slug])) {
        $abz_pg = get_page_by_path($abz_slug);
        $abz_c[$abz_slug] = $abz_pg && $abz_pg->post_status === 'publish';
    }
    return $abz_c[$abz_slug];
}

/**
 * Versions of the current article or product in the four languages (slug, slug-en, slug-fr, slug-zh).
 * Memberships and packages are left out on purpose: they are not changed here.
 */
function abz_fx_family(): array
{
    if (!did_action('wp') || !is_singular(['post', 'product'])) {
        return [];
    }
    $abz_o = get_queried_object();
    if (!$abz_o || empty($abz_o->post_name)) {
        return [];
    }
    $abz_base = preg_replace('/-(en|fr|zh)$/', '', (string) $abz_o->post_name);
    if ($abz_o->post_type === 'product' && preg_match('/^(membership|package)-/', $abz_base)) {
        return [];
    }
    $abz_out = [];
    foreach (['ar' => '', 'en' => '-en', 'fr' => '-fr', 'zh' => '-zh'] as $abz_l => $abz_suf) {
        $abz_p = get_page_by_path($abz_base . $abz_suf, OBJECT, $abz_o->post_type);
        if ($abz_p && $abz_p->post_status === 'publish') {
            $abz_out[$abz_l] = get_permalink($abz_p);
        }
    }
    return count($abz_out) > 1 ? $abz_out : [];
}

/** hreflang links for a set of language versions. */
function abz_fx_hreflang_block(array $abz_f): string
{
    $abz_codes = ['ar' => 'ar', 'en' => 'en', 'fr' => 'fr', 'zh' => 'zh-CN'];
    $abz_s = '';
    foreach ($abz_f as $abz_l => $abz_u) {
        $abz_s .= '<link rel="alternate" hreflang="' . $abz_codes[$abz_l] . '" href="' . esc_url($abz_u) . '">' . "\n";
    }
    $abz_s .= '<link rel="alternate" hreflang="x-default" href="' . esc_url($abz_f['ar'] ?? reset($abz_f)) . '">' . "\n";
    return $abz_s;
}

/* Articles and products: link the language versions of the same item. */
add_action('wp_head', function () {
    $abz_f = abz_fx_family();
    if ($abz_f) {
        echo abz_fx_hreflang_block($abz_f); // phpcs:ignore -- escaped in abz_fx_hreflang_block
    }
}, 1);

/** Messages shown after sending a form or subscribing, for the English, French and Chinese pages. */
function abz_fx_msg_map(string $abz_l): array
{
    $abz_i = ['en' => 0, 'fr' => 1, 'zh' => 2][$abz_l] ?? null;
    if ($abz_i === null) {
        return [];
    }
    $abz_nl = [
        'أرسلنا إليك رابط تأكيد. افتح بريدك واضغط الرابط لإتمام الاشتراك.' => ['We have sent you a confirmation link. Open your email and click the link to complete your subscription.', 'Nous vous avons envoyé un lien de confirmation. Ouvrez votre messagerie et cliquez sur le lien pour finaliser votre abonnement.', '我们已向您发送确认链接。请打开邮箱并点击该链接完成订阅。'],
        'تمّ تأكيد اشتراكك في النشرة. شكراً لك.' => ['Your newsletter subscription is confirmed. Thank you.', 'Votre abonnement à la lettre d’information est confirmé. Merci.', '您的简报订阅已确认，谢谢。'],
        'ألغينا اشتراكك ولن تصلك النشرة بعد الآن.' => ['You have been unsubscribed and will no longer receive the newsletter.', 'Votre abonnement a été annulé ; vous ne recevrez plus la lettre d’information.', '您已退订，今后将不再收到简报。'],
        'البريد غير صحيح، أو أن الرابط منتهي الصلاحية.' => ['The email address is not valid, or the link has expired.', 'L’adresse e-mail n’est pas valide, ou le lien a expiré.', '电子邮箱地址无效，或链接已过期。'],
        'محاولات كثيرة. حاول لاحقاً.' => ['Too many attempts. Please try again later.', 'Trop de tentatives. Réessayez plus tard.', '尝试次数过多，请稍后再试。'],
    ];
    $abz_out = [];
    foreach ($abz_nl as $abz_ar => $abz_tr) {
        $abz_out[$abz_ar] = $abz_tr[$abz_i];
    }
    // The form template writes these in English on the English, French and Chinese pages.
    $abz_form = [
        'Your request has arrived, thank you.' => ['Votre demande nous est bien parvenue, merci.', '您的申请已收到，谢谢。'],
        'We will review it and reply within one working day by email or phone. Sending a request does not mean the service has started or that we have accepted the engagement before the scope and fees are agreed in writing.' => ['Nous l’examinons et vous répondons sous un jour ouvrable, par e-mail ou par téléphone. L’envoi d’une demande ne signifie pas que la prestation a commencé ni que nous avons accepté la mission avant que l’étendue et les honoraires soient convenus par écrit.', '我们会审阅您的申请，并在一个工作日内通过电子邮件或电话回复。提交申请并不意味着服务已经开始，也不意味着在书面约定范围和费用之前我们已接受委托。'],
        'Follow up with us on WhatsApp' => ['Suivre votre demande sur WhatsApp', '通过 WhatsApp 跟进'],
        'Please check the fields marked below and send again.' => ['Vérifiez les champs signalés ci-dessous, puis renvoyez le formulaire.', '请检查下方标出的字段后重新提交。'],
        'You have sent many requests in a short time. Try again in an hour, or message us directly on WhatsApp.' => ['Vous avez envoyé de nombreuses demandes en peu de temps. Réessayez dans une heure, ou écrivez-nous directement sur WhatsApp.', '您在短时间内提交了多次申请。请一小时后再试，或直接通过 WhatsApp 联系我们。'],
        'The form has expired. Refresh the page and submit again.' => ['Le formulaire a expiré. Actualisez la page et renvoyez-le.', '表单已过期。请刷新页面后重新提交。'],
        'Enter your full name.' => ['Indiquez votre nom complet.', '请填写您的全名。'],
        'The email address is not valid.' => ['L’adresse e-mail n’est pas valide.', '电子邮箱地址无效。'],
        'The phone number is not valid. Enter digits with the country code if you are outside Egypt.' => ['Le numéro de téléphone n’est pas valide. Saisissez des chiffres, avec l’indicatif du pays si vous êtes hors d’Égypte.', '电话号码无效。请输入数字；如您在埃及境外，请加上国家区号。'],
        'Enter the subject of your message.' => ['Indiquez l’objet de votre message.', '请填写留言主题。'],
        'Describe your request in at least 20 characters so we can help you.' => ['Décrivez votre demande en 20 caractères au moins pour que nous puissions vous aider.', '请用至少 20 个字符描述您的需求，以便我们为您提供帮助。'],
        'Choose the consultation type.' => ['Choisissez le type de consultation.', '请选择咨询类型。'],
        'Choose a contact method.' => ['Choisissez un moyen de contact.', '请选择联系方式。'],
        'Choose an upcoming date.' => ['Choisissez une date à venir.', '请选择今后的日期。'],
        'Write a summary of the matter in at least 20 characters.' => ['Rédigez un résumé de la question en 20 caractères au moins.', '请用至少 20 个字符写下事项摘要。'],
        'The message is too long. Send a summary and we will get in touch.' => ['Le message est trop long. Envoyez un résumé et nous vous contacterons.', '留言过长。请发送摘要，我们会与您联系。'],
        'Agreeing to the privacy policy is required to process your request.' => ['L’acceptation de la politique de confidentialité est nécessaire pour traiter votre demande.', '处理您的申请需要您同意隐私政策。'],
    ];
    if ($abz_l !== 'en') {
        foreach ($abz_form as $abz_en => $abz_tr) {
            $abz_out[$abz_en] = $abz_tr[$abz_l === 'fr' ? 0 : 1];
        }
    }
    return $abz_out;
}

/**
 * Titles of channel videos published after the existing title translations (English, French, Chinese).
 * Translated from the Arabic titles on 2026-12-08. Newer videos keep their Arabic title until added here.
 */
function abz_fx_video_titles(string $abz_l): array
{
    $abz_i = ['en' => 0, 'fr' => 1, 'zh' => 2][$abz_l] ?? null;
    if ($abz_i === null) {
        return [];
    }
    $abz_rows = [
        'إيه هو القرض قانونًا؟' => ['What is a loan in law?', 'Qu’est-ce qu’un prêt en droit ?', '法律上的借贷是什么？'],
        'عقد القرض: إيه هو وإمتى المقرض يطالب بالرد؟' => ['The loan contract: what is it, and when can the lender demand repayment?', 'Le contrat de prêt : de quoi s’agit-il, et quand le prêteur peut-il exiger le remboursement ?', '借贷合同：它是什么，出借人何时可以要求返还？'],
        'انتهت الوكالة والوكيل بدأ شغل' => ['The agency had ended, and the agent went ahead and acted', 'Le mandat avait pris fin, et le mandataire a quand même agi', '代理已经终止，代理人却开始行事'],
        'الصلح والتنازل بالوكالة' => ['Settlement and waiver through an agent', 'Transaction et renonciation par mandataire', '通过代理人进行和解与放弃权利'],
        'البيع بالوكالة: محتاج توكيل خاص' => ['Selling through an agent: you need a special power of attorney', 'Vendre par mandataire : il faut une procuration spéciale', '通过代理人出售：需要特别授权委托书'],
        'التوكيل العام مش بيعمل كل حاجة' => ['A general power of attorney does not cover everything', 'La procuration générale ne permet pas tout', '一般授权委托书并非无所不能'],
        'إيه هي الوكالة؟' => ['What is agency?', 'Qu’est-ce que le mandat ?', '什么是代理？'],
        'الوكالة: إيه حدود التوكيل، وإمتى لازم توكيل خاص؟' => ['Agency: what are the limits of a power of attorney, and when is a special one required?', 'Le mandat : quelles sont les limites d’une procuration, et quand faut-il une procuration spéciale ?', '代理：授权委托有哪些限制，何时必须使用特别授权？'],
        'وديعة من غير ورق' => ['A deposit without paperwork', 'Un dépôt sans écrit', '没有书面凭证的寄存'],
        'وديعة فلوس: وديعة ولا قرض؟' => ['Depositing money: a deposit or a loan?', 'Un dépôt d’argent : dépôt ou prêt ?', '寄存金钱：是寄存还是借贷？'],
        'سلمها لحد تاني من غير إذنك' => ['He handed it to someone else without your permission', 'Il l’a remis à quelqu’un d’autre sans votre accord', '他未经您同意就交给了别人'],
        'حاجة عند صاحبك: لازم يردها عينًا' => ['Your property with a friend: he must return the item itself', 'Un bien confié à un ami : il doit restituer la chose elle-même', '寄放在朋友处的物品：他必须返还原物'],
        'إيه هي الوديعة؟' => ['What is a deposit?', 'Qu’est-ce que le dépôt ?', '什么是寄存？'],
        'الوديعة: لما تسيب حاجة أو فلوس عند حد، إيه اللي يحميك؟' => ['Deposit: when you leave property or money with someone, what protects you?', 'Le dépôt : quand vous laissez un bien ou de l’argent chez quelqu’un, qu’est-ce qui vous protège ?', '寄存：当您把物品或钱交给他人保管时，什么能保护您？'],
        'نصيب الشريك الخارج بيتحسب إزاي؟' => ['How is a departing partner’s share calculated?', 'Comment calcule-t-on la part de l’associé qui se retire ?', '退出合伙人的份额如何计算？'],
        'شنطة على الطريق الدائري.. والحكاية جوه شنطة' => ['A Bag on the Ring Road: The Story Inside the Bag', 'Un sac sur le périphérique : l’histoire à l’intérieur du sac', '环路上的一只包：故事就在包里'],
        'جواز يومين بميتين ألف.. ودفنوه في عربية مولّعة' => ['A Two-Day Marriage for Two Hundred Thousand, and a Burial in a Burning Car', 'Un mariage de deux jours pour deux cent mille, et un corps dans une voiture en flammes', '两天的婚姻、二十万，以及燃烧汽车里的尸体'],
        'المؤثر اللي كان بيصوّر أماكن جرائمه' => ['The Influencer Who Filmed the Scenes of His Crimes', 'L’influenceur qui filmait les lieux de ses crimes', '拍摄自己犯罪现场的网红'],
        'القدوة الكذابة.. شاب قال إنه مريض سرطان والناس ساعدته' => ['The False Role Model: A Young Man Who Claimed to Have Cancer, and the People Who Helped Him', 'Le faux modèle : un jeune homme qui se disait atteint d’un cancer, et les gens qui l’ont aidé', '虚假的榜样：一个谎称患癌的年轻人，以及帮助他的人们'],
        'الملكة في بيتها.. والجثة في بدروم العمارة' => ['The Queen in Her Home, and the Body in the Building’s Basement', 'La reine chez elle, et le corps au sous-sol de l’immeuble', '在家中的女王，以及楼房地下室里的尸体'],
        'الطلب الأخير.. الست اللي ما اتوضتش في ليلة الإعدام' => ['The Last Request: The Woman Who Did Not Perform Ablution on the Night of Her Execution', 'La dernière demande : la femme qui n’a pas fait ses ablutions la nuit de son exécution', '最后的请求：行刑之夜没有做小净的女人'],
        'ابتسامة الموت.. استراحة على الطريق وتلاتاشر تاجر اختفوا' => ['The Smile of Death: A Roadside Rest Stop and Thirteen Traders Who Vanished', 'Le sourire de la mort : une aire de repos et treize commerçants disparus', '死亡的微笑：路边休息站与十三名失踪的商人'],
        'سر مدفون.. الدكتور والمهندس وتلاتة عاشوا على جريمة قديمة' => ['A Buried Secret: The Doctor, the Engineer and Three People Who Lived on an Old Crime', 'Un secret enterré : le médecin, l’ingénieur et trois personnes qui ont vécu d’un vieux crime', '被掩埋的秘密：医生、工程师和三个靠一桩旧案过活的人'],
        'أختين وسواق توك توك.. والراجل اللي مات وهو مربوط' => ['Two Sisters and a Tuk-Tuk Driver, and the Man Who Died Tied Up', 'Deux sœurs et un chauffeur de tuk-tuk, et l’homme mort ligoté', '两姐妹和一名嘟嘟车司机，以及被绑着死去的男人'],
        'الشوال على شط الترعة.. والرباط اللي عرّفهم على عمتهم' => ['The Sack on the Canal Bank, and the Cord That Identified Their Aunt', 'Le sac au bord du canal, et le lien qui leur a fait reconnaître leur tante', '运河岸边的麻袋，以及让他们认出姑姑的那根绳子'],
        'الست اللي ماتت في سريرها.. والدوا اللي كان زيادة عن حسابه' => ['The Woman Who Died in Her Bed, and the Medicine That Was More Than It Should Have Been', 'La femme morte dans son lit, et le médicament en trop', '死在自己床上的女人，以及超出剂量的药'],
        'الداية قالت لها ابنك مات.. وهو عايش في بيت باشا' => ['The Midwife Told Her Her Son Had Died, While He Was Living in a Pasha’s House', 'La sage-femme lui a dit que son fils était mort, alors qu’il vivait chez un pacha', '接生婆告诉她儿子死了，而他其实活在一位帕夏的家中'],
        'السجادة تحت العمارة.. والراجل اللي مات من غير ما حد لمسه' => ['The Carpet Under the Building, and the Man Who Died Without Anyone Touching Him', 'Le tapis sous l’immeuble, et l’homme mort sans que personne ne le touche', '楼下的地毯，以及无人触碰却死去的男人'],
        'البشعة.. والست اللي اتدفنت قبل ما حد يعرف إنها اتقتلت' => ['The Bisha Ordeal, and the Woman Buried Before Anyone Knew She Had Been Killed', 'L’épreuve de la bisha, et la femme enterrée avant que quiconque sache qu’elle avait été tuée', '“比沙”神判，以及在无人知晓她被杀之前就已下葬的女人'],
        'بياع الخضار.. والراجل اللي سرق تسع شقق من نفس الشارع' => ['The Greengrocer, and the Man Who Robbed Nine Flats on the Same Street', 'Le marchand de légumes, et l’homme qui a cambriolé neuf appartements dans la même rue', '菜贩，以及在同一条街上偷了九套公寓的男人'],
    ];
    $abz_out = [];
    foreach ($abz_rows as $abz_ar => $abz_tr) {
        $abz_out[$abz_ar] = $abz_tr[$abz_i];
    }
    return $abz_out;
}

/** Arabic labels used in attributes (aria-label, title, alt, placeholder) of the shared header, footer and WooCommerce. */
function abz_fx_attr_map(string $abz_l): array
{
    $abz_rows = [
        'شعار مؤسسة أبو العز للمحاماة والاستشارات والخدمات القانونية' => ['Abo Elezz Law Firm logo', 'Logo du cabinet Abo Elezz', '阿布·埃勒兹律师事务所标志'],
        'مؤسسة أبو العز للمحاماة والاستشارات والخدمات القانونية' => ['Abo Elezz Law Firm', 'Cabinet Abo Elezz', '阿布·埃勒兹律师事务所'],
        'تواصل عبر واتساب' => ['Contact us on WhatsApp', 'Nous écrire sur WhatsApp', '通过 WhatsApp 联系我们'],
        'العودة إلى الأعلى' => ['Back to top', 'Retour en haut', '返回顶部'],
        'دخول أو حساب جديد' => ['Log in or create an account', 'Connexion ou création de compte', '登录或创建账户'],
        'Language / اللغة' => ['Language', 'Langue', '语言'],
        'التنقّل الرئيسي' => ['Main navigation', 'Navigation principale', '主导航'],
        'قائمة الجوال' => ['Mobile menu', 'Menu mobile', '移动端菜单'],
        'مسار التصفّح' => ['Breadcrumb', 'Fil d’Ariane', '面包屑导航'],
        'محتويات المقال' => ['In this article', 'Dans cet article', '本文目录'],
        'طلب استشارة' => ['Request a consultation', 'Demander une consultation', '申请咨询'],
        'قناة WhatsApp' => ['WhatsApp channel', 'Chaîne WhatsApp', 'WhatsApp 频道'],
        'قناة واتساب' => ['WhatsApp channel', 'Chaîne WhatsApp', 'WhatsApp 频道'],
        'يوتيوب: القناة الشخصية' => ['YouTube: personal channel', 'YouTube : chaîne personnelle', 'YouTube：个人频道'],
        'يوتيوب: قناة المكتب' => ['YouTube: firm channel', 'YouTube : chaîne du cabinet', 'YouTube：律所频道'],
        'إنستجرام' => ['Instagram', 'Instagram', 'Instagram'],
        'فيسبوك' => ['Facebook', 'Facebook', 'Facebook'],
        'تيك توك' => ['TikTok', 'TikTok', 'TikTok'],
        'تيليجرام' => ['Telegram', 'Telegram', 'Telegram'],
        'لينكدإن' => ['LinkedIn', 'LinkedIn', 'LinkedIn'],
        'سناب شات' => ['Snapchat', 'Snapchat', 'Snapchat'],
        'ثريدز' => ['Threads', 'Threads', 'Threads'],
        'يوتيوب' => ['YouTube', 'YouTube', 'YouTube'],
        'واتساب' => ['WhatsApp', 'WhatsApp', 'WhatsApp'],
        'إكس' => ['X', 'X', 'X'],
        'التالي (سهم يمين)' => ['Next (arrow right)', 'Suivant (flèche droite)', '下一张（右箭头）'],
        'السابق (سهم يسار)' => ['Previous (arrow left)', 'Précédent (flèche gauche)', '上一张（左箭头）'],
        'وضع ملء الشاشة' => ['Toggle fullscreen', 'Plein écran', '切换全屏'],
        'صورة كاملة الشاشة' => ['Full-screen image', 'Image en plein écran', '全屏图片'],
        'تكبير/تصغير' => ['Zoom in/out', 'Zoom avant/arrière', '放大/缩小'],
        'إغلاق (Esc)' => ['Close (Esc)', 'Fermer (Échap)', '关闭（Esc）'],
        'مشاركة' => ['Share', 'Partager', '分享'],
        'بانتظار صورة المنتج' => ['Awaiting product image', 'Image du produit à venir', '产品图片待上传'],
        'Quantity المنتج' => ['Product quantity', 'Quantité', '数量'],
        'كمية المنتج' => ['Product quantity', 'Quantité', '数量'],
        ' عناصر' => [' items', ' articles', ' 件商品'],
        'السلة' => ['Cart', 'Panier', '购物车'],
        'القائمة' => ['Menu', 'Menu', '菜单'],
        'حسابي' => ['My account', 'Mon compte', '我的账户'],
        'بحث' => ['Search', 'Rechercher', '搜索'],
        ' خلاصة التعليقات' => [' comments feed', ' flux des commentaires', ' 评论订阅'],
        'خلاصة نتائج البحث عن' => ['Search results feed for', 'Flux des résultats de recherche pour', '搜索结果订阅：'],
    ];
    $abz_i = ['en' => 0, 'fr' => 1, 'zh' => 2][$abz_l] ?? null;
    if ($abz_i === null) {
        return [];
    }
    $abz_out = [];
    foreach ($abz_rows as $abz_ar => $abz_tr) {
        $abz_out[$abz_ar] = $abz_tr[$abz_i];
    }
    return $abz_out;
}

/** English text left on French and Chinese pages (menus and the article call-to-action). */
function abz_fx_text_map(string $abz_l): array
{
    if ($abz_l === 'fr') {
        return [
            'Log in / Create account' => 'Connexion / Créer un compte',
            'Second District, Eighth Neighborhood, 6th of October City, Giza, Egypt' => '2e district, 8e quartier, ville du 6-Octobre, Gizeh, Égypte',
            'All ways to support (Arabic page)' => 'Toutes les façons de soutenir',
            'All ways to support' => 'Toutes les façons de soutenir',
            'Frequently asked questions' => 'Questions fréquentes',
            'This article explains the general rule. The right answer depends on your facts and documents.' => 'Cet article expose la règle générale. La bonne réponse dépend de vos faits et de vos documents.',
            'Send us the details of your matter so we can study the scope and set the fee, or book an appointment with a legal adviser.' => 'Envoyez-nous les détails de votre dossier pour que nous en étudiions l’étendue et fixions les honoraires, ou prenez rendez-vous avec un conseiller juridique.',
            'Send us the details of your request so we can study the scope and set the fee, or book an appointment directly. Sending a request does not start the service before we agree in writing.' => 'Envoyez-nous les détails de votre demande pour que nous en étudiions l’étendue et fixions les honoraires, ou prenez rendez-vous directement. L’envoi d’une demande ne déclenche pas la prestation avant un accord écrit.',
            'This is general educational content. It does not replace specialist legal advice on your own facts.' => 'Ce contenu est informatif et général. Il ne remplace pas un avis juridique spécialisé sur votre propre situation.',
            'Contact us to review your matter in confidence and agree the scope and fee before we start.' => 'Contactez-nous pour examiner votre dossier en toute confidentialité et convenir de l’étendue et des honoraires avant de commencer.',
            'Review your legal position with a specialist adviser and take the right step in time' => 'Faites le point sur votre situation juridique avec un conseiller spécialisé et agissez au bon moment',
            'References are for guidance. Check the text in force published in the official gazette or the competent official portal before relying on it in a specific case.' => 'Les références sont données à titre indicatif. Vérifiez le texte en vigueur publié au journal officiel ou sur le portail officiel compétent avant de vous y fier dans un cas précis.',
            'Ask the AI assistant' => 'Demander à l’assistant IA',
            '>Follow us<' => '>Suivez-nous<',
            '>Add to cart<' => '>Ajouter au panier<',
            '>Notre équipe (en arabe)<' => '>Notre équipe<',
            '>Boutique (en arabe)<' => '>Boutique<',
            '>Ouvrir la boutique (en arabe)<' => '>Ouvrir la boutique<',
            '>Toutes les vidéos (page en arabe)<' => '>Toutes les vidéos<',
        ];
    }
    if ($abz_l === 'zh') {
        return [
            'All ways to support (Arabic page)' => '所有支持方式',
            'All ways to support' => '所有支持方式',
            'Frequently asked questions' => '常见问题',
            'Legal academy' => '法律学院',
            'PayPal (any country)' => 'PayPal（所有国家）',
            'InstaPay (inside Egypt)' => 'InstaPay（埃及境内）',
            'Patreon (monthly)' => 'Patreon（按月）',
            'This article explains the general rule. The right answer depends on your facts and documents.' => '本文阐述的是一般规则，正确的答案取决于您的具体事实和文件。',
            'Send us the details of your matter so we can study the scope and set the fee, or book an appointment with a legal adviser.' => '请发送您的事项详情，以便我们研究服务范围并确定费用，或直接预约法律顾问。',
            'Send us the details of your request so we can study the scope and set the fee, or book an appointment directly. Sending a request does not start the service before we agree in writing.' => '请发送您的需求详情，以便我们研究服务范围并确定费用，或直接预约。提交申请并不意味着在书面约定之前开始提供服务。',
            'This is general educational content. It does not replace specialist legal advice on your own facts.' => '本内容为一般性科普信息，不能替代针对您具体情况的专业法律意见。',
            'Contact us to review your matter in confidence and agree the scope and fee before we start.' => '请联系我们，在保密的前提下审查您的事项，并在开始前约定服务范围和费用。',
            'Review your legal position with a specialist adviser and take the right step in time' => '与专业顾问一起审视您的法律处境，及时采取正确的行动',
            'References are for guidance. Check the text in force published in the official gazette or the competent official portal before relying on it in a specific case.' => '所列参考仅供指引。在具体案件中引用之前，请核对官方公报或主管官方门户网站公布的现行文本。',
            'Ask the AI assistant' => '询问 AI 助手',
            '>Follow us<' => '>关注我们<',
            '>Sources<' => '>资料来源<',
            '>Add to cart<' => '>加入购物车<',
            '>全部视频（阿拉伯语页面）<' => '>全部视频<',
        ];
    }
    if ($abz_l === 'en') {
        return [
            'All ways to support (Arabic page)' => 'All ways to support',
            '>Open the store (Arabic)<' => '>Open the store<',
            '>All videos (Arabic page)<' => '>All videos<',
        ];
    }
    return [];
}

/** Default WhatsApp messages per language. */
function abz_fx_wa_text(string $abz_l, string $abz_kind, string $abz_title = ''): string
{
    $abz_t = [
        'general' => ['en' => 'Hello, I would like to ask about your legal services.', 'fr' => 'Bonjour, je souhaite me renseigner sur vos services juridiques.', 'zh' => '您好，我想咨询贵所的法律服务。'],
        'article' => ['en' => 'Hello, I read an article on your website and would like advice on my matter.', 'fr' => 'Bonjour, j’ai lu un article sur votre site et je souhaite un conseil sur ma situation.', 'zh' => '您好，我在贵所网站上读了一篇文章，想就我的事项进行咨询。'],
    ];
    if ($abz_kind === 'titled' && $abz_title !== '') {
        return $abz_l === 'fr' ? 'Bonjour, j’ai lu votre article « ' . $abz_title . ' » et je souhaite un conseil sur ma situation.' : '您好，我读了贵所的文章《' . $abz_title . '》，想就我的事项进行咨询。';
    }
    return $abz_t[$abz_kind][$abz_l] ?? '';
}

/** Rewrites the HTML of an English, French or Chinese page. */
function abz_fx_filter_html(string $html, string $abz_l): string
{
    if ($html === '' || stripos($html, '<html') === false) {
        return $html;
    }
    $home = home_url('/');
    $abz_lh = home_url('/' . $abz_l . '/');
    $abz_s = abz_fx_slugs($abz_l);

    // Keep the language switcher untouched.
    $abz_keep = [];
    $html = preg_replace_callback('#<nav class="abz-flags".*?</nav>#s', function ($m) use (&$abz_keep) {
        $abz_keep[] = $m[0];
        return '<!--ABZFX' . (count($abz_keep) - 1) . '-->';
    }, $html);

    // 1) Arabic labels in attributes.
    $abz_am = array_merge(abz_fx_video_titles($abz_l), abz_fx_attr_map($abz_l));
    $html = preg_replace_callback('#\b(aria-label|title|alt|placeholder)="([^"]*)"#u', function ($m) use ($abz_am) {
        if (!preg_match('/[\x{0600}-\x{06FF}]/u', $m[2]) || $m[2] === 'العربية') {
            return $m[0];
        }
        return $m[1] . '="' . strtr($m[2], $abz_am) . '"';
    }, $html);

    // 2) English left on French and Chinese pages.
    $abz_tm = abz_fx_text_map($abz_l);
    if ($abz_l === 'zh' && abz_fx_page_ok('zh', 'our-team')) {
        $abz_tm['我们的团队（阿拉伯语）'] = '我们的团队';
    }
    $abz_tm = array_merge(abz_fx_msg_map($abz_l), abz_fx_video_titles($abz_l), $abz_tm);
    if ($abz_tm) {
        $html = strtr($html, $abz_tm);
    }

    // 3) Social sharing locale and site name.
    if ($abz_l === 'en') {
        $html = str_replace('<meta property="og:locale" content="ar_AR" />', '<meta property="og:locale" content="en_US" />', $html);
    }
    $abz_site = ['en' => 'Abo Elezz Law Firm', 'fr' => 'Cabinet Abo Elezz', 'zh' => '阿布·埃勒兹律师事务所'][$abz_l];
    $html = preg_replace('#<meta property="og:site_name" content="[^"]*"#', '<meta property="og:site_name" content="' . esc_attr($abz_site) . '"', $html);

    // 3b) Structured data (schema.org) in the language of the page.
    $html = preg_replace_callback('#(<script type="application/ld\+json"[^>]*>)(.*?)(</script>)#s', function ($m) use ($abz_l, $abz_site, $home, $abz_lh, $abz_s) {
        $abz_d = json_decode($m[2], true);
        if (!is_array($abz_d)) {
            return $m[0];
        }
        $abz_tr = [
            'مؤسسة أبو العز للمحاماة والاستشارات والخدمات القانونية' => $abz_site,
            'منصّة قانونية دولية — فريق وخدمات في جميع أنحاء العالم' => ['en' => 'An international legal platform: a team and services worldwide', 'fr' => 'Une plateforme juridique internationale : une équipe et des services dans le monde entier', 'zh' => '国际法律平台：团队与服务遍及全球'][$abz_l],
            'الرئيسية' => ['en' => 'Home', 'fr' => 'Accueil', 'zh' => '首页'][$abz_l],
            'المتجر' => ['en' => 'Store', 'fr' => 'Boutique', 'zh' => '商店'][$abz_l],
            'المدونة' => ['en' => 'Articles', 'fr' => 'Articles', 'zh' => '文章'][$abz_l],
        ];
        $abz_urls = [$home => $abz_lh, home_url('/store/') => $abz_lh . $abz_s['store'] . '/', home_url('/blog/') => $abz_lh . $abz_s['blog'] . '/'];
        $abz_code = ['en' => 'en', 'fr' => 'fr', 'zh' => 'zh-CN'][$abz_l];
        $abz_walk = function ($abz_v, $abz_k = '') use (&$abz_walk, $abz_tr, $abz_urls, $abz_code) {
            if (is_array($abz_v)) {
                foreach ($abz_v as $abz_kk => $abz_vv) {
                    $abz_v[$abz_kk] = $abz_walk($abz_vv, (string) $abz_kk);
                }
                return $abz_v;
            }
            if (!is_string($abz_v)) {
                return $abz_v;
            }
            if ($abz_k === 'inLanguage' && $abz_v === 'ar') {
                return $abz_code;
            }
            if ($abz_k === 'item' && isset($abz_urls[$abz_v])) {
                return $abz_urls[$abz_v];
            }
            return preg_match('/[\x{0600}-\x{06FF}]/u', $abz_v) ? strtr($abz_v, $abz_tr) : $abz_v;
        };
        $abz_j = wp_json_encode($abz_walk($abz_d), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        return $abz_j ? $m[1] . $abz_j . $m[3] : $m[0];
    }, $html);

    // 4) Logo links go to the home page of the same language.
    $html = str_replace(
        ['<a href="' . esc_url(home_url('/en/')) . '" class="flex items-center gap-3"', '<a href="' . esc_url($home) . '" class="flex items-center gap-3"'],
        '<a href="' . esc_url($abz_lh) . '" class="flex items-center gap-3"',
        $html
    );

    // 5) Site search stays in the same language.
    $html = str_replace('<form role="search" method="get" action="' . esc_url($home) . '"', '<form role="search" method="get" action="' . esc_url($abz_lh) . '"', $html);

    // 6) WhatsApp messages written in the language of the page.
    $html = preg_replace_callback('#(https://wa\.me/\d+\?text=)([^"\'&\s<>]+)#', function ($m) use ($abz_l) {
        $abz_txt = rawurldecode($m[2]);
        $abz_new = '';
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $abz_txt)) {
            $abz_new = abz_fx_wa_text($abz_l, mb_strpos($abz_txt, 'مقال') !== false ? 'article' : 'general');
        } elseif ($abz_l !== 'en') {
            if ($abz_txt === abz_fx_wa_text('en', 'general')) {
                $abz_new = abz_fx_wa_text($abz_l, 'general');
            } elseif (preg_match('/^Hello, I read your article "(.+)" and would like advice on my matter\.$/u', $abz_txt, $abz_mm)) {
                $abz_new = abz_fx_wa_text($abz_l, 'titled', $abz_mm[1]);
            } elseif ($abz_txt === 'Hello, I sent a request through the website and would like to follow up.') {
                $abz_new = $abz_l === 'fr' ? 'Bonjour, j’ai envoyé une demande via le site et je souhaite en assurer le suivi.' : '您好，我已通过网站提交了申请，想跟进处理进度。';
            }
        }
        return $abz_new !== '' ? $m[1] . rawurlencode($abz_new) : $m[0];
    }, $html);

    // 7) Links to Arabic pages that exist in this language.
    $html = preg_replace_callback('#<a\b[^>]*>#i', function ($m) use ($abz_l, $abz_s, $home, $abz_lh) {
        $tag = $m[0];
        if (!preg_match('#href="(?:' . preg_quote($home, '#') . '|/)([^"\#?]*)([^"]*)"#i', $tag, $h)) {
            return $tag;
        }
        $abz_path = trim($h[1], '/');
        $abz_rest = $h[2];
        $abz_to = '';
        if (preg_match('#^sectors/([a-z0-9\-]+)$#', $abz_path, $abz_sm) && abz_fx_page_ok($abz_l, $abz_s['sectors'] . '/' . $abz_sm[1])) {
            $abz_to = $abz_lh . $abz_s['sectors'] . '/' . $abz_sm[1] . '/';
        } elseif ($abz_path === 'category/english' || $abz_path === 'category/english/page/2') {
            $abz_to = $abz_lh . $abz_s['blog'] . '/';
        } elseif (preg_match('#^product-category/[a-z0-9\-]+$#', $abz_path) && abz_fx_page_ok($abz_l, $abz_s['store'])) {
            $abz_to = $abz_lh . $abz_s['store'] . '/';
        } elseif ($abz_path === 'team' && abz_fx_page_ok($abz_l, $abz_s['team'])) {
            $abz_to = $abz_lh . $abz_s['team'] . '/';
        } elseif ($abz_path === 'my-account' && strpos($tag, 'href="/my-account/"') !== false && abz_fx_page_ok($abz_l, $abz_s['account'])) {
            $abz_to = $abz_lh . $abz_s['account'] . '/';
        } elseif ($abz_path === 'store' && strpos($tag, 'href="/store/"') !== false && abz_fx_page_ok($abz_l, $abz_s['store'])) {
            $abz_to = $abz_lh . $abz_s['store'] . '/';
        } elseif ($abz_path === '' && strpos($tag, 'class="hover:text-gold-300"') !== false) {
            $abz_to = $abz_lh;
        }
        if ($abz_to === '') {
            return $tag;
        }
        return str_replace($h[0], 'href="' . esc_url($abz_to) . $abz_rest . '"', $tag);
    }, $html);

    // 7b) "Read the Arabic articles" goes to the Arabic blog (not back to the same page).
    $html = preg_replace_callback('#<a\b([^>]*)href="[^"]*"([^>]*)>(Read the Arabic articles|Lire les articles en arabe|阅读阿拉伯语文章)</a>#u', function ($m) {
        return '<a' . $m[1] . 'href="' . esc_url(home_url('/blog/')) . '"' . $m[2] . ' hreflang="ar">' . $m[3] . '</a>';
    }, $html);

    // 7c) Language alternates (hreflang) rebuilt after the translation maps, which can rewrite their addresses.
    if (function_exists('abz_hreflang_paths')) {
        $abz_cur = trailingslashit((string) strtok((string) (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : ''), '?'));
        $abz_codes = ['ar', 'en', 'fr', 'zh-CN'];
        foreach (abz_hreflang_paths() as $abz_grp) {
            if (!in_array($abz_cur, $abz_grp, true)) {
                continue;
            }
            $abz_block = ''; $abz_def = '';
            foreach ($abz_grp as $abz_i => $abz_p) {
                if ($abz_p === '') {
                    continue;
                }
                if ($abz_def === '') {
                    $abz_def = $abz_p;
                }
                $abz_block .= '<link rel="alternate" hreflang="' . $abz_codes[$abz_i] . '" href="' . esc_url(home_url($abz_p)) . '">' . "\n";
            }
            if ($abz_grp[0] === '') {
                $abz_def = $abz_grp[1] !== '' ? $abz_grp[1] : $abz_grp[2];
            }
            $abz_block .= '<link rel="alternate" hreflang="x-default" href="' . esc_url(home_url($abz_def)) . '">' . "\n";
            $html = preg_replace('#(?:<link rel="alternate" hreflang="[^"]+" href="[^"]*">\s*)+#', str_replace(['\\', '$'], ['\\\\', '\\$'], $abz_block), $html, 1);
            break;
        }
    }
    $abz_ff = abz_fx_family();
    if ($abz_ff) {
        $html = preg_replace('#(?:<link rel="alternate" hreflang="[^"]+" href="[^"]*">\s*)+#', str_replace(['\\', '$'], ['\\\\', '\\$'], abz_fx_hreflang_block($abz_ff)), $html, 1);
    }

    // 8) Dates on search results in the language of the page.
    if (function_exists('is_search') && (is_search() || is_404())) {
        $abz_mo = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        $abz_names = [
            'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
        ];
        $html = preg_replace_callback('/(\d{1,2}) (' . implode('|', $abz_mo) . ') (\d{4})/u', function ($m) use ($abz_l, $abz_mo, $abz_names) {
            $abz_i = array_search($m[2], $abz_mo, true);
            if ($abz_l === 'zh') {
                return $m[3] . '年' . ($abz_i + 1) . '月' . $m[1] . '日';
            }
            return $m[1] . ' ' . $abz_names[$abz_l][$abz_i] . ' ' . $m[3];
        }, $html);
        if ($abz_l === 'zh') {
            $html = preg_replace('/(\d+)\s*دقائق قراءة/u', '阅读约 $1 分钟', $html);
        }
    }

    // 9) Language switcher: addresses recomputed, because the translation maps of other filters can rewrite them.
    $abz_fu = function_exists('abz_flag_urls') ? abz_flag_urls() : [];
    return preg_replace_callback('#<!--ABZFX(\d+)-->#', function ($m) use ($abz_keep, $abz_fu) {
        $abz_n = $abz_keep[(int) $m[1]];
        if ($abz_fu) {
            $abz_n = preg_replace_callback('#<a href="[^"]*" hreflang="(en-GB|zh-CN|ar|fr)"#', function ($mm) use ($abz_fu) {
                $abz_k = ['en-GB' => 'en', 'zh-CN' => 'zh', 'ar' => 'ar', 'fr' => 'fr'][$mm[1]];
                return isset($abz_fu[$abz_k]) ? '<a href="' . esc_url($abz_fu[$abz_k]) . '" hreflang="' . $mm[1] . '"' : $mm[0];
            }, $abz_n);
        }
        return $abz_n;
    }, $html);
}

add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }
    $abz_l = abz_fx_lang();
    if ($abz_l === '') {
        return;
    }
    ob_start(function ($html) use ($abz_l) {
        return abz_fx_filter_html((string) $html, $abz_l);
    });
}, 0);

/* Arabic pages: an English accessibility label left by WooCommerce. */
add_action('template_redirect', function () {
    if (is_admin() || !is_singular('product') || abz_fx_lang() !== '') {
        return;
    }
    ob_start(function ($html) {
        return str_replace('aria-label="Product Details"', 'aria-label="تفاصيل المنتج"', (string) $html);
    });
}, 0);

/* Empty archives for foreign products and posts go to the store or blog of their language. */
add_action('template_redirect', function () {
    if (is_admin()) {
        return;
    }
    $abz_to = '';
    if (is_tax('product_cat', 'svc-en')) {
        $abz_to = '/en/legal-store/';
    } elseif (is_tax('product_cat', 'svc-fr')) {
        $abz_to = '/fr/boutique/';
    } elseif (is_tax('product_cat', 'svc-zh')) {
        $abz_to = '/zh/legal-store/';
    } elseif (is_category('english')) {
        $abz_to = '/en/legal-insights/';
    }
    if ($abz_to !== '') {
        wp_safe_redirect(home_url($abz_to), 301);
        exit;
    }
}, 1);

/* The "Articles (English)" category is not offered among the Arabic blog categories. */
add_filter('get_terms', function ($terms, $taxonomies, $args) {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || !is_array($terms) || !in_array('category', (array) $taxonomies, true)) {
        return $terms;
    }
    if (!empty($args['slug']) || !empty($args['name']) || !empty($args['include']) || !empty($args['term_taxonomy_id']) || (isset($args['number']) && (int) $args['number'] === 1) || (isset($args['fields']) && $args['fields'] !== 'all' && $args['fields'] !== 'all_with_object_id')) {
        return $terms;
    }
    return array_values(array_filter($terms, function ($t) {
        return !is_object($t) || $t->slug !== 'english';
    }));
}, 20, 3);

/* Meta descriptions for pages that had none, and for the translated team and account-deletion pages. */
add_filter('aioseo_description', function ($desc) {
    if (is_admin()) {
        return $desc;
    }
    if (is_page()) {
        $abz_by_path = [
            'en/our-team' => 'The founder and partners of Abo Elezz Law Firm, the departments behind every case, and how work is reviewed before delivery.',
            'fr/notre-equipe' => 'Le fondateur et les associés du cabinet Abo Elezz, les services qui travaillent sur chaque dossier et la manière dont le travail est révisé avant sa remise.',
            'zh/our-team' => '阿布·埃勒兹律师事务所的创始人与合伙人、处理每个案件的各个部门，以及交付前的工作审核流程。',
            'en/delete-account' => 'How to request deletion of your Inaba app account and data: what is deleted, what is kept and why, and how long it takes.',
            'fr/supprimer-le-compte' => 'Comment demander la suppression de votre compte et de vos données de l’application Inaba : ce qui est supprimé, ce qui est conservé et dans quels délais.',
            'zh/delete-account' => '如何申请删除您在 Inaba 应用中的账户和数据：哪些数据会被删除、哪些会被保留及原因，以及处理时间。',
        ];
        $abz_uri = get_page_uri((int) get_queried_object_id());
        if (isset($abz_by_path[$abz_uri])) {
            return $abz_by_path[$abz_uri];
        }
    }
    if (trim((string) $desc) !== '') {
        return $desc;
    }
    $abz_pages = [
        88 => 'سلة مشترياتك في متجر مؤسسة أبو العز للمحاماة: راجع الخدمات والنماذج المختارة قبل إتمام الطلب.',
        89 => 'إتمام طلبك من متجر مؤسسة أبو العز للمحاماة ودفع قيمته بإحدى وسائل الدفع المتاحة في الصفحة.',
        90 => 'حسابك في مؤسسة أبو العز للمحاماة: الطلبات والتحميلات والعضوية وبيانات الحساب.',
        2027 => 'Your cart at the Abo Elezz Law Firm store: review the services and templates you selected before checkout.',
        2024 => 'Votre panier sur la boutique du cabinet Abo Elezz : vérifiez les services et modèles choisis avant de finaliser la commande.',
        2026 => '您在阿布·埃勒兹律师事务所商店的购物车：结账前请核对所选的服务和模板。',
        1377 => 'Videos from the Abo Elezz Law Firm YouTube channels: short legal explainers and updates.',
    ];
    if (is_page()) {
        $abz_id = (int) get_queried_object_id();
        return $abz_pages[$abz_id] ?? $desc;
    }
    if (is_post_type_archive('abz_service')) {
        return 'خدمات مؤسسة أبو العز للمحاماة: استشارات الشركات، ومراجعة العقود وصياغتها، والزكاة والضرائب، والعمل، والمنازعات والتحكيم، والامتثال التنظيمي.';
    }
    if (is_post_type_archive('abz_sector')) {
        return 'القطاعات التي تخدمها مؤسسة أبو العز للمحاماة: حلول قانونية بحسب قطاع نشاطك والنظام واجب التطبيق.';
    }
    if (is_tax('product_cat')) {
        $abz_t = get_queried_object();
        return $abz_t ? sprintf('%s: خدمات ونماذج قانونية بأسعار معلومة من متجر مؤسسة أبو العز للمحاماة.', $abz_t->name) : $desc;
    }
    if (is_category() || is_tag()) {
        $abz_t = get_queried_object();
        return $abz_t ? sprintf('مقالات وتحليلات قانونية عن «%s» من مدونة مؤسسة أبو العز للمحاماة.', $abz_t->name) : $desc;
    }
    return $desc;
}, 20);

/**
 * abz_team_i18n: translations of the team page, made from the Arabic data on 2026-12-08.
 * Order of each list: English, French, Chinese. The Arabic page stays the original.
 */
function abz_team_i18n(): array
{
    return [
        'members' => [
            'ahmed-abo-elezz' => [
                'name' => ['Ahmed Abo Elezz', 'Ahmed Abo Elezz', '艾哈迈德·阿布·埃勒兹（Ahmed Abo Elezz）'],
                'role' => ['Founder and Chief Executive', 'Fondateur et directeur général', '创始人兼首席执行官'],
                'excerpt' => [
                    'An experienced legal consultant providing comprehensive legal services, with broad experience in commercial law and contract drafting, fluent in Arabic and English.',
                    'Conseiller juridique chevronné qui fournit des services juridiques complets, doté d’une vaste expérience en droit commercial et en rédaction de contrats ; il maîtrise l’arabe et l’anglais.',
                    '资深法律顾问，提供全面的法律服务，在商法和合同起草方面经验丰富，精通阿拉伯语和英语。',
                ],
                'highlights' => [
                    ['A lecturer and former legal consultant to major companies and institutions, including Telecom Egypt, Infinity and the Baheya Foundation for breast cancer treatment.', 'Chargé de cours et ancien conseiller juridique de grandes entreprises et institutions, dont Telecom Egypt, Infinity et la Fondation Baheya pour le traitement du cancer du sein.', '讲师，曾任多家大型企业和机构的法律顾问，包括埃及电信（Telecom Egypt）、Infinity 公司和 Baheya 乳腺癌治疗基金会。'],
                    ['Provides legal services to organisations in the Kingdom of Saudi Arabia.', 'Fournit des services juridiques à des organisations du Royaume d’Arabie saoudite.', '为沙特阿拉伯王国的机构提供法律服务。'],
                    ['PhD researcher in law, holding a master’s degree in law and specialised diplomas.', 'Doctorant en droit, titulaire d’un master en droit et de diplômes spécialisés.', '法学博士研究生，持有法学硕士学位及多个专业文凭。'],
                    ['Has completed courses in law and economics at international universities, including the University of Pennsylvania, the University of London and Lund University.', 'A suivi des formations en droit et en économie auprès d’universités internationales, dont l’Université de Pennsylvanie, l’Université de Londres et l’Université de Lund.', '曾在多所国际大学修读法律与经济课程，包括宾夕法尼亚大学、伦敦大学和隆德大学。'],
                    ['Has completed more than 1,000 legal services of various kinds through online platforms.', 'A réalisé plus de 1 000 prestations juridiques variées via des plateformes en ligne.', '已通过各类在线平台完成 1000 多项不同的法律服务。'],
                ],
                'specialties' => [
                    ['Terms and policies for websites and apps, and service-provider contracts for online platforms', 'Conditions et politiques des sites et applications, et contrats des prestataires de services des plateformes en ligne', '网站和应用程序的条款与政策，以及在线平台服务提供者合同'],
                    ['Employment contracts and hiring agreements', 'Contrats de travail et accords d’embauche', '劳动合同与雇佣协议'],
                    ['Partnership agreements and company formation contracts', 'Contrats d’association et contrats de constitution de sociétés', '合伙合同与公司设立合同'],
                    ['Commercial agency and distribution contracts', 'Contrats d’agence et de distribution commerciale', '商业代理与分销合同'],
                    ['Franchise agreements', 'Contrats de franchise', '特许经营合同'],
                    ['Supply and manufacturing contracts', 'Contrats de fourniture et de fabrication', '供货与制造合同'],
                    ['Sale, purchase, lease and property management contracts', 'Contrats de vente, d’achat, de bail et de gestion immobilière', '买卖、租赁及物业管理合同'],
                    ['Electronic contracts: marketing, app partnerships, design and development, management of platforms and social media accounts', 'Contrats électroniques : marketing, partenariats d’applications, conception et développement, gestion des plateformes et des comptes de réseaux sociaux', '电子合同：营销、应用合作、设计与开发、平台及社交媒体账号管理'],
                    ['Non-disclosure (NDA) and non-compete (NCA) agreements', 'Accords de confidentialité (NDA) et de non-concurrence (NCA)', '保密协议（NDA）与竞业限制协议（NCA）'],
                    ['Memoranda of understanding (MOU)', 'Protocoles d’accord (MOU)', '谅解备忘录（MOU）'],
                    ['Internal company regulations', 'Règlements intérieurs des sociétés', '公司内部规章'],
                    ['Pleadings, memoranda, lawsuits, letters and administrative grievances', 'Écritures, mémoires, actions en justice, courriers et recours administratifs', '诉状、备忘录、起诉书、函件与申诉书'],
                    ['Legal research', 'Recherches juridiques', '法律研究'],
                ],
                'articles' => ['His articles', 'Ses articles', '他的文章'],
            ],
            'nourhan-elbakry' => [
                'name' => ['Nourhan Elbakry', 'Nourhan Elbakry', '努尔汉·巴克里（Nourhan Elbakry）'],
                'role' => ['Founding partner, legal consultant', 'Associée fondatrice, conseillère juridique', '联合创始合伙人，法律顾问'],
                'excerpt' => [
                    'A legal consultant with more than ten years of experience, whose academic background combines public law with economic and financial sciences.',
                    'Conseillère juridique forte de plus de dix ans d’expérience, dont la formation universitaire associe le droit public et les sciences économiques et financières.',
                    '法律顾问，拥有十年以上经验，学术背景兼具公法与经济金融学。',
                ],
                'highlights' => [
                    ['More than ten years of experience in legal practice.', 'Plus de dix ans d’expérience dans la pratique juridique.', '拥有十年以上的法律工作经验。'],
                    ['Holds a master’s degree in law.', 'Titulaire d’un master en droit.', '持有法学硕士学位。'],
                    ['Diploma in public law.', 'Diplôme de droit public.', '公法文凭。'],
                    ['Diploma in economic and financial sciences.', 'Diplôme en sciences économiques et financières.', '经济与金融学文凭。'],
                ],
                'specialties' => [],
                'articles' => ['Her articles', 'Ses articles', '她的文章'],
            ],
        ],
        'departments_note' => [
            'We present the firm’s departments rather than the names of the people who work in them, to protect their privacy and the confidentiality of the work, and because clients communicate through the firm’s official channels.',
            'Nous présentons les services du cabinet et non les noms des personnes qui y travaillent : pour protéger leur vie privée et la confidentialité du travail, et parce que les clients communiquent par les canaux officiels du cabinet.',
            '我们介绍的是机构的各个部门，而不是其中员工的姓名：这是为了保护他们的隐私和工作的保密性，也因为客户是通过机构的官方渠道进行沟通的。',
        ],
        'departments' => [
            'المستشارون القانونيون وشبكة المختصّين' => [['Legal advisers and the specialist network', 'Lawyers and consultants licensed in different jurisdictions; each case is assigned to them according to the applicable law and the sector.'], ['Conseillers juridiques et réseau de spécialistes', 'Des avocats et conseillers agréés dans différentes juridictions, à qui chaque dossier est confié selon le droit applicable et le secteur.'], ['法律顾问与专业人士网络', '在不同司法管辖区持牌的律师和顾问，每个案件根据适用法律和行业分配给他们。']],
            'البحث القانوني والترجمة' => [['Legal research and translation', 'Legal researchers and translators (Arabic/English) who prepare comparative studies and check drafting and references.'], ['Recherche juridique et traduction', 'Des chercheurs et traducteurs juridiques (arabe/anglais) qui préparent les études comparées et vérifient la rédaction et les références.'], ['法律研究与翻译', '法律研究员和法律翻译（阿拉伯语/英语），负责撰写比较研究，并核对措辞和引用。']],
            'خدمة العملاء والتنسيق' => [['Client service and coordination', 'Receives requests, organises appointments and follows up the case with the client until delivery.'], ['Service client et coordination', 'Reçoit les demandes, organise les rendez-vous et suit le dossier avec le client jusqu’à la remise.'], ['客户服务与协调', '负责接收请求、安排预约，并与客户跟进案件直至交付。']],
            'تقنية المعلومات' => [['Information technology', 'Runs the platform, data security and the digital tools used by the team and clients.'], ['Technologies de l’information', 'Gère la plateforme, la sécurité des données et les outils numériques utilisés par l’équipe et les clients.'], ['信息技术', '负责运营平台、数据安全以及团队和客户使用的数字工具。']],
            'التسويق والمحتوى' => [['Marketing and content', 'Manages the firm’s accounts, its knowledge content and communication with followers.'], ['Marketing et contenu', 'Gère les comptes du cabinet, son contenu de connaissance et les échanges avec les abonnés.'], ['市场与内容', '管理机构的账号、知识性内容以及与关注者的沟通。']],
            'الإدارة المالية' => [['Finance', 'Invoicing, payments and settling client and supplier accounts.'], ['Direction financière', 'Facturation, paiements et rapprochement des comptes des clients et des fournisseurs.'], ['财务部', '开具发票、处理付款，以及客户和供应商账目的结算。']],
            'الموارد البشرية والشؤون الإدارية' => [['Human resources and administration', 'Recruiting talent, organising contracts with collaborators and handling team matters.'], ['Ressources humaines et affaires administratives', 'Recrutement des talents, organisation des contrats avec les collaborateurs et gestion des affaires de l’équipe.'], ['人力资源与行政事务', '招募人才、安排与合作者的签约事宜，并处理团队事务。']],
        ],
    ];
}

/* The English, French and Chinese team pages use the same template as the Arabic team page. */
add_filter('template_include', function ($template) {
    if (is_page() && in_array(get_page_uri(get_queried_object_id()), ['en/our-team', 'fr/notre-equipe', 'zh/our-team'], true)) {
        $abz_f = get_theme_file_path('page-team.php');
        if (file_exists($abz_f)) {
            return $abz_f;
        }
    }
    return $template;
}, 98);

/* Cart pages of the English, French and Chinese versions suggest products in the same language. Display only. */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }
    $abz_p = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    $abz_carts = ['en/cart' => 'en', 'fr/panier' => 'fr', 'zh/cart' => 'zh'];
    if (!isset($abz_carts[$abz_p]) || $q->is_main_query()) {
        return;
    }
    $abz_pt = (array) $q->get('post_type');
    if (!in_array('product', $abz_pt, true)) {
        return;
    }
    $abz_mq = (array) $q->get('meta_query');
    $abz_changed = false;
    foreach ($abz_mq as $abz_k => $abz_c) {
        if (is_array($abz_c) && ($abz_c['key'] ?? '') === '_abz_lang' && ($abz_c['compare'] ?? '') === 'NOT EXISTS') {
            $abz_mq[$abz_k] = ['key' => '_abz_lang', 'value' => $abz_carts[$abz_p]];
            $abz_changed = true;
        }
    }
    if ($abz_changed) {
        $q->set('meta_query', $abz_mq);
    }
}, 25);
add_filter('woocommerce_blocks_product_grid_is_cacheable', function ($cacheable) {
    $abz_p = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    return in_array($abz_p, ['en/cart', 'fr/panier', 'zh/cart'], true) ? false : $cacheable;
}, 20);

/* Site search in the English, French and Chinese versions also finds the articles of that language. Display only. */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->is_search()) {
        return;
    }
    $abz_p = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
    if (!preg_match('#^(en|fr|zh)(/|$)#', $abz_p, $abz_m)) {
        return;
    }
    $abz_posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'abz_all_langs' => true, 'meta_query' => [['key' => '_abz_lang', 'value' => $abz_m[1]]]]);
    if (!$abz_posts) {
        return;
    }
    $abz_ids = array_filter(array_map('intval', (array) $q->get('post__in')));
    $q->set('post__in', array_values(array_unique(array_merge($abz_ids, array_map('intval', $abz_posts)))));
    $q->set('post_type', ['page', 'post']);
    $q->set('meta_query', []);
}, 40);

/* The four archives that now redirect (empty foreign-language archives) are left out of the sitemap. Other entries are untouched. */
add_filter('aioseo_sitemap_terms', function ($entries) {
    if (!is_array($entries)) {
        return $entries;
    }
    return array_values(array_filter($entries, function ($abz_e) {
        $abz_loc = (is_array($abz_e) && is_string($abz_e['loc'] ?? null)) ? $abz_e['loc'] : '';
        return !preg_match('#/(product-category/svc-(en|fr|zh)|category/english)/?$#', $abz_loc);
    }));
});
