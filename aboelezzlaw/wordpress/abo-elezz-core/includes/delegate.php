<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * إنابة: محامٍ ينشر مهمة إجرائية في محافظة وجهة بعينها، فيُخطَر المحامون
 * المسجّلون في تلك المحافظة ويقدّمون عروضهم، فيختار صاحب المهمة عرضاً ويدفع عبر
 * الموقع، ويبقى المبلغ محجوزاً لدى المنصّة حتى يؤكّد تمام الإجراء، ثم يُضاف صافي
 * أتعاب المنفّذ إلى رصيده ويقيّمه صاحب المهمة.
 *
 * - العمولة من الطرفين (نسبتان يحدّدهما المالك): رسوم على صاحب المهمة تُضاف للدفع،
 *   وعمولة تُخصم من أتعاب المنفّذ.
 * - الهويات مستعارة («محامٍ #…»)، ووسائل التواصل في النصوص تُحجب تلقائياً، حتى
 *   يبقى التعامل داخل المنصّة.
 * - كل إجراء يتحقّق على الخادم من الجلسة ورمز nonce والصلاحية وحالة المهمة.
 */

const ABZ_GOVS = ['القاهرة', 'الجيزة', 'الإسكندرية', 'القليوبية', 'الدقهلية', 'الشرقية', 'الغربية', 'المنوفية', 'البحيرة', 'كفر الشيخ', 'دمياط', 'بورسعيد', 'الإسماعيلية', 'السويس', 'الفيوم', 'بني سويف', 'المنيا', 'أسيوط', 'سوهاج', 'قنا', 'الأقصر', 'أسوان', 'البحر الأحمر', 'الوادي الجديد', 'مطروح', 'شمال سيناء', 'جنوب سيناء'];

function abz_delegate_venues(): array
{
    return ['court' => 'محكمة', 'prosecution' => 'نيابة', 'police' => 'قسم أو مركز شرطة', 'notary' => 'شهر عقاري أو توثيق', 'registry' => 'سجل تجاري أو جهة استثمار', 'government' => 'مصلحة أو جهة حكومية', 'other' => 'جهة أخرى'];
}

function abz_delegate_types(): array
{
    return ['submit' => 'تقديم طلب أو عريضة', 'copy' => 'الاطلاع على ملف أو تصويره', 'certificate' => 'استخراج صورة رسمية أو شهادة', 'session' => 'حضور جلسة بالإنابة', 'follow' => 'متابعة إجراء أو قضية', 'notice' => 'قيد أو إعلان أو تسليم', 'other' => 'إجراء آخر'];
}

function abz_delegate_statuses(): array
{
    return ['open' => 'تستقبل العروض', 'awaiting_payment' => 'بانتظار الدفع', 'in_progress' => 'قيد التنفيذ', 'delivered' => 'سُلِّمت — بانتظار تأكيدك', 'completed' => 'مكتملة', 'disputed' => 'نزاع لدى الإدارة', 'cancelled' => 'ملغاة'];
}

function abz_delegate_settings(): array
{
    $defaults = ['buyer_fee' => 20, 'seller_fee' => 20, 'min_fee' => 50, 'hold_days' => 10, 'auto_days' => 3, 'min_amount' => 100, 'min_payout' => 200];
    $saved = get_option('abz_delegate', []);
    $saved = is_array($saved) ? $saved : [];
    // قاعدة العمولة الموحّدة (الموقع والتطبيق): 20% من كل طرف، حدّ أدنى 50 جنيهاً لكل طرف، حجز 10 أيام قبل السحب. تُطبَّق مرة واحدة ثم تُعدَّل من لوحة الإدارة.
    if (!get_option('abz_fee_rule_v2')) {
        $saved = array_merge($saved, ['buyer_fee' => 20, 'seller_fee' => 20, 'min_fee' => 50, 'hold_days' => 10]);
        update_option('abz_delegate', $saved, false);
        update_option('abz_fee_rule_v2', 1, false);
    }
    return array_merge($defaults, $saved);
}

/** المبالغ: [amount, buyer_fee, buyer_total, seller_fee, payout] */
function abz_delegate_fees(float $amount): array
{
    $s = abz_delegate_settings();
    $min_fee = (float) $s['min_fee'];
    $side = function (float $pct) use ($amount, $min_fee): float {
        return $amount > 0 && $pct > 0 ? (float) max($min_fee, ceil($amount * $pct / 100)) : 0.0;
    };
    $buyer_fee = $side((float) $s['buyer_fee']);
    $seller_fee = min($amount, $side((float) $s['seller_fee']));
    return ['amount' => $amount, 'buyer_fee' => $buyer_fee, 'buyer_total' => $amount + $buyer_fee, 'seller_fee' => $seller_fee, 'payout' => $amount - $seller_fee];
}

function abz_delegate_can(int $user_id = 0): bool
{
    $user_id = $user_id ?: get_current_user_id();
    return $user_id && function_exists('abz_user_is') && (abz_user_is('lawyer', $user_id) || abz_user_is('law-firm', $user_id) || abz_user_is('partner', $user_id));
}

/** اسم مستعار ثابت لا يكشف الهوية */
function abz_alias(int $user_id): string
{
    return 'محامٍ #' . strtoupper(base_convert((string) ($user_id * 7919 + 104729), 10, 36));
}

function abz_pct(float $value): string
{
    return number_format_i18n($value, $value == floor($value) ? 0 : 1) . '%';
}

function abz_money(float $amount): string
{
    return number_format_i18n($amount, $amount == floor($amount) ? 0 : 2) . ' ج.م';
}

/**
 * يحجب وسائل التواصل من النصّ (أرقام الهواتف، البريد، الروابط، المعرّفات)
 * ويرجع [النصّ المحجوب، هل حُجب شيء].
 */
function abz_mask_contacts(string $text): array
{
    $mask = '[وسيلة تواصل محجوبة]';
    $normalized = strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
    $patterns = [
        '/[\w.+\-]+@[\w\-]+(\.[\w\-]+)+/u',
        '/(https?:\/\/|www\.)\S+/iu',
        '/\b(wa\.me|t\.me|telegram\.me|fb\.com|facebook\.com|instagram\.com|tiktok\.com|x\.com|twitter\.com|linkedin\.com|snapchat\.com)\S*/iu',
        '/(?<![\w])@[A-Za-z0-9_.]{3,}/u',
        '/\+?\d(?:[\s\-.()\/]*\d){9,}/u',
    ];
    $masked = false;
    foreach ($patterns as $pattern) {
        $normalized = preg_replace_callback($pattern, function () use (&$masked, $mask) {
            $masked = true;
            return $mask;
        }, $normalized);
    }
    return [$masked ? $normalized : $text, $masked];
}

/** يحجب ويسجّل المحاولة ويُخطر المالك عند التكرار */
function abz_clean_text(string $text, int $max = 3000): string
{
    $text = trim(sanitize_textarea_field(mb_substr($text, 0, $max)));
    [$clean, $masked] = abz_mask_contacts($text);
    if ($masked && ($uid = get_current_user_id())) {
        $strikes = (int) get_user_meta($uid, 'abz_contact_strikes', true) + 1;
        update_user_meta($uid, 'abz_contact_strikes', $strikes);
        if ($strikes === 3 || $strikes % 10 === 0) {
            abz_notify('delegate', 'محاولات متكررة لتبادل وسائل التواصل', ['المستخدم' => abz_alias($uid), 'عدد المحاولات' => $strikes], admin_url('user-edit.php?user_id=' . $uid));
        }
    }
    return $clean;
}

/* ───────────── أنواع المحتوى ───────────── */

add_action('init', function () {
    register_post_type('abz_task', [
        'labels' => ['name' => 'إنابة', 'singular_name' => 'مهمة', 'all_items' => 'كل المهام', 'edit_item' => 'المهمة'],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_icon' => 'dashicons-networking',
        'menu_position' => 4,
        'supports' => ['title', 'editor', 'author'],
        'capability_type' => 'post',
        'capabilities' => ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => true,
    ]);
    foreach (['abz_offer' => 'عروض', 'abz_ledger' => 'حركات الأرصدة'] as $type => $label) {
        register_post_type($type, ['label' => $label, 'public' => false, 'show_ui' => false, 'supports' => ['title', 'author']]);
    }
}, 6);

function abz_delegate_url(string $view = '', array $args = []): string
{
    $url = home_url('/e-delegate/');
    return $view === '' ? $url : add_query_arg(['view' => $view] + $args, $url);
}

function abz_task_url(int $task_id): string
{
    return abz_delegate_url('task', ['id' => $task_id]);
}

function abz_task_get(int $task_id): ?WP_Post
{
    $post = get_post($task_id);
    return $post && $post->post_type === 'abz_task' ? $post : null;
}

function abz_task_status(int $task_id): string
{
    return (string) get_post_meta($task_id, 'abz_status', true) ?: 'open';
}

function abz_task_log(int $task_id, string $text): void
{
    $log = abz_list(get_post_meta($task_id, 'abz_log', true));
    $log[] = [current_time('mysql'), $text];
    update_post_meta($task_id, 'abz_log', array_slice($log, -40));
}

function abz_task_set_status(int $task_id, string $status, string $log = ''): void
{
    update_post_meta($task_id, 'abz_status', $status);
    update_post_meta($task_id, 'abz_status_at', time());
    abz_task_log($task_id, $log ?: 'الحالة: ' . (abz_delegate_statuses()[$status] ?? $status));
}

/** إشعار داخل الموقع + بريد للمستخدم */
function abz_delegate_notice(int $user_id, string $text, string $url, bool $email = true): void
{
    $notices = array_filter(abz_list(get_user_meta($user_id, 'abz_notices', true)), 'is_array');
    array_unshift($notices, ['t' => time(), 'text' => $text, 'url' => $url, 'read' => 0]);
    update_user_meta($user_id, 'abz_notices', array_slice($notices, 0, 50));
    $user = get_userdata($user_id);
    if ($email && $user) {
        wp_mail($user->user_email, '[إنابة] ' . $text, $text . "\n\n" . $url . "\n\n— " . get_bloginfo('name'), ['Content-Type: text/plain; charset=UTF-8']);
    }
}

function abz_unread_notices(int $user_id): int
{
    return count(array_filter(abz_list(get_user_meta($user_id, 'abz_notices', true)), fn($n) => is_array($n) && empty($n['read'])));
}

/** المحامون المسجّلون في محافظة (عدا صاحب المهمة) */
function abz_delegate_lawyers_in(string $gov, int $exclude = 0): array
{
    $users = get_users([
        'role__in' => ['abz_lawyer', 'abz_law_firm', 'abz_partner'],
        'meta_query' => [['key' => 'abz_govs', 'value' => '"' . $gov . '"', 'compare' => 'LIKE']],
        'exclude' => $exclude ? [$exclude] : [],
        'number' => 300,
        'fields' => 'ID',
    ]);
    return array_map('intval', $users);
}

function abz_user_rating(int $user_id): array
{
    $tasks = get_posts(['post_type' => 'abz_task', 'numberposts' => 500, 'fields' => 'ids', 'meta_query' => [['key' => 'abz_executor', 'value' => $user_id], ['key' => 'abz_status', 'value' => 'completed']]]);
    $ratings = array_filter(array_map(fn($id) => (int) get_post_meta($id, 'abz_rating', true), $tasks));
    return ['avg' => $ratings ? round(array_sum($ratings) / count($ratings), 1) : 0, 'count' => count($ratings), 'done' => count($tasks)];
}

/* ───────────── الأرصدة ───────────── */

function abz_ledger_add(int $user_id, string $type, float $amount, string $status, int $task_id, string $note): int
{
    $id = wp_insert_post(['post_type' => 'abz_ledger', 'post_status' => 'private', 'post_author' => $user_id, 'post_title' => $note], true);
    if (is_wp_error($id)) {
        return 0;
    }
    update_post_meta($id, 'abz_type', $type);
    update_post_meta($id, 'abz_amount', round($amount, 2));
    update_post_meta($id, 'abz_status', $status);
    update_post_meta($id, 'abz_task', $task_id);
    return (int) $id;
}

function abz_wallet(int $user_id): array
{
    $entries = get_posts(['post_type' => 'abz_ledger', 'post_status' => 'private', 'author' => $user_id, 'numberposts' => 1000, 'orderby' => 'date', 'order' => 'DESC']);
    $w = ['pending' => 0.0, 'available' => 0.0, 'requested' => 0.0, 'paid' => 0.0, 'earned' => 0.0, 'held' => 0.0, 'entries' => $entries];
    foreach ($entries as $entry) {
        $amount = (float) get_post_meta($entry->ID, 'abz_amount', true);
        $type = (string) get_post_meta($entry->ID, 'abz_type', true);
        $status = (string) get_post_meta($entry->ID, 'abz_status', true);
        if ($type === 'earning') {
            $w['earned'] += $amount;
            if ((int) get_post_meta($entry->ID, 'abz_available_at', true) > time()) {
                $w['pending'] += $amount; // محجوز حتى انتهاء فترة الحجز
            } else {
                $w['available'] += $amount;
            }
        } elseif ($type === 'payout' && $status !== 'rejected') {
            $w['available'] += $amount; // سالب
            $w[$status === 'paid' ? 'paid' : 'requested'] += -$amount;
        }
    }
    $held = get_posts(['post_type' => 'abz_task', 'numberposts' => 200, 'fields' => 'ids', 'meta_query' => [['key' => 'abz_executor', 'value' => $user_id], ['key' => 'abz_status', 'value' => ['in_progress', 'delivered', 'disputed'], 'compare' => 'IN']]]);
    foreach ($held as $task_id) {
        $w['held'] += (float) get_post_meta($task_id, 'abz_payout', true);
    }
    return $w;
}

/* ───────────── منتج الدفع المخفي ───────────── */

function abz_delegate_product_id(): int
{
    $id = (int) get_option('abz_delegate_product');
    if ($id && get_post_status($id) === 'publish') {
        return $id;
    }
    if (!class_exists('WC_Product_Simple')) {
        return 0;
    }
    $product = new WC_Product_Simple();
    $product->set_name('خدمة إنابة');
    $product->set_slug('abz-e-delegate-service');
    $product->set_status('publish');
    $product->set_catalog_visibility('hidden');
    $product->set_virtual(true);
    $product->set_regular_price('0');
    $product->set_reviews_allowed(false);
    $id = $product->save();
    update_option('abz_delegate_product', $id, false);
    return (int) $id;
}

// منتج داخلي: لا يُضاف إلى السلة يدوياً ولا تُعرض صفحته — يُستخدم فقط في طلبات الدفع التي تنشئها المنصّة
add_filter('woocommerce_add_to_cart_validation', function ($valid, $product_id) {
    if ((int) $product_id === (int) get_option('abz_delegate_product')) {
        wc_add_notice('هذه الخدمة تُطلب من صفحة إنابة فقط.', 'error');
        return false;
    }
    return $valid;
}, 10, 2);
add_action('template_redirect', function () {
    if (is_singular('product') && (int) get_queried_object_id() === (int) get_option('abz_delegate_product')) {
        wp_safe_redirect(abz_delegate_url(), 302);
        exit;
    }
});

/* ───────────── الإجراءات ───────────── */

function abz_delegate_guard(string $action, bool $eligible = true): int
{
    if (!is_user_logged_in()) {
        wp_safe_redirect(wp_login_url(abz_delegate_url()));
        exit;
    }
    check_admin_referer($action);
    $uid = get_current_user_id();
    if ($eligible && !abz_delegate_can($uid)) {
        wp_die('إنابة متاحة للمحامين ومكاتب المحاماة وشركاء المؤسسة بعد اعتماد حساباتهم.', 403);
    }
    return $uid;
}

function abz_delegate_back(string $url, string $msg = ''): void
{
    wp_safe_redirect($msg !== '' ? add_query_arg('msg', $msg, $url) : $url);
    exit;
}

add_action('admin_post_abz_delegate_profile', function () {
    $uid = abz_delegate_guard('abz_delegate_profile');
    $govs = array_values(array_intersect(ABZ_GOVS, array_map('sanitize_text_field', (array) wp_unslash($_POST['govs'] ?? []))));
    update_user_meta($uid, 'abz_govs', $govs);
    update_user_meta($uid, 'abz_delegate_bio', abz_clean_text((string) wp_unslash($_POST['bio'] ?? ''), 500));
    abz_delegate_back(abz_delegate_url('settings'), 'saved');
});

add_action('admin_post_abz_task_create', function () {
    $uid = abz_delegate_guard('abz_task_create');
    if (!abz_rate_limit('task_create', 15, DAY_IN_SECONDS)) {
        abz_delegate_back(abz_delegate_url('new'), 'limit');
    }
    $in = wp_unslash($_POST);
    $gov = sanitize_text_field($in['gov'] ?? '');
    $venue = sanitize_key($in['venue'] ?? '');
    $type = sanitize_key($in['type'] ?? '');
    $venue_name = sanitize_text_field(mb_substr((string) ($in['venue_name'] ?? ''), 0, 120));
    $details = abz_clean_text((string) ($in['details'] ?? ''));
    $deadline = sanitize_text_field($in['deadline'] ?? '');
    $budget = max(0, (float) ($in['budget'] ?? 0));
    if (!in_array($gov, ABZ_GOVS, true) || !isset(abz_delegate_venues()[$venue]) || !isset(abz_delegate_types()[$type]) || $venue_name === '' || mb_strlen($details) < 20 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline) || empty($in['agree'])) {
        abz_delegate_back(abz_delegate_url('new'), 'fields');
    }
    [$venue_name] = abz_mask_contacts($venue_name);
    $title = abz_delegate_types()[$type] . ' — ' . $venue_name . ' (' . $gov . ')';
    $task_id = wp_insert_post(['post_type' => 'abz_task', 'post_status' => 'publish', 'post_author' => $uid, 'post_title' => $title, 'post_content' => $details], true);
    if (is_wp_error($task_id)) {
        abz_delegate_back(abz_delegate_url('new'), 'error');
    }
    foreach (['abz_gov' => $gov, 'abz_venue' => $venue, 'abz_venue_name' => $venue_name, 'abz_type' => $type, 'abz_deadline' => $deadline, 'abz_budget' => $budget] as $key => $value) {
        update_post_meta($task_id, $key, $value);
    }
    abz_task_set_status($task_id, 'open', 'نُشرت المهمة');
    $lawyers = abz_delegate_lawyers_in($gov, $uid);
    foreach ($lawyers as $lawyer) {
        abz_delegate_notice($lawyer, 'مهمة جديدة في ' . $gov . ': ' . abz_delegate_types()[$type], abz_task_url($task_id));
    }
    update_post_meta($task_id, 'abz_notified', count($lawyers));
    abz_notify('delegate', 'مهمة جديدة على إنابة', ['المهمة' => $title, 'أُخطر' => count($lawyers) . ' محامياً'], admin_url('post.php?post=' . $task_id . '&action=edit'));
    abz_delegate_back(abz_task_url($task_id), 'posted');
});

