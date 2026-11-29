<?php
/**
 * Home page. Bilingual: when abz_is_english() is true the same sections render in English
 * (copy from the original English build: src/content/i18n/en.ts and services/sectors/products/faq en fields).
 */
if (!defined('ABSPATH')) {
    exit;
}
$abz_en = function_exists('abz_is_english') && abz_is_english();
$abz_maps = json_decode(<<<'ABZJSON'
{"s":{"corporate-advisory":["Corporate legal advisory","Continuous legal cover for the company’s decisions, structure and governance."],"contract-review":["Contract review and drafting","Reading the contract the way a judge would — before it reaches one."],"zakat-tax":["Zakat and tax","Compliance built on the texts, not on guesswork."],"labour-law":["Employment contracts and workplace policies","A documented employment relationship that protects employer and employee alike."],"disputes-arbitration":["Disputes and arbitration","A realistic assessment of a dispute’s prospects before entering it."],"regulatory-compliance":["Compliance and regulation","Reading the regulatory framework before the regulator reads you."]},"c":{"automotive":["Automotive & Mobility","We serve the whole automotive chain: manufacturer, supplier, importer, agent, distributor, service centre and mobility companies.",10],"construction":["Construction, Engineering & Infrastructure","For contractors, developers, consultants, owners and financiers: from drafting the contract and managing its risk to the claim and the arbitration.",10],"energy":["Oil, Gas & Energy","For oil companies, service providers, contractors, investors and power-plant operators, across the life of the project.",10],"healthcare":["Healthcare & Life Sciences","The whole healthcare business, not malpractice cases alone: hospitals, practitioners, and pharmaceutical and device companies.",9],"real-estate":["Real Estate, Property & Facilities","For developers, investors, owners and asset managers: from due diligence to managing the property and its disputes.",9],"banking-finance":["Banking, Finance & Investment","For banks, financial institutions, funds, investors and fintech companies.",10],"technology":["Technology, Telecom & Cybersecurity","Technology law on one side, cybercrime and digital investigation on the other — working with technical specialists where needed.",10],"art-luxury":["Art, Culture & Luxury Assets","The market for art, antiques and collectibles: transactions, title, provenance and crime — with independent experts for authenticity and valuation.",9],"marketing-creators":["Advertising, Marketing & Creator Economy","For marketing agencies, brands, influencers, talent agencies and advertising platforms.",10],"maritime":["Maritime & Shipping","For shipowners, shippers, port operators and marine service companies.",7],"aviation":["Aviation & Aerospace","For airlines, lessors, airports, maintenance providers and satellite operators.",6],"manufacturing":["Manufacturing & Industrial","For factories, suppliers of machinery and materials, and electronics and chemicals companies.",7],"agriculture-food":["Agriculture & Food","For agricultural producers, food manufacturers, agricultural supply chains and restaurants.",6],"retail":["Retail & Consumer Goods","For retail chains, distributors, franchisors and online stores.",7],"hospitality":["Hospitality & Tourism","For hotels, resorts, restaurants, cafés and tourism companies.",8],"sports-entertainment":["Sports, Entertainment & Media","For clubs, players, agents, and production, publishing and esports companies.",7],"education":["Education & Research","For universities, schools, training centres and digital learning platforms.",6],"insurance":["Insurance & Reinsurance","For insurers, brokers, and policyholders in major claims.",6],"public-sector":["Government Procurement & Public Sector","For government contractors, tender bidders and concession holders.",6],"nonprofit":["Non-Profit Organisations","For associations, foundations, donors and corporate social responsibility programmes.",5],"environment":["Environment, Climate & Sustainability","For industrial facilities, developers and investors in the green and circular economy.",6],"water-utilities":["Water & Utilities","For desalination and treatment projects, utility networks and their operators.",5],"fashion-beauty":["Fashion, Beauty & Luxury Brands","For designers, fashion houses, and cosmetics and fragrance companies.",6],"startups":["Startups, Venture Capital & Innovation","For founders, investors, incubators and accelerators, from incorporation to the funding round.",7],"defense-security":["Defense & Security Industries","For suppliers of security equipment and services and contractors in the sector.",5],"logistics":["Logistics & Supply Chain","For transport, warehousing, distribution and customs clearance companies.",6],"professional-services":["Professional Services & Consulting","For accounting firms, engineering and management consultancies, and recruitment companies.",6]},"p":{"consultation-15":["Legal consultation — 15 minutes","A short consultation for one specific question or an urgent view on a single point."],"consultation-30":["Legal consultation — 30 minutes","A mid-length consultation, enough to discuss a matter and review a short document."],"consultation-45":["Legal consultation — 45 minutes","A detailed consultation for a branching matter or several connected questions."],"consultation-60":["Legal consultation — 60 minutes","A full consultation with document study and a written plan of action."],"contract-drafting":["Contract drafting","A contract drafted from scratch for the nature of the relationship and the applicable law."],"contract-review":["Contract review","A structured review before signature, with a graded risk report."],"legal-memo":["Legal memorandum","A reasoned memorandum on a specific question, supported by the texts and precedents."],"complaint-drafting":["Drafting a complaint or statement of claim","A complaint or statement of claim drafted with its grounds and its prayers."],"corporate-bylaws":["Internal company regulations","Internal regulations and disciplinary rules fit for approval by the competent authorities."],"nda":["Non-disclosure agreement (NDA)","A one-way or mutual confidentiality agreement with a defined scope and term."],"privacy-policy":["Privacy policy","A privacy policy that meets personal data protection requirements."],"terms-of-service":["Terms of use","Terms of use for digital platforms and online stores."],"contract-templates-pack":["Commercial contract template pack","Twelve editable contract templates with a guide explaining the critical clauses in each."],"template-supply":["Template: Supply contract","Recurring supply under purchase orders: delivery and inspection, price and its adjustment, warranty and force majeure."],"template-services":["Template: Services contract","Scope and acceptance of the service, change of scope, intellectual property and limits of liability."],"template-nda":["Template: Non-disclosure agreement (NDA)","A mutual agreement convertible to one-way: the definition of confidential information, its exceptions, term and the effect of breach."],"template-employment":["Template: Employment contract","Role, pay and probation, confidentiality and intellectual property, non-competition and termination."],"template-agency":["Template: Commercial agency contract","Subject and nature of the agency, commission, the trade mark, and termination and compensation."],"template-lease":["Template: Commercial lease","Premises, purpose, term and rent, alterations and subletting, vacating and rescission."],"template-settlement":["Template: Amicable settlement agreement","Subject and obligations of the settlement, effect of delay, mutual waiver and no admission of liability."],"template-consultancy":["Template: Professional consultancy contract","Scope and fees of the engagement, limits of the opinion, conflicts of interest and liability."],"template-partnership":["Template: Partnership agreement","Shares and capital, profit distribution, management, the exit or death of a partner, and liquidation."],"template-distribution":["Template: Distribution contract","The distribution right, prices and minimum purchases, warranty and the effects of termination."],"template-debt":["Template: Acknowledgement of debt and undertaking to pay","The acknowledgement and payment schedule, acceleration, security and jurisdiction."],"template-handover":["Template: Handover and receipt record","What is handed over and its documents, inspection and reservations, latent defects and photographic record."],"zakat-guide-ebook":["Guide to assessing the Zakat base — electronic edition","An applied study of the bases for assessing the Zakat base and objecting to a deemed assessment."],"zakat-guide-print":["Guide to assessing the Zakat base — print edition","The printed edition of the guide, shipped within the Arab Republic of Egypt."],"package-basic":["Essential retainer","Suited to small businesses that need a regular legal point of reference."],"package-business":["Business retainer","For mid-sized businesses with continuous contractual activity."],"package-premium":["Premium retainer","In-house legal counsel for the business at a fixed monthly fee."]},"f":[["How does a consultation work in practice?","You book a slot on the booking page and send your documents in advance. The documents are studied before the session so that the time is spent on the opinion and the options rather than on gathering information, and you then receive a written summary of the opinion and the next steps."],["How long does a contract review take?","The standard turnaround is three business days from receipt of the contract and its supporting documents. Complex contracts, or those running beyond forty pages, need longer, and the period is agreed before work begins."],["Do you handle both Egyptian and Saudi law?","Yes. The services cover matters governed by Egyptian law and those governed by Saudi regulations, with the applicable law identified in each case. Where a matter requires advocacy before a Saudi judicial body, it is coordinated with a lawyer licensed there."],["Are my data and documents confidential?","Professional confidentiality is a legal obligation, not an option. Neither the documents nor the content of the consultation is disclosed to any third party except with your written consent or in performance of a legal obligation. A non-disclosure agreement can be signed before you send documents if you prefer."],["Which payment methods are available?","Bank transfer, InstaPay and mobile wallets are available now, as is PayPal for clients outside Egypt. Card payment through the Paymob gateway will be enabled as soon as the account formalities are complete."],["Can a service be refunded?","Digital products are not refundable once downloaded, by their nature. Services are refundable in full before work begins, and proportionately to what has been done after it begins. The details are on the terms and conditions page."],["How quickly do you reply to messages?","Messages through the website and WhatsApp are answered within one business day under normal circumstances. Flag an urgent matter in the message itself so it is given priority."]],"a":{"individuals":["Individuals","A legal reference at hand all year, with a discount that grows with your tier."],"companies":["Companies","An outside legal department for a known monthly fee."],"lawyers":["Lawyers","Drafting tools, references, collaboration and discounts on professional supplies."],"law-firms":["Law firms","Seats for the firm’s team, outsourcing and cross-border collaboration."],"tourists":["Tourists and visitors","Prepaid legal protection plans for the length of your trip in Egypt."],"team":["Firm partners and team","For the firm’s team and partners — access to paid benefits at no charge."]},"b":{"الأكثر طلباً":"Most requested","تحميل فوري":"Instant download","قريباً":"Coming soon","الأنسب للشركات":"Best for companies","الأشمل":"Most comprehensive"}}
ABZJSON
, true);
if (!function_exists('abz_en_pick')) {
    function abz_en_pick($o, string $f)
    {
        global $abz_en, $abz_maps;
        if (is_object($o) && method_exists($o, 'get_slug')) {
            $slug = $o->get_slug(); $title = $o->get_name(); $exc = $o->get_short_description(); $set = 'p';
        } else {
            $slug = $o->post_name; $title = $o->post_title; $exc = $o->post_excerpt;
            $set = $o->post_type === 'abz_sector' ? 'c' : ($o->post_type === 'abz_service' ? 's' : '');
        }
        if ($abz_en && $set && isset($abz_maps[$set][$slug])) {
            return $abz_maps[$set][$slug][$f === 't' ? 0 : 1];
        }
        return $f === 't' ? $title : $exc;
    }
}
/**
 * الصفحة الرئيسية — واجهة تتفاعل مع حركة المؤشّر واللمس (app.js)، وتبقى
 * ساكنة كاملة لمن فعّل «تقليل الحركة». الأرقام المعروضة حقيقية فقط.
 */
