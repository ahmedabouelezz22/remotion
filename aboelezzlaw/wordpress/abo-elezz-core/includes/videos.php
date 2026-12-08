<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * فيديوهات قناة يوتيوب في المكتبة: تُجلب من تغذية RSS الرسمية للقناة (بلا مفتاح API)،
 * وتُحفظ مؤقتاً 6 ساعات، وتبقى آخر قائمة ناجحة احتياطاً إن تعذّر الاتصال.
 * التغذية الرسمية تعرض أحدث 15 فيديو؛ وزر «القناة كاملة» يفتح القناة على يوتيوب.
 */

/**
 * القنوات المعروضة: قناة المؤسسة كاملة، وقناة أحمد أبو العز الشخصية من 25 نوفمبر 2026 فقط
 * (بقرار المالك). since = '' يعني كل الفيديوهات.
 */
function abz_youtube_channels(): array
{
    return [
        ['id' => 'UCal6bk0cnOF6mQ4zlQjWmjg', 'name' => 'قناة المؤسسة', 'url' => 'https://www.youtube.com/@aboelezzlawfirm', 'since' => ''],
        ['id' => 'UCMi7JWYe_2FEBehdNTtO7DA', 'name' => 'قناة أحمد أبو العز', 'url' => 'https://www.youtube.com/@-ahmedaboelezz', 'since' => '2026-11-25'],
    ];
}

function abz_youtube_channel_url(): string
{
    return abz_youtube_channels()[0]['url'];
}

/** فيديوهات قناة واحدة من تغذيتها الرسمية، مع ذاكرة مؤقتة وقائمة احتياطية */
function abz_youtube_channel_videos(array $channel): array
{
    $key = 'abz_yt_' . md5($channel['id']);
    $videos = get_transient($key);
    if (!is_array($videos)) {
        $fresh = [];
        $response = wp_remote_get('https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode($channel['id']), ['timeout' => 10]);
        if (!is_wp_error($response) && (int) wp_remote_retrieve_response_code($response) === 200) {
            $previous = libxml_use_internal_errors(true);
            $xml = simplexml_load_string((string) wp_remote_retrieve_body($response), 'SimpleXMLElement', LIBXML_NONET);
            libxml_use_internal_errors($previous);
            foreach ($xml ? $xml->entry : [] as $entry) {
                $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
                $id = (string) $yt->videoId;
                if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
                    continue;
                }
                $fresh[] = [
                    'id' => $id,
                    'title' => sanitize_text_field((string) $entry->title),
                    'date' => substr((string) $entry->published, 0, 10),
                    'published' => (string) $entry->published,
                    'channel' => $channel['name'],
                ];
            }
        }
        if ($fresh) {
            update_option($key . '_last', $fresh, false);
            set_transient($key, $fresh, 3 * HOUR_IN_SECONDS);
            $videos = $fresh;
        } else {
            $videos = (array) get_option($key . '_last', []);
            set_transient($key, $videos, 30 * MINUTE_IN_SECONDS);
        }
    }
    if ($channel['since'] !== '') {
        $videos = array_values(array_filter($videos, fn($v) => ($v['date'] ?? '') >= $channel['since']));
    }
    return $videos;
}

/** كل الفيديوهات من القنوات معاً، الأحدث أولاً */
function abz_youtube_videos(int $limit = 30): array
{
    $all = [];
    foreach (abz_youtube_channels() as $channel) {
        foreach (abz_youtube_channel_videos($channel) as $video) {
            $all[$video['id']] = $video;
        }
    }
    usort($all, fn($a, $b) => strcmp($b['published'] ?? $b['date'], $a['published'] ?? $a['date']));
    return array_slice(array_values($all), 0, $limit);
}

/** تصنيف الفيديو إلى سلسلة من عنوانه: السلاسل المُسمّاة أولاً، ثم مواضيع قانون العمل، ثم المتنوّع */
function abz_video_series(array $video): string
{
    $title = (string) ($video['title'] ?? '');
    if (mb_strpos($title, 'حكمت المحكمة') !== false) {
        return 'hokamt';
    }
    foreach (['إخطار', 'اتفصلت', 'الفصل'] as $marker) {
        if (mb_strpos($title, $marker) !== false) {
            return 'labour';
        }
    }
    // abz_series_v2
    $ch = (string) ($video['channel'] ?? '');
    if ($ch === 'قناة أحمد أبو العز') {
        return 'cases';
    }
    if ($ch === 'قناة المؤسسة') {
        return 'civil';
    }
    return 'general';
}