add_action('admin_post_abz_offer_create', function () {
    $uid = abz_delegate_guard('abz_offer_create');
    $task_id = (int) ($_POST['task'] ?? 0);
    $task = abz_task_get($task_id);
    $s = abz_delegate_settings();
    $amount = round((float) ($_POST['amount'] ?? 0), 2);
    $days = max(1, min(60, (int) ($_POST['days'] ?? 1)));
    $note = abz_clean_text((string) wp_unslash($_POST['note'] ?? ''), 1000);
    if (!$task || (int) $task->post_author === $uid || abz_task_status($task_id) !== 'open') {
        abz_delegate_back(abz_task_url($task_id), 'closed');
    }
    if ($amount < (float) $s['min_amount'] || empty($_POST['agree'])) {
        abz_delegate_back(abz_task_url($task_id), 'amount');
    }
    $existing = get_posts(['post_type' => 'abz_offer', 'post_parent' => $task_id, 'author' => $uid, 'numberposts' => 1, 'post_status' => 'publish']);
    $offer_id = $existing ? $existing[0]->ID : wp_insert_post(['post_type' => 'abz_offer', 'post_status' => 'publish', 'post_parent' => $task_id, 'post_author' => $uid, 'post_title' => 'عرض على المهمة #' . $task_id]);
    update_post_meta($offer_id, 'abz_amount', $amount);
    update_post_meta($offer_id, 'abz_days', $days);
    update_post_meta($offer_id, 'abz_note', $note);
    update_post_meta($offer_id, 'abz_state', 'pending');
    abz_delegate_notice((int) $task->post_author, ($existing ? 'عرض مُحدَّث' : 'عرض جديد') . ' على مهمتك: ' . abz_money($amount), abz_task_url($task_id));
    abz_notify('delegate', 'عرض جديد على إنابة', ['المهمة' => $task->post_title, 'المبلغ' => abz_money($amount)], admin_url('post.php?post=' . $task_id . '&action=edit'));
    abz_delegate_back(abz_task_url($task_id), 'offered');
});