if (!defined('ABSPATH')) {
    exit;
}
get_header();

$sectors = get_posts(['post_type' => 'abz_sector', 'numberposts' => 40, 'orderby' => 'menu_order', 'order' => 'ASC']);
$featured_sectors = array_values(array_filter($sectors, fn($s) => get_post_meta($s->ID, 'abz_featured', true)));
$services = get_posts(['post_type' => 'abz_service', 'numberposts' => 6, 'orderby' => 'menu_order', 'order' => 'ASC']);
$posts = get_posts(['post_type' => 'post', 'numberposts' => 3]);
if ($abz_en) { $posts = []; }
$reviews = array_slice((array) abz_data('firm.reviews', []), 0, 6);
if ($abz_en) { $reviews = []; }
$audiences = abz_data('memberships.audiences', []);
$faqs = abz_data('faqs', []);
if ($abz_en) { $faqs = array_map(fn($f) => ['question' => $f[0], 'answer' => $f[1]], $abz_maps['f']); }
$wa = abz_wa_link((($abz_en ? 'Hello, I would like to ask about your legal services.' : 'السلام عليكم، أودّ الاستفسار عن خدماتكم القانونية.')));
$service_icons = ['building' => 'building', 'file-text' => 'file-text', 'calculator' => 'calculator', 'users' => 'users', 'scale' => 'scale', 'shield-check' => 'shield-check'];
?>

