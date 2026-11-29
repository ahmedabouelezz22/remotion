<?php
/* فيديوهات قناة يوتيوب */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
the_post();
$abz_en = function_exists('abz_is_english') && abz_is_english();
if ($abz_en) {
    abz_page_hero('Knowledge', 'Channel videos', 'Legal explainers from the firm’s and Ahmed Aboelezz’s YouTube channels, updated automatically when a new video is published. The videos themselves are in Arabic; titles are translated into English.', [['Channel videos', '']], 'conference');
} else {
    abz_page_hero('المعرفة', 'فيديوهات القناة', 'شروحات قانونية مرئية من قناتَي المؤسسة وأحمد أبو العز على يوتيوب، تُحدَّث تلقائياً عند نشر فيديو جديد.', [['المكتبة القانونية', abz_url('library')], ['فيديوهات القناة', '']], 'conference');
}
?>
<section class="py-14 sm:py-20">
  <div class="mx-auto max-w-7xl px-5 sm:px-8">
    <?php if (function_exists('abz_render_videos')) { abz_render_videos(30); } ?>
    <div class="mt-10 flex flex-wrap items-center justify-center gap-2"><?php
        if (function_exists('abz_youtube_channels')) {
            $abz_channels = abz_youtube_channels();
            echo abz_button($abz_channels[0]['url'], ($abz_en ? 'Firm YouTube channel' : 'قناة المؤسسة على يوتيوب'), 'primary', 'md', '', true);
            echo abz_button($abz_channels[1]['url'], ($abz_en ? 'Personal YouTube channel' : 'القناة الشخصية على يوتيوب'), 'outline', 'md', '', true);
        } elseif (function_exists('abz_youtube_channel_url')) {
            echo abz_button(abz_youtube_channel_url(), ($abz_en ? 'Full channel on YouTube' : 'القناة كاملة على يوتيوب'), 'primary', 'md', '', true);
        }
    ?></div>
  </div>
</section>
<?php get_footer();