add_action('admin_post_abz_offer_withdraw', function () {
    $uid = abz_delegate_guard('abz_offer_withdraw');
    $offer = get_post((int) ($_POST['offer'] ?? 0));
    if ($offer && $offer->post_type === 'abz_offer' && (int) $offer->post_author === $uid && get_post_meta($offer->ID, 'abz_state', true) === 'pending' && abz_task_status($offer->post_parent) === 'open') {
        update_post_meta($offer->ID, 'abz_state', 'withdrawn');
    }
    abz_delegate_back(abz_task_url((int) ($offer->post_parent ?? 0)), 'withdrawn');
});

add_action('admin_post_abz_offer_accept', function () {
    $uid = abz_delegate_guard('abz_offer_accept');
    $offer = get_post((int) ($_POST['offer'] ?? 0));
    $task = $offer ? abz_task_get((int) $offer->post_parent) : null;
    if (!$offer || $offer->post_type !== 'abz_offer' || !$task || (int) $task->post_author !== $uid || !in_array(abz_task_status($task->ID), ['open', 'awaiting_payment'], true) || get_post_meta($offer->ID, 'abz_state', true) !== 'pending') {
        abz_delegate_back(abz_task_url((int) ($task->ID ?? 0)), 'invalid');
    }
    if (!function_exists('wc_create_order') || !abz_delegate_product_id()) {
        abz_delegate_back(abz_task_url($task->ID), 'payments');
    }
    // طلب دفع سابق لم يُدفع يُلغى قبل إنشاء الجديد
    $old_order = (int) get_post_meta($task->ID, 'abz_order', true);
    if ($old_order && ($old = wc_get_order($old_order)) && $old->has_status(['pending', 'failed'])) {
        $old->update_status('cancelled', 'استُبدل بطلب دفع لعرض آخر.');
    }
    $fees = abz_delegate_fees((float) get_post_meta($offer->ID, 'abz_amount', true));
    $user = wp_get_current_user();
    $order = wc_create_order(['customer_id' => $uid, 'created_via' => 'abz_delegate']);
    $order->add_product(wc_get_product(abz_delegate_product_id()), 1, [
        'name' => 'إنابة — مهمة #' . $task->ID . ' (أتعاب ' . abz_money($fees['amount']) . ' + رسوم المنصّة ' . abz_money($fees['buyer_fee']) . ')',
        'subtotal' => $fees['buyer_total'],
        'total' => $fees['buyer_total'],
    ]);
    $order->set_address([
        'first_name' => $user->first_name ?: $user->display_name,
        'last_name' => $user->last_name ?: 'NA',
        'email' => $user->user_email,
        'phone' => (string) get_user_meta($uid, 'billing_phone', true) ?: 'NA',
        'country' => 'EG',
        'city' => (string) get_post_meta($task->ID, 'abz_gov', true),
        'address_1' => 'NA',
    ], 'billing');
    $order->update_meta_data('_abz_task_id', $task->ID);
    $order->update_meta_data('_abz_offer_id', $offer->ID);
    $order->calculate_totals(false);
    $order->set_status('pending');
    $order->save();
    update_post_meta($task->ID, 'abz_order', $order->get_id());
    update_post_meta($task->ID, 'abz_pending_offer', $offer->ID);
    abz_task_set_status($task->ID, 'awaiting_payment', 'اختير عرض ' . abz_alias((int) $offer->post_author) . ' — بانتظار الدفع');
    wp_safe_redirect($order->get_checkout_payment_url());
    exit;
});

/** تأكيد الدفع: المبلغ محجوز والمهمة تبدأ */
function abz_delegate_paid($order_id): void
{
    $order = wc_get_order($order_id);
    $task_id = $order ? (int) $order->get_meta('_abz_task_id') : 0;
    if (!$task_id || $order->get_meta('_abz_task_started') || !$order->is_paid()) {
        return;
    }
    $offer = get_post((int) $order->get_meta('_abz_offer_id'));
    $task = abz_task_get($task_id);
    if (!$task || !$offer) {
        return;
    }
    // دفعة لطلب لم يعد هو طلب المهمة الحالي، أو لمهمة بدأت بالفعل: لا تُعتمد، وتُحال للإدارة لردّها
    if ((int) get_post_meta($task_id, 'abz_order', true) !== (int) $order->get_id() || !in_array(abz_task_status($task_id), ['open', 'awaiting_payment'], true)) {
        $order->update_meta_data('_abz_task_started', 'conflict');
        $order->add_order_note('تنبيه: هذه الدفعة لا تخص الطلب الحالي للمهمة #' . $task_id . ' أو أن المهمة بدأت بدفعة أخرى. راجعها ونفّذ الاسترداد من زر «استرداد».');
        $order->save();
        abz_notify('delegate', 'دفعة مكرّرة أو قديمة على إنابة — تحتاج استرداداً', ['المهمة' => $task->post_title, 'الطلب' => '#' . $order->get_id()], $order->get_edit_order_url());
        return;
    }
    $fees = abz_delegate_fees((float) get_post_meta($offer->ID, 'abz_amount', true));
    $executor = (int) $offer->post_author;
    update_post_meta($task_id, 'abz_executor', $executor);
    update_post_meta($task_id, 'abz_offer', $offer->ID);
    foreach (['abz_amount' => $fees['amount'], 'abz_buyer_fee' => $fees['buyer_fee'], 'abz_seller_fee' => $fees['seller_fee'], 'abz_payout' => $fees['payout']] as $key => $value) {
        update_post_meta($task_id, $key, $value);
    }
    update_post_meta($offer->ID, 'abz_state', 'accepted');
    foreach (get_posts(['post_type' => 'abz_offer', 'post_parent' => $task_id, 'numberposts' => 200, 'exclude' => [$offer->ID]]) as $other) {
        if (get_post_meta($other->ID, 'abz_state', true) === 'pending') {
            update_post_meta($other->ID, 'abz_state', 'rejected');
        }
    }
    $order->update_meta_data('_abz_task_started', 1);
    $order->save();
    abz_task_set_status($task_id, 'in_progress', 'تم الدفع — المبلغ محجوز لدى المنصّة حتى تأكيد التنفيذ');
    abz_delegate_notice($executor, 'تم قبول عرضك وبدأت المهمة: ' . $task->post_title, abz_task_url($task_id));
    abz_delegate_notice((int) $task->post_author, 'تم الدفع وبدأ التنفيذ: ' . $task->post_title, abz_task_url($task_id), false);
    abz_notify('delegate', 'دفعة محجوزة لمهمة على إنابة', ['المهمة' => $task->post_title, 'المدفوع' => abz_money($fees['buyer_total']), 'عمولة المنصّة' => abz_money($fees['buyer_fee'] + $fees['seller_fee'])], $order->get_edit_order_url());
}
add_action('woocommerce_payment_complete', 'abz_delegate_paid');
add_action('woocommerce_order_status_processing', 'abz_delegate_paid');
add_action('woocommerce_order_status_completed', 'abz_delegate_paid');

/** صاحب المهمة أو المنفّذ — وإلا يُرفض */
function abz_task_participant(int $task_id, int $uid): string
{
    $task = abz_task_get($task_id);
    if (!$task) {
        return '';
    }
    if ((int) $task->post_author === $uid) {
        return 'owner';
    }
    if ((int) get_post_meta($task_id, 'abz_executor', true) === $uid) {
        return 'executor';
    }
    return user_can($uid, 'manage_options') ? 'admin' : '';
}

add_action('admin_post_abz_task_message', function () {
    $uid = abz_delegate_guard('abz_task_message', false);
    $task_id = (int) ($_POST['task'] ?? 0);
    $role = abz_task_participant($task_id, $uid);
    if (!$role || !in_array(abz_task_status($task_id), ['in_progress', 'delivered', 'disputed'], true)) {
        abz_delegate_back(abz_task_url($task_id), 'invalid');
    }
    $text = abz_clean_text((string) wp_unslash($_POST['text'] ?? ''), 2000);
    $file = abz_task_store_file($task_id);
    if ($text === '' && !$file) {
        abz_delegate_back(abz_task_url($task_id) . '#messages');
    }
    abz_task_add_message($task_id, $uid, $text, $file);
    $task = abz_task_get($task_id);
    $other = $role === 'owner' ? (int) get_post_meta($task_id, 'abz_executor', true) : (int) $task->post_author;
    abz_delegate_notice($other, 'رسالة جديدة في المهمة: ' . $task->post_title, abz_task_url($task_id) . '#messages');
    abz_delegate_back(abz_task_url($task_id) . '#messages');
});

function abz_task_add_message(int $task_id, int $uid, string $text, ?array $file): void
{
    $comment_id = wp_insert_comment([
        'comment_post_ID' => $task_id,
        'user_id' => $uid,
        'comment_author' => abz_alias($uid),
        'comment_content' => $text !== '' ? $text : '(مرفق)',
        'comment_type' => 'abz_msg',
        'comment_approved' => 1,
    ]);
    if ($comment_id && $file) {
        update_comment_meta($comment_id, 'abz_file', $file);
    }
}

/** مرفق رسالة: PDF أو صورة حتى 8 ميجابايت، في مجلّد محمي */
function abz_task_store_file(int $task_id): ?array
{
    $file = $_FILES['file'] ?? null; // phpcs:ignore -- يُفحص أدناه
    if (!$file || empty($file['tmp_name']) || !empty($file['error'])) {
        return null;
    }
    $check = wp_check_filetype_and_ext($file['tmp_name'], (string) $file['name']);
    $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    if ((int) $file['size'] > 8 * MB_IN_BYTES || !in_array($check['type'] ?? '', $allowed, true)) {
        return null;
    }
    $dir = trailingslashit(wp_upload_dir()['basedir']) . 'abz-private/tasks/' . $task_id;
    if (!wp_mkdir_p($dir)) {
        return null;
    }
    $root = dirname($dir, 2);
    if (!file_exists($root . '/.htaccess')) {
        file_put_contents($root . '/.htaccess', "deny from all\n");
    }
    $name = wp_generate_password(20, false) . '.' . $check['ext'];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return null;
    }
    return ['path' => 'tasks/' . $task_id . '/' . $name, 'name' => sanitize_file_name((string) $file['name']), 'type' => $check['type']];
}

add_action('admin_post_abz_task_file', function () {
    $uid = get_current_user_id();
    $comment = get_comment((int) ($_GET['msg'] ?? 0));
    if (!$uid || !$comment || $comment->comment_type !== 'abz_msg' || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'] ?? '')), 'abz_task_file_' . $comment->comment_ID) || !abz_task_participant((int) $comment->comment_post_ID, $uid)) {
        wp_die('غير مصرّح.', 403);
    }
    $file = (array) get_comment_meta($comment->comment_ID, 'abz_file', true);
    $path = trailingslashit(wp_upload_dir()['basedir']) . 'abz-private/' . ($file['path'] ?? '');
    if (empty($file['path']) || str_contains($file['path'], '..') || !is_readable($path)) {
        wp_die('الملف غير موجود.', 404);
    }
    nocache_headers();
    header('Content-Type: ' . $file['type']);
    header('Content-Disposition: attachment; filename="' . rawurlencode($file['name']) . '"');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
});