<!-- ── الواجهة التفاعلية ── -->
<section class="abz-interactive relative isolate overflow-hidden bg-navy-950 text-white" data-abz-interactive>
  <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
    <div class="abz-layer abz-layer-2 absolute -top-24 start-[-12%] h-[34rem] w-[34rem] rounded-full bg-forest-600/45 blur-[110px]"></div>
    <div class="abz-layer abz-layer-1 absolute -bottom-40 end-[-10%] h-[30rem] w-[30rem] rounded-full bg-gold-500/25 blur-[120px]"></div>
    <div class="abz-grid absolute inset-0"></div>
    <div class="abz-spotlight absolute inset-0"></div>
  </div>

  <div class="mx-auto w-full max-w-7xl px-5 pb-20 pt-14 sm:px-8 sm:pb-28 sm:pt-20">
    <div class="grid items-center gap-12 lg:grid-cols-[1.1fr_0.9fr]">
      <div>
        <span class="abz-rise mb-6 inline-flex items-center gap-2 rounded-full border border-gold-500/35 bg-navy-900 px-4 py-1.5 text-xs font-bold tracking-wide text-gold-300">
          <span class="abz-pulse h-1.5 w-1.5 rounded-full bg-gold-400" aria-hidden="true"></span>
          <?php echo $abz_en ? 'An international legal platform: a team and a network of specialists in several countries' : 'منصّة قانونية دولية — فريق وشبكة مختصّين في دول متعدّدة'; ?>
        </span>
        <h1 class="abz-rise abz-rise-1 text-[2.1rem] leading-[1.3] sm:text-5xl sm:leading-[1.25] lg:text-[3.4rem]">
          <?php echo $abz_en ? 'Integrated legal solutions' : 'حلول قانونية متكاملة'; ?> <span class="block text-gold-400"><?php echo $abz_en ? 'With a counsel’s precision and a platform’s speed' : 'بدقّة المستشار وسرعة المنصّة'; ?></span>
        </h1>
        <p class="abz-rise abz-rise-2 mt-6 max-w-xl text-[1.05rem] leading-9 text-navy-100"><?php echo $abz_en ? 'Contract drafting and review, litigation and arbitration, corporate and start-up services, employment law and compliance, across 27 sectors. Scope and fees are agreed in writing before work begins, and the deliverable is a written document you can build on.' : 'صياغة ومراجعة العقود، والتقاضي والتحكيم، وخدمات الشركات والشركات الناشئة، وقانون العمل، والامتثال، في 27 قطاعاً. نطاق العمل والأتعاب يُحدَّدان كتابةً قبل البدء، والتسليم مستند مكتوب يمكنك البناء عليه.'; ?></p>
        <div class="abz-rise abz-rise-3 mt-9 flex flex-wrap gap-3">
          <?php echo abz_button(abz_url('booking'), (($abz_en ? 'Book a consultation' : 'احجز موعداً مع مستشار') . ' ') . abz_arrow(), 'gold', 'lg'); ?>
          <?php echo abz_button($wa, abz_icon('message-circle', 'h-4 w-4') . (' ' . ($abz_en ? 'Message us on WhatsApp' : 'تواصل فوري عبر واتساب')), 'whatsapp', 'lg', '', true); ?>
        </div>
        <ul class="abz-rise abz-rise-3 mt-8 flex flex-wrap gap-x-6 gap-y-2.5">
          <?php foreach ([(($abz_en ? 'A written quote before we start' : 'عرض مكتوب قبل البدء')), (($abz_en ? 'Requests received 24/7' : 'استقبال الطلبات 24/7')), (($abz_en ? 'Committed confidentiality' : 'سرّية ملتزمة'))] as $chip) : ?>
            <li class="flex items-center gap-2 text-sm text-navy-100"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-forest-600 text-white"><?php echo abz_icon('check', 'h-3 w-3'); ?></span><?php echo esc_html($chip); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- لوحة تفاعلية: تميل نحو المؤشّر، يتبعها الضوء، وتدور حلقات القطاعات في اتجاه الحركة -->
      <div class="abz-orbit relative mx-auto w-full max-w-[32rem]" data-abz-orbit>
        <div class="abz-orbit-stage relative aspect-square">
          <?php
          $ring_icons = array_map(fn($s) => [(string) get_post_meta($s->ID, 'abz_icon', true), abz_en_pick($s, 't'), get_permalink($s)], array_slice($sectors, 0, 14));
          foreach ([[array_slice($ring_icons, 0, 8), 'abz-orbit-ring', '48%'], [array_slice($ring_icons, 8, 6), 'abz-orbit-ring abz-orbit-ring-2', '36%']] as [$items, $ring_class, $radius]) : ?>
            <ul class="<?php echo esc_attr($ring_class); ?> absolute inset-0" style="--r:<?php echo esc_attr($radius); ?>" aria-hidden="true">
              <?php foreach ($items as $n => [$icon, $label, $href]) : ?>
                <li class="abz-orbit-item" style="--a:<?php echo esc_attr((string) round(360 / max(1, count($items)) * $n)); ?>deg"><span class="abz-orbit-pos"><span class="abz-orbit-chip flex h-11 w-11 items-center justify-center rounded-2xl border border-gold-400/40 bg-navy-900 text-gold-300 shadow-[0_8px_24px_rgba(0,0,0,0.35)]" title="<?php echo esc_attr($label); ?>"><?php echo abz_icon($icon, 'h-5 w-5'); ?></span></span></li>
              <?php endforeach; ?>
            </ul>
          <?php endforeach; ?>
          <div class="absolute inset-[9%] rounded-full border border-gold-400/25"></div>
          <!-- النسر السينمائي: يظهر من الضوء ثم يرفرف ويحوم، وحوله شرر ذهبي وأشعة دوّارة -->
          <div class="abz-eagle absolute inset-[13%]">
            <span class="abz-eagle-rays" aria-hidden="true"></span>
            <span class="abz-eagle-glow" aria-hidden="true"></span>
            <span class="abz-eagle-sparks" aria-hidden="true"><?php for ($i = 0; $i < 14; $i++) : ?><i style="--i:<?php echo (int) $i; ?>"></i><?php endfor; ?></span>
            <div class="abz-eagle-bird" role="img" aria-label="<?php echo $abz_en ? 'A golden eagle spreading its wings, the Abo Elezz Law Firm logo' : 'نسر ذهبي يفرد جناحيه — شعار مؤسسة أبو العز للمحاماة'; ?>">
              <img class="abz-wing abz-wing-l" src="<?php echo esc_url(abz_img('eagle')); ?>" alt="" width="710" height="444" fetchpriority="high" decoding="async">
              <img class="abz-wing abz-wing-r" src="<?php echo esc_url(abz_img('eagle')); ?>" alt="" width="710" height="444" decoding="async">
            </div>
            <p class="abz-eagle-title font-display"><?php echo $abz_en ? 'Abo Elezz Law Firm' : 'مؤسسة أبو العز للمحاماة'; ?></p>
            <p class="abz-eagle-sub" dir="ltr">ABO ELEZZ LAW FIRM</p>
          </div>
        </div>
        <div class="hidden sm:block abz-layer abz-layer-3 abz-float absolute -start-2 top-[6%] rounded-2xl border border-white/15 bg-navy-900/95 px-5 py-3.5 shadow-[0_18px_40px_rgba(0,0,0,0.35)] backdrop-blur">
          <p class="numeric font-display text-2xl font-black text-gold-400" dir="ltr"><span data-count="1000" data-prefix="+">+1000</span></p>
          <p class="mt-0.5 text-xs leading-6 text-navy-100"><?php echo $abz_en ? 'legal services delivered' : 'خدمة قانونية منجزة'; ?></p>
        </div>
        <div class="hidden sm:block abz-layer abz-layer-2 abz-float-slow absolute -end-2 top-[44%] rounded-2xl border border-white/15 bg-navy-900/95 px-5 py-3.5 shadow-[0_18px_40px_rgba(0,0,0,0.35)] backdrop-blur">
          <p class="flex items-center gap-1 text-gold-400" aria-label="<?php echo $abz_en ? 'Five stars' : 'خمس نجوم'; ?>"><?php for ($i = 0; $i < 5; $i++) { echo abz_icon('star', 'h-4 w-4 fill-gold-400'); } ?></p>
          <p class="mt-1 text-xs leading-6 text-navy-100"><?php echo $abz_en ? 'Client ratings' : 'تقييمات عملائنا'; ?></p>
        </div>
        <div class="hidden sm:block abz-layer abz-layer-3 abz-float absolute bottom-[3%] start-[6%] rounded-2xl border border-white/15 bg-navy-900/95 px-5 py-3.5 shadow-[0_18px_40px_rgba(0,0,0,0.35)] backdrop-blur">
          <p class="numeric font-display text-2xl font-black text-gold-400" dir="ltr"><span data-count="<?php echo esc_attr((string) count($sectors)); ?>"><?php echo esc_html((string) count($sectors)); ?></span></p>
          <p class="mt-0.5 text-xs leading-6 text-navy-100"><?php echo $abz_en ? 'sectors served' : 'قطاعاً نخدمه'; ?></p>
        </div>
        <!-- الهاتف: الإحصاءات صفاً أسفل النسر بدل البطاقات العائمة -->
        <ul class="mt-2 grid grid-cols-3 gap-2 text-center sm:hidden">
          <li class="rounded-2xl border border-white/15 bg-navy-900/90 px-2 py-3"><p class="numeric font-display text-xl font-black text-gold-400" dir="ltr">+1000</p><p class="text-[0.7rem] leading-5 text-navy-100"><?php echo $abz_en ? 'services delivered' : 'خدمة منجزة'; ?></p></li>
          <li class="rounded-2xl border border-white/15 bg-navy-900/90 px-2 py-3"><p class="flex justify-center gap-0.5 text-gold-400" aria-label="<?php echo $abz_en ? 'Five stars' : 'خمس نجوم'; ?>"><?php for ($i = 0; $i < 5; $i++) { echo abz_icon('star', 'h-3.5 w-3.5 fill-gold-400'); } ?></p><p class="mt-1 text-[0.7rem] leading-5 text-navy-100"><?php echo $abz_en ? 'Client ratings' : 'تقييمات عملائنا'; ?></p></li>
          <li class="rounded-2xl border border-white/15 bg-navy-900/90 px-2 py-3"><p class="numeric font-display text-xl font-black text-gold-400" dir="ltr"><?php echo esc_html((string) count($sectors)); ?></p><p class="text-[0.7rem] leading-5 text-navy-100"><?php echo $abz_en ? 'sectors served' : 'قطاعاً نخدمه'; ?></p></li>
        </ul>
      </div>
    </div>
  </div>

  <!-- شريط القطاعات -->
  <div class="border-t border-white/10 bg-navy-950">
    <p class="sr-only"><?php echo $abz_en ? 'Sectors we serve' : 'القطاعات التي نخدمها'; ?></p>
    <div class="abz-marquee-wrap overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
      <div class="abz-marquee flex w-max">
        <?php foreach ([false, true] as $duplicate) : ?>
          <ul class="flex shrink-0 items-center gap-2 py-3 pe-2"<?php echo $duplicate ? ' aria-hidden="true"' : ''; ?>>
            <?php foreach ($sectors as $sector) : ?>
              <li><a href="<?php echo esc_url(get_permalink($sector)); ?>"<?php echo $duplicate ? ' tabindex="-1"' : ''; ?> class="inline-flex min-h-[40px] items-center gap-2 whitespace-nowrap rounded-full border border-white/12 px-4 text-sm font-semibold text-navy-100 transition-colors hover:border-gold-400 hover:text-gold-300"><?php echo abz_icon((string) get_post_meta($sector->ID, 'abz_icon', true), 'h-4 w-4 text-gold-400'); ?><?php echo esc_html(abz_en_pick($sector, 't')); ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ── من أين تبدأ ── -->
