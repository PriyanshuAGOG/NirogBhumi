<?php
/**
 * Integration tests. Run on a STAGING site only:
 *
 *   wp eval-file wp-content/plugins/nirog-academy/tests/integration/run.php
 *
 * Creates its own programme, lessons and users, checks the core rules, and
 * deletes everything it created at the end.
 */

use NirogBhumi\Academy\Content\PostTypes;
use NirogBhumi\Academy\Enrollment\WooBridge;
use NirogBhumi\Academy\Install\Installer;
use NirogBhumi\Academy\Support\Time;

defined('ABSPATH') || exit;

$results = [];
$created_posts = [];
$created_users = [];

$check = static function (string $name, bool $ok, string $detail = '') use (&$results): void {
  $results[] = $ok;
  echo ($ok ? 'PASS  ' : 'FAIL  ') . $name . ($detail !== '' ? " — $detail" : '') . "\n";
};

$post = static function (array $args, array $meta = []) use (&$created_posts): int {
  $id = wp_insert_post($args + ['post_status' => 'publish']);
  foreach ($meta as $k => $v) {
    update_post_meta($id, $k, $v);
  }
  $created_posts[] = $id;
  return $id;
};

$user = static function (string $email) use (&$created_users): int {
  $existing = get_user_by('email', $email);
  if ($existing) {
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_delete_user($existing->ID);
  }
  $id = wp_insert_user(['user_login' => sanitize_user(strstr($email, '@', true)), 'user_email' => $email, 'user_pass' => wp_generate_password(), 'role' => 'subscriber']);
  $created_users[] = $id;
  return $id;
};

// Run from WP-CLI, output has started, so allow the device cookie to be "set".
add_filter('nba_can_set_device_cookie', '__return_true');

$old_settings = nba()->settings->all();
nba()->settings->update(['launch_mode' => 'open', 'max_devices' => 1, 'completion_threshold' => 90]);

// ---------------------------------------------------------------- fixtures
$prog = $post(['post_type' => PostTypes::PROGRAMME, 'post_title' => 'NBA Test Programme', 'post_name' => 'nba-test-programme'], [
  '_nba_access_days' => 365, '_nba_drip_mode' => 'enrollment', '_nba_sequential' => '0',
  '_nba_ack_text' => 'Test acknowledgement', '_nba_ack_version' => 'v1',
]);
$mod = $post(['post_type' => PostTypes::MODULE, 'post_title' => 'Week 1'], ['_nba_programme_id' => $prog]);
$l0 = $post(['post_type' => PostTypes::LESSON, 'post_title' => 'Day 0 lesson', 'menu_order' => 0], ['_nba_programme_id' => $prog, '_nba_module_id' => $mod, '_nba_release_day' => 0, '_nba_type' => 'reading']);
$l7 = $post(['post_type' => PostTypes::LESSON, 'post_title' => 'Day 7 lesson', 'menu_order' => 1], ['_nba_programme_id' => $prog, '_nba_module_id' => $mod, '_nba_release_day' => 7, '_nba_type' => 'reading']);
$media = $post(['post_type' => PostTypes::MEDIA, 'post_title' => 'Test media'], ['_nba_provider' => 'hls', '_nba_path' => 'does-not-exist']);
$lv = $post(['post_type' => PostTypes::LESSON, 'post_title' => 'Video lesson', 'menu_order' => 2], ['_nba_programme_id' => $prog, '_nba_module_id' => $mod, '_nba_release_day' => 0, '_nba_type' => 'video', '_nba_media_id' => $media]);
nba()->curriculum->flush($prog);

$u = $user('nba-test-participant@example.com');
$_COOKIE = [];
nba()->devices->forget();

// ---------------------------------------------------------------- tree
$tree = nba()->curriculum->tree($prog);
$check('curriculum tree lists lessons in order', $tree['lessons'] === [$l0, $l7, $lv], implode(',', $tree['lessons']));

// ---------------------------------------------------------------- not enrolled
$r = nba()->gate->check_lesson($u, $l0, true);
$check('not enrolled → denied', !$r->allowed && $r->code === 'enrollment', $r->code);

// ---------------------------------------------------------------- enrolled
$eid = nba()->enrollments->create(['user_id' => $u, 'programme_id' => $prog, 'source' => 'manual']);
$e = nba()->enrollments->get((int) $eid);
$days = (int) round((Time::ts($e->ends_at) - Time::ts($e->starts_at)) / DAY_IN_SECONDS);
$check('enrollment lasts the programme access length', $days === 365, "$days days");
$check('enrolled user gets the participant role', in_array('nba_participant', get_userdata($u)->roles, true));

nba()->devices->forget();
$r = (new NirogBhumi\Academy\Access\Gate())->check_lesson($u, $l0, true);
$check('day-0 lesson needs the safety acknowledgement first', !$r->allowed && $r->code === 'ack', $r->code);
nba()->gate->acknowledge($u, $prog);
$gate = new NirogBhumi\Academy\Access\Gate();
$r = $gate->check_lesson($u, $l0, true);
$check('day-0 lesson open after acknowledgement', $r->allowed, $r->code);
$r = $gate->check_lesson($u, $l7, true);
$check('day-7 lesson locked with a date', !$r->allowed && $r->code === 'release' && !empty($r->data['opens_at']), $r->code);

// Move the start back 8 days: day-7 lesson should open.
global $wpdb;
$wpdb->update(Installer::table('enrollments'), ['starts_at' => Time::add_days(Time::now(), -8)], ['id' => $eid]);
nba()->enrollments->forget();
$gate = new NirogBhumi\Academy\Access\Gate();
$check('day-7 lesson opens after 7 days', $gate->check_lesson($u, $l7, true)->allowed);

// ---------------------------------------------------------------- sequential
update_post_meta($prog, '_nba_sequential', '1');
$gate = new NirogBhumi\Academy\Access\Gate();
$r = $gate->check_lesson($u, $l7, true);
$check('sequential programme locks the next lesson', !$r->allowed && $r->code === 'sequence', $r->code);
nba()->progress->complete($u, $l0, $prog);
$gate = new NirogBhumi\Academy\Access\Gate();
$check('completing the previous lesson unlocks it', $gate->check_lesson($u, $l7, true)->allowed);
update_post_meta($prog, '_nba_sequential', '0');

// ---------------------------------------------------------------- progress anti-cheat
$res = nba()->progress->complete($u, $lv, $prog);
$check('video lesson cannot be marked complete unwatched', is_wp_error($res));
$res = nba()->progress->heartbeat($u, $lv, $prog, 600, 600, [[0, 600]]);
$check('first report cannot credit a whole 10-minute video', !$res['completed'] && $res['watched_pct'] < 30, $res['watched_pct'] . '%');
// Simulate honest viewing: ten reports, each after enough real time.
$table = Installer::table('progress');
for ($i = 0; $i < 10; $i++) {
  $wpdb->update($table, ['updated_at' => gmdate('Y-m-d H:i:s', time() - 70)], ['user_id' => $u, 'lesson_id' => $lv]);
  $res = nba()->progress->heartbeat($u, $lv, $prog, ($i + 1) * 60, 600, [[$i * 60, ($i + 1) * 60]]);
}
$check('honest viewing completes the video lesson', $res['completed'], $res['watched_pct'] . '%');
$summary = nba()->progress->summary($u, $prog);
$check('progress summary counts completions', $summary['completed'] === 2 && $summary['total'] === 3, $summary['completed'] . '/' . $summary['total']);

// ---------------------------------------------------------------- pause / resume / extend / expire
nba()->enrollments->set_status((int) $eid, 'paused', 'test');
$gate = new NirogBhumi\Academy\Access\Gate();
$check('paused enrollment is denied', $gate->check_lesson($u, $l0, true)->code === 'paused');
$wpdb->update(Installer::table('enrollments'), ['paused_at' => Time::add_days(Time::now(), -5)], ['id' => $eid]);
$before = nba()->enrollments->get((int) $eid)->ends_at;
nba()->enrollments->set_status((int) $eid, 'active', 'test');
$after = nba()->enrollments->get((int) $eid)->ends_at;
$check('resume adds the paused days back', Time::days_between($before, $after) === 5, Time::days_between($before, $after) . ' days');
nba()->enrollments->extend((int) $eid, 30);
$check('extend adds days', Time::days_between($after, nba()->enrollments->get((int) $eid)->ends_at) === 30);
$wpdb->update(Installer::table('enrollments'), ['ends_at' => Time::add_days(Time::now(), -1)], ['id' => $eid]);
nba()->enrollments->expire_due();
$check('daily job expires ended access', nba()->enrollments->get((int) $eid)->status === 'expired');
$gate = new NirogBhumi\Academy\Access\Gate();
$check('expired enrollment is denied', $gate->check_lesson($u, $l0, true)->code === 'window');

