<?php
namespace NirogBhumi\Academy\Rest;

use NirogBhumi\Academy\Media\Jobs;
use NirogBhumi\Academy\Support\Storage;

use NirogBhumi\Academy\Content\PostTypes;
use NirogBhumi\Academy\Media\Importer;
use NirogBhumi\Academy\Studio\Studio;
use NirogBhumi\Academy\Support\Time;

defined('ABSPATH') || exit;

/**
 * REST API for the Course Studio: /wp-json/nirog-academy/v1/studio/…
 *
 * Every route needs the edit_nba_items capability (Administrator, Courses
 * Manager) and the wp_rest nonce. Object-level checks make sure an item,
 * week or session belongs to the programme being edited.
 */
final class StudioRoutes {
  private const NS = Routes::NS;

  public static function register(): void {
    add_action('rest_api_init', [self::class, 'routes']);
  }

  /**
   * Title and thumbnail of a YouTube video, from YouTube's public oEmbed
   * endpoint. Returns null when YouTube cannot be reached (the video is
   * still added), or an error when YouTube says it cannot be embedded.
   *
   * @return array{title:string,thumb:string}|\WP_Error|null
   */
  public static function youtube_info(string $yt): array|\WP_Error|null {
    $res = wp_remote_get('https://www.youtube.com/oembed?format=json&url=' . rawurlencode('https://www.youtube.com/watch?v=' . $yt), ['timeout' => 8]);
    if (is_wp_error($res)) {
      return null;
    }
    $code = (int) wp_remote_retrieve_response_code($res);
    if ($code === 401 || $code === 403) {
      return new \WP_Error('nba_media', __('This video does not allow embedding. In YouTube Studio open the video, Show more, and tick "Allow embedding", then add it again.', 'nirog-academy'), ['status' => 400]);
    }
    if ($code === 404 || $code === 400) {
      return new \WP_Error('nba_media', __('YouTube cannot find this video. If it is Private, change it to Unlisted and add it again.', 'nirog-academy'), ['status' => 400]);
    }
    $data = json_decode((string) wp_remote_retrieve_body($res), true);
    if ($code !== 200 || !is_array($data)) {
      return null;
    }
    return ['title' => (string) ($data['title'] ?? ''), 'thumb' => (string) ($data['thumbnail_url'] ?? '')];
  }

  /**
   * What needs the team's attention, for the top of the Studio.
   *
   * @return array<string,mixed>
   */
  public static function glance(): array {
    $counts = nba()->enrollments->count_by_status();
    $sessions = get_posts([
      'post_type' => PostTypes::LIVE,
      'post_status' => ['publish', 'draft'],
      'numberposts' => 8,
      'meta_key' => '_nba_starts_at',
      'orderby' => 'meta_value',
      'order' => 'ASC',
      'meta_query' => [['key' => '_nba_starts_at', 'value' => [gmdate('Y-m-d H:i:s', time() - 2 * HOUR_IN_SECONDS), gmdate('Y-m-d H:i:s', time() + 7 * DAY_IN_SECONDS)], 'compare' => 'BETWEEN', 'type' => 'DATETIME']],
    ]);
    $live = [];
    foreach ($sessions as $s) {
      $info = \NirogBhumi\Academy\Live\LiveSessions::info($s);
      if ($info['phase'] === 'ended' || $info['cancelled']) {
        continue;
      }
      $live[] = [
        'id' => $s->ID,
        'title' => $s->post_title,
        'programme' => (int) get_post_meta($s->ID, '_nba_programme_id', true),
        'when' => Time::human_time((string) get_post_meta($s->ID, '_nba_starts_at', true)),
        'phase' => $info['phase'],
        'has_link' => $info['link'] !== '',
        'draft' => $s->post_status !== 'publish',
      ];
    }
    return [
      'active' => (int) ($counts['active'] ?? 0),
      'waiting' => (int) ($counts['pending'] ?? 0),
      'devices' => count(nba()->devices->requests('pending')),
      'live' => array_slice($live, 0, 5),
      'open' => nba()->settings->get('launch_mode') !== 'closed',
      'links' => [
        'enrollments' => admin_url('admin.php?page=nba-enrollments'),
        'devices' => admin_url('admin.php?page=nba-devices'),
        'liveDesk' => admin_url('admin.php?page=nba-live-desk'),
        'settings' => admin_url('admin.php?page=nba-settings'),
      ],
    ];
  }

  /** @return array<string,mixed> */
  public static function demo_info(): array {
    $demo = \NirogBhumi\Academy\Admin\Demo::class;
    if (!$demo::exists()) {
      return ['exists' => false, 'canManage' => current_user_can('nba_manage_academy')];
    }
    $state = $demo::state();
    $programme_id = (int) $state['programme'];
    return [
      'exists' => true,
      'canManage' => current_user_can('nba_manage_academy'),
      'programme' => $programme_id,
      'login' => (string) ($state['login'] ?? ''),
      'password' => (string) ($state['password'] ?? ''),
      // While Nirog Bhumi Courses is Closed its own login page is hidden too, so the
      // WordPress login is used; it lands on the course pages afterwards.
      'loginUrl' => \NirogBhumi\Academy\Admin\Demo::login_url(),
      'academyUrl' => \NirogBhumi\Academy\Frontend\Router::url(),
      'programmeUrl' => \NirogBhumi\Academy\Frontend\Router::programme_url($programme_id),
      'open' => nba()->settings->get('launch_mode') !== 'closed',
    ];
  }

