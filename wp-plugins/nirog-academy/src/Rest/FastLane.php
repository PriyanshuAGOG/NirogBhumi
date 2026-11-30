<?php
namespace NirogBhumi\Academy\Rest;

defined('ABSPATH') || exit;

/**
 * Fast lane for the frequent background reports a lesson page sends while
 * someone watches or reads: watch progress (every 30 s while playing), pages
 * read, and "playing now" (one stream per account).
 *
 * The normal REST API first builds every route of every plugin (WooCommerce
 * alone registers hundreds), which costs more than the report itself. These
 * requests are answered before WordPress's 'init' step, at the same
 * URL, with the same checks: the login cookie, the wp_rest nonce, and the
 * full lesson access check (device, enrollment, release). Anything unusual —
 * not logged in, a bad nonce, access refused — falls through to the normal
 * REST API, which answers with its usual messages.
 */
final class FastLane {
  public static function register(): void {
    // After WordPress's own set-up (rewrite rules, locale), before 'init',
    // where most plugins do their heavy work.
    add_action('after_setup_theme', [self::class, 'maybe_handle'], 1000);
  }

  public static function maybe_handle(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !apply_filters('nba_fast_lane', true)) {
      return;
    }
    $path = (string) wp_parse_url((string) wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $prefix = rtrim((string) wp_parse_url(home_url('/' . rest_get_url_prefix() . '/' . Routes::NS), PHP_URL_PATH), '/');
    if (!preg_match('#^' . preg_quote($prefix, '#') . '/(?:lessons/(\d+)/(progress|pages)|stream/(claim))/?$#', $path, $m)) {
      return;
    }
    $user_id = (int) wp_validate_auth_cookie('', 'logged_in');
    if (!$user_id) {
      return;
    }
    wp_set_current_user($user_id);
    $nonce = isset($_SERVER['HTTP_X_WP_NONCE']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_WP_NONCE'])) : '';
    if (!wp_verify_nonce($nonce, 'wp_rest')) {
      wp_set_current_user(0);
      return;
    }
    $action = $m[3] ?? '' ?: $m[2];
    $lesson_id = (int) $m[1];
    if ($lesson_id && !nba()->gate->check_lesson($user_id, $lesson_id, false)->allowed) {
      return; // The normal route explains why.
    }

    $request = new \WP_REST_Request('POST', '/' . Routes::NS . '/' . ($lesson_id ? 'lessons/' . $lesson_id . '/' . $action : 'stream/claim'));
    $request->set_header('content-type', 'application/json');
    $request->set_body((string) file_get_contents('php://input'));
    if ($lesson_id) {
      $request->set_url_params(['id' => $lesson_id]);
    }
    $result = match ($action) {
      'progress' => Routes::progress($request),
      'pages' => Routes::pages($request),
      default => Routes::claim($request),
    };

    if (is_wp_error($result)) {
      $data = (array) $result->get_error_data();
      $status = (int) ($data['status'] ?? 400);
      $body = ['code' => $result->get_error_code(), 'message' => $result->get_error_message(), 'data' => $data];
    } else {
      $status = $result->get_status();
      $body = $result->get_data();
    }
    nocache_headers();
    header('X-Robots-Tag: noindex');
    header('X-NBA-Lane: fast');
    status_header($status);
    header('Content-Type: application/json; charset=' . get_option('blog_charset'));
    echo wp_json_encode($body);
    exit;
  }
}