/** عنوان الفيديو بالإنجليزية: ترجمة معتمدة للفيديوهات المعروفة، والعنوان الأصلي لأي فيديو جديد */
function abz_video_title_en(array $video): string
{
    static $map = ['D5liUzPfhFU' => 'The Sacks in the Sohag Nile', 'Z9qUG3PWKns' => 'The Sacks in the Sohag Nile', 'lLpWGBGQeAQ' => 'A Girl in the Mall: The Only Witness', 'skVlwd_jCfo' => 'A Girl in the Mall: The Only Witness', 'AJJdqcu07cU' => 'A Fire in an Old House in Sohag and a Charred Body', 'SMJ-ode5tto' => 'Nermin: The Sheikha Whose Husband Disappeared', 'JBmG9QxZzVM' => 'A Journalist Who Left and Never Came Back', 'txe2Og7momU' => 'A Journalist Who Left and Never Came Back', 'AJi-9OLo5Ug' => 'The Arts Student and the Night That Changed Everything', 'XU58BZ9Hijs' => 'The Arts Student and the Night That Changed Everything', 'xb7xJa_hRM0' => 'Hoda: Twenty-Five Days with the Body', 'umGYPJDQEDY' => 'Three Children in the Hospital and a Mother Who Is Not Falling Apart', '-qPYy6k-E0w' => 'Three Children in the Hospital and a Mother Who Is Not Falling Apart', 'jHtelDan-DE' => 'Ezbet Osman: The Boy Who Went Missing for a Week', 'FvqVdgrVJJY' => 'Ezbet Osman: The Boy Who Went Missing for a Week', 'lHkaIHh7198' => 'Void versus voidable', 'ocQsBwCcGIo' => 'Doubt favours the debtor, and contracts of adhesion', 'soRQMv0g5fk' => 'A void contract can be converted', 'wXqksB8kIZ0' => 'Money, and subject matter contrary to public order', 'wzCyOPzhpVs' => 'Nullity: who can invoke it, and when?', 'y7j9BEcReHE' => 'The void contract: what happens?', 'DwWt3AbHzik' => 'The contract and third parties: undertaking for another and stipulation for a third party', 'Fdm4LA4I-YY' => 'Who is bound by the contract? General and particular successors', 'GhxQK6_DyDA' => 'After annulment: what is returned?', 'IiyZcU6wl8Q' => 'Rescission for non-performance: first, the formal notice', 'Nlv_FFLVT6A' => 'The automatic rescission clause and the effects of rescission', '1LnOlkJuD00' => 'Clear or ambiguous wording? Interpretation', '14JjTfRBUZY' => 'The contract is the law of the parties, and good faith', '4hYuN_gjUcY' => 'Voidable: who holds the right, ratification and the time limit', '78M7NdgtUSk' => 'The impossible, and the subject matter must be specified', 'naySe-mS8rI' => 'The Court Ruled: three rulings on annulling arbitration awards, two rejected and one accepted', 'YvJembokZuk' => 'Dealt with someone of limited legal capacity? What happens', 'cOVKRJJAJKk' => 'Interdiction: the insane, the mentally impaired, the spendthrift and the heedless', 'I5p6g-kKcxU' => 'The minor with discernment: from age seven to twenty-one', 'zsPzzs-NIBg' => 'The child without discernment', 'Z3rVppK1JR4' => 'Full legal capacity', '_8STQbwAwnY' => 'Found out your consent was flawed? What to do', 'nWxNqDWJ6kI' => 'Exploitation: when someone takes advantage of your weakness', '_k6K2Cywo-M' => 'Duress: when you sign under threat', '9Qcz-1vTbIo' => 'Fraud: when someone deceives you into signing', '3BBmwHhzGTA' => 'Mistake: when does it void the contract?', 'hKhwbqATSdo' => 'Contracts that must be in writing: the arbitration agreement as an example', '3T155k8ivP0' => 'Contracting between absent parties: when and where is the contract formed?', 'F7CFK09-A70' => 'Agreed on the essentials and postponed the details: is there a contract?', 'tNsMw_JKo70' => 'Silence: is it acceptance in law?', 'AWiyvakBLe0' => 'Offer and acceptance: when is the contract formed?', 'XNTQdqCs904' => 'Hoda: Twenty-Five Days with the Body', 'VYubSf61WlM' => 'El-Zawya El-Hamra: A Leg in the Canal', 'nDTjTBzwd2Q' => 'El-Zawya El-Hamra: A Leg in the Canal'];
    return abz_video_en() ? ($map[$video['id'] ?? ''] ?? (string) $video['title']) : (string) $video['title'];
}

/** هل الصفحة الحالية إنجليزية */
function abz_video_en(): bool
{
    return function_exists('abz_is_english') && abz_is_english();
}