<section class="py-16 sm:py-24">
  <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading((($abz_en ? 'Where to start' : 'من أين تبدأ')), (($abz_en ? 'Choose what fits your need' : 'اختر ما يناسب حاجتك')), (($abz_en ? 'Five ways into the firm, each taking you straight to what you are looking for.' : 'خمسة مداخل إلى المؤسسة، كلٌّ منها يقودك مباشرةً إلى ما تبحث عنه.'))); ?>
    <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
      <a href="<?php echo esc_url(get_post_type_archive_link('abz_sector') ?: abz_url('sectors')); ?>" data-abz-tilt class="abz-reveal group relative isolate flex min-h-[20rem] flex-col overflow-hidden rounded-3xl bg-forest-900 p-8 text-white md:col-span-2">
        <div aria-hidden="true" class="absolute -bottom-16 -end-16 -z-10 grid grid-cols-4 gap-3 opacity-25 transition-opacity duration-300 group-hover:opacity-40">
          <?php foreach (array_slice($sectors, 0, 16) as $sector) : ?>
            <span class="flex h-16 w-16 items-center justify-center rounded-2xl border border-white/25"><?php echo abz_icon((string) get_post_meta($sector->ID, 'abz_icon', true), 'h-7 w-7'); ?></span>
          <?php endforeach; ?>
        </div>
        <span class="mb-6 flex h-12 w-12 items-center justify-center rounded-2xl bg-gold-500 text-navy-950"><?php echo abz_icon('layout-grid', 'h-6 w-6'); ?></span>
        <h3 class="text-2xl text-white sm:text-[1.75rem]"><?php echo $abz_en ? 'Solutions for your sector' : 'حلول لقطاعك'; ?></h3>
        <p class="mt-3 max-w-md leading-8 text-forest-100"><?php echo $abz_en ? 'Services shaped around your business in' : 'خدمات مصمَّمة على طبيعة نشاطك في'; ?> <?php echo esc_html((string) count($sectors)); ?> <?php echo $abz_en ? 'sectors, from automotive and construction to energy and marketing.' : 'قطاعاً — من السيارات والإنشاءات إلى الطاقة والتسويق.'; ?></p>
        <span class="mt-auto inline-flex items-center gap-2 pt-8 font-bold text-gold-300"><?php echo $abz_en ? 'Browse sectors' : 'تصفّح القطاعات'; ?> <?php echo abz_arrow(); ?></span>
      </a>
      <a href="<?php echo esc_url(abz_url('booking')); ?>" data-abz-tilt class="abz-reveal flex flex-col rounded-3xl bg-navy-900 p-7 text-white">
        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-gold-300"><?php echo abz_icon('calendar-check'); ?></span>
        <h3 class="mt-5 text-xl text-white"><?php echo $abz_en ? 'A consultation by appointment' : 'استشارة بموعد'; ?></h3>
        <p class="mt-2 leading-8 text-navy-100"><?php echo $abz_en ? 'Choose the time and the channel; the session ends with a written opinion.' : 'اختر الموعد ووسيلة التواصل، وتنتهي الجلسة برأي مكتوب.'; ?></p>
        <span class="mt-auto inline-flex items-center gap-2 pt-4 text-sm font-bold text-gold-300"><?php echo $abz_en ? 'Book now' : 'احجز الآن'; ?> <?php echo abz_arrow(); ?></span>
      </a>
      <?php foreach ([
          [abz_shop_url('templates'), 'file-down', (($abz_en ? 'Instant contract templates' : 'نماذج عقود فورية')), (($abz_en ? 'Twelve templates in Word format; the download link arrives on payment.' : 'اثنا عشر نموذجاً بصيغة Word، يصلك رابط التحميل فور الدفع.')), (($abz_en ? 'View templates' : 'عرض النماذج')), 'bg-gold-50 border-gold-500/30'],
          [abz_url('memberships'), 'badge-check', (($abz_en ? 'Monthly and annual memberships' : 'عضويات شهرية وسنوية')), (($abz_en ? 'For individuals, companies, lawyers and law firms. The annual plan costs less.' : 'للأفراد والشركات والمحامين ومكاتب المحاماة، والاشتراك السنوي أوفر.')), (($abz_en ? 'Compare plans' : 'قارن الباقات')), 'bg-white border-sand-200'],
          [abz_url('blog'), 'book-open', (($abz_en ? 'Articles and library' : 'مقالات ومكتبة')), (($abz_en ? 'Analysis documented from its sources, with open official references.' : 'تحليلات موثّقة بمصادرها ومراجع رسمية مفتوحة.')), (($abz_en ? 'Read' : 'اقرأ')), 'bg-forest-50 border-forest-100'],
      ] as [$href, $icon, $title, $body, $cta, $tone]) : ?>
        <a href="<?php echo esc_url($href); ?>" data-abz-tilt class="abz-reveal group flex flex-col rounded-3xl border p-6 hover:shadow-[0_12px_32px_rgba(11,31,58,0.1)] <?php echo esc_attr($tone); ?>">
          <?php echo abz_icon($icon, 'h-6 w-6 text-forest-600'); ?>
          <h3 class="mt-4 text-lg text-navy-900"><?php echo esc_html($title); ?></h3>
          <p class="mt-2 flex-1 text-sm leading-7 text-slate-600"><?php echo esc_html($body); ?></p>
          <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-navy-900 group-hover:text-forest-600"><?php echo esc_html($cta); ?> <?php echo abz_arrow(); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── القطاعات البارزة ── -->