add_action('admin_post_abz_task_deliver', function () {
    $uid = abz_delegate_guard('abz_task_deliver', false);
    $task_id = (int) ($_POST['task'] ?? 0);
    if (abz_task_participant($task_id, $uid) !== 'executor' || abz_task_status($task_id) !== 'in_progress') {
        abz_delegate_back(abz_task_url($task_id), 'invalid');
    }
    $note = abz_clean_text((string) wp_unslash($_POST['note'] ?? ''), 2000);
    $file = abz_task_store_file($task_id);
    abz_task_add_message($task_id, $uid, '✅ تسليم: ' . ($note ?: 'تم تنفيذ الإجراء.'), $file);
    update_post_meta($task_id, 'abz_delivered_at', time());
    abz_task_set_status($task_id, 'delivered', 'سلّم المنفّذ المهمة');
    $task = abz_task_get($task_id);
    $days = (int) abz_delegate_settings()['auto_days'];
    abz_delegate_notice((int) $task->post_author, 'تم تسليم مهمتك — راجعها وأكّد خلال ' . $days . ' أيام وإلا تُعتمد تلقائياً', abz_task_url($task_id));
    abz_delegate_back(abz_task_url($task_id), 'delivered');
});

/** إتمام المهمة: يُضاف صافي الأتعاب لرصيد المنفّذ */
function abz_task_complete(int $task_id, string $how): void
{
    if (!in_array(abz_task_status($task_id), ['in_progress', 'delivered', 'disputed'], true)) {
        return;
    }
    $executor = (int) get_post_meta($task_id, 'abz_executor', true);
    $payout = (float) get_post_meta($task_id, 'abz_payout', true);
    $ledger_id = abz_ledger_add($executor, 'earning', $payout, 'available', $task_id, 'أتعاب المهمة #' . $task_id . ' بعد عمولة المنصّة');
    if ($ledger_id) {
        update_post_meta($ledger_id, 'abz_available_at', time() + (int) abz_delegate_settings()['hold_days'] * DAY_IN_SECONDS);
    }
    abz_task_set_status($task_id, 'completed', $how);
    $order = function_exists('wc_get_order') ? wc_get_order((int) get_post_meta($task_id, 'abz_order', true)) : null;
    if ($order && !$order->has_status('completed')) {
        $order->update_status('completed', 'اكتملت مهمة إنابة #' . $task_id);
    }
    $task = abz_task_get($task_id);
    abz_delegate_notice($executor, 'اكتملت المهمة وأُضيف ' . abz_money($payout) . ' إلى رصيدك', abz_delegate_url('wallet'));
    abz_notify('delegate', 'اكتملت مهمة على إنابة', ['المهمة' => $task->post_title, 'صافي المنفّذ' => abz_money($payout)], admin_url('post.php?post=' . $task_id . '&action=edit'));
}

add_action('admin_post_abz_task_complete', function () {
    $uid = abz_delegate_guard('abz_task_complete', false);
    $task_id = (int) ($_POST['task'] ?? 0);
    if (abz_task_participant($task_id, $uid) !== 'owner' || !in_array(abz_task_status($task_id), ['in_progress', 'delivered'], true)) {
        abz_delegate_back(abz_task_url($task_id), 'invalid');
    }
    abz_task_complete($task_id, 'أكّد صاحب المهمة تمام التنفيذ');
    abz_delegate_back(abz_task_url($task_id) . '#rate', 'completed');
});

add_action('admin_post_abz_task_rate', function () {
    $uid = abz_delegate_guard('abz_task_rate', false);
    $task_id = (int) ($_POST['task'] ?? 0);
    $rating = max(1, min(5, (int) ($_POST['rating'] ?? 0)));
    if (abz_task_participant($task_id, $uid) !== 'owner' || abz_task_status($task_id) !== 'completed' || get_post_meta($task_id, 'abz_rating', true)) {
        abz_delegate_back(abz_task_url($task_id), 'invalid');
    }
    update_post_meta($task_id, 'abz_rating', $rating);
    update_post_meta($task_id, 'abz_review', abz_clean_text((string) wp_unslash($_POST['review'] ?? ''), 600));
    abz_delegate_notice((int) get_post_meta($task_id, 'abz_executor', true), 'حصلت على تقييم ' . $rating . ' من 5', abz_task_url($task_id), false);
    abz_delegate_back(abz_task_url($task_id), 'rated');
});

add_action('admin_post_abz_task_dispute', function () {
    $uid = abz_delegate_guard('abz_task_dispute', false);
    $task_id = (int) ($_POST['task'] ?? 0);
    $role = abz_task_participant($task_id, $uid);
    if (!in_array($role, ['owner', 'executor'], true) || !in_array(abz_task_status($task_id), ['in_progress', 'delivered'], true)) {
        abz_delegate_back(abz_task_url($task_id), 'invalid');
    }
    $reason = abz_clean_text((string) wp_unslash($_POST['reason'] ?? ''), 1500);
    abz_task_add_message($task_id, $uid, '⚠️ فُتح نزاع: ' . $reason, null);
    abz_task_set_status($task_id, 'disputed', 'فُتح نزاع من ' . ($role === 'owner' ? 'صاحب المهمة' : 'المنفّذ'));
    abz_notify('delegate', 'نزاع جديد على إنابة', ['المهمة' => get_the_title($task_id), '_detail' => $reason], admin_url('admin.php?page=abz-delegate-admin'));
    abz_delegate_back(abz_task_url($task_id), 'disputed');
});

add_action('admin_post_abz_task_cancel', function () {
    $uid = abz_delegate_guard('abz_task_cancel', false);
    $task_id = (int) ($_POST['task'] ?? 0);
    if (abz_task_participant($task_id, $uid) !== 'owner' || !in_array(abz_task_status($task_id), ['open', 'awaiting_payment'], true)) {
        abz_delegate_back(abz_task_url($task_id), 'invalid');
    }
    $order = function_exists('wc_get_order') ? wc_get_order((int) get_post_meta($task_id, 'abz_order', true)) : null;
    if ($order && $order->has_status(['pending', 'failed'])) {
        $order->update_status('cancelled', 'ألغى صاحب المهمة مهمته.');
    }
    abz_task_set_status($task_id, 'cancelled', 'ألغى صاحب المهمة مهمته');
    abz_delegate_back(abz_delegate_url('mine'), 'cancelled');
});

add_action('admin_post_abz_payout_request', function () {
    $uid = abz_delegate_guard('abz_payout_request');
    $wallet = abz_wallet($uid);
    $min = (float) abz_delegate_settings()['min_payout'];
    $amount = round(min((float) ($_POST['amount'] ?? 0), $wallet['available']), 2);
    $method = sanitize_text_field(mb_substr((string) wp_unslash($_POST['method'] ?? ''), 0, 200));
    if ($amount < $min || $method === '') {
        abz_delegate_back(abz_delegate_url('wallet'), 'payout_min');
    }
    $id = abz_ledger_add($uid, 'payout', -$amount, 'requested', 0, 'طلب سحب رصيد');
    update_post_meta($id, 'abz_method', $method);
    abz_notify('delegate', 'طلب سحب رصيد من إنابة', ['المحامي' => abz_alias($uid), 'المبلغ' => abz_money($amount)], admin_url('admin.php?page=abz-delegate-admin'));
    abz_delegate_back(abz_delegate_url('wallet'), 'payout_sent');
});

/* اعتماد تلقائي للمهام المسلَّمة بعد المهلة (WP-cron لا يعمل على هذه الاستضافة) */
add_action('init', function () {
    if (get_transient('abz_delegate_sweep')) {
        return;
    }
    set_transient('abz_delegate_sweep', 1, HOUR_IN_SECONDS);
    $limit = time() - (int) abz_delegate_settings()['auto_days'] * DAY_IN_SECONDS;
    foreach (get_posts(['post_type' => 'abz_task', 'numberposts' => 50, 'fields' => 'ids', 'meta_query' => [['key' => 'abz_status', 'value' => 'delivered'], ['key' => 'abz_delivered_at', 'value' => $limit, 'compare' => '<', 'type' => 'NUMERIC']]]) as $task_id) {
        abz_task_complete((int) $task_id, 'اعتُمدت تلقائياً بعد انقضاء مهلة المراجعة');
    }
}, 30);

/* رسائل المهام ليست تعليقات عامة: تُستبعد من كل استعلامات التعليقات إلا إذا طُلبت صراحةً */
add_action('pre_get_comments', function (WP_Comment_Query $query) {
    $type = (array) ($query->query_vars['type'] ?? []);
    $in = (array) ($query->query_vars['type__in'] ?? []);
    if (in_array('abz_msg', $type, true) || in_array('abz_msg', $in, true)) {
        return;
    }
    $query->query_vars['type__not_in'] = array_merge((array) ($query->query_vars['type__not_in'] ?? []), ['abz_msg']);
});
add_filter('comment_feed_where', fn($where) => $where . " AND comment_type <> 'abz_msg'");

/* ───────────── لوحة الإدارة: النزاعات والسحب والإعدادات ───────────── */

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=abz_task', 'النزاعات وطلبات السحب', 'النزاعات والسحب', 'manage_options', 'abz-delegate-admin', 'abz_render_delegate_admin');
});