// ---------------------------------------------------------------- devices
$u2 = $user('nba-test-device@example.com');
nba()->enrollments->create(['user_id' => $u2, 'programme_id' => $prog]);
$_COOKIE = [];
nba()->devices->forget();
$first = nba()->devices->verify($u2);
$check('first browser is registered', $first['ok'] && $first['registered_now']);
$_COOKIE = []; // A different browser: no device cookie.
nba()->devices->forget();
$second = nba()->devices->verify($u2);
$check('second browser is blocked', !$second['ok']);
nba()->devices->admin_reset($u2, 'test');
$_COOKIE = [];
$third = nba()->devices->verify($u2);
$check('after a staff reset the next browser is registered', $third['ok'] && $third['registered_now']);
$check('self-service change blocked within the interval', !nba()->devices->can_self_reset($u2));

// ---------------------------------------------------------------- batches
$prog_b = $post(['post_type' => PostTypes::PROGRAMME, 'post_title' => 'NBA Batch Programme'], ['_nba_access_days' => 99, '_nba_drip_mode' => 'cohort', '_nba_cohort_assignment' => 'auto']);
$u3 = $user('nba-test-batch@example.com');
$pending = nba()->enrollments->create(['user_id' => $u3, 'programme_id' => $prog_b]);
$check('batch programme without an open batch → pending', nba()->enrollments->get((int) $pending)->status === 'pending');
$start_local = wp_date('Y-m-d\TH:i', time() + 10 * DAY_IN_SECONDS);
$cohort = nba()->cohorts->save(['programme_id' => $prog_b, 'name' => 'Test batch', 'starts_at' => $start_local]);
nba()->enrollments->move_cohort((int) $pending, (int) $cohort);
$row = nba()->enrollments->get((int) $pending);
$check('moving into a batch activates and starts at the batch date', $row->status === 'active' && $row->starts_at === nba()->cohorts->get((int) $cohort)->starts_at);
$u4 = $user('nba-test-batch2@example.com');
$auto = nba()->enrollments->create(['user_id' => $u4, 'programme_id' => $prog_b]);
$check('new buyer joins the next open batch automatically', (int) nba()->enrollments->get((int) $auto)->cohort_id === (int) $cohort);

// ---------------------------------------------------------------- WooCommerce
if (function_exists('wc_create_order')) {
  $product = new WC_Product_Simple();
  $product->set_name('NBA Test Product');
  $product->set_regular_price('100');
  $product->set_virtual(true);
  $product->update_meta_data('_nba_programme_ids', [$prog]);
  $pid = $product->save();
  $created_posts[] = $pid;
  $email = 'nba-test-buyer@example.com';
  if ($existing = get_user_by('email', $email)) {
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_delete_user($existing->ID);
  }
  $order = wc_create_order();
  $order->add_product(wc_get_product($pid), 1);
  $order->set_billing_email($email);
  $order->calculate_totals();
  $order->save();
  $order->payment_complete('NBA-TEST');
  $buyer = get_user_by('email', $email);
  if ($buyer) {
    $created_users[] = $buyer->ID;
  }
  $rows = nba()->enrollments->for_order($order->get_id());
  $check('paid guest order creates an account and an enrollment', $buyer && count($rows) === 1 && $rows[0]->status === 'active');
  do_action('woocommerce_order_status_completed', $order->get_id());
  $check('repeated order events do not duplicate', count(nba()->enrollments->for_order($order->get_id())) === 1);
  $order = wc_get_order($order->get_id());
  $order->update_status('refunded');
  $rows = nba()->enrollments->for_order($order->get_id());
  $check('refund revokes the access', $rows && $rows[0]->status === 'revoked');
  $order->delete(true);
}

// ---------------------------------------------------------------- notifications
$n1 = nba()->notifications->create($u, 'test', 'Hello', '', '', 'dedupe-test');
$n2 = nba()->notifications->create($u, 'test', 'Hello again', '', '', 'dedupe-test');
$check('notification dedupe keys prevent repeats', $n1 > 0 && $n2 === 0);

// ---------------------------------------------------------------- booklets
$bk = $post(['post_type' => PostTypes::LESSON, 'post_title' => 'Week 1 booklet', 'menu_order' => 3], ['_nba_programme_id' => $prog, '_nba_module_id' => $mod, '_nba_release_day' => 0, '_nba_type' => 'booklet', '_nba_file' => 'booklets/does-not-matter.pdf']);
nba()->curriculum->flush($prog);
$r1 = nba()->progress->page_view($u2, $bk, $prog, 1, 10);
$check('booklet: one page of ten is not complete', !$r1['completed'] && $r1['watched_pct'] === 10);
for ($pg = 2; $pg <= 9; $pg++) {
  $r1 = nba()->progress->page_view($u2, $bk, $prog, $pg, 10);
}
$check('booklet: nine of ten pages completes it (90%)', $r1['completed']);
$check('booklet: page count remembered for the library', (int) get_post_meta($bk, '_nba_pages', true) === 10);

// ---------------------------------------------------------------- studio
$studio_item = NirogBhumi\Academy\Studio\Studio::create_item($prog, ['type' => 'booklet', 'week' => $mod]);
$created_posts[] = (int) $studio_item;
$check('studio: new item starts as a hidden draft in its week', get_post_status((int) $studio_item) === 'draft' && (int) get_post_meta((int) $studio_item, '_nba_module_id', true) === $mod);
NirogBhumi\Academy\Studio\Studio::update_item((int) $studio_item, ['title' => 'Renamed', 'day' => 5, 'status' => 'publish', 'type' => 'not-a-type']);
$check('studio: edits save and bad values are cleaned', get_the_title((int) $studio_item) === 'Renamed' && (int) get_post_meta((int) $studio_item, '_nba_release_day', true) === 5 && get_post_meta((int) $studio_item, '_nba_type', true) === 'video');
NirogBhumi\Academy\Studio\Studio::reorder($prog, [['id' => $mod, 'items' => [(int) $studio_item, $l0]]], [$l7]);
$tree = nba()->curriculum->tree($prog);
$check('studio: drag and drop order is saved', ($tree['lessons'][0] ?? 0) === (int) $studio_item && in_array($l7, $tree['bonus'], true));
wp_set_current_user($u2);
$denied = rest_do_request(new WP_REST_Request('GET', '/nirog-academy/v1/studio/programmes'));
$check('studio: participants cannot use the Studio API', in_array($denied->get_status(), [401, 403], true), (string) $denied->get_status());
wp_set_current_user(0);

// ---------------------------------------------------------------- launch lock
nba()->settings->update(['launch_mode' => 'closed']);
$check('closed: participants are locked out', NirogBhumi\Academy\Frontend\Router::is_locked_for($u2));
$check('closed: staff are not locked out', !NirogBhumi\Academy\Frontend\Router::is_locked_for(1) || !user_can(1, 'edit_nba_items'));
$check('closed: participant emails are held', nba()->notifications->email($u2, 'x', 'x', ['x']) === false);
$u5 = $user('nba-test-prelaunch@example.com');
$pre = nba()->enrollments->create(['user_id' => $u5, 'programme_id' => $prog]);
$check('closed: welcome email is kept for launch', in_array((int) $pre, array_map('intval', (array) get_user_meta($u5, 'nba_welcome_pending', true)), true));
nba()->settings->update(['launch_mode' => 'open']);
nba()->notifications->send_pending_welcomes();
$check('opening the Academy sends held welcomes', !get_user_meta($u5, 'nba_welcome_pending', true));