  public static function can_edit(): bool {
    return current_user_can('edit_nba_items');
  }

  private static function route(string $path, string $methods, callable $cb): void {
    register_rest_route(self::NS, '/studio' . $path, [
      'methods' => $methods,
      'permission_callback' => [self::class, 'can_edit'],
      'callback' => $cb,
    ]);
  }

  public static function routes(): void {
    self::route('/programmes', 'GET', static fn() => rest_ensure_response(Studio::programmes()));
    self::route('/demo', 'GET', static fn() => rest_ensure_response(self::demo_info()));
    self::route('/glance', 'GET', static fn() => rest_ensure_response(self::glance()));
    self::route('/demo', 'POST', static function () {
      if (!current_user_can('nba_manage_academy')) {
        return new \WP_Error('nba_forbidden', __('Only an administrator can load the demo.', 'nirog-academy'), ['status' => 403]);
      }
      $id = \NirogBhumi\Academy\Admin\Demo::create();
      return is_wp_error($id) ? $id : rest_ensure_response(self::demo_info());
    });
    self::route('/demo', 'DELETE', static function () {
      if (!current_user_can('nba_manage_academy')) {
        return new \WP_Error('nba_forbidden', __('Only an administrator can remove the demo.', 'nirog-academy'), ['status' => 403]);
      }
      \NirogBhumi\Academy\Admin\Demo::remove();
      return rest_ensure_response(self::demo_info());
    });
    self::route('/programmes', 'POST', static function (\WP_REST_Request $r) {
      $id = Studio::create_programme(sanitize_text_field((string) $r['title']));
      return is_wp_error($id) ? $id : rest_ensure_response(Studio::programme($id));
    });
    self::route('/programmes/(?P<id>\d+)', 'GET', static function (\WP_REST_Request $r) {
      $data = Studio::programme((int) $r['id']);
      return $data ? rest_ensure_response($data) : new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    });
    self::route('/programmes/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) {
      $id = self::programme_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      Studio::update_programme($id, (array) $r->get_json_params());
      return rest_ensure_response(Studio::programme($id));
    });
    self::route('/programmes/(?P<id>\d+)', 'DELETE', static function (\WP_REST_Request $r) {
      $id = self::programme_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      if (Studio::participants_count($id) > 0) {
        return new \WP_Error('nba_in_use', __('This programme has participants. Unpublish it instead of deleting it.', 'nirog-academy'), ['status' => 409]);
      }
      wp_trash_post($id);
      return rest_ensure_response(['ok' => true]);
    });
    self::route('/programmes/(?P<id>\d+)/order', 'POST', static function (\WP_REST_Request $r) {
      $id = self::programme_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      Studio::reorder($id, (array) ($r['weeks'] ?? []), array_map('intval', (array) ($r['bonus'] ?? [])));
      return rest_ensure_response(Studio::programme($id));
    });