<section class="bg-sand-100 py-16 sm:py-24">
  <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
    <div class="flex flex-wrap items-end justify-between gap-6">
      <?php abz_section_heading((($abz_en ? 'Sectors' : 'القطاعات')), (($abz_en ? 'We understand your business before we read your contract' : 'نفهم نشاطك قبل أن نقرأ عقدك')), (($abz_en ? 'A contract in automotive is not a contract in construction. So we organise our services by sector first, then by practice area.' : 'العقد في قطاع السيارات غير العقد في الإنشاءات. لذلك ننظّم خدماتنا على القطاع أولاً، ثم على مجال الممارسة.')), 'start'); ?>
      <?php echo abz_button(get_post_type_archive_link('abz_sector') ?: abz_url('sectors'), (($abz_en ? 'All sectors' : 'كل القطاعات') . ' ') . abz_arrow(), 'outline', 'sm'); ?>
    </div>
    <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($featured_sectors as $sector) : $count = count(abz_lines($sector->ID, 'abz_services')); ?>
        <a href="<?php echo esc_url(get_permalink($sector)); ?>" class="abz-reveal group flex flex-col overflow-hidden rounded-3xl border border-sand-200 bg-white transition-all duration-300 hover:-translate-y-1 hover:border-gold-500/60 hover:shadow-[0_16px_40px_rgba(13,59,48,0.14)]">
          <?php echo abz_cover(abz_sector_photo($sector->post_name), (string) get_post_meta($sector->ID, 'abz_icon', true), 'aspect-[16/9]'); ?>
          <span class="flex flex-1 flex-col p-5">
            <span class="flex items-baseline justify-between gap-3"><span class="block font-display text-lg font-extrabold text-navy-900"><?php echo esc_html(abz_en_pick($sector, 't')); ?></span><span class="numeric shrink-0 rounded-full bg-forest-50 px-2.5 py-0.5 text-xs font-bold text-forest-600"><?php echo esc_html((string) $count); ?> <?php echo $abz_en ? 'services' : 'خدمة'; ?></span></span>
            <span class="mt-2 line-clamp-2 block flex-1 text-sm leading-7 text-slate-600"><?php echo esc_html(abz_en_pick($sector, 'e')); ?></span>
            <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-navy-900 group-hover:text-gold-600"><?php echo $abz_en ? 'Solutions for this sector' : 'حلول هذا القطاع'; ?> <?php echo abz_arrow('h-3.5 w-3.5'); ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── الخدمات الأساسية ── -->
