<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists("abz_video_page_lang")) {
    function abz_video_page_lang(): string
    {
        $uri = isset($_SERVER["REQUEST_URI"]) ? (string) $_SERVER["REQUEST_URI"] : "";
        if (preg_match("#^/(fr|zh)(/|$)#", $uri, $m)) {
            return $m[1];
        }
        return "ar";
    }
}
if (!function_exists("abz_video_title_fr")) {
    function abz_video_title_fr(array $video): string
    {
        static $m = [
            "lHkaIHh7198" => "Nul et annulable : la différence",
            "ocQsBwCcGIo" => "Le doute profite au débiteur, et les contrats d’adhésion",
            "soRQMv0g5fk" => "Un contrat nul peut être converti",
            "wXqksB8kIZ0" => "L’argent, et l’objet contraire à l’ordre public",
            "wzCyOPzhpVs" => "La nullité : qui peut l’invoquer et quand ?",
            "y7j9BEcReHE" => "Le contrat nul : que se passe-t-il ?",
            "DwWt3AbHzik" => "Le contrat et les tiers : la promesse pour autrui et la stipulation pour autrui",
            "Fdm4LA4I-YY" => "Qui est lié par le contrat ? Ayants cause universels et particuliers",
            "GhxQK6_DyDA" => "Après l’annulation : que restitue-t-on ?",
            "IiyZcU6wl8Q" => "La résolution pour inexécution : d’abord la mise en demeure",
            "Nlv_FFLVT6A" => "La clause résolutoire et les effets de la résolution",
            "1LnOlkJuD00" => "Clause claire ou ambiguë ? L’interprétation",
            "14JjTfRBUZY" => "Le contrat est la loi des parties, et la bonne foi",
            "4hYuN_gjUcY" => "Annulable : qui détient le droit, la ratification et le délai",
            "78M7NdgtUSk" => "L’impossible, et l’objet doit être déterminé",
            "XNTQdqCs904" => "Hoda : vingt-cinq jours avec le corps",
            "VYubSf61WlM" => "El-Zawya El-Hamra : une jambe dans le canal",
            "nDTjTBzwd2Q" => "El-Zawya El-Hamra : une jambe dans le canal",
            "D5liUzPfhFU" => "Les sacs dans le Nil à Sohag",
            "Z9qUG3PWKns" => "Les sacs dans le Nil à Sohag",
            "lLpWGBGQeAQ" => "Une fille dans le centre commercial : le seul témoin",
            "skVlwd_jCfo" => "Une fille dans le centre commercial : le seul témoin",
            "AJJdqcu07cU" => "Un incendie dans une vieille maison à Sohag et un corps carbonisé",
            "SMJ-ode5tto" => "Nermine : la cheikha dont le mari a disparu",
            "JBmG9QxZzVM" => "Une journaliste partie et jamais revenue",
            "txe2Og7momU" => "Une journaliste partie et jamais revenue",
            "AJi-9OLo5Ug" => "L’étudiante en lettres et la nuit qui a tout changé",
            "XU58BZ9Hijs" => "L’étudiante en lettres et la nuit qui a tout changé",
            "xb7xJa_hRM0" => "Hoda : vingt-cinq jours avec le corps",
            "umGYPJDQEDY" => "Trois enfants à l’hôpital et une mère qui ne s’effondre pas",
        ];
        return $m[$video["id"] ?? ""] ?? (string) $video["title"];
    }
}
if (!function_exists("abz_video_title_zh")) {
    function abz_video_title_zh(array $video): string
    {
        static $m = [
            "lHkaIHh7198" => "无效与可撤销",
            "ocQsBwCcGIo" => "疑义利于债务人，以及格式合同",
            "soRQMv0g5fk" => "无效合同可以转为有效",
            "wXqksB8kIZ0" => "金钱，以及违反公共秩序的标的",
            "wzCyOPzhpVs" => "无效：谁可以主张，何时主张？",
            "y7j9BEcReHE" => "无效合同：后果是什么？",
            "DwWt3AbHzik" => "合同与第三人：为他人承诺与为第三人约定",
            "Fdm4LA4I-YY" => "合同约束谁？概括承继人与特定承继人",
            "GhxQK6_DyDA" => "撤销之后：返还什么？",
            "IiyZcU6wl8Q" => "因不履行而解除：先催告",
            "Nlv_FFLVT6A" => "自动解除条款与解除的效力",
            "1LnOlkJuD00" => "表述清晰还是含糊？合同解释",
            "14JjTfRBUZY" => "合同是当事人的法律，以及诚信原则",
            "4hYuN_gjUcY" => "可撤销：权利人、追认与期限",
            "78M7NdgtUSk" => "不可能履行，以及标的必须确定",
            "XNTQdqCs904" => "霍达：与尸体共处的二十五天",
            "VYubSf61WlM" => "扎维亚哈姆拉：水渠中的一条腿",
            "nDTjTBzwd2Q" => "扎维亚哈姆拉：水渠中的一条腿",
            "D5liUzPfhFU" => "索哈杰尼罗河中的麻袋",
            "Z9qUG3PWKns" => "索哈杰尼罗河中的麻袋",
            "lLpWGBGQeAQ" => "商场里的女孩：唯一的证人",
            "skVlwd_jCfo" => "商场里的女孩：唯一的证人",
            "AJJdqcu07cU" => "索哈杰一栋老房子的火灾与一具焦尸",
            "SMJ-ode5tto" => "内尔敏：丈夫失踪的谢赫",
            "JBmG9QxZzVM" => "一位离开后再未归来的记者",
            "txe2Og7momU" => "一位离开后再未归来的记者",
            "AJi-9OLo5Ug" => "文学院学生与改变一切的那一夜",
            "XU58BZ9Hijs" => "文学院学生与改变一切的那一夜",
            "xb7xJa_hRM0" => "霍达：与尸体共处的二十五天",
            "umGYPJDQEDY" => "医院里的三个孩子和一位没有崩溃的母亲",
        ];
        return $m[$video["id"] ?? ""] ?? (string) $video["title"];
    }
}
if (!function_exists("abz_video_i18n_strings")) {
    function abz_video_i18n_strings(string $lang): array
    {
        if ($lang === "fr") {
            return [
                "eyebrow" => "Série",
                "series" => ["civil" => "Code civil : le droit des contrats", "cases" => "Récits criminels", "labour" => "Droit du travail", "hokamt" => "Hokmat El Mahkama (« Le tribunal a statué ») : affaires judiciaires", "general" => "Autres vidéos"],
                "channel" => ["قناة المؤسسة" => "Chaîne du cabinet", "قناة أحمد أبو العز" => "Chaîne d’Ahmed Aboelezz"],
                "play" => "Lire : ",
                "empty" => "Aucune vidéo pour le moment. Regardez-les directement sur notre chaîne YouTube.",
                "intro" => "Vidéos explicatives juridiques de la chaîne du cabinet et de la chaîne personnelle d’Ahmed Abou Elezz, mises à jour automatiquement à la publication de nouvelles vidéos. Toutes les vidéos sont en arabe ; les titres sont traduits en français.",
            ];
        }
        return [
            "eyebrow" => "系列",
            "series" => ["civil" => "民法典：合同法", "cases" => "刑事案件故事", "labour" => "劳动法", "hokamt" => "法庭判决（Hokmat El Mahkama）：案件长篇视频", "general" => "更多视频"],
            "channel" => ["قناة المؤسسة" => "事务所频道", "قناة أحمد أبو العز" => "艾哈迈德·阿布·埃尔兹频道"],
            "play" => "播放：",
            "empty" => "目前没有可显示的视频。请直接在我们的 YouTube 频道观看。",
            "intro" => "来自事务所频道和艾哈迈德·阿布·埃尔兹个人频道的法律讲解视频，新视频发布时自动更新。所有视频均为阿拉伯语，标题已译为中文。",
        ];
    }
}
if (!function_exists("abz_render_videos_i18n")) {
    function abz_render_videos_i18n(int $limit = 30): void
    {
        $lang = abz_video_page_lang();
        $s = abz_video_i18n_strings($lang);
        $videos = function_exists("abz_youtube_videos") ? abz_youtube_videos($limit) : [];
        echo '<p class="mx-auto mb-10 max-w-3xl text-center text-lg leading-8 text-slate-600">' . esc_html($s["intro"]) . '</p>';
        if (!$videos) {
            echo '<p class="rounded-2xl border border-sand-200 bg-white p-6 text-slate-600">' . esc_html($s["empty"]) . '</p>';
            return;
        }
        $groups = [];
        foreach ($videos as $video) {
            $groups[abz_video_series($video)][] = $video;
        }
        $first = true;
        foreach (["civil", "cases", "labour", "hokamt", "general"] as $key) {
            if (empty($groups[$key])) {
                continue;
            }
            echo '<section' . ($first ? '' : ' class="mt-10"') . '>';
            abz_section_heading($key === "general" ? "" : $s["eyebrow"], $s["series"][$key]);
            echo '<div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">';
            foreach ($groups[$key] as $video) {
                $title = $lang === "fr" ? abz_video_title_fr($video) : abz_video_title_zh($video);
                $watch = "https://www.youtube.com/watch?v=" . $video["id"];
                echo '<article class="abz-reveal flex flex-col overflow-hidden rounded-3xl border border-sand-200 bg-white">';
                echo '<a href="' . esc_url($watch) . '" target="_blank" rel="noopener" data-abz-yt="' . esc_attr($video["id"]) . '" class="group relative block aspect-video overflow-hidden bg-navy-950" aria-label="' . esc_attr($s["play"] . $title) . '">';
                echo '<img src="' . esc_url("https://i.ytimg.com/vi/" . $video["id"] . "/hqdefault.jpg") . '" alt="" loading="lazy" decoding="async" width="480" height="360" class="h-full w-full object-cover opacity-90 transition duration-500 group-hover:scale-105">';
                echo '<span class="absolute inset-0 flex items-center justify-center"><span class="flex h-14 w-14 items-center justify-center rounded-full bg-gold-500 text-navy-950 shadow-lg transition group-hover:scale-110"><svg viewBox="0 0 24 24" class="ms-1 h-6 w-6" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></span></a>';
                echo '<div class="flex flex-1 flex-col p-5"><h3 class="text-base leading-7 text-navy-900">' . esc_html($title) . '</h3>';
                $ch = $s["channel"][$video["channel"] ?? ""] ?? ($video["channel"] ?? "");
                $date = "";
                if (!empty($video["date"])) {
                    $ts = strtotime($video["date"] . " 00:00:00");
                    if ($lang === "fr") {
                        $mo = [1 => "janvier", 2 => "février", 3 => "mars", 4 => "avril", 5 => "mai", 6 => "juin", 7 => "juillet", 8 => "août", 9 => "septembre", 10 => "octobre", 11 => "novembre", 12 => "décembre"];
                        $date = (int) date("j", $ts) . " " . $mo[(int) date("n", $ts)] . " " . date("Y", $ts);
                    } else {
                        $date = date("Y", $ts) . "年" . (int) date("n", $ts) . "月" . (int) date("j", $ts) . "日";
                    }
                }
                echo '<p class="mt-1 text-xs text-slate-500">' . esc_html(trim($ch . " · " . $date, " ·")) . '</p>';
                echo '</div></article>';
            }
            echo '</div></section>';
            $first = false;
        }
    }
}

get_header();
the_post();
$abz_wide = strpos(get_post_field('post_content', get_the_ID()), 'data-abz-wide') !== false;
$is_shop_page = $abz_wide || (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page()));
abz_page_hero('', get_the_title(), '', [[get_the_title(), '']]);
?>
<section class="py-14 sm:py-20">
  <div class="<?php echo $is_shop_page ? 'mx-auto max-w-7xl px-5 sm:px-8' : 'prose-page mx-auto max-w-3xl px-5 sm:px-8'; ?>"><?php
$abz_vslug = (string) get_post_field("post_name", get_the_ID());
if (($abz_vslug === "videos-de-la-chaine" || $abz_vslug === "channel-videos") && function_exists("abz_render_videos_i18n")) {
    echo '<div data-abz-wide dir="ltr" lang="' . ($abz_vslug === "videos-de-la-chaine" ? "fr" : "zh-CN") . '">';
    abz_render_videos_i18n(30);
    echo '</div>';
} else {
    the_content();
}
?></div>
</section>
<?php get_template_part('template-parts/cta-band'); ?>
<?php get_footer();