// ---------------------------------------------------------------- live sessions
$live = NirogBhumi\Academy\Studio\Studio::save_live($prog, ['title' => 'Test live', 'starts_at' => wp_date('Y-m-d\TH:i', time() + 600), 'duration' => 30, 'join_url' => 'https://meet.example.com/x', 'kind' => 'meeting', 'status' => 'publish']);
$created_posts[] = (int) $live;
$info = NirogBhumi\Academy\Live\LiveSessions::info((int) $live);
$check('live: join opens 15 minutes before', $info['phase'] === 'open', $info['phase']);
$outsider = $user('nba-test-outsider@example.com');
$check('live: people without access cannot see it', !NirogBhumi\Academy\Live\LiveSessions::can_view($outsider, (int) $live));
$check('live: enrolled participants can see it', NirogBhumi\Academy\Live\LiveSessions::can_view($u2, (int) $live));
NirogBhumi\Academy\Live\LiveSessions::record_join((int) $live, $u2);
NirogBhumi\Academy\Live\LiveSessions::record_join((int) $live, $u2);
$att = NirogBhumi\Academy\Live\LiveSessions::attendance((int) $live);
$check('live: attendance counts people once, joins twice', count($att) === 1 && $att[0]['joins'] === 2);
$check('live: reminder reaches the programme audience', NirogBhumi\Academy\Live\LiveSessions::remind((int) $live, 'now') >= 1);
$told = NirogBhumi\Academy\Live\LiveSessions::set_cancelled((int) $live, true);
$check('live: cancelling tells participants', $told >= 1 && NirogBhumi\Academy\Live\LiveSessions::info((int) $live)['phase'] === 'cancelled');
$check('live: cancelling twice does not notify again', NirogBhumi\Academy\Live\LiveSessions::set_cancelled((int) $live, true) === 0);
$wpdb->delete(Installer::table('attendance'), ['session_id' => (int) $live]);

// ---------------------------------------------------------------- study panel: notes, feedback, captions
nba()->progress->save_note($u, $l0, 'Plain note');
$check('notes: plain text still works', nba()->progress->note($u, $l0) === 'Plain note');
$saved = nba()->progress->save_note($u, $l0, 'Free text', [['t' => 95, 'x' => 'Second'], ['t' => 12, 'x' => 'First <b>bold</b>'], ['t' => 5, 'x' => '']]);
$n = nba()->progress->notes($u, $l0);
$check('notes: moments are kept in time order, empty ones dropped', count($n['marks']) === 2 && $n['marks'][0]['t'] === 12 && $n['marks'][1]['x'] === 'Second', wp_json_encode($n['marks'], JSON_UNESCAPED_UNICODE));
$check('notes: no markup is stored', !str_contains($n['marks'][0]['x'], '<'));
nba()->progress->save_note($u, $l0, 'Changed text');
$check('notes: saving text alone keeps the moments', count(nba()->progress->notes($u, $l0)['marks']) === 2 && nba()->progress->note($u, $l0) === 'Changed text');
nba()->progress->save_note($u, $l0, '', []);
$check('notes: empty notes are deleted', !$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . Installer::table('notes') . ' WHERE user_id = %d', $u)));

$asked = 0;
$count_q = static function () use (&$asked): void { $asked++; };
add_action('nba_feedback_question', $count_q);
NirogBhumi\Academy\Progress\Feedback::save($u, $l0, $prog, ['rating' => 9, 'clear' => 7, 'improve' => 'Slower please', 'question' => 'After meals?']);
$fb = NirogBhumi\Academy\Progress\Feedback::get($u, $l0);
$check('feedback: rating kept between 1 and 5, unknown answers dropped', $fb && (int) $fb->rating === 5 && (int) $fb->clear === 0);
$check('feedback: a new question tells the team once', $asked === 1);
NirogBhumi\Academy\Progress\Feedback::save($u, $l0, $prog, ['rating' => 4, 'question' => 'After meals?']);
$check('feedback: saving again does not re-send the same question', $asked === 1 && (int) NirogBhumi\Academy\Progress\Feedback::get($u, $l0)->rating === 4);
$check('feedback: waiting question is counted', NirogBhumi\Academy\Progress\Feedback::unanswered() >= 1);
NirogBhumi\Academy\Progress\Feedback::answer($u, $l0, 'Yes, after 30 minutes.', 1);
$fb = NirogBhumi\Academy\Progress\Feedback::get($u, $l0);
$check('feedback: answer is stored and the participant is notified', $fb->answered_at && (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . Installer::table('notifications') . " WHERE user_id = %d AND type = 'answer'", $u)) === 1);
NirogBhumi\Academy\Progress\Feedback::save($u, $l0, $prog, ['question' => 'A different question']);
$check('feedback: a changed question clears the old answer', !NirogBhumi\Academy\Progress\Feedback::get($u, $l0)->answered_at && $asked === 2);
remove_action('nba_feedback_question', $count_q);
$stats = NirogBhumi\Academy\Progress\Feedback::lesson_stats($prog);
$check('feedback: per-lesson summary', isset($stats[$l0]) && $stats[$l0]['count'] === 1);
$wpdb->delete(Installer::table('feedback'), ['user_id' => $u]);

$vtt = NirogBhumi\Academy\Media\Tracks::to_vtt("1\r\n00:00:01,000 --> 00:00:04,500\r\n<i>Hello</i> &amp; welcome\r\n\r\n2\r\n00:01:02,000 --> 00:01:05,000\r\nSecond line\r\n");
$check('captions: SRT becomes clean WebVTT', str_starts_with($vtt, 'WEBVTT') && str_contains($vtt, '00:00:01.000 --> 00:00:04.500') && str_contains($vtt, 'Hello & welcome') && !str_contains($vtt, '<i>'), $vtt);
$check('captions: text that is not a caption file is refused', NirogBhumi\Academy\Media\Tracks::to_vtt('hello world') === '');
$media = $post(['post_type' => PostTypes::MEDIA, 'post_title' => 'Captioned'], ['_nba_provider' => 'youtube', '_nba_youtube_id' => 'abcdefghijk']);
NirogBhumi\Academy\Support\Storage::ensure_directories();
$rel = 'tracks/' . $media . '/hi.vtt';
wp_mkdir_p(dirname(NirogBhumi\Academy\Support\Storage::dir('files') . '/' . $rel));
file_put_contents(NirogBhumi\Academy\Support\Storage::dir('files') . '/' . $rel, $vtt);
update_post_meta($media, NirogBhumi\Academy\Media\Tracks::META, [['lang' => 'hi', 'area' => 'files', 'file' => $rel], ['lang' => 'en', 'area' => 'files', 'file' => '../../wp-config.php']]);
$tr = NirogBhumi\Academy\Media\Tracks::all($media);
$check('captions: only real files inside the private folder are used', count($tr) === 1 && $tr[0]['lang'] === 'hi' && $tr[0]['label'] === 'हिन्दी');
update_post_meta($l0, '_nba_media_id', $media);
$cfg = nba()->stream->player_config($l0);
$check('captions: lesson player gets a signed captions link', $cfg && count($cfg['tracks']) === 1 && str_contains($cfg['tracks'][0]['src'], 'nba_stream=vtt') && str_contains($cfg['tracks'][0]['src'], '&s='));
NirogBhumi\Academy\Media\Tracks::remove($media, 'hi');
$check('captions: removing deletes the stored file', !NirogBhumi\Academy\Media\Tracks::all($media) && !is_file(NirogBhumi\Academy\Support\Storage::dir('files') . '/' . $rel));
delete_post_meta($l0, '_nba_media_id');
$dir = NirogBhumi\Academy\Support\Storage::dir('media') . '/nba-test-ml';
wp_mkdir_p($dir);
file_put_contents($dir . '/master.m3u8', "#EXTM3U\n#EXT-X-MEDIA:TYPE=AUDIO,GROUP-ID=\"aud\",LANGUAGE=\"en\",NAME=\"English\",DEFAULT=YES,URI=\"audio-en/index.m3u8\"\n#EXT-X-MEDIA:TYPE=AUDIO,GROUP-ID=\"aud\",LANGUAGE=\"hi\",NAME=\"Hindi\",URI=\"audio-hi/index.m3u8\"\n#EXT-X-STREAM-INF:BANDWIDTH=800000,RESOLUTION=360x640,AUDIO=\"aud\"\n360p/index.m3u8\n#EXT-X-STREAM-INF:BANDWIDTH=2800000,RESOLUTION=720x1280,AUDIO=\"aud\"\n720p/index.m3u8\n");
$hm = $post(['post_type' => PostTypes::MEDIA, 'post_title' => 'Two languages'], ['_nba_provider' => 'hls', '_nba_path' => 'nba-test-ml']);
$check('languages: two spoken languages are read from the video', array_column(NirogBhumi\Academy\Media\Tracks::audio_languages($hm), 'lang') === ['en', 'hi']);
$check('languages: an upright phone video is recognised', NirogBhumi\Academy\Media\Tracks::aspect_from_master($dir) === 0.5625);
array_map('unlink', glob($dir . '/*'));
rmdir($dir);