<section class="py-16 sm:py-24">
  <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading((($abz_en ? 'Practice areas' : 'مجالات العمل')), (($abz_en ? 'Services built on specialisation, not generalities' : 'خدمات مبنيّة على تخصّص لا على تعميم')), (($abz_en ? 'Every service has a defined scope and known deliverables, so you know what you will receive before you start.' : 'كل خدمة لها نطاق محدّد ومخرجات معلومة مسبقاً، حتى تعرف ما ستتسلّمه قبل أن تبدأ.'))); ?>
    <div class="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($services as $i => $service) : $icon = (string) get_post_meta($service->ID, 'abz_icon', true); ?>
        <a href="<?php echo esc_url(get_permalink($service)); ?>" data-abz-tilt class="abz-reveal group flex flex-col overflow-hidden rounded-3xl border border-sand-200 bg-white hover:border-gold-500/60 hover:shadow-[0_16px_40px_rgba(11,31,58,0.14)]">
          <?php echo abz_cover(abz_service_photo($service->post_name), $service_icons[$icon] ?? 'scale'); ?>
          <span class="flex flex-1 flex-col p-6">
            <span class="block font-display text-lg font-extrabold text-navy-900"><?php echo esc_html(abz_en_pick($service, 't')); ?></span>
            <span class="mt-2.5 block flex-1 text-sm leading-8 text-slate-600"><?php echo esc_html(abz_en_pick($service, 'e')); ?></span>
            <span class="mt-5 flex items-center justify-between gap-3"><span class="inline-flex items-center gap-1.5 text-sm font-bold text-navy-900 group-hover:text-gold-600"><?php echo $abz_en ? 'About this service' : 'تفاصيل الخدمة'; ?> <?php echo abz_arrow('h-3.5 w-3.5'); ?></span><span class="rounded-full bg-gold-50 px-3 py-1 text-xs font-bold text-gold-600"><?php echo $abz_en ? 'Request a quote' : 'اطلب عرض سعر'; ?></span></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── كيف نعمل والمنهج ── -->