/** أسماء أقسام العرض وترتيبها */
function abz_video_series_meta(): array
{
    return [
        'labour'  => abz_video_en() ? ['eyebrow' => 'Series', 'label' => 'Labour law'] : ['eyebrow' => 'سلسلة', 'label' => 'قانون العمل'],
        'hokamt'  => abz_video_en() ? ['eyebrow' => 'Series', 'label' => 'Hokmat El Mahkama ("The Court Ruled"): long videos on court cases'] : ['eyebrow' => 'سلسلة', 'label' => 'حكمت المحكمة'],
        'civil'   => abz_video_en() ? ['eyebrow' => 'Series', 'label' => 'Civil Code: the law of contracts'] : ['eyebrow' => 'سلسلة', 'label' => 'القانون المدني: أحكام العقد'],
        'cases'   => abz_video_en() ? ['eyebrow' => 'Series', 'label' => 'Crime stories'] : ['eyebrow' => 'سلسلة', 'label' => 'حكايات جنائية'],
        'general' => abz_video_en() ? ['eyebrow' => '', 'label' => 'More videos'] : ['eyebrow' => '', 'label' => 'مختارات أخرى'],
    ];
}

/** شبكة الفيديوهات مجمّعة حسب السلسلة: صورة مصغّرة، وعند الضغط يُشغَّل الفيديو من youtube-nocookie داخل الصفحة */
function abz_render_videos(int $limit = 30): void
{
    $videos = abz_youtube_videos($limit);
    if (!$videos) {
        echo (abz_video_en() ? '<p class="rounded-2xl border border-sand-200 bg-white p-6 text-slate-600">No videos are shown right now. Watch them directly on <a class="font-bold underline" href="' . esc_url(abz_youtube_channel_url()) . '" target="_blank" rel="noopener">our YouTube channel</a>.</p>' : '<p class="rounded-2xl border border-sand-200 bg-white p-6 text-slate-600">لا فيديوهات معروضة الآن. شاهدها مباشرة على <a class="font-bold underline" href="' . esc_url(abz_youtube_channel_url()) . '" target="_blank" rel="noopener">قناتنا على يوتيوب</a>.</p>');
        return;
    }
    $groups = [];
    foreach ($videos as $video) {
        $groups[abz_video_series($video)][] = $video;
    }
    $first = true;
    foreach (abz_video_series_meta() as $key => $meta) {
        if (empty($groups[$key])) {
            continue;
        }
        echo '<section' . ($first ? '' : ' class="mt-10"') . '>';
        abz_section_heading($meta['eyebrow'], $meta['label']);
        echo '<div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">';
        foreach ($groups[$key] as $video) {
            $watch = 'https://www.youtube.com/watch?v=' . $video['id'];
            echo '<article class="abz-reveal flex flex-col overflow-hidden rounded-3xl border border-sand-200 bg-white">';
            echo '<a href="' . esc_url($watch) . '" target="_blank" rel="noopener" data-abz-yt="' . esc_attr($video['id']) . '" class="group relative block aspect-video overflow-hidden bg-navy-950" aria-label="' . esc_attr((abz_video_en() ? 'Play: ' : 'تشغيل: ') . abz_video_title_en($video)) . '">';
            echo '<img src="' . esc_url('https://i.ytimg.com/vi/' . $video['id'] . '/hqdefault.jpg') . '" alt="" loading="lazy" decoding="async" width="480" height="360" class="h-full w-full object-cover opacity-90 transition duration-500 group-hover:scale-105">';
            echo '<span class="absolute inset-0 flex items-center justify-center"><span class="flex h-14 w-14 items-center justify-center rounded-full bg-gold-500 text-navy-950 shadow-lg transition group-hover:scale-110"><svg viewBox="0 0 24 24" class="ms-1 h-6 w-6" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></span></a>';
            echo '<div class="flex flex-1 flex-col p-5"><h3 class="text-base leading-7 text-navy-900">' . esc_html(abz_video_title_en($video)) . '</h3>';
            echo '<p class="mt-1 text-xs text-slate-500">' . esc_html(abz_video_en()
                ? trim(([ 'قناة المؤسسة' => 'Firm channel', 'قناة أحمد أبو العز' => 'Ahmed Aboelezz channel' ][$video['channel'] ?? ''] ?? ($video['channel'] ?? '')) . ' · ' . ($video['date'] ? gmdate('j F Y', strtotime($video['date'] . ' 00:00:00')) : ''), ' ·')
                : trim(($video['channel'] ?? '') . ' · ' . ($video['date'] ? mysql2date('j F Y', $video['date'] . ' 00:00:00') : ''), ' ·')) . '</p>';
            echo '</div></article>';
        }
        echo '</div></section>';
        $first = false;
    }
}