// ---------------------------------------------------------------- wording, help centre, uploaded videos
$old_wording = get_option(NirogBhumi\Academy\Support\Wording::OPTION, []);
$cat = NirogBhumi\Academy\Support\Wording::catalog();
$check('wording: participant sentences are listed by screen', count($cat) >= 8 && array_sum(array_map(static fn($g) => count($g['items']), $cat)) > 300);
$r = NirogBhumi\Academy\Support\Wording::save([
  ['text' => 'Welcome back', 'lang' => 'en', 'value' => 'Namaste, welcome back'],
  ['text' => 'Namaste %s,', 'lang' => 'en', 'value' => 'Dear friend,'],
  ['text' => 'not a real sentence', 'lang' => 'en', 'value' => 'x'],
]);
$check('wording: a sentence missing its %s marker is refused', $r['saved'] === 1 && count($r['errors']) === 1, wp_json_encode($r));
remove_all_filters('gettext_nirog-academy');
NirogBhumi\Academy\Support\Wording::register();
$check('wording: the change is used on the pages', __('Welcome back', 'nirog-academy') === 'Namaste, welcome back');
NirogBhumi\Academy\Support\Wording::save([['text' => 'Welcome back', 'lang' => 'en', 'value' => '']]);
remove_all_filters('gettext_nirog-academy');
NirogBhumi\Academy\Support\Wording::register();
$check('wording: clearing a change brings back the original', __('Welcome back', 'nirog-academy') === 'Welcome back');
update_option(NirogBhumi\Academy\Support\Wording::OPTION, $old_wording);

$docs = '\NirogBhumi\Academy\Support\Docs';
$before = count($docs::participant());
$check('help: built-in guides are grouped in sections', ($docs::participant()['getting-started']['category'] ?? '') === 'Getting started');
$saved = $docs::save('participant', '', ['title' => 'Test article for the team', 'summary' => 'S', 'category' => 'Getting started', 'body' => "# Hello\n\nSome **text** <script>alert(1)</script>", 'body_hi' => 'नमस्ते']);
$check('help: a new article appears for participants', isset($docs::participant()[$saved['slug']]) && count($docs::participant()) === $before + 1);
$check('help: article text is cleaned', !str_contains($docs::html($docs::participant()[$saved['slug']]), '<script'));
$docs::save('participant', 'getting-started', ['title' => 'Getting started (our version)', 'body' => 'Our own words.']);
$gs = $docs::participant()['getting-started'];
$check('help: editing a built-in guide replaces it', $gs['source'] === 'edited' && $gs['title'] === 'Getting started (our version)' && count($docs::participant()) === $before + 1);
$docs::remove('participant', 'getting-started');
$check('help: "back to the original" restores the built-in guide', $docs::participant()['getting-started']['source'] === 'builtin');
$docs::set_hidden('participant', 'faq', true);
$check('help: a hidden guide is not shown to participants', !isset($docs::participant()['faq']) && isset($docs::collect('participant', true)['faq']));
$docs::set_hidden('participant', 'faq', false);
$docs::remove('participant', $saved['slug']);
$check('help: team guides include the new Studio guides', isset($docs::admin()['processing-computer'], $docs::admin()['upload-and-process-videos'], $docs::admin()['using-the-studio']));

$jobs = '\NirogBhumi\Academy\Media\Jobs';
$bad = $jobs::start_upload(['name' => 'virus.exe', 'size' => 10]);
$check('upload: only video files are accepted', is_wp_error($bad));
nba()->settings->update(['ai_processing' => 1]); // These checks are about the processing computer.
$vid = $jobs::start_upload(['title' => 'Test upload', 'name' => 'test.mp4', 'size' => 10]);
$created_posts[] = $vid;
$jobs::append($vid, 0, '12345');
$again = $jobs::append($vid, 0, '12345');
$check('upload: a repeated piece is not added twice', ($again['received'] ?? 0) === 5);
$check('upload: unfinished uploads cannot be finished', is_wp_error($jobs::finish_upload($vid)));
$jobs::append($vid, 5, '67890');
$jobs::finish_upload($vid);
$check('upload: finished upload waits for the processing computer', $jobs::get($vid)['state'] === 'waiting' && nba()->stream->player_config(0) === null);
$key = $jobs::new_worker_key();
$check('worker: the key is checked, only its fingerprint is stored', $jobs::check_worker_key($key) && !$jobs::check_worker_key($key . 'x') && !str_contains(wp_json_encode(get_option('nba_worker')), $key));
// Other videos waiting on this site are put back afterwards, untouched.
$taken = [];
$take = static function (int $want) use ($jobs, &$taken): ?array {
  while ($n = $jobs::next()) {
    if ($n['id'] === $want) {
      return $n;
    }
    $taken[] = $n['id'];
  }
  return null;
};
$next = $take($vid);
$check('worker: the next job is the uploaded video, marked as taken', $next && $next['kind'] === 'prepare' && $jobs::get($vid)['state'] === 'transcribing');
$check('worker: a job is not given out twice', $take($vid) === null);
foreach ($taken as $other) {
  $j = get_post_meta($other, $jobs::META, true);
  $j['state'] = $j['state'] === 'building' ? 'approved' : 'waiting';
  update_post_meta($other, $jobs::META, $j);
}
$taken = [];
$jobs::submit_transcript($vid, ['source_lang' => 'en', 'targets' => ['hi'], 'segments' => [['start' => 0, 'end' => 3, 'text' => ['en' => 'Hello <b>there</b>.', 'hi' => 'नमस्ते।'], 'words' => []]]]);
$check('review: the transcript waits for a person', $jobs::get($vid)['state'] === 'review' && $jobs::transcript($vid)['segments'][0]['text']['en'] === 'Hello there.');
$jobs::edit_transcript($vid, [0 => ['hi' => 'नमस्ते, स्वागत है।']]);
$check('review: corrections are kept', $jobs::transcript($vid)['segments'][0]['text']['hi'] === 'नमस्ते, स्वागत है।');
$check('review: captions are made from the checked text', str_contains($jobs::vtt($jobs::transcript($vid), 'hi'), "00:00:00.000 --> 00:00:03.000\nनमस्ते, स्वागत है।"));
$jobs::approve($vid, ['voice' => false]);
$next = $take($vid);
$check('worker: after approval the video is made next', $next && $next['kind'] === 'build' && !$next['options']['voice']);
foreach ($taken as $other) {
  $j = get_post_meta($other, $jobs::META, true);
  $j['state'] = $j['state'] === 'building' ? 'approved' : 'waiting';
  update_post_meta($other, $jobs::META, $j);
}
$check('worker: finished files must have safe names', is_wp_error($jobs::put_file($vid, '../../wp-config.php', 0, 'x')) && is_wp_error($jobs::put_file($vid, 'a.php', 0, 'x')));
$jobs::put_file($vid, 'master.m3u8', 0, "#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=1,RESOLUTION=640x360\n360p/index.m3u8\n");
$jobs::put_file($vid, '360p/index.m3u8', 0, "#EXTM3U\n#EXTINF:3.0,\nmedia.ts\n#EXT-X-ENDLIST\n");
$jobs::put_file($vid, '360p/media.ts', 0, str_repeat('x', 100));
$jobs::put_file($vid, 'enc.key', 0, str_repeat('k', 16));
$done = $jobs::done($vid);
$folder = (string) get_post_meta($vid, '_nba_path', true);
$check('worker: the finished video is put in place and ready', !is_wp_error($done) && $jobs::get($vid)['state'] === 'ready' && get_post_meta($vid, '_nba_provider', true) === 'hls' && nba()->stream->hls_status($vid)['ok']);
$check('worker: the key is moved out of the public folder', !is_file(NirogBhumi\Academy\Support\Storage::dir('media') . '/' . $folder . '/enc.key') && is_file(NirogBhumi\Academy\Support\Storage::dir('keys') . '/' . $folder . '.key'));
$check('worker: captions in both languages are attached', array_column(NirogBhumi\Academy\Media\Tracks::all($vid), 'lang') === ['en', 'hi']);
NirogBhumi\Academy\Studio\Studio::delete_media($vid);
$check('videos: deleting removes the files', !is_dir(NirogBhumi\Academy\Support\Storage::dir('media') . '/' . $folder) && !is_dir($jobs::dir($vid)) && !get_post($vid));
delete_option('nba_worker');