add_action('admin_post_abz_delegate_admin', function () {
    if (!current_user_can('manage_options')) {
        wp_die('غير مصرّح.', 403);
    }
    check_admin_referer('abz_delegate_admin');
    $do = sanitize_key($_POST['do'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($do === 'release' && abz_task_status($id) === 'disputed') {
        abz_task_complete($id, 'حسمت الإدارة النزاع لصالح المنفّذ');
    } elseif ($do === 'refund' && abz_task_status($id) === 'disputed') {
        abz_task_set_status($id, 'cancelled', 'حسمت الإدارة النزاع بردّ المبلغ لصاحب المهمة');
        $order = function_exists('wc_get_order') ? wc_get_order((int) get_post_meta($id, 'abz_order', true)) : null;
        if ($order) {
            $order->add_order_note('حُسم النزاع بردّ المبلغ: نفّذ الاسترداد من زر «استرداد» في هذا الطلب.');
        }
    } elseif (in_array($do, ['paid', 'reject'], true) && get_post_type($id) === 'abz_ledger' && get_post_meta($id, 'abz_status', true) === 'requested') {
        update_post_meta($id, 'abz_status', $do === 'paid' ? 'paid' : 'rejected');
        abz_delegate_notice((int) get_post_field('post_author', $id), $do === 'paid' ? 'تم تحويل طلب السحب' : 'تعذّر تنفيذ طلب السحب — راجع بيانات التحويل', abz_delegate_url('wallet'));
    } elseif ($do === 'settings') {
        $in = wp_unslash($_POST['s'] ?? []);
        update_option('abz_delegate', [
            'buyer_fee' => max(0, min(50, (float) ($in['buyer_fee'] ?? 20))),
            'seller_fee' => max(0, min(50, (float) ($in['seller_fee'] ?? 20))),
            'min_fee' => max(0, (float) ($in['min_fee'] ?? 50)),
            'hold_days' => max(0, min(60, (int) ($in['hold_days'] ?? 10))),
            'auto_days' => max(1, min(30, (int) ($in['auto_days'] ?? 3))),
            'min_amount' => max(1, (float) ($in['min_amount'] ?? 100)),
            'min_payout' => max(1, (float) ($in['min_payout'] ?? 200)),
        ], false);
    }
    wp_safe_redirect(admin_url('admin.php?page=abz-delegate-admin&done=1'));
    exit;
});

function abz_render_delegate_admin(): void
{
    $s = abz_delegate_settings();
    $disputes = get_posts(['post_type' => 'abz_task', 'numberposts' => 50, 'meta_key' => 'abz_status', 'meta_value' => 'disputed']);
    $payouts = get_posts(['post_type' => 'abz_ledger', 'post_status' => 'private', 'numberposts' => 100, 'meta_query' => [['key' => 'abz_type', 'value' => 'payout'], ['key' => 'abz_status', 'value' => 'requested']]]);
    $button = function (string $do, int $id, string $label, string $confirm = '') {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">';
        wp_nonce_field('abz_delegate_admin');
        echo '<input type="hidden" name="action" value="abz_delegate_admin"><input type="hidden" name="do" value="' . esc_attr($do) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
        echo '<button class="button"' . ($confirm ? ' onclick="return confirm(\'' . esc_js($confirm) . '\')"' : '') . '>' . esc_html($label) . '</button></form> ';
    };
    echo '<div class="wrap" dir="rtl"><h1>إنابة — النزاعات وطلبات السحب</h1>';
    echo '<h2>النزاعات (' . count($disputes) . ')</h2>';
    if (!$disputes) {
        echo '<p>لا نزاعات مفتوحة.</p>';
    }
    foreach ($disputes as $task) {
        echo '<div class="card" style="max-width:none"><h3><a href="' . esc_url(abz_task_url($task->ID)) . '" target="_blank">' . esc_html($task->post_title) . '</a></h3>';
        echo '<p>المبلغ المحجوز: ' . esc_html(abz_money((float) get_post_meta($task->ID, 'abz_amount', true))) . ' — المنفّذ: ' . esc_html(abz_alias((int) get_post_meta($task->ID, 'abz_executor', true))) . '</p>';
        $button('release', $task->ID, 'اعتمد التنفيذ وحوّل للمنفّذ', 'تأكيد: إضافة الأتعاب لرصيد المنفّذ؟');
        $button('refund', $task->ID, 'ألغِ المهمة وردّ المبلغ', 'تأكيد: إلغاء المهمة؟ ستنفّذ الاسترداد يدوياً من الطلب.');
        echo '</div>';
    }
    echo '<h2>طلبات سحب الأرصدة (' . count($payouts) . ')</h2>';
    if (!$payouts) {
        echo '<p>لا طلبات معلّقة.</p>';
    }
    foreach ($payouts as $entry) {
        $user = get_userdata((int) $entry->post_author);
        echo '<div class="card" style="max-width:none"><p><strong>' . esc_html(abz_money(-(float) get_post_meta($entry->ID, 'abz_amount', true))) . '</strong> — ' . esc_html($user ? $user->display_name . ' (' . $user->user_email . ')' : '') . ' — ' . esc_html(get_the_date('j F Y', $entry)) . '</p>';
        echo '<p>بيانات التحويل: ' . esc_html((string) get_post_meta($entry->ID, 'abz_method', true)) . '</p>';
        $button('paid', $entry->ID, 'تم التحويل', 'تأكيد: حوّلت المبلغ فعلاً؟');
        $button('reject', $entry->ID, 'رفض');
        echo '</div>';
    }
    echo '<h2>الإعدادات</h2><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('abz_delegate_admin');
    echo '<input type="hidden" name="action" value="abz_delegate_admin"><input type="hidden" name="do" value="settings"><table class="form-table">';
    foreach (['buyer_fee' => 'رسوم المنصّة على صاحب المهمة (%)', 'seller_fee' => 'عمولة المنصّة من المنفّذ (%)', 'min_fee' => 'أقل عمولة لكل طرف (ج.م)', 'hold_days' => 'أيام حجز الأرباح قبل السحب', 'auto_days' => 'أيام الاعتماد التلقائي بعد التسليم', 'min_amount' => 'أقل قيمة للعرض (ج.م)', 'min_payout' => 'أقل مبلغ للسحب (ج.م)'] as $key => $label) {
        echo '<tr><th>' . esc_html($label) . '</th><td><input type="number" step="0.5" name="s[' . esc_attr($key) . ']" value="' . esc_attr((string) $s[$key]) . '"></td></tr>';
    }
    echo '</table><p><button class="button button-primary">حفظ</button></p></form></div>';
}

/* أعمدة قائمة المهام في اللوحة */
add_filter('manage_abz_task_posts_columns', fn($c) => ['cb' => $c['cb'], 'title' => 'المهمة', 'abz_status' => 'الحالة', 'abz_amount' => 'القيمة', 'date' => 'التاريخ']);
add_action('manage_abz_task_posts_custom_column', function ($column, $post_id) {
    if ($column === 'abz_status') {
        echo esc_html(abz_delegate_statuses()[abz_task_status($post_id)] ?? '');
    } elseif ($column === 'abz_amount') {
        $amount = (float) get_post_meta($post_id, 'abz_amount', true);
        echo $amount ? esc_html(abz_money($amount)) : '—';
    }
}, 10, 2);

/* ───────────── واجهة تطبيق إنابة (inaba/v1): المرحلة 1 — الحسابات ───────────── */

function inaba_token_hash(string $token): string
{
    return hash('sha256', $token . wp_salt('auth'));
}

function inaba_token_issue(int $user_id): string
{
    $token = $user_id . '.' . wp_generate_password(48, false, false);
    $tokens = get_user_meta($user_id, 'inaba_tokens', true);
    $tokens = is_array($tokens) ? $tokens : [];
    $now = time();
    foreach ($tokens as $hash => $expires) {
        if ((int) $expires < $now) {
            unset($tokens[$hash]);
        }
    }
    $tokens[inaba_token_hash($token)] = $now + 30 * DAY_IN_SECONDS;
    $tokens = array_slice($tokens, -5, null, true);
    update_user_meta($user_id, 'inaba_tokens', $tokens);
    return $token;
}

function inaba_request_token(): string
{
    $header = (string) ($_SERVER['HTTP_X_INABA_TOKEN'] ?? '');
    if ($header === '') {
        $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (stripos($auth, 'Bearer ') === 0) {
            $header = trim(substr($auth, 7));
        }
    }
    return $header;
}

add_filter('determine_current_user', function ($user_id) {
    if ($user_id) {
        return $user_id;
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if (strpos($uri, 'inaba/v1') === false) {
        return $user_id;
    }
    $token = inaba_request_token();
    if ($token === '' || strpos($token, '.') === false) {
        return $user_id;
    }
    $uid = (int) strtok($token, '.');
    $tokens = $uid ? get_user_meta($uid, 'inaba_tokens', true) : [];
    $hash = inaba_token_hash($token);
    if (is_array($tokens) && isset($tokens[$hash]) && (int) $tokens[$hash] >= time()) {
        return $uid;
    }
    return $user_id;
}, 20);

function inaba_user_payload(int $user_id): array
{
    $user = get_userdata($user_id);
    [$type, $status] = abz_account_state($user_id);
    $govs = get_user_meta($user_id, 'abz_govs', true);
    return [
        'id' => $user_id,
        'alias' => abz_alias($user_id),
        'name' => $user ? $user->display_name : '',
        'email' => $user ? $user->user_email : '',
        'account_type' => $type,
        'account_status' => $status,
        'can_delegate' => abz_delegate_can($user_id),
        'governorates' => is_array($govs) ? array_values($govs) : [],
        'rating' => abz_user_rating($user_id),
        'unread_notices' => abz_unread_notices($user_id),
    ];
}

function inaba_need_user()
{
    $uid = get_current_user_id();
    return $uid ? $uid : new WP_Error('inaba_auth', 'سجّل الدخول أولاً.', ['status' => 401]);
}

add_action('rest_api_init', function () {
    register_rest_route('inaba/v1', '/auth/register', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $req) {
            if (!abz_rate_limit('inaba_register', 5, HOUR_IN_SECONDS)) {
                return new WP_Error('inaba_limit', 'محاولات كثيرة. حاول لاحقاً.', ['status' => 429]);
            }
            $name = sanitize_text_field(mb_substr((string) $req['name'], 0, 80));
            $email = sanitize_email((string) $req['email']);
            $password = (string) $req['password'];
            $types = abz_account_types();
            $type = sanitize_key((string) ($req['account_type'] ?: 'citizen'));
            if (!isset($types[$type])) {
                $type = 'citizen';
            }
            $details = sanitize_textarea_field(mb_substr((string) $req['details'], 0, 600));
            if ($name === '' || !is_email($email) || strlen($password) < 8) {
                return new WP_Error('inaba_fields', 'الاسم والبريد وكلمة مرور من 8 أحرف على الأقل مطلوبة.', ['status' => 400]);
            }
            $needs_review = !empty($types[$type]['review']);
            if ($needs_review && $details === '') {
                return new WP_Error('inaba_details', 'اكتب بيانات التحقّق (رقم القيد بالنقابة أو اسم المكتب).', ['status' => 400]);
            }
            if (email_exists($email)) {
                return new WP_Error('inaba_exists', 'هذا البريد مسجّل. سجّل الدخول.', ['status' => 409]);
            }
            $user_id = wp_insert_user(['user_login' => $email, 'user_email' => $email, 'user_pass' => $password, 'display_name' => $name, 'first_name' => $name, 'role' => 'customer']);
            if (is_wp_error($user_id)) {
                return new WP_Error('inaba_error', 'تعذّر إنشاء الحساب.', ['status' => 400]);
            }
            update_user_meta($user_id, 'abz_account_type', $type);
            update_user_meta($user_id, 'abz_account_status', $needs_review ? 'pending' : 'active');
            update_user_meta($user_id, 'abz_account_details', $details);
            update_user_meta($user_id, 'inaba_source', 'app');
            if ($needs_review) {
                abz_notify('approval', 'حساب من التطبيق ينتظر اعتمادك: ' . ($types[$type]['title'] ?? $type), ['بيانات التحقّق' => mb_substr($details, 0, 160)], admin_url('users.php?abz_status=pending'));
            }
            return ['token' => inaba_token_issue($user_id), 'user' => inaba_user_payload($user_id)];
        },
    ]);
    register_rest_route('inaba/v1', '/auth/login', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $req) {
            if (!abz_rate_limit('inaba_login', 10, 10 * MINUTE_IN_SECONDS)) {
                return new WP_Error('inaba_limit', 'محاولات كثيرة. حاول بعد قليل.', ['status' => 429]);
            }
            $user = wp_authenticate(sanitize_email((string) $req['email']), (string) $req['password']);
            if (is_wp_error($user)) {
                return new WP_Error('inaba_login', 'البريد أو كلمة المرور غير صحيحة.', ['status' => 401]);
            }
            return ['token' => inaba_token_issue((int) $user->ID), 'user' => inaba_user_payload((int) $user->ID)];
        },
    ]);
    register_rest_route('inaba/v1', '/auth/logout', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function () {
            $uid = inaba_need_user();
            if (is_wp_error($uid)) {
                return $uid;
            }
            $tokens = get_user_meta($uid, 'inaba_tokens', true);
            $tokens = is_array($tokens) ? $tokens : [];
            unset($tokens[inaba_token_hash(inaba_request_token())]);
            update_user_meta($uid, 'inaba_tokens', $tokens);
            return ['ok' => true];
        },
    ]);
    register_rest_route('inaba/v1', '/me', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function () {
            $uid = inaba_need_user();
            return is_wp_error($uid) ? $uid : inaba_user_payload($uid);
        },
    ]);
});