    // Weeks.
    self::route('/programmes/(?P<id>\d+)/weeks', 'POST', static function (\WP_REST_Request $r) {
      $id = self::programme_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      Studio::add_week($id, sanitize_text_field((string) $r['title']) ?: __('New week', 'nirog-academy'));
      return rest_ensure_response(Studio::programme($id));
    });
    self::route('/weeks/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) {
      $week = self::owned((int) $r['id'], PostTypes::MODULE);
      if (is_wp_error($week)) {
        return $week;
      }
      Studio::update_week($week, (array) $r->get_json_params());
      return rest_ensure_response(['ok' => true]);
    });
    self::route('/weeks/(?P<id>\d+)', 'DELETE', static function (\WP_REST_Request $r) {
      $week = self::owned((int) $r['id'], PostTypes::MODULE);
      if (is_wp_error($week)) {
        return $week;
      }
      $programme = (int) get_post_meta($week, '_nba_programme_id', true);
      wp_trash_post($week);
      nba()->curriculum->flush($programme);
      return rest_ensure_response(Studio::programme($programme));
    });

    // Items (lessons, booklets, bonus).
    self::route('/programmes/(?P<id>\d+)/items', 'POST', static function (\WP_REST_Request $r) {
      $id = self::programme_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $item = Studio::create_item($id, (array) $r->get_json_params());
      return is_wp_error($item) ? $item : rest_ensure_response(Studio::item(get_post($item)));
    });
    self::route('/items/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) {
      $item = self::owned((int) $r['id'], PostTypes::LESSON);
      if (is_wp_error($item)) {
        return $item;
      }
      Studio::update_item($item, (array) $r->get_json_params());
      return rest_ensure_response(Studio::item(get_post($item)));
    });
    self::route('/items/(?P<id>\d+)', 'DELETE', static function (\WP_REST_Request $r) {
      $item = self::owned((int) $r['id'], PostTypes::LESSON);
      if (is_wp_error($item)) {
        return $item;
      }
      wp_trash_post($item);
      nba()->curriculum->flush((int) get_post_meta($item, '_nba_programme_id', true));
      return rest_ensure_response(['ok' => true]);
    });
    self::route('/items/(?P<id>\d+)/booklet', 'POST', static function (\WP_REST_Request $r) {
      $item = self::owned((int) $r['id'], PostTypes::LESSON);
      if (is_wp_error($item)) {
        return $item;
      }
      $files = $r->get_file_params();
      if (empty($files['file']['tmp_name'])) {
        return new \WP_Error('nba_no_file', __('No file received. It may be larger than the server allows.', 'nirog-academy'), ['status' => 400]);
      }
      return rest_ensure_response(Studio::upload_booklet($item, $files['file']));
    });
    self::route('/items/(?P<id>\d+)/cover', 'POST', static function (\WP_REST_Request $r) {
      $item = self::owned((int) $r['id'], PostTypes::LESSON);
      if (is_wp_error($item)) {
        return $item;
      }
      $files = $r->get_file_params();
      if (empty($files['file']['tmp_name'])) {
        return new \WP_Error('nba_no_file', __('No image received.', 'nirog-academy'), ['status' => 400]);
      }
      return rest_ensure_response(Studio::upload_cover($item, $files['file'], (int) $r['pages']));
    });
    self::route('/items/(?P<id>\d+)/files', 'POST', static function (\WP_REST_Request $r) {
      $item = self::owned((int) $r['id'], PostTypes::LESSON);
      if (is_wp_error($item)) {
        return $item;
      }
      $files = $r->get_file_params();
      if (empty($files['file']['tmp_name'])) {
        return new \WP_Error('nba_no_file', __('No file received. It may be larger than the server allows.', 'nirog-academy'), ['status' => 400]);
      }
      return rest_ensure_response(Studio::upload_resource($item, $files['file']));
    });
    self::route('/items/(?P<id>\d+)/files/(?P<file>\d+)', 'DELETE', static function (\WP_REST_Request $r) {
      $item = self::owned((int) $r['id'], PostTypes::LESSON);
      if (is_wp_error($item)) {
        return $item;
      }
      return rest_ensure_response(Studio::remove_resource($item, (int) $r['file']));
    });

    // Live sessions.
    self::route('/programmes/(?P<id>\d+)/live', 'POST', static function (\WP_REST_Request $r) {
      $id = self::programme_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $live = Studio::save_live($id, (array) $r->get_json_params());
      return is_wp_error($live) ? $live : rest_ensure_response(Studio::live(get_post($live)));
    });
    self::route('/live/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) {
      $live = self::owned((int) $r['id'], PostTypes::LIVE);
      if (is_wp_error($live)) {
        return $live;
      }
      $saved = Studio::save_live((int) get_post_meta($live, '_nba_programme_id', true), (array) $r->get_json_params(), $live);
      if (!is_wp_error($saved)) {
        \NirogBhumi\Academy\Live\GoogleMeet::sync_session($saved);
      }
      return is_wp_error($saved) ? $saved : rest_ensure_response(Studio::live(get_post($saved)));
    });
    self::route('/live/(?P<id>\d+)/meet', 'POST', static function (\WP_REST_Request $r) {
      $live = self::owned((int) $r['id'], PostTypes::LIVE);
      if (is_wp_error($live)) {
        return $live;
      }
      $link = \NirogBhumi\Academy\Live\GoogleMeet::create_for_session($live);
      return is_wp_error($link) ? $link : rest_ensure_response(Studio::live(get_post($live)));
    });
    self::route('/live/(?P<id>\d+)', 'DELETE', static function (\WP_REST_Request $r) {
      $live = self::owned((int) $r['id'], PostTypes::LIVE);
      if (is_wp_error($live)) {
        return $live;
      }
      wp_trash_post($live);
      return rest_ensure_response(['ok' => true]);
    });

    self::route('/live/(?P<id>\d+)/attendance', 'GET', static function (\WP_REST_Request $r) {
      $live = self::owned((int) $r['id'], PostTypes::LIVE);
      return is_wp_error($live) ? $live : rest_ensure_response(\NirogBhumi\Academy\Live\LiveSessions::attendance($live));
    });
    self::route('/live/(?P<id>\d+)/remind', 'POST', static function (\WP_REST_Request $r) {
      $live = self::owned((int) $r['id'], PostTypes::LIVE);
      if (is_wp_error($live)) {
        return $live;
      }
      if (get_post_status($live) !== 'publish') {
        return new \WP_Error('nba_draft', __('Make the session visible to participants first.', 'nirog-academy'), ['status' => 400]);
      }
      $sent = \NirogBhumi\Academy\Live\LiveSessions::remind($live, 'now');
      nba()->audit->log('live.reminded', 0, 'live', $live, ['people' => $sent]);
      return rest_ensure_response(['sent' => $sent]);
    });
    self::route('/live/(?P<id>\d+)/cancel', 'POST', static function (\WP_REST_Request $r) {
      $live = self::owned((int) $r['id'], PostTypes::LIVE);
      if (is_wp_error($live)) {
        return $live;
      }
      $notified = \NirogBhumi\Academy\Live\LiveSessions::set_cancelled($live, (bool) $r['cancelled']);
      \NirogBhumi\Academy\Live\GoogleMeet::sync_session($live);
      return rest_ensure_response(['live' => Studio::live(get_post($live)), 'notified' => $notified]);
    });

    // Video library.
    self::route('/media', 'GET', static fn() => rest_ensure_response(Studio::media_library()));
    self::route('/media', 'POST', static function (\WP_REST_Request $r) {
      $provider = in_array($r['provider'], ['youtube', 'external'], true) ? $r['provider'] : '';
      $url = trim((string) $r['url']);
      if (!$provider || $url === '') {
        return new \WP_Error('nba_media', __('Choose a source and paste a link.', 'nirog-academy'), ['status' => 400]);
      }
      $id = wp_insert_post(['post_type' => PostTypes::MEDIA, 'post_status' => 'publish', 'post_title' => sanitize_text_field((string) $r['title']) ?: __('Untitled video', 'nirog-academy')], true);
      if (is_wp_error($id)) {
        return $id;
      }
      update_post_meta($id, '_nba_provider', $provider);
      if ($provider === 'youtube') {
        $yt = \NirogBhumi\Academy\Content\MetaBoxes::youtube_id($url);
        if ($yt === '') {
          wp_delete_post($id, true);
          return new \WP_Error('nba_media', __('That does not look like a YouTube link.', 'nirog-academy'), ['status' => 400]);
        }
        update_post_meta($id, '_nba_youtube_id', $yt);
        // YouTube tells us the title and whether the video may be shown
        // inside another site (needs "Allow embedding" in YouTube Studio).
        $info = self::youtube_info($yt);
        if (is_wp_error($info)) {
          wp_delete_post($id, true);
          return $info;
        }
        if ($info && trim((string) $r['title']) === '') {
          wp_update_post(['ID' => $id, 'post_title' => sanitize_text_field($info['title'])]);
        }
        if ($info) {
          update_post_meta($id, '_nba_thumb_url', esc_url_raw($info['thumb']));
          \NirogBhumi\Academy\Media\YouTubeThumb::ensure((int) $id);
        }
      } else {
        update_post_meta($id, '_nba_external_url', esc_url_raw($url));
      }
      update_post_meta($id, '_nba_duration_sec', max(0, (int) $r['duration']) * 60);
      return rest_ensure_response(Studio::media_library());
    });
    self::route('/media/import', 'POST', static function () {
      if (!current_user_can('nba_manage_academy') && !current_user_can('edit_nba_items')) {
        return new \WP_Error('nba_forbidden', 'Forbidden', ['status' => 403]);
      }
      $results = Importer::run();
      return rest_ensure_response(['results' => $results, 'media' => Studio::media_library()]);
    });
    self::route('/media/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) {
      $id = (int) $r['id'];
      if (get_post_type($id) !== PostTypes::MEDIA) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      if (isset($r['title'])) {
        wp_update_post(['ID' => $id, 'post_title' => sanitize_text_field((string) $r['title'])]);
      }
      return rest_ensure_response(Studio::media_library());
    });
    // ---- Build a programme from JSON.
    $import = '\NirogBhumi\Academy\Studio\Import';
    self::route('/import/prompt', 'GET', static fn() => rest_ensure_response(['prompt' => $import::prompt(), 'example' => $import::example()]));
    self::route('/import/preview', 'POST', static function (\WP_REST_Request $r) use ($import) {
      $data = $import::parse((string) $r['json']);
      return is_wp_error($data) ? $data : rest_ensure_response($import::plan($data));
    });
    self::route('/import', 'POST', static function (\WP_REST_Request $r) use ($import) {
      $data = $import::parse((string) $r['json']);
      if (is_wp_error($data)) {
        return $data;
      }
      $into = (int) $r['into'];
      if ($into && !current_user_can('edit_post', $into)) {
        return new \WP_Error('nba_forbidden', 'Forbidden', ['status' => 403]);
      }
      $done = $import::apply($data, $into);
      return is_wp_error($done) ? $done : rest_ensure_response($done);
    });

    // ---- Check-in forms (designed per week) and their answers.
    $forms = '\NirogBhumi\Academy\Feedback\Forms';
    $form_list = static function (int $pid) use ($forms) {
      global $wpdb;
      $counts = [];
      foreach ((array) $wpdb->get_results($wpdb->prepare('SELECT form_id, COUNT(*) n FROM ' . $forms::table() . ' WHERE programme_id = %d GROUP BY form_id', $pid)) as $row) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $counts[(int) $row->form_id] = (int) $row->n;
      }
      return array_map(static fn($f) => $f + ['responses' => $counts[$f['id']] ?? 0, 'url' => $forms::url($f['id'])], $forms::for_programme($pid, false));
    };
    self::route('/programmes/(?P<id>\d+)/forms', 'GET', static function (\WP_REST_Request $r) use ($form_list) {
      $pid = self::programme_id($r);
      return is_wp_error($pid) ? $pid : rest_ensure_response($form_list($pid));
    });
    self::route('/programmes/(?P<id>\d+)/forms', 'POST', static function (\WP_REST_Request $r) use ($forms, $form_list) {
      $pid = self::programme_id($r);
      if (is_wp_error($pid)) {
        return $pid;
      }
      $id = $forms::save($pid, (array) $r->get_json_params());
      return is_wp_error($id) ? $id : rest_ensure_response(['id' => $id, 'forms' => $form_list($pid)]);
    });
    // Copy a form to every week that has no check-in yet.
    self::route('/forms/(?P<id>\d+)/copy-to-weeks', 'POST', static function (\WP_REST_Request $r) use ($forms, $form_list) {
      $form = $forms::get((int) $r['id']);
      if (!$form || !current_user_can('edit_post', $form['programme'])) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      $have = array_column($forms::for_programme($form['programme'], false), 'week');
      $made = 0;
      foreach (nba()->curriculum->tree($form['programme'])['modules'] as $i => $m) {
        if (!$m['id'] || in_array($m['id'], $have, true)) {
          continue;
        }
        $copy = $form;
        $copy['week'] = $m['id'];
        $copy['title'] = preg_replace('/^Week \d+/i', 'Week ' . ($i + 1), $form['title']) === $form['title'] ? 'Week ' . ($i + 1) . ' check-in' : preg_replace('/^Week \d+/i', 'Week ' . ($i + 1), $form['title']);
        foreach ($copy['questions'] as &$q) {
          unset($q['id']);
        }
        unset($q);
        $forms::save($form['programme'], $copy);
        $made++;
      }
      return rest_ensure_response(['made' => $made, 'forms' => $form_list($form['programme'])]);
    });
    self::route('/forms/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) use ($forms, $form_list) {
      $form = $forms::get((int) $r['id']);
      if (!$form || !current_user_can('edit_post', $form['programme'])) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      $id = $forms::save($form['programme'], (array) $r->get_json_params(), $form['id']);
      return is_wp_error($id) ? $id : rest_ensure_response(['id' => $id, 'forms' => $form_list($form['programme'])]);
    });
    self::route('/forms/(?P<id>\d+)', 'DELETE', static function (\WP_REST_Request $r) use ($forms, $form_list) {
      $form = $forms::get((int) $r['id']);
      if (!$form || !current_user_can('edit_post', $form['programme'])) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      $forms::delete($form['id']);
      return rest_ensure_response(['forms' => $form_list($form['programme'])]);
    });
    self::route('/forms/(?P<id>\d+)/results', 'GET', static function (\WP_REST_Request $r) use ($forms) {
      $res = $forms::results((int) $r['id']);
      return $res ? rest_ensure_response($res) : new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    });
    self::route('/forms/(?P<id>\d+)/export', 'GET', static function (\WP_REST_Request $r) use ($forms) {
      $rows = $forms::export_rows((int) $r['id']);
      if (!$rows) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      while (ob_get_level()) {
        ob_end_clean();
      }
      nocache_headers();
      header('Content-Type: text/csv; charset=utf-8');
      header('Content-Disposition: attachment; filename="check-in-' . (int) $r['id'] . '-' . gmdate('Ymd') . '.csv"');
      $out = fopen('php://output', 'w');
      fwrite($out, "\xEF\xBB\xBF");
      foreach ($rows as $row) {
        fputcsv($out, array_map([\NirogBhumi\Academy\Admin\Handlers::class, 'csv_safe'], $row));
      }
      fclose($out);
      exit;
    });

    // ---- Library: folders, items, uploads (files, folders, ZIPs), and use in lessons.
    $lib = '\NirogBhumi\Academy\Library\Library';
    $library = static fn() => ['folders' => $lib::folders(), 'items' => $lib::items()];
    self::route('/library', 'GET', static fn() => rest_ensure_response($library()));
    self::route('/library/folders', 'POST', static function (\WP_REST_Request $r) use ($lib, $library) {
      // "ensure" (used by folder uploads) returns the folder if it is already there.
      $id = $r['ensure'] ? ($lib::folder_exists((int) $r['parent']) ? $lib::ensure_folder((string) $r['name'], (int) $r['parent']) : 0) : $lib::create_folder((string) $r['name'], (int) $r['parent']);
      return is_wp_error($id) ? $id : rest_ensure_response(['id' => $id] + $library());
    });
    self::route('/library/folders/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) use ($lib, $library) {
      $ok = $lib::update_folder((int) $r['id'], $r['name'] !== null ? (string) $r['name'] : null, $r['parent'] !== null ? (int) $r['parent'] : null);
      return is_wp_error($ok) ? $ok : rest_ensure_response($library());
    });
    self::route('/library/folders/(?P<id>\d+)', 'DELETE', static function (\WP_REST_Request $r) use ($lib, $library) {
      $lib::delete_folder((int) $r['id']);
      return rest_ensure_response($library());
    });
    self::route('/library/folders/programme/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) use ($lib, $library) {
      $pid = self::programme_id($r);
      if (is_wp_error($pid)) {
        return $pid;
      }
      return rest_ensure_response(['id' => $lib::programme_folders($pid)] + $library());
    });
    self::route('/library/move', 'POST', static function (\WP_REST_Request $r) use ($lib, $library) {
      $lib::move(array_map('intval', (array) $r['ids']), (int) $r['folder']);
      return rest_ensure_response($library());
    });
    self::route('/library/items/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) use ($lib, $library) {
      $ok = $lib::update_item((int) $r['id'], (array) $r->get_json_params());
      return is_wp_error($ok) ? $ok : rest_ensure_response($library());
    });
    self::route('/library/items/(?P<id>\d+)', 'DELETE', static function (\WP_REST_Request $r) use ($lib, $library) {
      $ok = $lib::delete_item((int) $r['id']);
      return is_wp_error($ok) ? $ok : rest_ensure_response($library());
    });
    self::route('/library/uploads', 'POST', static function (\WP_REST_Request $r) use ($lib) {
      $res = $lib::start_upload([
        'name' => (string) $r['name'], 'size' => (int) $r['size'], 'title' => (string) $r['title'], 'folder' => (int) $r['folder'], 'kind' => (string) $r['kind'],
        'duration' => (int) $r['duration'], 'width' => (int) $r['width'], 'height' => (int) $r['height'],
      ]);
      return is_wp_error($res) ? $res : rest_ensure_response($res);
    });
    self::route('/library/uploads/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) use ($lib) {
      $res = $lib::append((int) $r['id'], (int) $r['offset'], (string) $r->get_body());
      return is_wp_error($res) ? $res : rest_ensure_response($res);
    });
    self::route('/library/uploads/(?P<id>\d+)/finish', 'POST', static function (\WP_REST_Request $r) use ($lib) {
      $res = $lib::finish_upload((int) $r['id']);
      return is_wp_error($res) ? $res : rest_ensure_response($res);
    });
    self::route('/library/unpack/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) use ($lib) {
      $res = $lib::unpack_step((int) $r['id']);
      return is_wp_error($res) ? $res : rest_ensure_response($res);
    });
    self::route('/library/readings/(?P<id>\d+)', 'GET', static function (\WP_REST_Request $r) use ($lib) {
      $reading = $lib::reading((int) $r['id']);
      return $reading ? rest_ensure_response($reading) : new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    });
    self::route('/library/readings(?:/(?P<id>\d+))?', 'POST', static function (\WP_REST_Request $r) use ($lib) {
      $id = $lib::save_reading((int) $r['id'], (array) $r->get_json_params());
      return is_wp_error($id) ? $id : rest_ensure_response($lib::reading($id));
    });
    self::route('/library/assets/(?P<id>\d+)/file', 'GET', static function (\WP_REST_Request $r) use ($lib) {
      $path = $lib::booklet_path((int) $r['id']);
      if (!$path) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      while (ob_get_level()) {
        ob_end_clean();
      }
      Storage::send_file($path, basename($path), true);
      exit;
    });
    self::route('/library/assets/(?P<id>\d+)/cover', 'POST', static function (\WP_REST_Request $r) use ($lib) {
      $file = $r->get_file_params()['file'] ?? null;
      if (!$file) {
        return new \WP_Error('nba_cover', 'No file', ['status' => 400]);
      }
      $ok = $lib::save_cover((int) $r['id'], $file, (int) $r['pages']);
      return is_wp_error($ok) ? $ok : rest_ensure_response($lib::item((int) $r['id']));
    });
    self::route('/items/(?P<id>\d+)/use', 'POST', static function (\WP_REST_Request $r) use ($lib) {
      $id = self::owned((int) $r['id'], PostTypes::LESSON);
      if (is_wp_error($id)) {
        return $id;
      }
      $ok = $lib::use_in_lesson($id, (int) $r['item'], (string) $r['slot']);
      return is_wp_error($ok) ? $ok : rest_ensure_response(Studio::item(get_post($id)));
    });
    self::route('/items/(?P<id>\d+)/unlink', 'POST', static function (\WP_REST_Request $r) use ($lib) {
      $id = self::owned((int) $r['id'], PostTypes::LESSON);
      if (is_wp_error($id)) {
        return $id;
      }
      $lib::unlink($id);
      return rest_ensure_response(Studio::item(get_post($id)));
    });
    // Length and shape of a video read by the Studio (for files that came in a ZIP).
    self::route('/media/(?P<id>\d+)/meta', 'POST', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      if ((int) $r['duration'] > 0 && !(int) get_post_meta($id, '_nba_duration_sec', true)) {
        update_post_meta($id, '_nba_duration_sec', (int) $r['duration']);
      }
      if ((int) $r['width'] > 0 && (int) $r['height'] > 0 && !get_post_meta($id, '_nba_aspect', true)) {
        update_post_meta($id, '_nba_aspect', round((int) $r['width'] / (int) $r['height'], 4));
      }
      return rest_ensure_response(['saved' => true]);
    });

    // ---- Help centre: guides for participants and the team.
    $docs = '\NirogBhumi\Academy\Support\Docs';
    $aud = static fn(\WP_REST_Request $r) => $r['audience'] === 'admin' ? 'admin' : 'participant';
    self::route('/docs', 'GET', static function () use ($docs) {
      $list = static fn(string $a) => array_values(array_map(static fn($d) => array_diff_key($d, ['path' => 1]), $docs::collect($a, true)));
      return rest_ensure_response([
        'participant' => $list('participant'),
        'admin' => $list('admin'),
        'categories' => array_map('array_keys', $docs::CATEGORIES),
        'helpUrl' => \NirogBhumi\Academy\Frontend\Router::url('help'),
      ]);
    });
    self::route('/docs/(?P<audience>participant|admin)/(?P<slug>[a-z0-9-]+)', 'GET', static function (\WP_REST_Request $r) use ($docs, $aud) {
      $doc = $docs::source($aud($r), (string) $r['slug']);
      if (!$doc) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      $link = static fn(string $s) => admin_url('admin.php?page=nirog-academy#/article/' . $s . '/' . $aud($r));
      unset($doc['path']);
      return rest_ensure_response($doc + ['html' => $docs::html($docs::collect($aud($r), true)[(string) $r['slug']], $link)]);
    });
    self::route('/docs/(?P<audience>participant|admin)', 'POST', static function (\WP_REST_Request $r) use ($docs, $aud) {
      $saved = $docs::save($aud($r), (string) $r['slug'], (array) $r->get_json_params());
      if (!is_wp_error($saved)) {
        nba()->audit->log('doc.saved', 0, 'doc', 0, ['slug' => $saved['slug'] ?? '']);
        unset($saved['path']);
      }
      return is_wp_error($saved) ? $saved : rest_ensure_response($saved);
    });
    self::route('/docs/(?P<audience>participant|admin)/(?P<slug>[a-z0-9-]+)', 'DELETE', static function (\WP_REST_Request $r) use ($docs, $aud) {
      $docs::remove($aud($r), (string) $r['slug']);
      return rest_ensure_response(['deleted' => true]);
    });
    self::route('/docs/(?P<audience>participant|admin)/(?P<slug>[a-z0-9-]+)/hidden', 'POST', static function (\WP_REST_Request $r) use ($docs, $aud) {
      $docs::set_hidden($aud($r), (string) $r['slug'], (bool) $r['hidden']);
      return rest_ensure_response(['saved' => true]);
    });
    self::route('/docs/preview', 'POST', static fn(\WP_REST_Request $r) => rest_ensure_response(['html' => \NirogBhumi\Academy\Support\Markdown::to_html(wp_kses_post((string) $r['body']))]));

    // ---- Wording: participants' text in English and Hindi.
    self::route('/wording', 'GET', static fn() => rest_ensure_response(\NirogBhumi\Academy\Support\Wording::catalog()));
    self::route('/wording', 'POST', static function (\WP_REST_Request $r) {
      $result = \NirogBhumi\Academy\Support\Wording::save((array) $r['changes']);
      nba()->audit->log('wording.changed', 0, 'option', 0, ['count' => $result['saved']]);
      return rest_ensure_response($result);
    });

    // ---- Uploading a video and following its processing.
    self::route('/uploads', 'POST', static function (\WP_REST_Request $r) {
      $id = Jobs::start_upload([
        'title' => (string) $r['title'], 'name' => (string) $r['name'], 'size' => (int) $r['size'],
        'lang' => (string) $r['lang'], 'voice' => $r['voice'] === null ? true : (bool) $r['voice'], 'voice_name' => (string) $r['voice_name'],
        'duration' => (int) $r['duration'], 'width' => (int) $r['width'], 'height' => (int) $r['height'],
      ]);
      return is_wp_error($id) ? $id : rest_ensure_response(['id' => $id, 'chunk' => Jobs::chunk(), 'received' => 0]);
    });
    self::route('/uploads/(?P<id>\d+)', 'POST', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $result = Jobs::append($id, (int) $r['offset'], (string) $r->get_body());
      return is_wp_error($result) ? $result : rest_ensure_response($result);
    });
    self::route('/uploads/(?P<id>\d+)/finish', 'POST', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $result = Jobs::finish_upload($id);
      return is_wp_error($result) ? $result : rest_ensure_response(Studio::media_library());
    });
    self::route('/media/(?P<id>\d+)/transcript', 'GET', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      return rest_ensure_response([
        'title' => get_the_title($id),
        'transcript' => Jobs::lines($id),
        'job' => Jobs::summary($id),
        'provider' => (string) get_post_meta($id, '_nba_provider', true),
        'youtube' => (string) get_post_meta($id, '_nba_youtube_id', true),
        'poster' => (string) wp_get_attachment_image_url((int) get_post_meta($id, '_nba_thumb_id', true), 'medium_large'),
        'duration' => (int) get_post_meta($id, '_nba_duration_sec', true),
        'source' => Jobs::preview_path($id) ? add_query_arg('_wpnonce', wp_create_nonce('wp_rest'), rest_url(self::NS . '/studio/media/' . $id . '/source')) : '',
      ]);
    });
    self::route('/media/(?P<id>\d+)/transcript', 'POST', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      if (is_array($r['segments'])) {
        $t = Jobs::save_full($id, ['source_lang' => (string) $r['source_lang'], 'targets' => (array) $r['targets'], 'segments' => $r['segments']]);
        return rest_ensure_response(['saved' => true, 'lines' => count($t['segments'])]);
      }
      $t = Jobs::edit_transcript($id, (array) $r['edits']);
      return is_wp_error($t) ? $t : rest_ensure_response(['saved' => true]);
    });
    // Bring a subtitle file (.srt or .vtt) into one language column of the editor.
    self::route('/media/(?P<id>\d+)/transcript/import', 'POST', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $lang = (string) $r['lang'] === 'hi' ? 'hi' : 'en';
      $file = $r->get_file_params()['file'] ?? null;
      $text = $file && !empty($file['tmp_name']) && is_uploaded_file($file['tmp_name']) && (int) $file['size'] < 2 * 1024 * 1024 ? (string) file_get_contents($file['tmp_name']) : '';
      $cues = $text !== '' ? \NirogBhumi\Academy\Media\Tracks::cues($text) : [];
      if (!$cues) {
        return new \WP_Error('nba_track', __('This does not look like a subtitle file (.srt or .vtt).', 'nirog-academy'), ['status' => 400]);
      }
      $t = Jobs::lines($id);
      if (!$t['segments']) {
        $t['source_lang'] = $lang;
        $t['targets'] = [$lang === 'hi' ? 'en' : 'hi'];
      }
      $t = Jobs::merge_cues($t, $lang, $cues);
      $t = Jobs::save_full($id, $t);
      $flags = count(array_filter($t['segments'], static fn($s) => ($s['flag'] ?? '') !== ''));
      return rest_ensure_response(['transcript' => $t, 'imported' => count($cues), 'flags' => $flags]);
    });
    self::route('/media/(?P<id>\d+)/approve', 'POST', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $job = Jobs::approve($id, ['voice' => (bool) $r['voice'], 'voice_name' => (string) $r['voice_name']]);
      return is_wp_error($job) ? $job : rest_ensure_response(Studio::media_library());
    });
    self::route('/media/(?P<id>\d+)/retry', 'POST', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $job = Jobs::retry($id);
      return is_wp_error($job) ? $job : rest_ensure_response(Studio::media_library());
    });
    self::route('/media/(?P<id>\d+)/original', 'DELETE', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      Jobs::delete_source($id);
      return rest_ensure_response(Studio::media_library());
    });
    // The uploaded original, so the reviewer can watch while checking. Works in <video src> (nonce in the link).
    self::route('/media/(?P<id>\d+)/source', 'GET', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $path = Jobs::preview_path($id);
      if (!$path) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      while (ob_get_level()) {
        ob_end_clean();
      }
      Storage::send_file($path, basename($path), true);
      exit;
    });
    self::route('/media/(?P<id>\d+)', 'DELETE', static function (\WP_REST_Request $r) {
      $id = self::media_id($r);
      if (is_wp_error($id)) {
        return $id;
      }
      if (Studio::media_usage($id)) {
        return new \WP_Error('nba_in_use', __('This video is used in a lesson. Choose another video in those lessons first.', 'nirog-academy'), ['status' => 409]);
      }
      Studio::delete_media($id);
      return rest_ensure_response(Studio::media_library());
    });
    self::route('/worker', 'GET', static fn() => rest_ensure_response(Jobs::worker_status() + ['glossary' => Jobs::glossary(), 'site' => home_url('/')]));
    self::route('/worker/key', 'POST', static function () {
      if (!current_user_can('nba_manage_academy')) {
        return new \WP_Error('nba_forbidden', __('Only an administrator can connect a processing computer.', 'nirog-academy'), ['status' => 403]);
      }
      nba()->audit->log('worker.key_created', 0, 'option', 0, []);
      return rest_ensure_response(['key' => Jobs::new_worker_key()] + Jobs::worker_status());
    });
    self::route('/worker/glossary', 'POST', static function (\WP_REST_Request $r) {
      update_option('nba_glossary', sanitize_textarea_field(mb_substr((string) $r['glossary'], 0, 50000)), false);
      return rest_ensure_response(['saved' => true]);
    });

    // Captions and transcript (.vtt or .srt), one file per language.
    self::route('/media/(?P<id>\d+)/tracks', 'POST', static function (\WP_REST_Request $r) {
      $id = (int) $r['id'];
      if (get_post_type($id) !== PostTypes::MEDIA) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      $files = $r->get_file_params();
      $saved = \NirogBhumi\Academy\Media\Tracks::save_upload($id, strtolower(sanitize_key((string) $r['lang'])), (array) ($files['file'] ?? []));
      return is_wp_error($saved) ? $saved : rest_ensure_response(Studio::media_library());
    });
    self::route('/media/(?P<id>\d+)/tracks/(?P<lang>[a-z]{2,3})', 'DELETE', static function (\WP_REST_Request $r) {
      $id = (int) $r['id'];
      if (get_post_type($id) !== PostTypes::MEDIA) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      \NirogBhumi\Academy\Media\Tracks::remove($id, (string) $r['lang']);
      return rest_ensure_response(Studio::media_library());
    });
  }

  private static function media_id(\WP_REST_Request $r): int|\WP_Error {
    $id = (int) $r['id'];
    if (get_post_type($id) !== PostTypes::MEDIA) {
      return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    }
    return $id;
  }

  private static function programme_id(\WP_REST_Request $r): int|\WP_Error {
    $id = (int) $r['id'];
    if (get_post_type($id) !== PostTypes::PROGRAMME || !current_user_can('edit_post', $id)) {
      return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    }
    return $id;
  }

  private static function owned(int $id, string $type): int|\WP_Error {
    if (get_post_type($id) !== $type || !current_user_can('edit_post', $id)) {
      return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    }
    return $id;
  }
}
