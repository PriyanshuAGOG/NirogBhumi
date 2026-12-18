<?php
namespace NirogBhumi\Academy\Frontend;

use NirogBhumi\Academy\Access\Gate;
use NirogBhumi\Academy\Install\Roles;
use NirogBhumi\Academy\Notify\Notifications;
use NirogBhumi\Academy\Support\Crypto;
use NirogBhumi\Academy\Support\I18n;
use NirogBhumi\Academy\Support\RateLimiter;

defined('ABSPATH') || exit;

/**
 * Joining a programme that is open to everyone: the visitor types an email,
 * we send a 6-digit code, and when they enter it their account is created (or
 * they are logged in) and they are enrolled. No password is needed.
 */
final class OpenJoin {
  private const COOKIE = 'nba_join';
  private const TTL = 10 * MINUTE_IN_SECONDS;
  private const MAX_TRIES = 5;

  // ------------------------------------------------------------ helpers

  /** The programme this join page is for, or null if it is not open to everyone. */
  public static function programme(string $slug): ?\WP_Post {
    $p = nba()->curriculum->programme_by_slug($slug);
    return $p && $p->post_status === 'publish' && Gate::is_open_to_all($p->ID) ? $p : null;
  }

  public static function url(int $programme_id): string {
    return Router::url('join/' . get_post_field('post_name', $programme_id));
  }

  /** For an address that needs a login: the join page slug when that programme is open to everyone. */
  public static function slug_for_view(string $view, string $slug): string {
    $programme_id = 0;
    if ($view === 'programme' || $view === 'orientation') {
      $p = nba()->curriculum->programme_by_slug($slug);
      $programme_id = $p ? $p->ID : 0;
    } elseif ($view === 'lesson') {
      $l = nba()->curriculum->lesson_by_slug($slug);
      $programme_id = $l ? (int) get_post_meta($l->ID, '_nba_programme_id', true) : 0;
    }
    return $programme_id && self::programme(get_post_field('post_name', $programme_id)) ? (string) get_post_field('post_name', $programme_id) : '';
  }

  private static function key(string $email): string {
    return 'nba_otp_' . substr(Crypto::hash(strtolower($email), 'otp-key'), 0, 32);
  }

  private static function set_cookie(string $email): void {
    if (!headers_sent()) {
      setcookie(self::COOKIE, $email === '' ? '' : base64_encode($email), [
        'expires' => $email === '' ? time() - 3600 : time() + self::TTL,
        'path' => COOKIEPATH ?: '/', 'domain' => COOKIE_DOMAIN ?: '',
        'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax',
      ]);
    }
  }

  private static function cookie_email(): string {
    $raw = isset($_COOKIE[self::COOKIE]) ? (string) base64_decode(sanitize_text_field(wp_unslash($_COOKIE[self::COOKIE])), true) : '';
    return is_email($raw) ? $raw : '';
  }

  /** May this email sign in with a code? Staff always use their own login. */
  private static function allowed_user(string $email): bool {
    $user = get_user_by('email', $email);
    return !$user || (!Roles::is_staff($user->ID) && !user_can($user->ID, 'edit_posts') && !user_can($user->ID, 'manage_options'));
  }

  // ------------------------------------------------------------ the page

  public static function view(): never {
    $programme = self::programme((string) get_query_var('nba_slug'));
    if (!$programme) {
      Router::not_found();
    }
    if (is_user_logged_in()) {
      nba()->gate->join_if_open(get_current_user_id(), $programme->ID);
      wp_safe_redirect(Router::programme_url($programme->ID));
      exit;
    }
    if (isset($_GET['restart'])) { // phpcs:ignore WordPress.Security.NonceVerification
      self::set_cookie('');
      wp_safe_redirect(self::url($programme->ID));
      exit;
    }
    $email = self::cookie_email();
    $pending = $email !== '' && is_array(get_transient(self::key($email)));
    View::page('join', [
      'programme' => $programme,
      'step' => $pending ? 'code' : 'email',
      'email' => $pending ? $email : '',
      'error' => Actions::flash('error'),
      'notice' => Actions::flash('notice'),
    ], ['title' => I18n::field($programme->ID, 'title'), 'bare' => true]);
  }

  // ------------------------------------------------------------ step 1: send the code