/* ───────────── واجهة تطبيق إنابة: المرحلة 2 — المهام والعروض ───────────── */

function inaba_meta_payload(): array
{
    $s = abz_delegate_settings();
    return [
        'governorates' => ABZ_GOVS,
        'venues' => abz_delegate_venues(),
        'types' => abz_delegate_types(),
        'statuses' => abz_delegate_statuses(),
        'fees' => ['buyer_fee_percent' => (float) $s['buyer_fee'], 'seller_fee_percent' => (float) $s['seller_fee'], 'min_offer' => (float) $s['min_amount'], 'auto_confirm_days' => (int) $s['auto_days'], 'min_fee' => (float) $s['min_fee'], 'hold_days' => (int) $s['hold_days']],
    ];
}

function inaba_offer_payload(WP_Post $offer, bool $with_note = true): array
{
    $amount = (float) get_post_meta($offer->ID, 'abz_amount', true);
    $row = [
        'id' => (int) $offer->ID,
        'executor' => abz_alias((int) $offer->post_author),
        'executor_rating' => abz_user_rating((int) $offer->post_author),
        'amount' => $amount,
        'days' => (int) get_post_meta($offer->ID, 'abz_days', true),
        'state' => (string) get_post_meta($offer->ID, 'abz_state', true),
        'fees' => abz_delegate_fees($amount),
    ];
    if ($with_note) {
        $row['note'] = (string) get_post_meta($offer->ID, 'abz_note', true);
    }
    return $row;
}

function inaba_task_payload(WP_Post $task, int $uid, bool $detail = false): array
{
    $id = (int) $task->ID;
    $role = abz_task_participant($id, $uid);
    $offers = get_posts(['post_type' => 'abz_offer', 'post_parent' => $id, 'numberposts' => 100, 'post_status' => 'publish']);
    $row = [
        'id' => $id,
        'title' => $task->post_title,
        'gov' => (string) get_post_meta($id, 'abz_gov', true),
        'venue' => (string) get_post_meta($id, 'abz_venue', true),
        'venue_name' => (string) get_post_meta($id, 'abz_venue_name', true),
        'type' => (string) get_post_meta($id, 'abz_type', true),
        'deadline' => (string) get_post_meta($id, 'abz_deadline', true),
        'budget' => (float) get_post_meta($id, 'abz_budget', true),
        'status' => abz_task_status($id),
        'status_label' => abz_delegate_statuses()[abz_task_status($id)] ?? '',
        'owner' => abz_alias((int) $task->post_author),
        'owner_rating' => inaba_owner_rating((int) $task->post_author),
        'offers_count' => count($offers),
        'role' => $role === 'admin' ? '' : $role,
        'created' => mysql2date('c', $task->post_date_gmt, false),
    ];
    if ($detail) {
        $row['details'] = $task->post_content;
        $mine = array_values(array_filter($offers, fn($o) => (int) $o->post_author === $uid));
        if ($role === 'owner' || $role === 'admin') {
            $row['offers'] = array_map('inaba_offer_payload', $offers);
        } elseif ($mine) {
            $row['my_offer'] = inaba_offer_payload($mine[0]);
        }
        if ($role === 'executor' || $role === 'owner') {
            $executor = (int) get_post_meta($id, 'abz_executor', true);
            $row['executor'] = $executor ? abz_alias($executor) : '';
            $row['log'] = array_slice(abz_list(get_post_meta($id, 'abz_log', true)), -10);
        }
    }
    return $row;
}

function inaba_need_lawyer()
{
    $uid = inaba_need_user();
    if (is_wp_error($uid)) {
        return $uid;
    }
    return abz_delegate_can($uid) ? $uid : new WP_Error('inaba_forbidden', 'إنابة متاحة للمحامين ومكاتب المحاماة بعد اعتماد حساباتهم.', ['status' => 403]);
}

add_action('rest_api_init', function () {
    register_rest_route('inaba/v1', '/meta', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => fn() => inaba_meta_payload(),
    ]);
    register_rest_route('inaba/v1', '/tasks', [
        [
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => function (WP_REST_Request $req) {
                $uid = inaba_need_user();
                if (is_wp_error($uid)) {
                    return $uid;
                }
                $scope = (string) $req['scope'] === 'mine' ? 'mine' : 'open';
                if ($scope === 'open') {
                    $lawyer = inaba_need_lawyer();
                    if (is_wp_error($lawyer)) {
                        return $lawyer;
                    }
                    $meta = [['key' => 'abz_status', 'value' => 'open']];
                    $gov = sanitize_text_field((string) $req['gov']);
                    if ($gov !== '' && in_array($gov, ABZ_GOVS, true)) {
                        $meta[] = ['key' => 'abz_gov', 'value' => $gov];
                    }
                    $type = sanitize_key((string) $req['type']);
                    if ($type !== '' && isset(abz_delegate_types()[$type])) {
                        $meta[] = ['key' => 'abz_type', 'value' => $type];
                    }
                    $tasks = get_posts(['post_type' => 'abz_task', 'post_status' => 'publish', 'numberposts' => 50, 'author__not_in' => [$uid], 'meta_query' => $meta, 'orderby' => 'date', 'order' => 'DESC']);
                } else {
                    $own = get_posts(['post_type' => 'abz_task', 'post_status' => 'publish', 'numberposts' => 100, 'author' => $uid, 'orderby' => 'date', 'order' => 'DESC']);
                    $exec = get_posts(['post_type' => 'abz_task', 'post_status' => 'publish', 'numberposts' => 100, 'meta_query' => [['key' => 'abz_executor', 'value' => $uid]], 'orderby' => 'date', 'order' => 'DESC']);
                    $tasks = array_values(array_unique(array_merge($own, $exec), SORT_REGULAR));
                }
                return ['tasks' => array_map(fn($t) => inaba_task_payload($t, $uid), $tasks)];
            },
        ],
        [
            'methods' => 'POST',
            'permission_callback' => '__return_true',
            'callback' => function (WP_REST_Request $req) {
                $uid = inaba_need_lawyer();
                if (is_wp_error($uid)) {
                    return $uid;
                }
                if (!abz_rate_limit('task_create', 15, DAY_IN_SECONDS)) {
                    return new WP_Error('inaba_limit', 'وصلت للحد اليومي لنشر المهام.', ['status' => 429]);
                }
                $gov = sanitize_text_field((string) $req['gov']);
                $venue = sanitize_key((string) $req['venue']);
                $type = sanitize_key((string) $req['type']);
                $venue_name = sanitize_text_field(mb_substr((string) $req['venue_name'], 0, 120));
                $details = abz_clean_text((string) $req['details']);
                $deadline = sanitize_text_field((string) $req['deadline']);
                $budget = max(0, (float) $req['budget']);
                if (!in_array($gov, ABZ_GOVS, true) || !isset(abz_delegate_venues()[$venue]) || !isset(abz_delegate_types()[$type]) || $venue_name === '' || mb_strlen($details) < 20 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline) || empty($req['agree'])) {
                    return new WP_Error('inaba_fields', 'أكمل الحقول: المحافظة والجهة واسمها ونوع الإجراء والتفاصيل (20 حرفاً على الأقل) وموعد التنفيذ والموافقة على الشروط.', ['status' => 400]);
                }
                [$venue_name] = abz_mask_contacts($venue_name);
                $title = abz_delegate_types()[$type] . ' — ' . $venue_name . ' (' . $gov . ')';
                $task_id = wp_insert_post(['post_type' => 'abz_task', 'post_status' => 'publish', 'post_author' => $uid, 'post_title' => $title, 'post_content' => $details], true);
                if (is_wp_error($task_id)) {
                    return new WP_Error('inaba_error', 'تعذّر نشر المهمة.', ['status' => 500]);
                }
                foreach (['abz_gov' => $gov, 'abz_venue' => $venue, 'abz_venue_name' => $venue_name, 'abz_type' => $type, 'abz_deadline' => $deadline, 'abz_budget' => $budget] as $key => $value) {
                    update_post_meta($task_id, $key, $value);
                }
                abz_task_set_status($task_id, 'open', 'نُشرت المهمة من التطبيق');
                $lawyers = abz_delegate_lawyers_in($gov, $uid);
                foreach ($lawyers as $lawyer) {
                    abz_delegate_notice($lawyer, 'مهمة جديدة في ' . $gov . ': ' . abz_delegate_types()[$type], abz_task_url($task_id));
                }
                update_post_meta($task_id, 'abz_notified', count($lawyers));
                abz_notify('delegate', 'مهمة جديدة على إنابة (من التطبيق)', ['المهمة' => $title, 'أُخطر' => count($lawyers) . ' محامياً'], admin_url('post.php?post=' . $task_id . '&action=edit'));
                return inaba_task_payload(get_post($task_id), $uid, true);
            },
        ],
    ]);
    register_rest_route('inaba/v1', '/tasks/(?P<id>\d+)', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $req) {
            $uid = inaba_need_user();
            if (is_wp_error($uid)) {
                return $uid;
            }
            $task = abz_task_get((int) $req['id']);
            if (!$task || $task->post_status !== 'publish') {
                return new WP_Error('inaba_404', 'المهمة غير موجودة.', ['status' => 404]);
            }
            $role = abz_task_participant($task->ID, $uid);
            $open_to_lawyers = abz_task_status($task->ID) === 'open' && abz_delegate_can($uid);
            if ($role === '' && !$open_to_lawyers) {
                return new WP_Error('inaba_forbidden', 'لا تملك صلاحية عرض هذه المهمة.', ['status' => 403]);
            }
            return inaba_task_payload($task, $uid, true);
        },
    ]);
    register_rest_route('inaba/v1', '/tasks/(?P<id>\d+)/offer', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $req) {
            $uid = inaba_need_lawyer();
            if (is_wp_error($uid)) {
                return $uid;
            }
            $task_id = (int) $req['id'];
            $task = abz_task_get($task_id);
            $s = abz_delegate_settings();
            $amount = round((float) $req['amount'], 2);
            $days = max(1, min(60, (int) $req['days']));
            $note = abz_clean_text((string) $req['note'], 1000);
            if (!$task || (int) $task->post_author === $uid || abz_task_status($task_id) !== 'open') {
                return new WP_Error('inaba_closed', 'المهمة لا تستقبل عروضاً.', ['status' => 409]);
            }
            if ($amount < (float) $s['min_amount'] || empty($req['agree'])) {
                return new WP_Error('inaba_amount', 'الحد الأدنى للعرض ' . abz_money((float) $s['min_amount']) . ' مع الموافقة على الشروط.', ['status' => 400]);
            }
            $existing = get_posts(['post_type' => 'abz_offer', 'post_parent' => $task_id, 'author' => $uid, 'numberposts' => 1, 'post_status' => 'publish']);
            $offer_id = $existing ? $existing[0]->ID : wp_insert_post(['post_type' => 'abz_offer', 'post_status' => 'publish', 'post_parent' => $task_id, 'post_author' => $uid, 'post_title' => 'عرض على المهمة #' . $task_id]);
            update_post_meta($offer_id, 'abz_amount', $amount);
            update_post_meta($offer_id, 'abz_days', $days);
            update_post_meta($offer_id, 'abz_note', $note);
            update_post_meta($offer_id, 'abz_state', 'pending');
            abz_delegate_notice((int) $task->post_author, ($existing ? 'عرض مُحدَّث' : 'عرض جديد') . ' على مهمتك: ' . abz_money($amount), abz_task_url($task_id));
            return inaba_offer_payload(get_post($offer_id));
        },
    ]);
});

