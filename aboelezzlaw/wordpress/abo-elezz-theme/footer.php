<?php
if (!defined('ABSPATH')) {
    exit;
}
$abz_en = function_exists('abz_is_english') && abz_is_english();
$abz_u = function ($slug) use ($abz_en) { if ($abz_en) { $m = ['about' => 'about-us', 'memberships' => 'membership-plans', 'contact' => 'get-in-touch', 'privacy' => 'privacy-policy', 'terms' => 'terms-of-use', 'videos' => 'videos', 'booking' => 'book-a-consultation']; if (isset($m[$slug])) { return home_url('/en/' . $m[$slug] . '/'); } } return abz_url($slug); };
$phone = (string) abz_setting('phone', '01157844664');
$phone2 = (string) abz_setting('phone2', '');
$landline = (string) abz_setting('landline', '');
$email = (string) abz_setting('email', '');
$alt_email = (string) abz_setting('alt_email', '');
$address = (string) abz_setting('address', '');
$map = (string) abz_setting('map_url', '');
$hours = (string) abz_setting('hours', '');
$services = get_posts(['post_type' => 'abz_service', 'numberposts' => 6, 'orderby' => 'menu_order', 'order' => 'ASC']);
$heading = 'mb-4 font-display text-base font-extrabold text-white';
$item = 'inline-flex min-h-[36px] items-center text-sm text-navy-100 transition-colors hover:text-gold-300';
?>
</main>

<!-- النشرة البريدية -->
<section class="border-t border-white/10 bg-navy-900 text-white">
  <div class="mx-auto grid max-w-7xl items-center gap-6 px-5 py-10 sm:px-8 lg:grid-cols-[1fr_1.1fr]">
    <div>
      <p class="text-sm font-bold tracking-[0.18em] text-gold-300"><?php echo $abz_en ? 'NEWSLETTER' : 'النشرة البريدية'; ?></p>
      <h2 class="mt-2 text-xl text-white sm:text-2xl"><?php echo $abz_en ? 'Selected legislative updates and analysis in your inbox' : 'تحديثات تشريعية وتحليلات مختارة في بريدك'; ?></h2>
    </div>
    <div><?php echo do_shortcode('[abz_newsletter variant="dark"]'); ?></div>
  </div>
</section>