// ---------------------------------------------------------------- direct videos and the subtitle editor
nba()->settings->update(['ai_processing' => 0]);
$dv = $jobs::start_upload(['title' => 'Direct test', 'name' => 'direct.mp4', 'size' => 6, 'duration' => 95, 'width' => 720, 'height' => 1280]);
$created_posts[] = $dv;
$jobs::append($dv, 0, 'abcdef');
$jobs::finish_upload($dv);
$check('direct: without a processing computer the upload is ready at once', $jobs::get($dv)['state'] === 'ready' && get_post_meta($dv, '_nba_provider', true) === 'file');
$check('direct: length and shape come from the browser', (int) get_post_meta($dv, '_nba_duration_sec', true) === 95 && (float) get_post_meta($dv, '_nba_aspect', true) === 0.5625);
$check('direct: the file is private, not in the public media folder', str_starts_with((string) get_post_meta($dv, '_nba_file', true), 'videos/') && !is_dir($jobs::dir($dv)));
$t = $jobs::save_full($dv, ['source_lang' => 'en', 'targets' => ['hi'], 'segments' => [
  ['start' => 0, 'end' => 2.5, 'text' => ['en' => 'Sit comfortably.', 'hi' => 'आराम से बैठिए।']],
  ['start' => 3, 'end' => 6, 'text' => ['en' => 'If you feel dizzy, stop.', 'hi' => 'अगर चक्कर आए, तो रुक जाइए।']],
]]);
$tracks = NirogBhumi\Academy\Media\Tracks::all($dv);
$check('editor: saving writes English and Hindi subtitles', array_column($tracks, 'lang') === ['en', 'hi']);
$hi = NirogBhumi\Academy\Media\Tracks::cues((string) file_get_contents($tracks[1]['path']));
$check('editor: Hindi lines keep their exact times', count($hi) === 2 && abs($hi[1][0] - 3.0) < 0.01 && abs($hi[1][1] - 6.0) < 0.01 && $hi[1][2] === 'अगर चक्कर आए, तो रुक जाइए।', wp_json_encode($hi, JSON_UNESCAPED_UNICODE));
$same = $jobs::merge_cues($jobs::lines($dv), 'hi', [[0, 2.5, 'पहली पंक्ति'], [3, 6, 'दूसरी पंक्ति']]);
$check('editor: a Hindi file with the same times fills the lines one for one', $same['segments'][1]['text']['hi'] === 'दूसरी पंक्ति' && !array_filter(array_column($same['segments'], 'flag')));
$diff = $jobs::merge_cues($jobs::lines($dv), 'hi', [[0, 1, 'एक'], [1, 2.4, 'दो']]);
$check('editor: a file with other times marks the lines to check', $diff['segments'][0]['text']['hi'] === 'एक दो' && str_contains($diff['segments'][0]['flag'], 'joined') && str_contains($diff['segments'][1]['flag'], 'no'));
$jobs::save_full($dv, ['source_lang' => 'en', 'targets' => ['hi'], 'segments' => [['start' => 0, 'end' => 2.5, 'text' => ['en' => 'Sit comfortably.', 'hi' => '']]]]);
$check('editor: a language with no lines has no subtitles', array_column(NirogBhumi\Academy\Media\Tracks::all($dv), 'lang') === ['en']);
update_post_meta($l0, '_nba_media_id', $dv);
$pc = nba()->stream->player_config($l0);
$check('direct: the lesson plays the private file with its subtitles', $pc && $pc['kind'] === 'file' && str_contains($pc['src'], 'nba_stream=file') && count($pc['tracks']) === 1);
delete_post_meta($l0, '_nba_media_id');
NirogBhumi\Academy\Studio\Studio::delete_media($dv);

// ---------------------------------------------------------------- library: folders, uploads, ZIPs, lessons
$lib = '\NirogBhumi\Academy\Library\Library';
$top = $lib::create_folder('NBA Test Library', 0);
$week = $lib::create_folder('Week 1', $top);
$check('library: folders nest', !is_wp_error($top) && !is_wp_error($week) && $lib::folder_path($week) === 'NBA Test Library / Week 1');
$check('library: two folders with one name in one place are refused', is_wp_error($lib::create_folder('week 1', $top)));
$check('library: a folder cannot go inside itself', is_wp_error($lib::update_folder($top, null, $week)));
$lib::update_folder($week, 'Week 1 · Basics', null);
$check('library: folders can be renamed', $lib::folder_path($week) === 'NBA Test Library / Week 1 · Basics');

// A reading, written in the Studio, used in a lesson and kept in step.
$rid = $lib::save_reading(0, ['title' => 'Test reading', 'body' => '<p>First version</p>', 'folder' => $week]);
$created_posts[] = $rid;
$check('library: a reading is filed in its folder', $lib::folder_of($rid) === $week && $lib::kind($rid) === 'reading');
$lib::use_in_lesson($l7, $rid, 'reading');
$lib::save_reading($rid, ['title' => 'Test reading', 'body' => '<p>Second version</p>']);
$check('library: editing a reading updates the lessons that use it', str_contains(get_post_field('post_content', $l7), 'Second version') && get_post_meta($l7, '_nba_type', true) === 'reading');
$check('library: an item in use cannot be deleted', is_wp_error($lib::delete_item($rid)));
$lib::unlink($l7);
$check('library: after unlinking, the lesson keeps its text and the item can be deleted', str_contains(get_post_field('post_content', $l7), 'Second version') && $lib::delete_item($rid) === true);
update_post_meta($l7, '_nba_type', 'reading');