/* ───────────── واجهة تطبيق إنابة: المرحلة 3 و4 و5 — الرسائل والتسليم والتقييم والإشعارات ───────────── */

function inaba_owner_rating(int $user_id): array
{
    $tasks = get_posts(['post_type' => 'abz_task', 'numberposts' => 500, 'fields' => 'ids', 'author' => $user_id, 'meta_query' => [['key' => 'abz_status', 'value' => 'completed']]]);
    $ratings = array_filter(array_map(fn($id) => (int) get_post_meta($id, 'abz_rating_by_exec', true), $tasks));
    return ['avg' => $ratings ? round(array_sum($ratings) / count($ratings), 1) : 0, 'count' => count($ratings), 'done' => count($tasks)];
}

function inaba_task_for(WP_REST_Request $req, array $roles, array $statuses)
{
    $uid = inaba_need_user();
    if (is_wp_error($uid)) {
        return $uid;
    }
    $task = abz_task_get((int) $req['id']);
    if (!$task || $task->post_status !== 'publish') {
        return new WP_Error('inaba_404', 'المهمة غير موجودة.', ['status' => 404]);
    }
    $role = abz_task_participant($task->ID, $uid);
    if (!in_array($role, $roles, true)) {
        return new WP_Error('inaba_forbidden', 'لا تملك صلاحية هذا الإجراء على المهمة.', ['status' => 403]);
    }
    if ($statuses && !in_array(abz_task_status($task->ID), $statuses, true)) {
        return new WP_Error('inaba_state', 'حالة المهمة الحالية لا تسمح بهذا الإجراء.', ['status' => 409]);
    }
    return [$uid, $task, $role];
}

add_action('rest_api_init', function () {
    $route = function (string $path, string $method, callable $cb) {
        register_rest_route('inaba/v1', $path, ['methods' => $method, 'permission_callback' => '__return_true', 'callback' => $cb]);
    };

    // الرسائل (المشاركان فقط، بعد بدء التنفيذ)
    $route('/tasks/(?P<id>\d+)/messages', 'GET', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner', 'executor', 'admin'], []);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [$uid, $task] = $ctx;
        $comments = get_comments(['post_id' => $task->ID, 'type' => 'abz_msg', 'status' => 'approve', 'orderby' => 'comment_date_gmt', 'order' => 'ASC', 'number' => 300]);
        return ['messages' => array_map(fn($c) => [
            'id' => (int) $c->comment_ID,
            'from' => (string) $c->comment_author,
            'mine' => (int) $c->user_id === $uid,
            'text' => (string) $c->comment_content,
            'has_file' => (bool) get_comment_meta($c->comment_ID, 'abz_file', true),
            'time' => mysql2date('c', $c->comment_date_gmt, false),
        ], $comments)];
    });
    $route('/tasks/(?P<id>\d+)/messages', 'POST', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner', 'executor'], ['in_progress', 'delivered', 'disputed']);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [$uid, $task, $role] = $ctx;
        if (!abz_rate_limit('inaba_msg', 60, HOUR_IN_SECONDS)) {
            return new WP_Error('inaba_limit', 'رسائل كثيرة. حاول لاحقاً.', ['status' => 429]);
        }
        $text = abz_clean_text((string) $req['text'], 2000);
        if ($text === '') {
            return new WP_Error('inaba_fields', 'اكتب نص الرسالة.', ['status' => 400]);
        }
        abz_task_add_message($task->ID, $uid, $text, null);
        $other = $role === 'owner' ? (int) get_post_meta($task->ID, 'abz_executor', true) : (int) $task->post_author;
        abz_delegate_notice($other, 'رسالة جديدة في المهمة: ' . $task->post_title, abz_task_url($task->ID) . '#messages');
        return ['ok' => true, 'text' => $text];
    });

    // التسليم والإتمام والنزاع والإلغاء (بلا أي حركة دفع: الإتمام يسجّل الرصيد فقط، والسحب يدوي من الإدارة)
    $route('/tasks/(?P<id>\d+)/deliver', 'POST', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['executor'], ['in_progress']);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [$uid, $task] = $ctx;
        $note = abz_clean_text((string) $req['note'], 2000);
        abz_task_add_message($task->ID, $uid, '✅ تسليم: ' . ($note ?: 'تم تنفيذ الإجراء.'), null);
        update_post_meta($task->ID, 'abz_delivered_at', time());
        abz_task_set_status($task->ID, 'delivered', 'سلّم المنفّذ المهمة');
        abz_delegate_notice((int) $task->post_author, 'تم تسليم مهمتك — راجعها وأكّد خلال ' . (int) abz_delegate_settings()['auto_days'] . ' أيام وإلا تُعتمد تلقائياً', abz_task_url($task->ID));
        return ['status' => abz_task_status($task->ID)];
    });
    $route('/tasks/(?P<id>\d+)/complete', 'POST', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner'], ['in_progress', 'delivered']);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [, $task] = $ctx;
        abz_task_complete($task->ID, 'أكّد صاحب المهمة تمام التنفيذ');
        return ['status' => abz_task_status($task->ID)];
    });
    $route('/tasks/(?P<id>\d+)/dispute', 'POST', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner', 'executor'], ['in_progress', 'delivered']);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [$uid, $task, $role] = $ctx;
        $reason = abz_clean_text((string) $req['reason'], 1500);
        if ($reason === '') {
            return new WP_Error('inaba_fields', 'اكتب سبب النزاع.', ['status' => 400]);
        }
        abz_task_add_message($task->ID, $uid, '⚠️ فُتح نزاع: ' . $reason, null);
        abz_task_set_status($task->ID, 'disputed', 'فُتح نزاع من ' . ($role === 'owner' ? 'صاحب المهمة' : 'المنفّذ'));
        abz_notify('delegate', 'نزاع جديد على إنابة', ['المهمة' => $task->post_title, '_detail' => $reason], admin_url('admin.php?page=abz-delegate-admin'));
        return ['status' => abz_task_status($task->ID)];
    });
    $route('/tasks/(?P<id>\d+)/cancel', 'POST', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner'], ['open', 'awaiting_payment']);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [, $task] = $ctx;
        $order = function_exists('wc_get_order') ? wc_get_order((int) get_post_meta($task->ID, 'abz_order', true)) : null;
        if ($order && $order->has_status(['pending', 'failed'])) {
            $order->update_status('cancelled', 'ألغى صاحب المهمة مهمته.');
        }
        abz_task_set_status($task->ID, 'cancelled', 'ألغى صاحب المهمة مهمته');
        return ['status' => abz_task_status($task->ID)];
    });

    // التقييم من الطرفين بعد الإتمام: صاحب المهمة يقيّم المنفّذ، والمنفّذ يقيّم صاحب المهمة
    $route('/tasks/(?P<id>\d+)/rate', 'POST', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner', 'executor'], ['completed']);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [$uid, $task, $role] = $ctx;
        $rating = (int) $req['rating'];
        if ($rating < 1 || $rating > 5) {
            return new WP_Error('inaba_fields', 'التقييم من 1 إلى 5.', ['status' => 400]);
        }
        $key = $role === 'owner' ? 'abz_rating' : 'abz_rating_by_exec';
        if (get_post_meta($task->ID, $key, true)) {
            return new WP_Error('inaba_done', 'سبق تقييم هذه المهمة.', ['status' => 409]);
        }
        update_post_meta($task->ID, $key, $rating);
        update_post_meta($task->ID, $role === 'owner' ? 'abz_review' : 'abz_review_by_exec', abz_clean_text((string) $req['review'], 600));
        $other = $role === 'owner' ? (int) get_post_meta($task->ID, 'abz_executor', true) : (int) $task->post_author;
        abz_delegate_notice($other, 'حصلت على تقييم ' . $rating . ' من 5', abz_task_url($task->ID), false);
        return ['ok' => true, 'rating' => $rating];
    });

    // الإشعارات
    $route('/notices', 'GET', function () {
        $uid = inaba_need_user();
        if (is_wp_error($uid)) {
            return $uid;
        }
        $items = array_values(array_filter(abz_list(get_user_meta($uid, 'abz_notices', true)), 'is_array'));
        return ['unread' => abz_unread_notices($uid), 'notices' => array_map(fn($n) => ['time' => gmdate('c', (int) ($n['t'] ?? 0)), 'text' => (string) ($n['text'] ?? ''), 'read' => !empty($n['read'])], array_slice($items, 0, 30))];
    });
    $route('/notices/read', 'POST', function () {
        $uid = inaba_need_user();
        if (is_wp_error($uid)) {
            return $uid;
        }
        $items = array_filter(abz_list(get_user_meta($uid, 'abz_notices', true)), 'is_array');
        foreach ($items as &$n) {
            $n['read'] = 1;
        }
        unset($n);
        update_user_meta($uid, 'abz_notices', array_values($items));
        return ['unread' => 0];
    });

    // الدفع: التطبيق لا يدفع. قبول عرض والدفع يتمّان من صفحة الموقع (Paymob) بعد اعتماد المالك.
    $route('/tasks/(?P<id>\d+)/web', 'GET', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner', 'executor'], []);
        return is_wp_error($ctx) ? $ctx : ['url' => abz_task_url($ctx[1]->ID)];
    });
});