<footer class="bg-navy-950 text-navy-100">
  <div class="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:px-8 md:grid-cols-2 lg:grid-cols-[1.3fr_0.8fr_0.9fr_1.2fr]">
    <div>
      <a href="<?php echo esc_url(home_url('/')); ?>" class="flex items-center gap-3">
        <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/logo-256.png'); ?>" alt="شعار مؤسسة أبو العز للمحاماة والاستشارات القانونية" width="56" height="50" loading="lazy" class="h-14 w-14 object-contain">
        <span class="leading-tight">
          <span class="block font-display text-lg font-black text-white"><?php echo $abz_en ? 'Abo Elezz Law Firm' : 'مؤسسة أبو العز'; ?></span>
          <span class="block text-xs font-semibold text-navy-100"><?php echo $abz_en ? 'Specialist legal services, delivered remotely' : 'للمحاماة والاستشارات القانونية'; ?></span>
        </span>
      </a>
      <p class="mt-5 max-w-sm text-sm leading-8"><?php echo $abz_en ? 'An international legal platform: a team and a network of specialists, with services worldwide, in person and online. Scope of work and fees are set in writing before we start.' : 'منصّة قانونية دولية: فريق وشبكة مختصّين وخدمات في جميع أنحاء العالم، حضورياً وعن بُعد. نطاق العمل والأتعاب يُحدَّدان كتابةً قبل البدء.'; ?></p>
      <p class="mb-3 mt-6 text-sm font-bold text-white"><?php echo $abz_en ? 'Follow us' : 'تابعنا'; ?></p>
      <?php abz_social_icons('dark'); ?>
    </div>

    <div>
      <h2 class="<?php echo $heading; ?>"><?php echo $abz_en ? 'The Firm' : 'المؤسسة'; ?></h2>
      <ul class="grid">
        <?php
        $abz_firm_links = $abz_en
            ? [['About the firm', 'about'], ['Mission and values', 'mission-values'], ['Our team', 'team'], ['Our clients', 'clients'], ['Join the network', 'careers'], ['Memberships', 'memberships'], ['Blog', 'blog'], ['Legal library', 'library'], ['Videos', 'videos'], ['Book a consultation', 'booking'], ['Contact us', 'contact']]
            : [['عن المؤسسة', 'about'], ['رسالتنا وقيمنا', 'mission-values'], ['فريقنا', 'team'], ['عملاؤنا', 'clients'], ['الانضمام إلى الشبكة', 'careers'], ['لمكاتب المحاماة', 'law-firms'], ['العضويات', 'memberships'], ['أنشئ حسابك', 'register'], ['ادعم المنصّة', 'support'], ['ألعاب وألغاز', 'games'], ['المدونة', 'blog'], ['المكتبة القانونية', 'library'], ['حجز استشارة', 'booking'], ['اتصل بنا', 'contact']];
        foreach ($abz_firm_links as [$label, $slug]) : ?>
          <li><a class="<?php echo $item; ?>" href="<?php echo esc_url($abz_u($slug)); ?>"><?php echo esc_html($label); ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div>
      <h2 class="<?php echo $heading; ?>"><?php echo $abz_en ? 'Services' : 'الخدمات'; ?></h2>
      <ul class="grid">
        <?php foreach ($abz_en ? [] : $services as $service) : ?>
          <li><a class="<?php echo $item; ?>" href="<?php echo esc_url(get_permalink($service)); ?>"><?php echo esc_html($service->post_title); ?></a></li>
        <?php endforeach; ?>
        <li><a class="<?php echo $item; ?>" href="<?php echo esc_url(get_post_type_archive_link('abz_sector') ?: abz_url('sectors')); ?>"><?php echo $abz_en ? 'Sectors' : 'القطاعات'; ?></a></li>
        <li><a class="<?php echo $item; ?>" href="<?php echo esc_url(abz_url('practice-areas')); ?>"><?php echo $abz_en ? 'Practice areas' : 'مجالات الممارسة'; ?></a></li>
        <li><a class="<?php echo $item; ?>" href="<?php echo esc_url(abz_shop_url()); ?>"><?php echo $abz_en ? 'Store' : 'المتجر'; ?></a></li>
        <li><a class="<?php echo $item; ?>" href="<?php echo esc_url(abz_url('marketplace')); ?>"><?php echo $abz_en ? 'Lawyers\' marketplace' : 'سوق مستلزمات المحامين'; ?></a></li>
      </ul>
    </div>

    <div>
      <h2 class="<?php echo $heading; ?>"><?php echo $abz_en ? 'Get in touch' : 'للتواصل'; ?></h2>
      <ul class="grid gap-3 text-sm">
        <?php if ($address) : ?>
          <li class="flex gap-2.5"><?php echo abz_icon('map-pin', 'mt-1 h-4 w-4 shrink-0 text-gold-400'); ?><span><span class="block text-xs font-bold text-gold-300"><?php echo $abz_en ? 'Address' : 'العنوان'; ?></span><?php echo esc_html($abz_en ? 'Second District, Eighth Neighborhood, 6th of October City, Giza, Egypt' : $address); ?><?php if ($map) : ?><br><a class="font-bold text-gold-300 underline underline-offset-4" href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener"><?php echo $abz_en ? 'View on map' : 'عرض على الخريطة'; ?></a><?php endif; ?><br><span class="text-navy-100/80"><?php echo $abz_en ? 'Services available remotely worldwide' : 'وخدماتنا متاحة عن بُعد في جميع أنحاء العالم'; ?></span></span></li>
        <?php endif; ?>
        <li class="flex items-center gap-2.5"><?php echo abz_icon('message-circle', 'h-4 w-4 shrink-0 text-gold-400'); ?><span class="grid gap-1"><?php echo abz_phone_link($phone, 'block hover:text-gold-300'); ?><?php if ($phone2) : ?><?php echo abz_phone_link($phone2, 'block hover:text-gold-300'); ?><?php endif; ?></span></li>
        <?php if ($landline) : ?><li class="flex items-center gap-2.5"><?php echo abz_icon('phone', 'h-4 w-4 shrink-0 text-gold-400'); ?><?php echo abz_phone_link($landline, 'hover:text-gold-300'); ?></li><?php endif; ?>
        <?php foreach (array_filter([$email, $alt_email]) as $address_email) : ?>
          <li class="flex items-center gap-2.5"><?php echo abz_icon('mail', 'h-4 w-4 shrink-0 text-gold-400'); ?><a dir="ltr" class="hover:text-gold-300" href="mailto:<?php echo esc_attr($address_email); ?>"><?php echo esc_html($address_email); ?></a></li>
        <?php endforeach; ?>
        <?php if ($hours) : ?><li class="flex gap-2.5"><?php echo abz_icon('clock', 'mt-1 h-4 w-4 shrink-0 text-gold-400'); ?><span><?php echo esc_html($abz_en ? 'Requests received around the clock; replies within one working day' : $hours); ?></span></li><?php endif; ?>
      </ul>
      <div class="mt-5"><?php echo abz_button(abz_wa_link($abz_en ? 'Hello, I would like to ask about your legal services.' : 'السلام عليكم، أودّ الاستفسار عن خدماتكم القانونية.'), abz_icon('message-circle', 'h-4 w-4') . ($abz_en ? ' Message us on WhatsApp' : ' راسلنا على واتساب'), 'whatsapp', 'sm', '', true); ?></div>
    </div>
  </div>

  <div class="border-t border-white/10">
    <div class="mx-auto max-w-7xl px-5 py-6 text-xs leading-7 sm:px-8">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p>© <span class="numeric"><?php echo esc_html(wp_date('Y')); ?></span> <?php echo $abz_en ? 'Abo Elezz Law Firm. All rights reserved.' : esc_html(abz_data('site.copyright', 'جميع الحقوق محفوظة لمؤسسة أبو العز للمحاماة والاستشارات القانونية')); ?></p>
        <ul class="flex flex-wrap gap-4">
          <li><a class="hover:text-gold-300" href="<?php echo esc_url($abz_u('privacy')); ?>"><?php echo $abz_en ? 'Privacy policy' : 'سياسة الخصوصية'; ?></a></li>
          <li><a class="hover:text-gold-300" href="<?php echo esc_url($abz_u('terms')); ?>"><?php echo $abz_en ? 'Terms and conditions' : 'الشروط والأحكام'; ?></a></li>
        </ul>
      </div>
      <p class="mt-3 text-navy-100/80"><?php echo $abz_en ? 'Disclaimer: the content published on this website, including the articles and the legal library, is of a general informational nature, is not legal advice on a specific matter, and creates no professional relationship between the visitor and the firm.' : 'إخلاء مسؤولية: المحتوى المنشور على هذا الموقع، بما فيه المقالات والمكتبة القانونية، ذو طبيعة تعريفية عامة، ولا يُعدّ استشارة قانونية في واقعة بعينها، ولا تنشأ به علاقة مهنية بين الزائر والمؤسسة.'; ?></p>
    </div>
  </div>
</footer>