// A ZIP with folders, a PDF booklet, a text reading, a worksheet and a video.
if (class_exists('ZipArchive')) {
  $zpath = wp_tempnam('nba-test.zip');
  $z = new ZipArchive();
  $z->open($zpath, ZipArchive::OVERWRITE);
  $z->addFromString('Programme A/Week 1/Booklets/Week 1 booklet.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
  $z->addFromString('Programme A/Week 1/Readings/Daily rhythm.md', "# Daily rhythm\n\nWake early.");
  $z->addFromString('Programme A/Week 1/Files/Tracker.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
  $z->addFromString('Programme A/Week 1/Live sessions/Live session 1.mp4', str_repeat('v', 64));
  $z->addFromString('Programme A/Week 1/notes.exe', 'x');
  $z->addFromString('__MACOSX/._junk', 'x');
  $z->addFromString('../escape.txt', 'x');
  $z->close();
  $size = filesize($zpath);
  $up = $lib::start_upload(['name' => 'programme-a.zip', 'size' => $size, 'folder' => $top]);
  $lib::append($up['id'], 0, (string) file_get_contents($zpath));
  $fin = $lib::finish_upload($up['id']);
  $check('zip: an uploaded ZIP is unpacked in steps', !empty($fin['unpack']));
  $guard = 0;
  do {
    $step = $lib::unpack_step($up['id']);
  } while (!is_wp_error($step) && !$step['done'] && ++$guard < 20);
  $check('zip: four files became Library items, unsafe or unknown files were skipped', !is_wp_error($step) && $step['created'] === 4 && count($step['skipped']) >= 1, wp_json_encode($step));
  $in = static function (string $path) use ($lib, $top): array {
    $f = $lib::ensure_path(explode('/', $path), $top);
    return array_values(array_filter($lib::items(), static fn($i) => $i['folder'] === $f));
  };
  $booklets = $in('Programme A/Week 1/Booklets');
  $readings = $in('Programme A/Week 1/Readings');
  $files = $in('Programme A/Week 1/Files');
  $live = $in('Programme A/Week 1/Live sessions');
  $check('zip: the folders of the ZIP are kept', count($booklets) === 1 && count($readings) === 1 && count($files) === 1 && count($live) === 1);
  $check('zip: each file has the right type', $booklets[0]['kind'] === 'booklet' && $readings[0]['kind'] === 'reading' && $files[0]['kind'] === 'file' && in_array($live[0]['kind'], ['recording', 'video'], true), wp_json_encode([$booklets[0]['kind'] ?? '', $live[0]['kind'] ?? '']));
  $check('zip: the ZIP itself is not kept', !get_post($up['id']));
  $lib::use_in_lesson($l0, $booklets[0]['id'], 'booklet');
  $bf = nba()->stream->booklet_file($l0);
  $check('library: a booklet from the Library opens in the lesson', $bf && $bf['path'] === $lib::booklet_path($booklets[0]['id']) && get_post_meta($l0, '_nba_type', true) === 'booklet');
  $lib::use_in_lesson($l0, $files[0]['id'], 'file');
  $check('library: a file from the Library becomes a lesson download', count(nba()->curriculum->resources($l0)) === 1);
  $check('library: the live recording can be the lesson video', $lib::use_in_lesson($l0, $live[0]['id'], 'media') === true && (int) get_post_meta($l0, '_nba_media_id', true) === $live[0]['id']);
  // Clean up the lesson links, then the items.
  $lib::unlink($l0);
  delete_post_meta($l0, '_nba_resources');
  delete_post_meta($l0, '_nba_media_id');
  update_post_meta($l0, '_nba_type', 'reading');
  foreach (array_merge($booklets, $readings, $files, $live) as $it) {
    $lib::delete_item($it['id']);
  }
  wp_delete_file($zpath);
}
$lib::delete_folder($week);
$check('library: deleting a folder keeps what was inside', $lib::folder_exists($top));
// Deleting a folder whose sub-folder has the same name as one above: they merge.
$a = $lib::ensure_path(['Inner', 'Videos'], $top);
$lib::ensure_folder('Videos', $top);
$lib::delete_folder($lib::ensure_folder('Inner', $top));
$check('library: same-named folders merge instead of doubling', count(array_filter($lib::folders(), static fn($f) => $f['parent'] === $top && $f['name'] === 'Videos')) === 1);
$check('library: a folder cannot be moved next to one with the same name', is_wp_error($lib::update_folder($lib::ensure_path(['Other', 'Videos'], $top), null, $top)));
foreach (array_reverse(array_filter($lib::folders(), static fn($f) => str_starts_with($lib::folder_path($f['id']), 'NBA Test Library'))) as $f) {
  wp_delete_term($f['id'], $lib::TAX);
}

// ---------------------------------------------------------------- check-in forms
$forms = '\NirogBhumi\Academy\Feedback\Forms';
$fid = $forms::save($prog, ['title' => 'Week 1 check-in', 'week' => $mod, 'opens' => 'week_done', 'questions' => [
  ['type' => 'rating', 'text' => 'How did this week feel?', 'required' => true],
  ['type' => 'choice', 'text' => 'Were the practices…', 'options' => ['Too easy', 'Just right', 'Too hard'], 'options_hi' => ['बहुत आसान', 'ठीक-ठाक', 'बहुत कठिन'], 'required' => true],
  ['type' => 'long', 'text' => 'Anything else?'],
  ['type' => 'choice', 'text' => 'Empty choice question is dropped', 'options' => []],
]]);
$created_posts[] = $fid;
$f = $forms::get($fid);
$check('check-in: a form with its questions is saved', $f && count($f['questions']) === 3 && $f['week'] === $mod);
// Earlier checks expired this person's access; give it back for these.
$wpdb->update(Installer::table('enrollments'), ['status' => 'active', 'ends_at' => Time::add_days(Time::now(), 30)], ['user_id' => $u, 'programme_id' => $prog]);
nba()->enrollments->forget();
$check('check-in: it waits until the week is done', !$forms::is_open($f, $u));
foreach (nba()->curriculum->tree($prog)['modules'] as $m) {
  if ($m['id'] === $mod) {
    foreach ($m['lessons'] as $lid) {
      $wpdb->replace(Installer::table('progress'), ['user_id' => $u, 'lesson_id' => $lid, 'programme_id' => $prog, 'status' => 'completed', 'watched_pct' => 100, 'completed_at' => Time::now(), 'updated_at' => Time::now()]);
    }
  }
}
$check('check-in: it opens when every lesson of the week is done', $forms::is_open($f, $u));
$forms::on_lesson_completed($u, $l0, $prog);
$check('check-in: the person gets a notification', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . Installer::table('notifications') . " WHERE user_id = %d AND type = 'form'", $u)) === 1);
$forms::on_lesson_completed($u, $l0, $prog);
$check('check-in: only once', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . Installer::table('notifications') . " WHERE user_id = %d AND type = 'form'", $u)) === 1);
$q = $f['questions'];
$bad = $forms::submit($f, $u, [$q[0]['id'] => 9]);
$check('check-in: required questions must be answered', is_array($bad) && isset($bad[$q[0]['id']], $bad[$q[1]['id']]));
$check('check-in: it is still waiting', count($forms::pending($u, [$prog])) === 1);
$ok = $forms::submit($f, $u, [$q[0]['id'] => '4', $q[1]['id'] => '1', $q[2]['id'] => 'Felt calmer <b>today</b>']);
$check('check-in: answers are saved and it is no longer waiting', $ok === true && !$forms::pending($u, [$prog]));
$res = $forms::results($fid);
$check('check-in: results add up', $res['responses'] === 1 && $res['questions'][0]['average'] == 4 && $res['questions'][1]['counts'][1] === 1 && $res['questions'][2]['texts'][0]['text'] === 'Felt calmer today');
$rows = $forms::export_rows($fid);
$check('check-in: the spreadsheet has the chosen words', count($rows) === 2 && $rows[1][4] === 'Just right');
switch_to_locale('hi_IN');
add_filter('nba_current_locale_test', '__return_true');
$wpdb->delete(Installer::table('form_responses'), ['form_id' => $fid]);
$forms::delete($fid);
$check('check-in: deleting removes the form and its answers', !get_post($fid) && !(int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . $forms::table() . ' WHERE form_id = %d', $fid)));
restore_previous_locale();
$wpdb->delete(Installer::table('progress'), ['user_id' => $u]);