<section class="relative isolate overflow-hidden bg-forest-900 py-16 text-white sm:py-24">
  <div aria-hidden="true" class="abz-drift pointer-events-none absolute top-0 end-[-6%] -z-10 h-[26rem] w-[26rem] rounded-full bg-forest-600/60 blur-[110px]"></div>
  <div class="mx-auto grid w-full max-w-7xl gap-14 px-5 sm:px-8 lg:grid-cols-2">
    <div>
      <p class="mb-3 text-sm font-bold tracking-[0.18em] text-gold-300"><?php echo $abz_en ? 'How we work' : 'كيف نعمل'; ?></p>
      <h2 class="text-2xl text-white sm:text-3xl lg:text-[2.1rem]"><?php echo $abz_en ? 'Four clear steps from first contact.' : 'أربع خطوات واضحة من أول تواصل'; ?></h2>
      <ol class="relative mt-10 space-y-8 border-s border-white/20 ps-8">
        <?php foreach ([[(($abz_en ? 'Contact and scoping' : 'تواصل وتحديد النطاق')), (($abz_en ? 'You describe the matter, and we identify the documents we need.' : 'تشرح المسألة، ونحدّد ما نحتاجه من مستندات.'))], [(($abz_en ? 'Written proposal' : 'عرض مكتوب')), (($abz_en ? 'Scope, fees and timeline — in writing, before work begins.' : 'نطاق العمل والأتعاب والمدة — كتابةً قبل البدء.'))], [(($abz_en ? 'Analysis and execution' : 'الدراسة والتنفيذ')), (($abz_en ? 'Reviewing the documents and preparing the opinion or document requested.' : 'تحليل المستندات وإعداد الرأي أو المستند المطلوب.'))], [(($abz_en ? 'Delivery and follow-up' : 'التسليم والمتابعة')), (($abz_en ? 'A written document and a discussion session on the next steps.' : 'مستند مكتوب وجلسة مناقشة للخطوات التالية.'))]] as $i => [$title, $body]) : ?>
          <li class="abz-reveal relative">
            <span class="absolute -start-[3.1rem] top-0 flex h-9 w-9 items-center justify-center rounded-full bg-gold-500 font-display text-sm font-black text-navy-950 ring-4 ring-forest-900" aria-hidden="true"><?php echo esc_html((string) ($i + 1)); ?></span>
            <h3 class="text-lg text-white"><?php echo esc_html($title); ?></h3>
            <p class="mt-1.5 leading-8 text-forest-100"><?php echo esc_html($body); ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <p class="mb-3 text-sm font-bold tracking-[0.18em] text-gold-300"><?php echo $abz_en ? 'Method' : 'المنهج'; ?></p>
      <h2 class="text-2xl text-white sm:text-3xl lg:text-[2.1rem]"><?php echo $abz_en ? 'What sets this work apart' : 'ما الذي يميّز العمل هنا'; ?></h2>
      <p class="mt-4 leading-9 text-forest-100"><?php echo $abz_en ? 'The difference is not knowing the texts — the texts are available to everyone. The difference is ordering the priorities and estimating the cost.' : 'الفارق ليس في معرفة النصوص — النصوص متاحة للجميع. الفارق في ترتيب الأولويات وتقدير الكلفة.'; ?></p>
      <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <?php foreach ([[(($abz_en ? 'A written, reasoned opinion' : 'رأي مكتوب ومُسبَّب')), (($abz_en ? 'Every consultation ends in a written document setting out the opinion, its basis and the alternatives — not a verbal answer that is forgotten.' : 'كل استشارة تنتهي بمستند مكتوب يبيّن الرأي وسنده وبدائله، لا بإجابة شفهية تُنسى.'))], [(($abz_en ? 'A cost estimate before starting' : 'تقدير للكلفة قبل البدء')), (($abz_en ? 'Scope, fees and delivery time are agreed in writing before work begins, so there are no surprises on the invoice.' : 'يُحدَّد نطاق العمل والأتعاب ومدة التنفيذ كتابةً قبل الشروع، فلا مفاجآت في الفاتورة.'))], [(($abz_en ? 'An economic reading of the matter' : 'قراءة اقتصادية للمسألة')), (($abz_en ? 'The legally correct solution is not always the financially sounder one. We put cost and time on the scales of the decision.' : 'الحل القانوني الصحيح ليس دائماً الأجدى مالياً. نضع الكلفة والزمن في ميزان القرار.'))], [(($abz_en ? 'Committed confidentiality' : 'سرّية ملتزمة')), (($abz_en ? 'Documents are not circulated outside the firm, and a non-disclosure agreement can be signed before any paper is sent.' : 'المستندات لا تُتداول خارج المؤسسة، ويمكن توقيع اتفاقية عدم إفصاح قبل إرسال أي ورقة.'))]] as [$title, $body]) : ?>
          <div class="abz-reveal rounded-2xl border border-white/15 bg-forest-800 p-5" data-abz-tilt>
            <h3 class="text-base text-white"><?php echo esc_html($title); ?></h3>
            <p class="mt-2 text-sm leading-7 text-forest-100"><?php echo esc_html($body); ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<?php if (function_exists('wc_get_products')) : $products = wc_get_products(['featured' => true, 'limit' => 3, 'status' => 'publish']); ?>
<!-- ── المتجر ── -->
<section class="py-16 sm:py-24">
  <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading((($abz_en ? 'Store' : 'المتجر')), (($abz_en ? 'Services and products at known prices' : 'خدمات ومنتجات بأسعار معلومة')), (($abz_en ? 'See the scope and the price before getting in touch, then order the service or book directly.' : 'اطّلع على النطاق والسعر قبل التواصل، واطلب الخدمة أو احجز موعدك مباشرة.'))); ?>
    <div class="mt-14 grid gap-6 md:grid-cols-3">
      <?php foreach ($products as $product) : ?>
        <a href="<?php echo esc_url($product->get_permalink()); ?>" data-abz-tilt class="abz-reveal group flex flex-col overflow-hidden rounded-3xl border border-sand-200 bg-white hover:border-gold-400/60 hover:shadow-[0_12px_32px_rgba(11,31,58,0.12)]">
          <?php echo abz_cover(abz_product_photo($product->get_id()), 'shopping-bag', 'aspect-[16/9]'); ?>
          <span class="flex flex-1 flex-col p-6">
          <?php $badge = (string) get_post_meta($product->get_id(), '_abz_badge', true); if ($badge) : ?><span class="mb-4 inline-flex w-fit rounded-full border border-gold-500/40 bg-gold-50 px-3 py-1 text-xs font-bold text-gold-600"><?php echo esc_html($abz_en ? ($abz_maps['b'][$badge] ?? $badge) : $badge); ?></span><?php endif; ?>
          <h3 class="mb-2.5 text-lg text-navy-900"><?php echo esc_html(abz_en_pick($product, 't')); ?></h3>
          <div class="mb-6 flex-1 text-sm leading-8 text-slate-600"><?php echo wp_kses_post(abz_en_pick($product, 'e')); ?></div>
          <span class="numeric mb-5 font-display text-2xl font-black text-navy-900"><?php echo wp_kses_post($abz_en ? esc_html((method_exists($product, 'get_variation_price') && (float) $product->get_variation_price('min') !== (float) $product->get_variation_price('max')) ? 'Price range: from ' . number_format((float) $product->get_variation_price('min') / 50) . ' through ' . number_format((float) $product->get_variation_price('max') / 50) . ' USD' : number_format((float) $product->get_price() / 50) . ' USD') : $product->get_price_html()); ?></span>
          <span class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-navy-900 font-bold text-white group-hover:bg-gold-500 group-hover:text-navy-950"><?php echo $abz_en ? 'Order now' : 'اطلب الآن'; ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="mt-10 text-center"><?php echo abz_button(abz_shop_url(), (($abz_en ? 'Browse the full store' : 'تصفّح المتجر بالكامل') . ' ') . abz_arrow(), 'primary'); ?></div>
  </div>