<a href="<?php echo esc_url(abz_wa_link($abz_en ? 'Hello, I would like to ask about your legal services.' : 'السلام عليكم، أودّ الاستفسار عن خدماتكم القانونية.')); ?>" target="_blank" rel="noopener" class="fixed bottom-5 end-5 z-40 inline-flex h-14 w-14 items-center justify-center rounded-full bg-whatsapp-600 text-white shadow-[0_10px_30px_rgba(16,127,114,0.45)] transition-transform hover:scale-105" aria-label="تواصل عبر واتساب"><?php echo abz_icon('message-circle', 'h-7 w-7'); ?></a>
<a href="#main" data-abz-top class="fixed bottom-5 start-5 z-40 hidden h-11 w-11 items-center justify-center rounded-full border border-sand-200 bg-white text-navy-900 shadow-lg hover:border-gold-500" aria-label="العودة إلى الأعلى"><?php echo abz_icon('chevron-up'); ?></a>
<?php $abz_sup_en = function_exists('abz_is_english') && abz_is_english(); if (!is_page('support')) : $abz_sup_label = $abz_sup_en ? 'Support the platform' : 'ادعم المنصّة'; ?>
<style>
.abz-sup{position:fixed;inset-inline-end:20px;bottom:88px;z-index:39;display:inline-flex;align-items:center;gap:7px;height:42px;padding:0 15px 0 13px;border-radius:999px;background:#c9a24a;color:#0b1f3a;font-weight:800;font-size:.85rem;line-height:1;text-decoration:none;white-space:nowrap;box-shadow:0 8px 22px rgba(11,31,58,.28);transition:transform .2s,background .2s}
.abz-sup:hover{background:#d9b45a;transform:translateY(-2px)}
.abz-sup svg{width:17px;height:17px;flex-shrink:0;color:#b3261e}
body.woocommerce-cart .abz-sup,body.woocommerce-checkout .abz-sup,body.woocommerce-account .abz-sup,body.page-template-page-support .abz-sup{display:none}
@media(max-width:639px){.abz-sup{inset-inline-end:84px;bottom:28px;height:38px;font-size:.76rem;padding:0 11px 0 9px;gap:5px}.abz-sup svg{width:15px;height:15px}}
@media print{.abz-sup{display:none}}
</style>
<a class="abz-sup" href="<?php echo esc_url(abz_url('support')); ?>" aria-label="<?php echo esc_attr($abz_sup_label); ?>"<?php if ($abz_sup_en) : ?> lang="en" dir="ltr"<?php endif; ?>><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21s-7-4.4-9.5-9A5.5 5.5 0 0 1 12 6.3 5.5 5.5 0 0 1 21.5 12C19 16.6 12 21 12 21z"/></svg><span><?php echo esc_html($abz_sup_label); ?></span></a>
<?php endif; ?>
<?php if (is_page('games')) : ?><script id="abz-nav-anchors">(function(){var m={quiz:0,scramble:1,match:2};function go(){var k=location.hash.slice(1);if(!(k in m))return;var bt=document.querySelectorAll('.abz-game-tab')[m[k]];if(bt){bt.click();var g=document.querySelector('main section:nth-of-type(2)')||bt;setTimeout(function(){bt.scrollIntoView({block:'center'});},150);}}window.addEventListener('hashchange',go);[300,900,1800,3200].forEach(function(t){setTimeout(go,t)});})();</script><script id="abz-fun-games">(function(){
var tabs=document.querySelectorAll('.abz-game-tab');if(!tabs.length)return;
var row=tabs[0].parentElement;
var origPanels=[].slice.call(document.querySelectorAll('[data-game]'));
var card=origPanels[0].parentElement;var host=row.parentElement.parentElement;
var mine=document.createElement('div');mine.id='abz-fun';mine.style.cssText='display:none;max-width:760px;margin:16px auto 0;padding:16px;border:1px solid #d9c9a0;border-radius:16px;background:#fff;direction:rtl';
host.appendChild(mine);
var mk=function(label,key){var b=document.createElement('button');b.type='button';b.setAttribute('role','tab');b.setAttribute('aria-selected','false');b.dataset.funTab=key;b.className=tabs[0].className;b.textContent=label;row.appendChild(b);return b;};
var tD=mk('🦖 اركض واقفز','dino'),tS=mk('🔍 اكتشف الاختلافات','spot'),tC=mk('🧺 اصطد الأدلة','catch'),tK=mk('🏗️ ابنِ برج الملفات','stack');
var funTabs=[tD,tS,tC,tK],cur='';
function stopDino(){if(window.__abzStop)window.__abzStop();}
function showMine(k){cur=k;card.style.display='none';tabs.forEach(function(t){t.setAttribute('aria-selected','false');});funTabs.forEach(function(t){t.setAttribute('aria-selected',String(t.dataset.funTab===k));});mine.style.display='block';stopDino();mine.innerHTML='';({dino:dino,spot:spot,catch:catchg,stack:stackg})[k]();}
function showOrig(){cur='';stopDino();mine.style.display='none';funTabs.forEach(function(t){t.setAttribute('aria-selected','false');});card.style.display='';}
funTabs.forEach(function(t){t.addEventListener('click',function(){showMine(t.dataset.funTab);});});
tabs.forEach(function(t){t.addEventListener('click',showOrig);});
function title(t,s){return '<h3 style="font-size:1.25rem;font-weight:800;color:#10233f;margin:0 0 4px">'+t+'</h3><p style="margin:0 0 10px;color:#445;font-size:.95rem">'+s+'</p>';}
function dino(){
mine.innerHTML=title('اركض واقفز','اضغط المسافة أو المس الشاشة للقفز فوق الملفات. تسلية فقط.')+'<canvas id="abz-dino" width="600" height="180" style="width:100%;border:2px solid #10233f;border-radius:12px;background:#faf6ea;touch-action:manipulation;display:block"></canvas><div id="abz-dino-s" style="margin-top:8px;font-weight:800;color:#10233f">النقاط: 0</div>';
var c=document.getElementById('abz-dino'),x=c.getContext('2d'),sc=document.getElementById('abz-dino-s');
var G=150,y=G,vy=0,obs=[],t=0,score=0,over=false,speed=5,raf=0,run=true,started=false;
function jump(){if(!run)return;if(over){reset();return;}started=true;if(y>=G){vy=-12.5;}}
function reset(){y=G;vy=0;obs=[];t=0;score=0;over=false;speed=5;}
function key(e){if(cur!=='dino')return;if(e.code==='Space'||e.code==='ArrowUp'){e.preventDefault();jump();}}
document.addEventListener('keydown',key);
c.addEventListener('pointerdown',function(e){e.preventDefault();jump();});
function draw(){x.clearRect(0,0,600,180);x.fillStyle='#10233f';x.fillRect(0,G+2,600,3);
x.font='34px serif';x.textBaseline='bottom';x.fillText('👨‍⚖️',40,y+4);
obs.forEach(function(o){x.font='30px serif';x.fillText(o.e,o.x,G+4);});
if(!started&&!over){x.font='bold 18px sans-serif';x.fillStyle='#10233f';x.fillText('المس أو اضغط المسافة للبدء',180,80);}
if(over){x.font='bold 22px sans-serif';x.fillStyle='#a22';x.fillText('انتهت اللعبة، المس للإعادة',170,80);}}
function step(){if(!run)return;if(started&&!over){t++;vy+=0.7;y+=vy;if(y>G){y=G;vy=0;}
if(t%Math.max(45,95-Math.floor(score/80)*6)===0)obs.push({x:620,e:['📁','📜','⏰'][Math.floor(Math.random()*3)]});
obs.forEach(function(o){o.x-=speed;});obs=obs.filter(function(o){return o.x>-40;});
score++;speed=5+Math.min(5,score/300);sc.textContent='النقاط: '+Math.floor(score/5);
obs.forEach(function(o){if(o.x<66&&o.x>32&&y>G-26){over=true;window.__abzDinoOver=true;}});}
draw();raf=requestAnimationFrame(step);}
window.__abzStop=function(){run=false;cancelAnimationFrame(raf);document.removeEventListener('keydown',key);window.__abzStop=null;};
window.__abzDino={jump:jump,state:function(){return {y:y,over:over,started:started,score:score,obs:obs.length};}};
step();}
function scene(v){var s='<rect width="300" height="200" fill="#f3ead2"/><rect y="150" width="300" height="50" fill="#a67c52"/>';
s+='<rect x="20" y="25" width="60" height="70" fill="'+(v?'#9ad0ee':'#6fb1d6')+'" stroke="#10233f" stroke-width="3"/><line x1="50" y1="25" x2="50" y2="95" stroke="#10233f" stroke-width="2"/>';
s+='<circle cx="150" cy="40" r="20" fill="#fff" stroke="#10233f" stroke-width="3"/><line x1="150" y1="40" x2="150" y2="27" stroke="#10233f" stroke-width="3"/><line x1="150" y1="40" x2="'+(v?'138':'162')+'" y2="'+(v?'46':'40')+'" stroke="#10233f" stroke-width="3"/>';
s+='<rect x="100" y="110" width="100" height="45" fill="#6b4423"/>';
s+='<line x1="250" y1="60" x2="250" y2="120" stroke="#10233f" stroke-width="4"/><line x1="225" y1="68" x2="275" y2="68" stroke="#10233f" stroke-width="4"/><path d="M225 68 L215 90 L235 90 Z" fill="#c9a13b"/>'+(v?'':'<path d="M275 68 L265 90 L285 90 Z" fill="#c9a13b"/>');
s+='<rect x="108" y="95" width="14" height="15" fill="'+(v?'#2a9d8f':'#b3412f')+'"/><rect x="123" y="98" width="12" height="12" fill="#c9a13b"/>';
s+=v?'':'<rect x="270" y="125" width="14" height="25" fill="#5a3a1f"/><circle cx="277" cy="118" r="12" fill="#3a9a4a"/>';
s+='<rect x="40" y="165" width="50" height="14" rx="3" fill="'+(v?'#10233f':'#10233f')+'"/>'+(v?'':'<circle cx="65" cy="160" r="5" fill="#c33"/>');
return s;}
function catchg(){
mine.innerHTML=title('اصطد الأدلة','حرّك الميزان بإصبعك أو الماوس أو الأسهم لالتقاط الأدلة 📜 (+١) والميزان ⚖️ (+٣). تجنّب المخالفات ⛔. لديك ٣ قلوب.')+'<canvas id="abz-ct" width="420" height="520" style="width:100%;max-width:420px;margin:0 auto;border:2px solid #10233f;border-radius:12px;background:linear-gradient(#faf6ea,#efe3c2);touch-action:none;display:block"></canvas><div id="abz-ct-s" style="margin-top:8px;font-weight:800;color:#10233f;text-align:center">النقاط: 0 · ❤❤❤</div>';
var c=document.getElementById('abz-ct'),x=c.getContext('2d'),sc=document.getElementById('abz-ct-s');
var px=210,tx=210,items=[],t=0,score=0,lives=3,over=false,started=false,run=true,raf=0,keys={};
function reset(){px=tx=210;items=[];t=0;score=0;lives=3;over=false;}
function setX(e){var r=c.getBoundingClientRect();tx=Math.max(35,Math.min(385,(e.clientX-r.left)*420/r.width));}
c.addEventListener('pointermove',function(e){setX(e);});
c.addEventListener('pointerdown',function(e){e.preventDefault();setX(e);if(over){reset();}started=true;});
function kd(e){if(cur!=='catch')return;if(e.code==='ArrowLeft'||e.code==='ArrowRight'){e.preventDefault();keys[e.code]=1;started=true;if(over)reset();}}
function ku(e){delete keys[e.code];}
document.addEventListener('keydown',kd);document.addEventListener('keyup',ku);
function step(){if(!run)return;
if(started&&!over){t++;if(keys.ArrowLeft)tx-=7;if(keys.ArrowRight)tx+=7;tx=Math.max(35,Math.min(385,tx));px+=(tx-px)*0.35;
var rate=Math.max(22,50-Math.floor(score/6)*3);if(t%rate===0){var k=Math.random();items.push({x:30+Math.random()*360,y:-20,e:k<0.18?'⛔':(k<0.3?'⚖️':'📜'),v:2.6+Math.min(4,score/25)});}
items.forEach(function(o){o.y+=o.v;});
items=items.filter(function(o){if(o.y>470&&o.y<505&&Math.abs(o.x-px)<48){if(o.e==='⛔'){lives--;if(lives<=0)over=true;}else score+=o.e==='⚖️'?3:1;return false;}return o.y<540;});
sc.textContent='النقاط: '+score+' · '+(lives>0?new Array(lives+1).join('❤'):'—');}
x.clearRect(0,0,420,520);x.textBaseline='middle';x.textAlign='center';
items.forEach(function(o){x.font='32px serif';x.fillText(o.e,o.x,o.y);});
x.font='46px serif';x.fillText('🧺',px,490);x.fillStyle='#10233f';x.font='bold 14px sans-serif';
if(!started){x.font='bold 18px sans-serif';x.fillText('المس أو حرّك للبدء',210,250);}
if(over){x.font='bold 22px sans-serif';x.fillStyle='#b91c1c';x.fillText('انتهت اللعبة · '+score+' نقطة',210,230);x.font='bold 16px sans-serif';x.fillText('المس للإعادة',210,265);}
raf=requestAnimationFrame(step);}
window.__abzStop=function(){run=false;cancelAnimationFrame(raf);document.removeEventListener('keydown',kd);document.removeEventListener('keyup',ku);window.__abzStop=null;};
window.__abzCatch={state:function(){return {px:px,score:score,lives:lives,over:over,started:started,items:items.length};},drop:function(e,xx){items.push({x:xx,y:440,e:e,v:3});},move:function(xx){tx=xx;started=true;}};
step();}
function stackg(){
mine.innerHTML=title('ابنِ برج الملفات','المس أو اضغط المسافة لإسقاط الملف فوق الذي تحته. كل جزء يزيد عن حافة الملف السابق يُقصّ. ابنِ أعلى برج ممكن.')+'<canvas id="abz-st" width="400" height="520" style="width:100%;max-width:400px;margin:0 auto;border:2px solid #10233f;border-radius:12px;background:linear-gradient(#10233f,#1d4a63);touch-action:manipulation;display:block"></canvas><div id="abz-st-s" style="margin-top:8px;font-weight:800;color:#10233f;text-align:center">الطوابق: 0</div>';
var c=document.getElementById('abz-st'),x=c.getContext('2d'),sc=document.getElementById('abz-st-s');
var BH=26,stack,cx,cw,dir,speed,over,started,run=true,raf=0,cam=0,camT=0;
function reset(){stack=[{x:120,w:160}];cx=0;cw=160;dir=1;speed=2.6;over=false;cam=0;camT=0;}
reset();
function drop(){if(!run)return;if(over){reset();return;}started=true;var top=stack[stack.length-1];var l=Math.max(cx,top.x),r=Math.min(cx+cw,top.x+top.w);if(r-l<=2){over=true;return;}
if(Math.abs(cx-top.x)<5){l=top.x;r=top.x+top.w;}stack.push({x:l,w:r-l});cw=r-l;speed=Math.min(7,2.6+stack.length*0.12);cx=dir>0?0:400-cw;camT=Math.max(0,(stack.length-9)*BH);}
function key(e){if(cur!=='stack')return;if(e.code==='Space'||e.code==='ArrowDown'){e.preventDefault();drop();}}
document.addEventListener('keydown',key);c.addEventListener('pointerdown',function(e){e.preventDefault();drop();});
var cols=['#c9a13b','#e8d28a','#f3ead2','#9ad0ee'];
function step(){if(!run)return;
if(started&&!over){cx+=dir*speed;if(cx+cw>400){cx=400-cw;dir=-1;}if(cx<0){cx=0;dir=1;}}
cam+=(camT-cam)*0.12;
x.clearRect(0,0,400,520);
stack.forEach(function(b,i){var y=520-(i+1)*BH+cam;x.fillStyle=cols[i%4];x.fillRect(b.x,y,b.w,BH-2);x.fillStyle='rgba(16,35,63,.55)';x.font='bold 13px sans-serif';x.textAlign='center';x.textBaseline='middle';if(b.w>34)x.fillText('📁 §'+(i+1),b.x+b.w/2,y+BH/2-1);});
if(!over){var y2=520-(stack.length+1)*BH+cam;x.fillStyle='#ffffff';x.fillRect(cx,y2,cw,BH-2);}
sc.textContent='الطوابق: '+(stack.length-1);
if(!started){x.fillStyle='#fff';x.font='bold 18px sans-serif';x.textAlign='center';x.fillText('المس للإسقاط',200,120);}
if(over){x.fillStyle='#fff';x.font='bold 22px sans-serif';x.textAlign='center';x.fillText('سقط البرج! '+(stack.length-1)+' طابق',200,150);x.font='bold 16px sans-serif';x.fillText('المس للإعادة',200,185);}
raf=requestAnimationFrame(step);}
window.__abzStop=function(){run=false;cancelAnimationFrame(raf);document.removeEventListener('keydown',key);window.__abzStop=null;};
window.__abzStack={state:function(){return {floors:stack.length-1,over:over,cx:cx,cw:cw,topx:stack[stack.length-1].x,topw:stack[stack.length-1].w,started:started};},drop:drop,setcx:function(v){cx=v;}};
step();}
function spot(){
var U='/wp-content/uploads/2026/11/';
var R=[
{src:U+'egypt-personal-data-protection-1.jpg',d:[{t:'swap',x:.80,y:.33,r:.075},{t:'add',x:.22,y:.30,r:.05,c:'#ffd400'},{t:'bright',x:.62,y:.80,r:.08}]},
{src:U+'limitation-of-liability-clause-1.jpg',d:[{t:'swap',x:.78,y:.25,r:.07},{t:'add',x:.25,y:.18,r:.05,c:'#ffffff'},{t:'bright',x:.35,y:.78,r:.08}]},
{src:U+'zakat-base-deemed-assessment-1.jpg',d:[{t:'swap',x:.40,y:.62,r:.07},{t:'add',x:.90,y:.45,r:.045,c:'#e11d1d'},{t:'bright',x:.15,y:.75,r:.08}]},
{src:U+'saudi-landlord-tenant-provisions-riyadh-2025-1.jpg',d:[{t:'swap',x:.62,y:.28,r:.09},{t:'add',x:.22,y:.22,r:.05,c:'#ffffff'},{t:'bright',x:.88,y:.80,r:.07}]}
];
var W=640,H=427,idx=0,pts=0,right=0,wrong=0,found=0,clean=true,done={},imgs={};
function load(i,cb){var s=R[i].src;if(imgs[s])return cb(imgs[s]);var im=new Image();im.onload=function(){imgs[s]=im;cb(im);};im.onerror=function(){cb(null);};im.src=s;}
function box(c,r){var w=c.width;return {x:Math.round(r.x*w),y:Math.round(r.y*c.height),r:Math.round(r.r*w)};}
function edit(ctx,c,d){var b=box(c,d);
if(d.t==='add'){ctx.fillStyle=d.c;ctx.beginPath();ctx.arc(b.x,b.y,b.r*0.6,0,6.3);ctx.fill();ctx.strokeStyle='rgba(0,0,0,.35)';ctx.lineWidth=2;ctx.stroke();return;}
var x0=Math.max(0,b.x-b.r),y0=Math.max(0,b.y-b.r),w=Math.min(c.width-x0,b.r*2),h=Math.min(c.height-y0,b.r*2);
var im=ctx.getImageData(x0,y0,w,h),p=im.data;
for(var j=0;j<h;j++)for(var i=0;i<w;i++){var dx=x0+i-b.x,dy=y0+j-b.y;if(dx*dx+dy*dy>b.r*b.r)continue;var k=(j*w+i)*4,r=p[k],g=p[k+1],bl=p[k+2];
if(d.t==='swap'){p[k]=bl;p[k+2]=r;}else{p[k]=Math.min(255,r*1.6+25);p[k+1]=Math.min(255,g*1.6+25);p[k+2]=Math.min(255,bl*1.6+25);}}
ctx.putImageData(im,x0,y0);}
function wrap(c){var w=document.createElement('div');w.style.cssText='position:relative;line-height:0;border:2px solid #10233f;border-radius:10px;overflow:hidden;touch-action:manipulation';w.appendChild(c);return w;}
function mark(w,d,color){var m=document.createElement('div');var s=d.r*2*100;m.style.cssText='position:absolute;pointer-events:none;border:3px solid '+color+';border-radius:50%;left:'+((d.x-d.r)*100)+'%;top:'+((d.y-d.r*W/H)*100)+'%;width:'+s+'%;aspect-ratio:1;box-sizing:border-box';w.appendChild(m);}
function round(){
found=0;clean=true;done={};
mine.innerHTML=title('اكتشف الاختلافات','في كل صورة ٣ اختلافات فقط. المس مكان الاختلاف في الصورة اليمنى. +١٠ للإجابة الصحيحة و−٣ للخاطئة.')+'<div id="abz-sp-bar" style="display:flex;justify-content:space-between;font-weight:800;color:#10233f;margin-bottom:8px;flex-wrap:wrap;gap:6px"><span>الصورة '+(idx+1)+' من '+R.length+'</span><span id="abz-sp-f">وجدت: 0 من 3</span><span id="abz-sp-p">النقاط: '+pts+'</span></div><div id="abz-sp-g" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:8px;direction:ltr"></div><div id="abz-sp-m" style="margin-top:8px;min-height:24px;font-weight:700;color:#10233f"></div>';
var g=document.getElementById('abz-sp-g');g.innerHTML='<div style="padding:30px;text-align:center">جارٍ تحميل الصورة...</div>';
load(idx,function(im){g.innerHTML='';
if(!im){g.innerHTML='<div style="padding:20px">تعذر تحميل الصورة.</div>';return;}
var a=document.createElement('canvas'),b=document.createElement('canvas');a.width=b.width=W;a.height=b.height=H;a.style.cssText=b.style.cssText='width:100%;height:auto;display:block';
a.getContext('2d').drawImage(im,0,0,W,H);var cb=b.getContext('2d');cb.drawImage(im,0,0,W,H);R[idx].d.forEach(function(d){edit(cb,b,d);});
var wa=wrap(a),wb=wrap(b);g.appendChild(wa);g.appendChild(wb);window.__abzSpot={D:R[idx].d,found:function(){return found;},pts:function(){return pts;},wb:wb,idx:function(){return idx;}};
function tap(e,w){if(found>=3)return;var r=w.getBoundingClientRect(),px=(e.clientX-r.left)/r.width,py=(e.clientY-r.top)/r.height*H/W;
var hit=-1;R[idx].d.forEach(function(d,i){if(!done[i]&&Math.hypot(px-d.x,py-d.y*H/W)<=d.r+0.03)hit=i;});
var msg=document.getElementById('abz-sp-m');
if(hit>=0){done[hit]=1;found++;right++;pts+=10;var d=R[idx].d[hit];mark(wa,d,'#16a34a');mark(wb,d,'#16a34a');msg.textContent='صح! ✔';}
else{wrong++;clean=false;pts=Math.max(0,pts-3);var x=document.createElement('div');x.textContent='✗';x.style.cssText='position:absolute;pointer-events:none;color:#dc2626;font:900 28px/1 sans-serif;left:'+(px*100)+'%;top:'+(py*H/W*0+((e.clientY-r.top)/r.height*100))+'%;transform:translate(-50%,-50%)';w.appendChild(x);setTimeout(function(){x.remove();},600);msg.textContent='ليس هنا، −٣ نقاط';}
document.getElementById('abz-sp-f').textContent='وجدت: '+found+' من 3';document.getElementById('abz-sp-p').textContent='النقاط: '+pts;
if(found>=3){if(clean){pts+=5;document.getElementById('abz-sp-p').textContent='النقاط: '+pts;}msg.textContent='أحسنت! '+(clean?'+٥ بونص بدون أخطاء. ':'')+(idx+1<R.length?'ننتقل للصورة التالية...':'');setTimeout(next,1800);}}
wa.addEventListener('pointerdown',function(e){tap(e,wa);});wb.addEventListener('pointerdown',function(e){tap(e,wb);});
var sk=document.createElement('button');sk.type='button';sk.textContent='تخطي الصورة';sk.style.cssText='margin-top:8px;padding:6px 14px;border:1px solid #10233f;border-radius:999px;background:#fff;font-weight:700';sk.onclick=function(){if(found<3){R[idx].d.forEach(function(d,i){if(!done[i]){mark(wa,d,'#f59e0b');mark(wb,d,'#f59e0b');}});found=3;clean=false;document.getElementById('abz-sp-m').textContent='هذه الاختلافات الثلاثة. ننتقل للتالية...';setTimeout(next,2200);}};mine.appendChild(sk);});}
function next(){if(cur!=='spot')return;idx++;if(idx<R.length){round();}else{var max=R.length*35;mine.innerHTML=title('انتهت اللعبة','نتيجتك النهائية')+'<div style="font-size:2rem;font-weight:900;color:#10233f">'+pts+' نقطة</div><p style="margin:8px 0;color:#334">الإجابات الصحيحة: '+right+' من '+(R.length*3)+' · المحاولات الخاطئة: '+wrong+'</p><button type="button" id="abz-sp-r" style="padding:8px 20px;border-radius:999px;background:#10233f;color:#fff;font-weight:800">العب مرة أخرى</button>';document.getElementById('abz-sp-r').onclick=function(){idx=0;pts=0;right=0;wrong=0;round();};}}
round();}
['dino','spot','catch','stack'].forEach(function(k){if(location.hash==='#'+k)showMine(k);});
})();
</script><?php endif; ?>
<?php if (is_page('contact')) : ?><script id="abz-join-contact">(function(){var m=document.querySelector('main');if(!m||document.getElementById('abz-join'))return;var s=document.createElement('section');s.id='abz-join';s.style.cssText='max-width:900px;margin:32px auto;padding:24px;border:1px solid #d9c9a0;border-radius:16px;background:#faf6ea;text-align:center';s.innerHTML='<h2 style="font-size:1.4rem;font-weight:800;margin:0 0 8px;color:#10233f">الانضمام إلى الفريق والشبكة</h2><p style="margin:0 0 14px;color:#334">للمحامين والمستشارين والمتخصصين الراغبين في الانضمام إلى شبكتنا.</p><a href="<?php echo esc_url(abz_url('careers')); ?>" style="display:inline-block;padding:10px 22px;border-radius:12px;background:#c9a13b;color:#10233f;font-weight:800;text-decoration:none">تفاصيل الانضمام</a>';var h=[].slice.call(m.querySelectorAll('h2')).filter(function(x){return x.textContent.indexOf('تابعنا')>-1})[0];var sec=h&&h.closest('section');if(sec&&sec.parentNode)sec.parentNode.insertBefore(s,sec);else m.appendChild(s);})();</script><?php endif; ?>

<script id="abz-cookie">(function(){
if(document.getElementById('abz-ck'))return;
var KEY='abz_consent_v1',en=(document.documentElement.lang||'').toLowerCase().indexOf('en')===0;
var T=en?{t:'Your privacy',d:'We use essential cookies to run the site. With your permission we also use analytics and marketing cookies to understand visits and improve our services.',a:'Accept all',r:'Reject all',c:'Customize',s:'Save choices',n:'Essential (always on)',an:'Analytics',ma:'Marketing',m:'Cookie settings'}:{t:'خصوصيتك تهمنا',d:'نستخدم ملفات تعريف الارتباط الأساسية لتشغيل الموقع. وبموافقتك نستخدم أيضًا ملفات التحليلات والتسويق لفهم الزيارات وتحسين خدماتنا.',a:'قبول الكل',r:'رفض الكل',c:'تخصيص',s:'حفظ الاختيارات',n:'أساسية (مفعّلة دائمًا)',an:'التحليلات',ma:'التسويق',m:'إعدادات الكوكيز'};
function get(){try{return JSON.parse(localStorage.getItem(KEY)||'null');}catch(e){return null;}}
function save(an,ma){var v={analytics:!!an,marketing:!!ma,t:Date.now()};try{localStorage.setItem(KEY,JSON.stringify(v));}catch(e){}
window.abzConsent=v;loadTrackers();try{document.dispatchEvent(new CustomEvent('abz:consent',{detail:v}));}catch(e){}}
window.abzConsent=get()||{analytics:false,marketing:false};
var GA='G-JHT0JPS7DR';
function loadTrackers(){var c=window.abzConsent||{};if(c.analytics&&!window.__abzGA){window.__abzGA=1;window.dataLayer=window.dataLayer||[];window.gtag=function(){window.dataLayer.push(arguments);};gtag('js',new Date());gtag('config',GA,{anonymize_ip:true});var g=document.createElement('script');g.async=true;g.src='https://www.googletagmanager.com/gtag/js?id='+GA;document.head.appendChild(g);}}
loadTrackers();
var css='#abz-ck{position:fixed;z-index:99999;left:12px;right:12px;bottom:12px;max-width:620px;margin:0 auto;background:#102F40;color:#E9E4D8;border:1px solid #B89D60;border-radius:16px;padding:16px;box-shadow:0 10px 30px rgba(0,0,0,.35);font-size:14px;line-height:1.7;direction:'+(en?'ltr':'rtl')+';text-align:'+(en?'left':'right')+'}#abz-ck b{display:block;color:#EDBD58;font-size:16px;margin-bottom:4px}#abz-ck .r{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}#abz-ck button{flex:1 1 90px;padding:9px 12px;border-radius:999px;font-weight:800;font-size:14px;cursor:pointer;border:1px solid #B89D60;background:transparent;color:#E9E4D8}#abz-ck button.p{background:#EDBD58;color:#102F40;border-color:#EDBD58}#abz-ck label{display:flex;align-items:center;gap:8px;margin-top:8px}#abz-ck .o{display:none}#abz-ckm{position:fixed;z-index:99998;bottom:12px;'+(en?'left':'right')+':12px;background:#102F40;color:#E9E4D8;border:1px solid #B89D60;border-radius:999px;padding:6px 12px;font-size:12px;cursor:pointer;display:none}';
var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);
var box=document.createElement('div');box.id='abz-ck';box.setAttribute('role','dialog');box.setAttribute('aria-label',T.t);
box.innerHTML='<b>'+T.t+'</b><div>'+T.d+'</div><div class="o" id="abz-cko"><label><input type="checkbox" checked disabled> '+T.n+'</label><label><input type="checkbox" id="abz-cka"> '+T.an+'</label><label><input type="checkbox" id="abz-ckk"> '+T.ma+'</label></div><div class="r"><button type="button" id="abz-ckr">'+T.r+'</button><button type="button" id="abz-ckc">'+T.c+'</button><button type="button" class="p" id="abz-ckp">'+T.a+'</button></div>';
var mb=document.createElement('button');mb.id='abz-ckm';mb.type='button';mb.textContent=T.m;
function hide(){box.style.display='none';mb.style.display='block';}
function done(a,m){save(a,m);hide();}
function boot(){document.body.appendChild(box);document.body.appendChild(mb);
document.getElementById('abz-ckp').onclick=function(){done(1,1);};
document.getElementById('abz-ckr').onclick=function(){done(0,0);};
var o=document.getElementById('abz-cko'),c=document.getElementById('abz-ckc'),open=false;
c.onclick=function(){if(!open){open=true;o.style.display='block';c.textContent=T.s;var g=get()||{};document.getElementById('abz-cka').checked=!!g.analytics;document.getElementById('abz-ckk').checked=!!g.marketing;}else{done(document.getElementById('abz-cka').checked,document.getElementById('abz-ckk').checked);open=false;o.style.display='none';c.textContent=T.c;}};
mb.onclick=function(){box.style.display='block';mb.style.display='none';};
if(get())hide();}
if(document.body)boot();else document.addEventListener('DOMContentLoaded',boot);
})();
</script>
<style id="abz-en-mobile-hdr">@media (max-width:430px){html[lang^="en"] header .abz-tg{display:none!important}html[lang^="en"] header .abz-sw{padding:0 8px!important;font-size:13px!important;height:36px!important}html[lang^="en"] header .flex.items-center.gap-1\.5{gap:2px}}</style>
<style id="abz-noxo">html,body{overflow-x:clip;max-width:100%}.sr-only{inset-inline-start:0!important}@media (max-width:430px){header>div{padding-inline:12px!important;gap:6px!important}header>div>a:first-child{gap:8px!important;min-width:0}header>div>a:first-child>span:first-child{width:40px!important;height:40px!important}header>div>a:first-child .leading-tight{font-size:12px}header>div>a:first-child .leading-tight>*{font-size:inherit}header .abz-sw{padding-inline:10px!important}header>div>div.flex{gap:2px!important;flex-shrink:0}}@media (max-width:380px){header .abz-bn{font-size:13px!important}header>div>a:first-child .leading-tight{max-width:92px}header .abz-tg{font-size:8.5px!important}header>div>a:first-child>span:first-child{width:36px!important;height:36px!important}header .abz-sw{padding-inline:7px!important;font-size:12px!important}header>div>div.flex>a:not(.abz-sw){width:34px!important}header>div>div.flex>details>summary{width:36px!important}}</style>
<style id="abz-nav-tight">@media (min-width:1180px){header .abz-nav > ul > li > a, header .abz-nav > ul > li > button{padding-inline:.4rem !important;font-size:.9rem !important}}@media (min-width:1180px) and (max-width:1439px){header .abz-nav > ul > li > a, header .abz-nav > ul > li > button{padding-inline:.1rem !important;font-size:.74rem !important;gap:.1rem !important}}@media (min-width:1440px) and (max-width:1599px){header .abz-nav > ul > li > a, header .abz-nav > ul > li > button{padding-inline:.25rem !important;font-size:.84rem !important}}</style>
<?php wp_footer(); ?>
</body>
</html>