  public static function handle_request(): never {
    $programme = self::programme((string) get_query_var('nba_slug'));
    if (!$programme) {
      Router::not_found();
    }
    $back = self::url($programme->ID);
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- verified in Actions.
    if (!is_email($email)) {
      Actions::redirect_with('error', __('Please enter a valid email address.', 'nirog-academy'), $back);
    }
    if (!RateLimiter::hit('join_ip', Crypto::ip(), 20, HOUR_IN_SECONDS) || !RateLimiter::hit('join_email', strtolower($email), 5, HOUR_IN_SECONDS)) {
      Actions::redirect_with('error', __('Too many requests. Please try again in an hour.', 'nirog-academy'), $back);
    }
    $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    $sent = true;
    if (!self::allowed_user($email)) {
      // A team account: no code. Tell its owner where to log in (nobody else learns anything).
      $html = nba()->notifications->render_email($name, __('Team account', 'nirog-academy'), [
        __('This email belongs to a team account, so it cannot sign in with a code.', 'nirog-academy'),
        __('Please log in with your password instead.', 'nirog-academy'),
      ], __('Go to log in', 'nirog-academy'), wp_login_url());
      $sent = nba()->notifications->send_raw($email, __('Log in with your password', 'nirog-academy'), $html);
    } else {
      $code = Crypto::code(6);
      set_transient(self::key($email), [
        'hash' => Crypto::hash($code . '|' . strtolower($email), 'otp'),
        'tries' => 0,
        'programme' => $programme->ID,
        'name' => mb_substr($name, 0, 80),
      ], self::TTL);
      $title = I18n::field($programme->ID, 'title');
      $html = nba()->notifications->render_email(
        $name,
        __('Your verification code', 'nirog-academy'),
        [
          /* translators: %s: 6-digit code */
          sprintf(__('Your code is: %s', 'nirog-academy'), $code),
          /* translators: 1: minutes, 2: programme title */
          sprintf(__('Enter it within %1$d minutes to join "%2$s".', 'nirog-academy'), (int) (self::TTL / MINUTE_IN_SECONDS), $title),
          __('If you did not ask for this, you can ignore this email.', 'nirog-academy'),
        ]
      );
      $sent = nba()->notifications->send_raw($email, __('Your verification code', 'nirog-academy'), $html);
    }
    if (!$sent) {
      nba()->audit->log('join.email_failed', 0, '', $programme->ID, ['error' => Notifications::$last_error]);
      delete_transient(self::key($email));
      Actions::redirect_with('error', __('We could not send the email just now. Please try again in a few minutes, or contact us.', 'nirog-academy'), $back);
    }
    // The same answer whether or not the address belongs to someone, so nobody can check who has an account.
    self::set_cookie($email);
    Actions::redirect_with('notice', __('We have emailed you a 6-digit code. Enter it below.', 'nirog-academy'), $back);
  }

  // ------------------------------------------------------------ step 2: check the code

  public static function handle_verify(): never {
    $programme = self::programme((string) get_query_var('nba_slug'));
    if (!$programme) {
      Router::not_found();
    }
    $back = self::url($programme->ID);
    $email = self::cookie_email();
    $code = isset($_POST['code']) ? preg_replace('/\D/', '', sanitize_text_field(wp_unslash($_POST['code']))) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    $data = $email !== '' ? get_transient(self::key($email)) : false;
    if (!is_array($data)) {
      self::set_cookie('');
      Actions::redirect_with('error', __('That code has expired. Please ask for a new one.', 'nirog-academy'), $back);
    }
    if (!RateLimiter::hit('join_verify_ip', Crypto::ip(), 30, HOUR_IN_SECONDS) || (int) $data['tries'] >= self::MAX_TRIES) {
      delete_transient(self::key($email));
      self::set_cookie('');
      Actions::redirect_with('error', __('Too many wrong codes. Please ask for a new one.', 'nirog-academy'), $back);
    }
    if (!hash_equals((string) $data['hash'], Crypto::hash($code . '|' . strtolower($email), 'otp'))) {
      $data['tries'] = (int) $data['tries'] + 1;
      set_transient(self::key($email), $data, self::TTL);
      Actions::redirect_with('error', __('That code is not right. Check the email and try again.', 'nirog-academy'), $back);
    }
    delete_transient(self::key($email)); // One use.
    self::set_cookie('');
    if (!self::allowed_user($email)) {
      Actions::redirect_with('error', __('Team members log in with their own password.', 'nirog-academy'), Router::url('login'));
    }

    $user = get_user_by('email', $email);
    $created = false;
    if (!$user) {
      $name = trim((string) ($data['name'] ?? ''));
      $id = wp_insert_user([
        'user_login' => self::unique_login($email),
        'user_email' => $email,
        'user_pass' => wp_generate_password(32, true, true),
        'display_name' => $name !== '' ? $name : strstr($email, '@', true),
        'first_name' => $name,
        'role' => 'nba_participant',
        'show_admin_bar_front' => 'false',
      ]);
      if (is_wp_error($id)) {
        Actions::redirect_with('error', __('We could not create your account. Please contact us.', 'nirog-academy'), $back);
      }
      update_user_meta($id, 'nba_signup', 'open:' . $programme->ID);
      Roles::make_participant($id);
      $user = get_userdata($id);
      $created = true;
    }
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, true, is_ssl());
    Auth::after_login($user->ID);
    nba()->gate->join_if_open($user->ID, $programme->ID);
    nba()->audit->log($created ? 'join.account_created' : 'join.login', $user->ID, '', $programme->ID, ['via' => 'email_code']);
    wp_safe_redirect(Router::programme_url($programme->ID));
    exit;
  }

  private static function unique_login(string $email): string {
    $base = sanitize_user($email, true) ?: 'participant';
    $login = $base;
    $i = 1;
    while (username_exists($login)) {
      $login = $base . '-' . (++$i);
    }
    return $login;
  }
}