</section>
<?php endif; ?>

<?php if ($reviews) : ?>
<!-- ── آراء العملاء (حقيقية، كما كتبها أصحابها) ── -->
<section class="bg-sand-100 py-16 sm:py-24">
  <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading((($abz_en ? 'Client reviews' : 'آراء العملاء')), (($abz_en ? 'What clients wrote about their experience' : 'ما كتبه العملاء عن تجربتهم')), (($abz_en ? 'Our clients’ experience in their own words.' : 'تجارب عملائنا بكلماتهم.'))); ?>
    <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
      <?php get_template_part('template-parts/reviews', null, ['reviews' => $reviews]); ?>
    </div>
    <div class="mt-10 flex flex-wrap justify-center gap-3">
      <?php echo abz_button(abz_url('clients'), (($abz_en ? 'More client reviews' : 'المزيد من آراء العملاء') . ' ') . abz_arrow(), 'primary'); ?>
      <?php echo abz_button(abz_url('booking'), (($abz_en ? 'Become our next client' : 'كن عميلنا القادم')), 'gold'); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── العضويات ── -->
<section class="py-16 sm:py-24">
  <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading((($abz_en ? 'Memberships' : 'العضويات')), (($abz_en ? 'A membership for each kind of client' : 'عضوية لكل نوع من العملاء')), (($abz_en ? 'Each group has its own plans and benefits, and the annual plan costs less than paying monthly.' : 'كل فئة لها باقاتها ومزاياها، والاشتراك السنوي أوفر من الشهري.'))); ?>
    <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
      <?php $audience_icons = ['user' => 'user', 'building' => 'building', 'scale' => 'scale', 'landmark' => 'landmark', 'badge-check' => 'badge-check', 'plane' => 'plane'];
      foreach ($audiences as $audience) : $team = $audience['key'] === 'team'; ?>
        <a href="<?php echo esc_url(abz_url('memberships') . '#' . $audience['key']); ?>" data-abz-tilt class="abz-reveal group flex flex-col rounded-2xl border p-5 hover:shadow-[0_12px_32px_rgba(11,31,58,0.1)] <?php echo $team ? 'border-navy-900 bg-navy-900 text-white' : 'border-sand-200 bg-white hover:border-gold-500/60'; ?>">
          <span class="flex h-11 w-11 items-center justify-center rounded-xl <?php echo $team ? 'bg-gold-500 text-navy-950' : 'bg-gold-50 text-gold-600'; ?>"><?php echo abz_icon($audience_icons[$audience['icon']] ?? 'user'); ?></span>
          <span class="mt-4 block font-display text-base font-extrabold <?php echo $team ? 'text-white' : 'text-navy-900'; ?>"><?php echo esc_html($abz_en ? ($abz_maps['a'][$audience['key']][0] ?? $audience['name']['ar']) : $audience['name']['ar']); ?></span>
          <span class="mt-2 block flex-1 text-sm leading-7 <?php echo $team ? 'text-navy-100' : 'text-slate-600'; ?>"><?php echo esc_html($abz_en ? ($abz_maps['a'][$audience['key']][1] ?? $audience['tagline']['ar']) : $audience['tagline']['ar']); ?></span>
          <span class="mt-4 text-xs font-bold <?php echo $team ? 'text-gold-300' : 'text-forest-600'; ?>"><?php echo $team ? (($abz_en ? 'By invitation from the firm' : 'بدعوة من المؤسسة')) : esc_html(count($audience['tiers']) . (' ' . ($abz_en ? 'plans' : 'باقات'))); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="mt-10 text-center"><?php echo abz_button(abz_url('memberships'), (($abz_en ? 'All memberships and benefits' : 'كل العضويات والمزايا') . ' ') . abz_arrow(), 'primary'); ?></div>
  </div>
</section>

<?php if ($posts) : ?>
<!-- ── المدونة ── -->
<section class="bg-sand-100 py-16 sm:py-24">
  <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
    <?php abz_section_heading((($abz_en ? 'Insights' : 'المدونة')), (($abz_en ? 'Legal analysis, with its sources cited' : 'تحليلات قانونية موثّقة بمصادرها')), (($abz_en ? 'Original articles that link directly to their official texts and sources.' : 'مقالات أصلية تُحيل إلى نصوصها ومصادرها الرسمية بروابط مباشرة.'))); ?>
    <div class="mt-14 grid gap-6 md:grid-cols-3">
      <?php global $post; foreach ($posts as $post) : setup_postdata($post); get_template_part('template-parts/article-card'); endforeach; wp_reset_postdata(); ?>
    </div>
    <div class="mt-10 text-center"><?php echo abz_button(abz_url('blog'), (($abz_en ? 'All articles' : 'كل المقالات')), 'outline'); ?></div>
  </div>
</section>
<?php endif; ?>

<?php if ($faqs) : ?>
<!-- ── الأسئلة الشائعة ── -->
<section class="py-16 sm:py-24">
  <div class="mx-auto w-full max-w-3xl px-5 sm:px-8">
    <?php abz_section_heading((($abz_en ? 'FAQ' : 'أسئلة شائعة')), (($abz_en ? 'What most clients ask about' : 'ما يسأل عنه معظم العملاء'))); ?>
    <div class="mt-12 space-y-3">
      <?php foreach ($faqs as $faq) : ?>
        <details class="group rounded-2xl border border-sand-200 bg-white px-6 py-5 transition-colors open:border-gold-400/60">
          <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-navy-900 [&::-webkit-details-marker]:hidden"><?php echo esc_html($faq['question']); ?><span class="shrink-0 text-xl text-gold-600 transition-transform group-open:rotate-45" aria-hidden="true">+</span></summary>
          <p class="mt-4 text-[0.95rem] leading-8 text-slate-600"><?php echo esc_html($faq['answer']); ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php get_template_part('template-parts/cta-band'); ?>
<?php get_footer(); ?>