/* قبول عرض من التطبيق: ينشئ طلب دفع معلّقاً (بلا أي خصم) ويعيد رابط الدفع على الموقع. نفس منطق admin_post_abz_offer_accept. */
add_action('rest_api_init', function () {
    register_rest_route('inaba/v1', '/tasks/(?P<id>\d+)/accept', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $req) {
            $ctx = inaba_task_for($req, ['owner'], ['open', 'awaiting_payment']);
            if (is_wp_error($ctx)) {
                return $ctx;
            }
            [$uid, $task] = $ctx;
            $offer = get_post((int) $req['offer']);
            if (!$offer || $offer->post_type !== 'abz_offer' || (int) $offer->post_parent !== (int) $task->ID || get_post_meta($offer->ID, 'abz_state', true) !== 'pending') {
                return new WP_Error('inaba_offer', 'هذا العرض غير متاح للقبول.', ['status' => 409]);
            }
            if (!function_exists('wc_create_order') || !abz_delegate_product_id()) {
                return new WP_Error('inaba_payments', 'الدفع غير متاح حالياً.', ['status' => 503]);
            }
            $old_order = (int) get_post_meta($task->ID, 'abz_order', true);
            if ($old_order && ($old = wc_get_order($old_order)) && $old->has_status(['pending', 'failed'])) {
                $old->update_status('cancelled', 'استُبدل بطلب دفع لعرض آخر.');
            }
            $fees = abz_delegate_fees((float) get_post_meta($offer->ID, 'abz_amount', true));
            $user = get_userdata($uid);
            $order = wc_create_order(['customer_id' => $uid, 'created_via' => 'abz_delegate']);
            $order->add_product(wc_get_product(abz_delegate_product_id()), 1, [
                'name' => 'إنابة — مهمة #' . $task->ID . ' (أتعاب ' . abz_money($fees['amount']) . ' + رسوم المنصّة ' . abz_money($fees['buyer_fee']) . ')',
                'subtotal' => $fees['buyer_total'],
                'total' => $fees['buyer_total'],
            ]);
            $order->set_address([
                'first_name' => $user->first_name ?: $user->display_name,
                'last_name' => $user->last_name ?: 'NA',
                'email' => $user->user_email,
                'phone' => (string) get_user_meta($uid, 'billing_phone', true) ?: 'NA',
                'country' => 'EG',
                'city' => (string) get_post_meta($task->ID, 'abz_gov', true),
                'address_1' => 'NA',
            ], 'billing');
            $order->update_meta_data('_abz_task_id', $task->ID);
            $order->update_meta_data('_abz_offer_id', $offer->ID);
            $order->calculate_totals(false);
            $order->set_status('pending');
            $order->save();
            update_post_meta($task->ID, 'abz_order', $order->get_id());
            update_post_meta($task->ID, 'abz_pending_offer', $offer->ID);
            abz_task_set_status($task->ID, 'awaiting_payment', 'اختير عرض ' . abz_alias((int) $offer->post_author) . ' — بانتظار الدفع');
            return [
                'status' => abz_task_status($task->ID),
                'order' => (int) $order->get_id(),
                'total' => (float) $fees['buyer_total'],
                'pay_url' => $order->get_checkout_payment_url(),
            ];
        },
    ]);
});

/* مستندات المهمة من التطبيق: رسائل بمرفق (PDF أو صورة حتى 5 ميجابايت) في المجلّد المحمي نفسه. بلا أي حركة مالية. */
function inaba_store_b64_file(int $task_id, string $name, string $b64): ?array
{
    $bin = base64_decode($b64, true);
    if ($bin === false || $bin === '' || strlen($bin) > 5 * MB_IN_BYTES) {
        return null;
    }
    $tmp = wp_tempnam('inaba');
    if (!$tmp || file_put_contents($tmp, $bin) === false) {
        return null;
    }
    $check = wp_check_filetype_and_ext($tmp, $name);
    $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    $type = (string) ($check['type'] ?? '');
    $ext = (string) ($check['ext'] ?? '');
    if (!$ext || !in_array($type, $allowed, true)) {
        @unlink($tmp);
        return null;
    }
    $dir = trailingslashit(wp_upload_dir()['basedir']) . 'abz-private/tasks/' . $task_id;
    if (!wp_mkdir_p($dir)) {
        @unlink($tmp);
        return null;
    }
    $root = dirname($dir, 2);
    if (!file_exists($root . '/.htaccess')) {
        file_put_contents($root . '/.htaccess', "deny from all\n");
    }
    $stored = wp_generate_password(20, false) . '.' . $ext;
    $ok = @rename($tmp, $dir . '/' . $stored) || (@copy($tmp, $dir . '/' . $stored) && @unlink($tmp));
    if (!$ok) {
        return null;
    }
    return ['path' => 'tasks/' . $task_id . '/' . $stored, 'name' => sanitize_file_name($name ?: ('document.' . $ext)), 'type' => $type, 'size' => strlen($bin)];
}

add_action('rest_api_init', function () {
    $route = function (string $path, string $method, callable $cb) {
        register_rest_route('inaba/v1', $path, ['methods' => $method, 'permission_callback' => '__return_true', 'callback' => $cb]);
    };
    $route('/tasks/(?P<id>\d+)/documents', 'GET', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner', 'executor', 'admin'], []);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [$uid, $task] = $ctx;
        $comments = get_comments(['post_id' => $task->ID, 'type' => 'abz_msg', 'status' => 'approve', 'orderby' => 'comment_date_gmt', 'order' => 'DESC', 'number' => 200]);
        $docs = [];
        foreach ($comments as $c) {
            $f = (array) get_comment_meta($c->comment_ID, 'abz_file', true);
            if (empty($f['path'])) {
                continue;
            }
            $path = trailingslashit(wp_upload_dir()['basedir']) . 'abz-private/' . $f['path'];
            $docs[] = [
                'id' => (int) $c->comment_ID,
                'name' => (string) ($f['name'] ?? 'document'),
                'type' => (string) ($f['type'] ?? ''),
                'size' => (int) ($f['size'] ?? (is_readable($path) ? filesize($path) : 0)),
                'from' => (string) $c->comment_author,
                'mine' => (int) $c->user_id === $uid,
                'time' => mysql2date('c', $c->comment_date_gmt, false),
            ];
        }
        return ['documents' => $docs, 'max_mb' => 5, 'types' => ['pdf', 'jpg', 'png']];
    });
    $route('/tasks/(?P<id>\d+)/documents', 'POST', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner', 'executor'], ['in_progress', 'delivered', 'disputed']);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [$uid, $task, $role] = $ctx;
        if (!abz_rate_limit('inaba_doc', 20, HOUR_IN_SECONDS)) {
            return new WP_Error('inaba_limit', 'مستندات كثيرة. حاول لاحقاً.', ['status' => 429]);
        }
        $file = inaba_store_b64_file($task->ID, (string) $req['name'], (string) $req['data']);
        if (!$file) {
            return new WP_Error('inaba_file', 'الملف غير مقبول. المسموح PDF أو صورة (JPG/PNG) حتى 5 ميجابايت.', ['status' => 400]);
        }
        abz_task_add_message($task->ID, $uid, '📎 مستند: ' . $file['name'], $file);
        $other = $role === 'owner' ? (int) get_post_meta($task->ID, 'abz_executor', true) : (int) $task->post_author;
        abz_delegate_notice($other, 'مستند جديد في المهمة: ' . $task->post_title, abz_task_url($task->ID) . '#messages');
        return ['ok' => true, 'name' => $file['name']];
    });
    // رابط تنزيل قصير العمر (10 دقائق) يُنشأ للمشاركين فقط
    $route('/tasks/(?P<id>\d+)/documents/(?P<msg>\d+)/link', 'GET', function (WP_REST_Request $req) {
        $ctx = inaba_task_for($req, ['owner', 'executor', 'admin'], []);
        if (is_wp_error($ctx)) {
            return $ctx;
        }
        [, $task] = $ctx;
        $c = get_comment((int) $req['msg']);
        $f = $c ? (array) get_comment_meta($c->comment_ID, 'abz_file', true) : [];
        if (!$c || (int) $c->comment_post_ID !== (int) $task->ID || $c->comment_type !== 'abz_msg' || empty($f['path'])) {
            return new WP_Error('inaba_404', 'المستند غير موجود.', ['status' => 404]);
        }
        $key = wp_generate_password(32, false);
        set_transient('inaba_dl_' . $key, (int) $c->comment_ID, 10 * MINUTE_IN_SECONDS);
        return ['url' => rest_url('inaba/v1/dl/' . $key)];
    });
    register_rest_route('inaba/v1', '/dl/(?P<key>[A-Za-z0-9]{32})', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $req) {
            $cid = (int) get_transient('inaba_dl_' . $req['key']);
            $f = $cid ? (array) get_comment_meta($cid, 'abz_file', true) : [];
            $path = trailingslashit(wp_upload_dir()['basedir']) . 'abz-private/' . ($f['path'] ?? '');
            if (!$cid || empty($f['path']) || str_contains($f['path'], '..') || !is_readable($path)) {
                return new WP_Error('inaba_404', 'انتهت صلاحية الرابط.', ['status' => 404]);
            }
            nocache_headers();
            header('Content-Type: ' . $f['type']);
            header('Content-Disposition: attachment; filename="' . rawurlencode((string) $f['name']) . '"');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
            exit;
        },
    ]);
});
