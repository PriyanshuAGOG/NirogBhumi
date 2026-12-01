<?php
namespace NirogBhumi\Academy\Rest;

use NirogBhumi\Academy\Content\PostTypes;
use NirogBhumi\Academy\Media\Jobs;
use NirogBhumi\Academy\Support\Storage;

defined('ABSPATH') || exit;

/**
 * API for the processing computer (tools/ai-lesson/lesson_ai.py worker).
 *
 * It has no WordPress login. Each request carries the key created in
 * Course Studio → Videos → Processing computer, in the X-NBA-Worker header
 * (a custom header, because some hosts drop "Authorization"). The key only
 * allows this: fetch the next job, download that job's original video, and
 * send back the transcript and the finished files.
 */
final class WorkerRoutes {
  public const NS = 'nirog-academy/v1';

  public static function register(): void {
    add_action('rest_api_init', [self::class, 'routes']);
  }

  public static function allowed(\WP_REST_Request $r): bool {
    return Jobs::check_worker_key((string) $r->get_header('x_nba_worker'));
  }

  private static function job(\WP_REST_Request $r): int|\WP_Error {
    $id = (int) $r['id'];
    if (get_post_type($id) !== PostTypes::MEDIA || !Jobs::get($id)) {
      return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    }
    return $id;
  }

  public static function routes(): void {
    $route = static function (string $path, string $methods, callable $cb): void {
      register_rest_route(self::NS, '/worker' . $path, [
        'methods' => $methods,
        'permission_callback' => [self::class, 'allowed'],
        'callback' => $cb,
      ]);
    };

    $route('/hello', 'POST', static function (\WP_REST_Request $r) {
      Jobs::worker_hello((string) $r['name'], (string) $r['version']);
      return rest_ensure_response(['site' => get_bloginfo('name'), 'chunk' => Jobs::chunk()]);
    });

    $route('/next', 'POST', static function () {
      $job = Jobs::next();
      return $job ? rest_ensure_response($job) : new \WP_REST_Response(null, 204);
    });

    // The uploaded original, with Range support so a broken download resumes.
    $route('/jobs/(?P<id>\d+)/source', 'GET', static function (\WP_REST_Request $r) {
      $id = self::job($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $path = Jobs::source_path($id);
      if (!$path) {
        return new \WP_Error('nba_not_found', 'The original file is gone', ['status' => 410]);
      }
      while (ob_get_level()) {
        ob_end_clean();
      }
      Storage::send_file($path, basename($path), false);
      exit;
    });

    $route('/jobs/(?P<id>\d+)/progress', 'POST', static function (\WP_REST_Request $r) {
      $id = self::job($r);
      if (is_wp_error($id)) {
        return $id;
      }
      Jobs::progress($id, (int) $r['pct'], (string) $r['message']);
      return rest_ensure_response(['ok' => true, 'state' => Jobs::get($id)['state'] ?? '']);
    });

    $route('/jobs/(?P<id>\d+)/transcript', 'POST', static function (\WP_REST_Request $r) {
      $id = self::job($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $result = Jobs::submit_transcript($id, (array) $r->get_json_params());
      return is_wp_error($result) ? $result : rest_ensure_response(['ok' => true]);
    });

    // One piece of one finished file: ?path=720p/media.ts&offset=0, raw bytes.
    $route('/jobs/(?P<id>\d+)/file', 'POST', static function (\WP_REST_Request $r) {
      $id = self::job($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $result = Jobs::put_file($id, (string) $r['path'], (int) $r['offset'], (string) $r->get_body());
      return is_wp_error($result) ? $result : rest_ensure_response($result);
    });

    $route('/jobs/(?P<id>\d+)/done', 'POST', static function (\WP_REST_Request $r) {
      $id = self::job($r);
      if (is_wp_error($id)) {
        return $id;
      }
      $result = Jobs::done($id);
      return is_wp_error($result) ? $result : rest_ensure_response(['ok' => true]);
    });

    $route('/jobs/(?P<id>\d+)/fail', 'POST', static function (\WP_REST_Request $r) {
      $id = self::job($r);
      if (is_wp_error($id)) {
        return $id;
      }
      Jobs::fail($id, (string) $r['message']);
      return rest_ensure_response(['ok' => true]);
    });
  }
}