// ---------------------------------------------------------------- import a programme from JSON
$imp = '\NirogBhumi\Academy\Studio\Import';
$rid = $lib::save_reading(0, ['title' => 'NBA import test reading', 'body' => '<p>Read me.</p>']);
$created_posts[] = $rid;
$check('import: names match the Library loosely', ($imp::match('nba import test reading.md', ['reading'], $lib::items())['id'] ?? 0) === $rid && $imp::match('something else entirely', ['reading'], $lib::items()) === null);
$json = wp_json_encode([
  'programme' => ['title' => 'NBA Import Test', 'release' => 'self-paced', 'access_days' => 90, 'summary' => 'Imported.'],
  'weeks' => [
    ['title' => 'Basics', 'title_hi' => 'बुनियाद', 'items' => [
      ['type' => 'reading', 'title' => 'Read this', 'day' => 0, 'reading' => 'NBA import test reading'],
      ['type' => 'reading', 'title' => 'Written here', 'day' => 1, 'text' => "One.\n\nTwo."],
      ['type' => 'video', 'title' => 'Missing video', 'day' => 2, 'video' => 'No such video anywhere'],
      ['type' => 'live', 'title' => 'Live Q&A', 'starts_at' => '2027-01-10 19:00', 'minutes' => 45],
    ], 'checkin' => ['title' => 'Basics check-in', 'questions' => [['type' => 'rating', 'text' => 'How was it?', 'required' => true]]]],
    ['title' => 'Week two', 'items' => [['type' => 'video', 'title' => 'From YouTube', 'youtube' => 'https://youtu.be/fXckGQWwwgk']]],
  ],
]);
$check('import: bad JSON is explained', is_wp_error($imp::parse('{"weeks": [')));
$plan = $imp::plan($imp::parse("```json\n" . $json . "\n```"));
$check('import: the preview counts everything and lists what is missing', count($plan['weeks']) === 2 && $plan['count']['lessons'] === 4 && $plan['count']['live'] === 1 && $plan['count']['checkins'] === 1 && $plan['count']['missing'] === 1 && count($plan['warnings']) === 1, wp_json_encode($plan['count']));
$done = $imp::apply($imp::parse($json));
$ip = is_array($done) ? $done['programme'] : 0;
$tree = $ip ? nba()->curriculum->tree($ip) : ['modules' => []];
$check('import: a draft programme with its weeks is created', $ip && get_post_status($ip) === 'draft' && count($tree['modules']) === 2 && get_the_title($tree['modules'][0]['id']) === 'Basics');
$first = $tree['modules'][0]['lessons'] ?? [];
$check('import: lessons in order, linked to the Library', count($first) === 3 && (int) get_post_meta($first[0], '_nba_asset_id', true) === $rid && str_contains(get_post_field('post_content', $first[1]), 'Two.') && (int) get_post_meta($first[1], '_nba_release_day', true) === 1);
$check('import: live session, YouTube video and check-in are made', is_array($done) && $done['live'] === 1 && $done['checkins'] === 1 && get_post_meta((int) get_post_meta($tree['modules'][1]['lessons'][0] ?? 0, '_nba_media_id', true), '_nba_youtube_id', true) === 'fXckGQWwwgk');
// Clean up the imported programme.
foreach (get_posts(['post_type' => [PostTypes::LESSON, PostTypes::MODULE, PostTypes::LIVE, '\NirogBhumi\Academy\Feedback\Forms'::POST_TYPE], 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_nba_programme_id', 'meta_value' => $ip]) as $x) {
  $mid = (int) get_post_meta($x, '_nba_media_id', true);
  if ($mid) {
    wp_delete_post($mid, true);
  }
  wp_delete_post($x, true);
}
wp_delete_post($ip, true);
$lib::delete_item($rid);

// ---------------------------------------------------------------- cleanup
foreach ($created_users as $id) {
  $wpdb->delete(Installer::table('enrollments'), ['user_id' => $id]);
  $wpdb->delete(Installer::table('progress'), ['user_id' => $id]);
  $wpdb->delete(Installer::table('devices'), ['user_id' => $id]);
  $wpdb->delete(Installer::table('notifications'), ['user_id' => $id]);
  $wpdb->delete(Installer::table('acknowledgements'), ['user_id' => $id]);
  $wpdb->delete(Installer::table('notes'), ['user_id' => $id]);
  $wpdb->delete(Installer::table('feedback'), ['user_id' => $id]);
  $wpdb->delete(Installer::table('form_responses'), ['user_id' => $id]);
  $wpdb->delete(Installer::table('audit_log'), ['subject_user_id' => $id]);
  require_once ABSPATH . 'wp-admin/includes/user.php';
  wp_delete_user($id);
}
$wpdb->delete(Installer::table('cohorts'), ['programme_id' => $prog_b]);
foreach ($created_posts as $id) {
  wp_delete_post($id, true);
}
update_option(NirogBhumi\Academy\Support\Settings::OPTION, $old_settings);

// ---------------------------------------------------------------- google meet
// Google is stood in for by canned responses in Google's documented format.
$g = NirogBhumi\Academy\Live\GoogleMeet::class;
$old_google = get_option($g::OPTION);
delete_option($g::OPTION);
delete_transient('nba_google_at');
$check('google: not connected by default', !$g::connected());
$g::save_client('test-client.apps.googleusercontent.com', 'test-secret');
$stored = get_option($g::OPTION);
$check('google: client secret is stored encrypted', is_array($stored) && !str_contains((string) $stored['client_secret'], 'test-secret') && $g::settings()['client_secret'] === 'test-secret');
$calls = [];
$mock = static function ($pre, $args, $url) use (&$calls) {
  if (!str_contains($url, 'googleapis.com')) {
    return $pre;
  }
  $calls[] = [$args['method'] ?? 'GET', $url, $args['body'] ?? null];
  $ok = static fn($body, $code = 200) => ['headers' => [], 'body' => wp_json_encode($body), 'response' => ['code' => $code, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
  if (str_contains($url, 'oauth2.googleapis.com/token')) {
    return $ok(['access_token' => 'at-123', 'expires_in' => 3600]);
  }
  if (($args['method'] ?? '') === 'POST' && str_contains($url, '/events?')) {
    return $ok(['id' => 'evt1', 'hangoutLink' => 'https://meet.google.com/abc-defg-hij']);
  }
  if (($args['method'] ?? '') === 'DELETE') {
    return $ok([], 204);
  }
  return $ok(['id' => 'evt1']);
};
add_filter('pre_http_request', $mock, 10, 3);
update_option($g::OPTION, array_merge(get_option($g::OPTION), ['refresh' => ''])); // not yet connected
$session = $post(['post_type' => PostTypes::LIVE, 'post_title' => 'Meet test'], ['_nba_programme_id' => $prog, '_nba_starts_at' => gmdate('Y-m-d H:i:s', time() + DAY_IN_SECONDS), '_nba_duration_min' => 45]);
$check('google: creating a link needs a connected account', is_wp_error($g::create_for_session($session)));
$r = new ReflectionMethod($g, 'store');
$r->setAccessible(true);
$r->invoke(null, ['refresh' => 'rt-1', 'email' => 'clinic@example.com']);
$link = $g::create_for_session($session);
$check('google: Meet link is created and used as the join link', $link === 'https://meet.google.com/abc-defg-hij' && get_post_meta($session, '_nba_join_url', true) === $link && get_post_meta($session, '_nba_gcal_event_id', true) === 'evt1');
$create = array_values(array_filter($calls, static fn($c) => $c[0] === 'POST' && str_contains($c[1], '/events?')))[0] ?? null;
$body = $create ? json_decode((string) $create[2], true) : [];
$check('google: event asks Google for a Meet and has the right length', ($body['conferenceData']['createRequest']['conferenceSolutionKey']['type'] ?? '') === 'hangoutsMeet' && strtotime($body['end']['dateTime']) - strtotime($body['start']['dateTime']) === 45 * 60);
$before = count($calls);
$g::sync_session($session);
$check('google: nothing is sent when nothing changed', count($calls) === $before);
wp_update_post(['ID' => $session, 'post_title' => 'Meet test renamed']);
$g::sync_session($session);
$patch = array_values(array_filter(array_slice($calls, $before), static fn($c) => $c[0] === 'PATCH'))[0] ?? null;
$check('google: renaming the session updates the calendar event', $patch && str_contains((string) $patch[2], 'Meet test renamed'));
wp_trash_post($session);
$check('google: deleting the session removes the calendar event', (bool) array_filter($calls, static fn($c) => $c[0] === 'DELETE' && str_contains($c[1], 'evt1')));
remove_filter('pre_http_request', $mock, 10);
$old_google === false ? delete_option($g::OPTION) : update_option($g::OPTION, $old_google);
delete_transient('nba_google_at');

// ---------------------------------------------------------------- demo
// Only when no demo is loaded, so a demo the team is using is never removed.
$demo = NirogBhumi\Academy\Admin\Demo::class;
if (!$demo::exists()) {
  global $wpdb;
  $count = static fn() => [
    (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts}"),
    (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}"),
    (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . Installer::table('enrollments')),
  ];
  $before = $count();
  $demo_id = $demo::create();
  $state = $demo::state();
  $demo_user = (int) ($state['users'][0] ?? 0);
  $check('demo: programme is created and published', is_int($demo_id) && get_post_status($demo_id) === 'publish');
  $lessons = get_posts(['post_type' => PostTypes::LESSON, 'numberposts' => -1, 'meta_key' => '_nba_programme_id', 'meta_value' => $demo_id, 'fields' => 'ids']);
  $check('demo: has 23 lessons, booklets and readings', count($lessons) === 23, (string) count($lessons));
  $booklets = array_filter($lessons, static fn($id) => get_post_meta($id, '_nba_type', true) === 'booklet');
  $check('demo: booklets have a private PDF and a cover', count($booklets) === 3 && !array_filter($booklets, static fn($id) => !NirogBhumi\Academy\Support\Storage::resolve('files', (string) get_post_meta($id, '_nba_file', true)) || !(int) get_post_meta($id, '_nba_cover_id', true)));
  $videos = array_filter($lessons, static fn($id) => in_array(get_post_meta($id, '_nba_type', true), ['video', 'audio'], true));
  $playable = static function (int $id): bool {
    $m = (int) get_post_meta($id, '_nba_media_id', true);
    return nba()->stream->provider($m) === 'youtube' ? (bool) preg_match('/^[A-Za-z0-9_-]{11}$/', (string) get_post_meta($m, '_nba_youtube_id', true)) : nba()->stream->hls_status($m)['ok'];
  };
  $check('demo: every video and audio has playable media', !array_filter($videos, static fn($id) => !$playable((int) $id)));
  $yt_count = count(array_filter($videos, static fn($id) => nba()->stream->provider((int) get_post_meta($id, '_nba_media_id', true)) === 'youtube'));
  $check('demo: recorded lessons use the Nirog Bhumi YouTube videos', $yt_count === 12, (string) $yt_count);
  $config = nba()->stream->player_config((int) array_values(array_filter($videos, static fn($id) => nba()->stream->provider((int) get_post_meta($id, '_nba_media_id', true)) === 'youtube'))[0]);
  $check('demo: YouTube lessons are tracked', $config && $config['kind'] === 'youtube' && $config['trackable'] && strlen($config['yt']) === 11);
  $check('demo: participant is enrolled nine days ago', $demo_user && ($e = nba()->enrollments->current($demo_user, $demo_id)) && abs(Time::ts($e->starts_at) - (time() - 9 * DAY_IN_SECONDS)) < 2 * HOUR_IN_SECONDS);
  nba()->settings->update(['launch_mode' => 'closed']);
  $check('demo: participant can use the Academy while it is closed', !NirogBhumi\Academy\Frontend\Router::is_locked_for($demo_user));
  $first = array_values(array_filter($lessons, static fn($id) => (int) get_post_meta($id, '_nba_release_day', true) === 0 && get_post_meta($id, '_nba_type', true) === 'video'))[0] ?? 0;
  $closed_result = (new NirogBhumi\Academy\Access\Gate())->check_lesson($demo_user, $first, false);
  $check('demo: lessons are not held back by the launch lock', $first && $closed_result->code !== 'launch', $closed_result->code);
  nba()->settings->update(['launch_mode' => 'open']);
  $check('demo: participant is not limited to one device', nba()->devices->is_exempt($demo_user));
  $check('demo: participant is never emailed', !nba()->notifications->email($demo_user, 'x', 'x', ['x']));
  $gate = new NirogBhumi\Academy\Access\Gate();
  $week3 = array_values(array_filter($lessons, static fn($id) => (int) get_post_meta($id, '_nba_release_day', true) === 14))[0] ?? 0;
  $check('demo: week 3 is still locked for the participant', $week3 && !$gate->check_lesson($demo_user, $week3, false)->allowed);
  $demo::remove();
  $check('demo: removing leaves nothing behind', $count() === $before && !get_userdata($demo_user) && !$demo::exists(), json_encode([$before, $count()]));
}

// ---- 1.15: Day 0 by default.
$p15 = wp_insert_post(['post_type' => 'nba_programme', 'post_status' => 'publish', 'post_title' => 'Day zero test']);
$check('day 0: a new programme counts from Day 0', NirogBhumi\Academy\Studio\Studio::programme($p15)['day_zero'] === true);
update_post_meta($p15, '_nba_day_zero', '0');
$check('day 0: switching it off counts from Day 1', NirogBhumi\Academy\Studio\Studio::programme($p15)['day_zero'] === false);
wp_delete_post($p15, true);

// ---- 1.16: open to everyone, and check-ins opened by staff.
$po = wp_insert_post(['post_type' => 'nba_programme', 'post_status' => 'publish', 'post_title' => 'Open test']);
$uo = wp_create_user('opener' . wp_rand(), 'Pw-' . wp_rand(), 'opener' . wp_rand() . '@example.com');
nba()->devices->forget();
nba()->devices->verify($uo);
$check('open: not enrolled by default', !nba()->gate->check_programme($uo, $po)->allowed && !nba()->enrollments->current($uo, $po));
update_post_meta($po, '_nba_open_access', '1');
$check('open: Studio reads the setting', NirogBhumi\Academy\Studio\Studio::programme($po)['open_access'] === true);
$ro = nba()->gate->check_programme($uo, $po);
$eo = nba()->enrollments->current($uo, $po);
$check('open: a logged-in person is enrolled on first use', $ro->allowed && $eo && $eo->source === 'open', json_encode($ro));
$check('open: logged-out visitors still need to log in', nba()->gate->check_programme(0, $po)->code === 'login');
$ocm = new ReflectionMethod(NirogBhumi\Academy\Frontend\Router::class, 'open_courses');
$ocm->setAccessible(true);
$check('open: listed until joined, then not', count($ocm->invoke(null, 1, [])) >= 1 && !in_array($po, array_map(static fn($c) => $c['url'], $ocm->invoke(null, $uo, [$eo])), true));
$f16 = wp_insert_post(['post_type' => NirogBhumi\Academy\Feedback\Forms::POST_TYPE, 'post_status' => 'publish', 'post_title' => 'Open now check-in']);
update_post_meta($f16, '_nba_programme_id', $po);
update_post_meta($f16, '_nba_opens', 'week_done');
update_post_meta($f16, '_nba_questions', NirogBhumi\Academy\Feedback\Forms::clean_questions([['type' => 'text', 'text' => 'How are you?']]));
$check('check-in: closed until the week is done', !NirogBhumi\Academy\Feedback\Forms::is_open(NirogBhumi\Academy\Feedback\Forms::get($f16), $uo));
update_post_meta($f16, '_nba_opens', 'now');
$check('check-in: "now" opens it without finishing anything', NirogBhumi\Academy\Feedback\Forms::is_open(NirogBhumi\Academy\Feedback\Forms::get($f16), $uo));
$check('check-in: unknown modes fall back to after-the-week', NirogBhumi\Academy\Feedback\Forms::opens_mode('zzz') === 'week_done' && NirogBhumi\Academy\Feedback\Forms::opens_mode('now') === 'now');
wp_delete_post($f16, true);
wp_delete_post($po, true);

// ---- 1.17: join an open programme with an email code.
$pj = wp_insert_post(['post_type' => 'nba_programme', 'post_status' => 'publish', 'post_title' => 'Join test', 'post_name' => 'join-test']);
$oj = NirogBhumi\Academy\Frontend\OpenJoin::class;
$check('join: a closed programme has no join page', $oj::programme('join-test') === null);
update_post_meta($pj, '_nba_open_access', '1');
$check('join: an open programme has a join page', $oj::programme('join-test') instanceof WP_Post);
$check('join: its link is under /join/', str_contains($oj::url($pj), '/join/join-test'));
$check('join: Studio gives the link', str_contains((string) NirogBhumi\Academy\Studio\Studio::programme($pj)['join_url'], '/join/join-test'));
$au = new ReflectionMethod($oj, 'allowed_user'); $au->setAccessible(true);
$check('join: a new email may use a code', $au->invoke(null, 'brand-new-' . wp_rand() . '@example.com') === true);
$adm = get_user_by('login', 'admin');
$check('join: staff may not use a code', !$adm || $au->invoke(null, $adm->user_email) === false);
$check('join: a programme link of an open programme leads to the join page', $oj::slug_for_view('programme', 'join-test') === 'join-test' && $oj::slug_for_view('programme', 'nope') === '');
wp_delete_post($pj, true);

// ---- 1.17.3: a programme's own sentence next to the safety tick box.
$pa = wp_insert_post(['post_type' => 'nba_programme', 'post_status' => 'publish', 'post_title' => 'Ack label test']);
NirogBhumi\Academy\Studio\Studio::update_programme($pa, ['ack' => '<p>Note</p>']);
$v1 = (string) get_post_meta($pa, '_nba_ack_version', true);
sleep(1);
NirogBhumi\Academy\Studio\Studio::update_programme($pa, ['ack_label' => 'I am 18 or older.']);
$check('ack label: saved on the programme', NirogBhumi\Academy\Support\I18n::field($pa, 'ack_label') === 'I am 18 or older.');
$check('ack label: changing it asks people to accept again', (string) get_post_meta($pa, '_nba_ack_version', true) !== $v1 && $v1 !== '');
wp_delete_post($pa, true);

$failed = count(array_filter($results, static fn($ok) => !$ok));
echo "\n" . (count($results) - $failed) . '/' . count($results) . " checks passed\n";
if ($failed && defined('WP_CLI')) {
  WP_CLI::halt(1);
}
