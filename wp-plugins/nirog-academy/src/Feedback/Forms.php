<?php
namespace NirogBhumi\Academy\Feedback;

use NirogBhumi\Academy\Install\Installer;
use NirogBhumi\Academy\Support\I18n;
use NirogBhumi\Academy\Support\Time;

defined('ABSPATH') || exit;

/**
 * Check-in forms: the programme team designs a short form for a week
 * (Course Studio → a programme → Feedback), and participants fill it in
 * once that week's lessons are done, or on a chosen day.
 *
 * Forms are private posts (nba_form). Answers are rows in
 * {prefix}nba_form_responses, one per person per form.
 */
final class Forms {
  public const POST_TYPE = 'nba_form';
  public const TYPES = ['rating', 'scale', 'choice', 'multi', 'yesno', 'text', 'long'];

  public static function register(): void {
    add_action('init', static function (): void {
      register_post_type(self::POST_TYPE, ['public' => false, 'show_ui' => false, 'supports' => ['title'], 'label' => 'Check-in forms']);
    });
    add_action('nba_lesson_completed', [self::class, 'on_lesson_completed'], 20, 3);
    add_action('nba_daily', [self::class, 'notify_due']);
    add_action('nba_form_open_now', [self::class, 'notify_open_now']);
  }

  /** A form was switched to "open now": a notification for everyone enrolled who has not answered. */
  public static function notify_open_now(int $form_id): void {
    $f = self::get($form_id);
    if (!$f || $f['opens'] !== 'now' || $f['status'] !== 'publish') {
      return;
    }
    foreach (nba()->enrollments->all_active($f['programme']) as $e) {
      $uid = (int) $e->user_id;
      if (self::is_open($f, $uid) && !self::response($f['id'], $uid)) {
        self::notify($f, $uid);
      }
    }
  }

  public static function table(): string {
    return Installer::table('form_responses');
  }

  // ------------------------------------------------------------------ forms

  /** @return array<int, array> Forms of a programme, in week order. */
  public static function for_programme(int $programme_id, bool $published_only = true): array {
    $posts = get_posts([
      'post_type' => self::POST_TYPE,
      'post_status' => $published_only ? 'publish' : ['publish', 'draft'],
      'numberposts' => -1,
      'meta_key' => '_nba_programme_id',
      'meta_value' => $programme_id,
      'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC'],
    ]);
    $weeks = array_column(nba()->curriculum->tree($programme_id)['modules'], 'id');
    $forms = array_map([self::class, 'get'], $posts);
    usort($forms, static function ($a, $b) use ($weeks) {
      $wa = $a['week'] ? array_search($a['week'], $weeks, true) : 999;
      $wb = $b['week'] ? array_search($b['week'], $weeks, true) : 999;
      return [$wa === false ? 998 : $wa, $a['order'], $a['id']] <=> [$wb === false ? 998 : $wb, $b['order'], $b['id']];
    });
    return $forms;
  }

  public static function get(\WP_Post|int $post): ?array {
    $p = get_post($post);
    if (!$p || $p->post_type !== self::POST_TYPE) {
      return null;
    }
    $q = get_post_meta($p->ID, '_nba_questions', true);
    return [
      'id' => $p->ID,
      'title' => $p->post_title,
      'title_hi' => (string) get_post_meta($p->ID, '_nba_title_hi', true),
      'intro' => (string) get_post_meta($p->ID, '_nba_intro', true),
      'intro_hi' => (string) get_post_meta($p->ID, '_nba_intro_hi', true),
      'programme' => (int) get_post_meta($p->ID, '_nba_programme_id', true),
      'week' => (int) get_post_meta($p->ID, '_nba_module_id', true),
      'opens' => self::opens_mode((string) get_post_meta($p->ID, '_nba_opens', true)),
      'day' => (int) get_post_meta($p->ID, '_nba_open_day', true),
      'status' => $p->post_status,
      'order' => (int) $p->menu_order,
      'questions' => is_array($q) ? $q : [],
    ];
  }

  /** week_done (after the week's lessons), day (on a day) or now (open for everyone, switched by staff). */
  public static function opens_mode(string $v): string {
    return in_array($v, ['day', 'now'], true) ? $v : 'week_done';
  }

  public static function save(int $programme_id, array $data, int $id = 0): int|\WP_Error {
    $title = sanitize_text_field((string) ($data['title'] ?? ''));
    if ($title === '') {
      return new \WP_Error('nba_form', __('Give the form a title.', 'nirog-academy'), ['status' => 400]);
    }
    $post = [
      'post_type' => self::POST_TYPE,
      'post_title' => $title,
      'post_status' => ($data['status'] ?? 'publish') === 'draft' ? 'draft' : 'publish',
      'menu_order' => (int) ($data['order'] ?? 0),
    ];
    if ($id) {
      if (get_post_type($id) !== self::POST_TYPE) {
        return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
      }
      $post['ID'] = $id;
      $r = wp_update_post($post, true);
    } else {
      $r = wp_insert_post($post, true);
    }
    if (is_wp_error($r)) {
      return $r;
    }
    $id = (int) $r;
    $week = (int) ($data['week'] ?? 0);
    update_post_meta($id, '_nba_programme_id', $programme_id);
    update_post_meta($id, '_nba_module_id', $week && (int) get_post_meta($week, '_nba_programme_id', true) === $programme_id ? $week : 0);
    $was = self::opens_mode((string) get_post_meta($id, '_nba_opens', true));
    $mode = self::opens_mode((string) ($data['opens'] ?? ''));
    update_post_meta($id, '_nba_opens', $mode);
    // Switched to "open now": tell everyone soon (not inside this request).
    if ($mode === 'now' && $was !== 'now' && ($post['post_status'] ?? '') === 'publish') {
      wp_schedule_single_event(time() + 20, 'nba_form_open_now', [$id]);
    }
    update_post_meta($id, '_nba_open_day', max(0, min(3650, (int) ($data['day'] ?? 0))));
    update_post_meta($id, '_nba_title_hi', sanitize_text_field((string) ($data['title_hi'] ?? '')));
    update_post_meta($id, '_nba_intro', sanitize_textarea_field((string) ($data['intro'] ?? '')));
    update_post_meta($id, '_nba_intro_hi', sanitize_textarea_field((string) ($data['intro_hi'] ?? '')));
    update_post_meta($id, '_nba_questions', self::clean_questions((array) ($data['questions'] ?? [])));
    return $id;
  }

  public static function clean_questions(array $list): array {
    $out = [];
    $seen = [];
    foreach (array_slice($list, 0, 40) as $q) {
      if (!is_array($q)) {
        continue;
      }
      $type = in_array($q['type'] ?? '', self::TYPES, true) ? $q['type'] : 'text';
      $text = sanitize_textarea_field(mb_substr((string) ($q['text'] ?? ''), 0, 500));
      if ($text === '') {
        continue;
      }
      // A stable key per question, so answers stay attached when the form is edited.
      $key = preg_match('/^q[a-z0-9]{4,16}$/', (string) ($q['id'] ?? '')) ? $q['id'] : 'q' . strtolower(wp_generate_password(8, false, false));
      while (isset($seen[$key])) {
        $key = 'q' . strtolower(wp_generate_password(8, false, false));
      }
      $seen[$key] = true;
      $lines = static fn($v) => array_values(array_filter(array_map(static fn($o) => sanitize_text_field(mb_substr((string) $o, 0, 200)), is_array($v) ? $v : preg_split('/\r?\n/', (string) $v)), 'strlen'));
      $item = [
        'id' => $key,
        'type' => $type,
        'text' => $text,
        'text_hi' => sanitize_textarea_field(mb_substr((string) ($q['text_hi'] ?? ''), 0, 500)),
        'help' => sanitize_text_field(mb_substr((string) ($q['help'] ?? ''), 0, 300)),
        'help_hi' => sanitize_text_field(mb_substr((string) ($q['help_hi'] ?? ''), 0, 300)),
        'required' => !empty($q['required']),
      ];
      if (in_array($type, ['choice', 'multi'], true)) {
        $item['options'] = array_slice($lines($q['options'] ?? []), 0, 20);
        $item['options_hi'] = array_slice($lines($q['options_hi'] ?? []), 0, 20);
        if (!$item['options']) {
          continue;
        }
      }
      if (in_array($type, ['rating', 'scale'], true)) {
        $item['low'] = sanitize_text_field((string) ($q['low'] ?? ''));
        $item['high'] = sanitize_text_field((string) ($q['high'] ?? ''));
        $item['low_hi'] = sanitize_text_field((string) ($q['low_hi'] ?? ''));
        $item['high_hi'] = sanitize_text_field((string) ($q['high_hi'] ?? ''));
      }
      $out[] = $item;
    }
    return $out;
  }

  public static function delete(int $id): void {
    global $wpdb;
    if (get_post_type($id) === self::POST_TYPE) {
      $wpdb->delete(self::table(), ['form_id' => $id]);
      wp_delete_post($id, true);
    }
  }

  /** The text in the participant's language (English when no Hindi is written). */
  public static function localise(array $form): array {
    if (I18n::current() !== 'hi_IN') {
      return $form;
    }
    $form['title'] = $form['title_hi'] ?: $form['title'];
    $form['intro'] = $form['intro_hi'] ?: $form['intro'];
    foreach ($form['questions'] as &$q) {
      $q['text'] = $q['text_hi'] ?: $q['text'];
      $q['help'] = $q['help_hi'] ?: $q['help'];
      if (!empty($q['options_hi']) && count($q['options_hi']) === count($q['options'] ?? [])) {
        $q['labels'] = $q['options_hi'];
      }
      foreach (['low', 'high'] as $k) {
        if (!empty($q[$k . '_hi'])) {
          $q[$k] = $q[$k . '_hi'];
        }
      }
    }
    unset($q);
    return $form;
  }

  // ------------------------------------------------------------------ when a form opens

  /** Is the form open for this person now? */
  public static function is_open(array $form, int $user_id): bool {
    if ($form['status'] !== 'publish' || !$form['questions']) {
      return false;
    }
    $enrollment = nba()->enrollments->current($user_id, $form['programme']);
    if (!$enrollment || !in_array($enrollment->status, ['active', 'paused'], true)) {
      return false;
    }
    // Opened by staff: open for everyone enrolled, whatever they have finished.
    if ($form['opens'] === 'now') {
      return true;
    }
    $base = nba()->enrollments->drip_base($enrollment);
    $day_reached = $base === null || Time::ts(Time::local_day_start_after($base, $form['day'])) <= time();
    if ($form['opens'] === 'day') {
      return $day_reached;
    }
    // After the week: every lesson of that week that counts towards progress is done
    // (or, when a day is set too, at the latest on that day).
    $done = self::week_done($user_id, $form['programme'], $form['week']);
    return $done || ($form['day'] > 0 && $day_reached);
  }

  private static function week_done(int $user_id, int $programme_id, int $week): bool {
    $tree = nba()->curriculum->tree($programme_id);
    $lessons = [];
    foreach ($tree['modules'] as $m) {
      if (!$week || $m['id'] === $week) {
        $lessons = array_merge($lessons, $m['lessons']);
      }
    }
    $required = array_values(array_intersect($lessons, $tree['required']));
    if (!$required) {
      return false;
    }
    $progress = nba()->progress->for_programme($user_id, $programme_id);
    foreach ($required as $id) {
      if (($progress[$id]->status ?? '') !== 'completed') {
        return false;
      }
    }
    return true;
  }

  public static function response(int $form_id, int $user_id): ?object {
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE form_id = %d AND user_id = %d', $form_id, $user_id)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    return $row ?: null;
  }

  /**
   * Forms of a programme with this person's state.
   *
   * @return array<int, array{form: array, open: bool, done: bool}>
   */
  public static function states(int $user_id, int $programme_id): array {
    global $wpdb;
    $forms = self::for_programme($programme_id);
    if (!$forms) {
      return [];
    }
    $answered = array_map('intval', (array) $wpdb->get_col($wpdb->prepare('SELECT form_id FROM ' . self::table() . ' WHERE user_id = %d AND programme_id = %d', $user_id, $programme_id))); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $out = [];
    foreach ($forms as $f) {
      $out[$f['id']] = ['form' => $f, 'open' => self::is_open($f, $user_id), 'done' => in_array($f['id'], $answered, true)];
    }
    return $out;
  }

  /** Forms waiting for this person (open, not filled in), across programmes. */
  public static function pending(int $user_id, array $programme_ids): array {
    $out = [];
    foreach ($programme_ids as $pid) {
      foreach (self::states($user_id, (int) $pid) as $s) {
        if ($s['open'] && !$s['done']) {
          $out[] = $s['form'];
        }
      }
    }
    return $out;
  }

  // ------------------------------------------------------------------ answers

  /**
   * @param array<string, mixed> $answers question id => answer
   * @return true|array<string, string> true, or question id => problem
   */
  public static function submit(array $form, int $user_id, array $answers): true|array {
    $clean = [];
    $problems = [];
    foreach ($form['questions'] as $q) {
      $v = $answers[$q['id']] ?? null;
      $value = match ($q['type']) {
        'rating' => in_array((int) $v, [1, 2, 3, 4, 5], true) ? (int) $v : null,
        'scale' => is_numeric($v) && (int) $v >= 0 && (int) $v <= 10 ? (int) $v : null,
        'yesno' => in_array($v, ['yes', 'no'], true) ? $v : null,
        'choice' => is_numeric($v) && isset($q['options'][(int) $v]) ? (int) $v : null,
        'multi' => array_values(array_filter(array_map('intval', (array) $v), static fn($i) => isset($q['options'][$i]))) ?: null,
        'long' => trim(sanitize_textarea_field(mb_substr((string) $v, 0, 4000))) ?: null,
        default => trim(sanitize_text_field(mb_substr((string) $v, 0, 500))) ?: null,
      };
      if ($value === null) {
        if ($q['required']) {
          $problems[$q['id']] = __('Please answer this question.', 'nirog-academy');
        }
        continue;
      }
      $clean[$q['id']] = $value;
    }
    if ($problems) {
      return $problems;
    }
    global $wpdb;
    $old = self::response($form['id'], $user_id);
    $wpdb->replace(self::table(), [
      'form_id' => $form['id'],
      'user_id' => $user_id,
      'programme_id' => $form['programme'],
      'answers' => wp_json_encode($clean, JSON_UNESCAPED_UNICODE),
      'created_at' => $old->created_at ?? Time::now(),
      'updated_at' => Time::now(),
    ]);
    do_action('nba_form_submitted', $form['id'], $user_id);
    return true;
  }

  /** Summary for the Studio: counts, averages, and the written answers. */
  public static function results(int $form_id): array {
    global $wpdb;
    $form = self::get($form_id);
    if (!$form) {
      return [];
    }
    $rows = $wpdb->get_results($wpdb->prepare('SELECT r.*, u.display_name FROM ' . self::table() . " r LEFT JOIN {$wpdb->users} u ON u.ID = r.user_id WHERE r.form_id = %d ORDER BY r.updated_at DESC", $form_id)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $summary = [];
    foreach ($form['questions'] as $q) {
      $s = ['id' => $q['id'], 'type' => $q['type'], 'text' => $q['text'], 'answered' => 0];
      if (in_array($q['type'], ['rating', 'scale'], true)) {
        $s['counts'] = array_fill($q['type'] === 'rating' ? 1 : 0, $q['type'] === 'rating' ? 5 : 11, 0);
        $s['sum'] = 0;
      } elseif ($q['type'] === 'yesno') {
        $s['counts'] = ['yes' => 0, 'no' => 0];
      } elseif (in_array($q['type'], ['choice', 'multi'], true)) {
        $s['options'] = $q['options'];
        $s['counts'] = array_fill(0, count($q['options']), 0);
      } else {
        $s['texts'] = [];
      }
      $summary[$q['id']] = $s;
    }
    foreach ($rows ?: [] as $row) {
      $answers = json_decode((string) $row->answers, true) ?: [];
      foreach ($answers as $qid => $v) {
        if (!isset($summary[$qid])) {
          continue;
        }
        $s = &$summary[$qid];
        $s['answered']++;
        if (isset($s['sum'])) {
          $s['counts'][(int) $v] = ($s['counts'][(int) $v] ?? 0) + 1;
          $s['sum'] += (int) $v;
        } elseif ($s['type'] === 'yesno') {
          $s['counts'][$v]++;
        } elseif (isset($s['options'])) {
          foreach ((array) $v as $i) {
            $s['counts'][(int) $i] = ($s['counts'][(int) $i] ?? 0) + 1;
          }
        } else {
          $s['texts'][] = ['name' => (string) $row->display_name, 'user' => (int) $row->user_id, 'text' => (string) $v, 'date' => Time::human($row->updated_at, 'j M')];
        }
        unset($s);
      }
    }
    foreach ($summary as &$s) {
      if (isset($s['sum'])) {
        $s['average'] = $s['answered'] ? round($s['sum'] / $s['answered'], 1) : null;
        unset($s['sum']);
      }
    }
    unset($s);
    return ['form' => $form, 'responses' => count($rows ?: []), 'questions' => array_values($summary)];
  }

  /** All answers as rows, for a spreadsheet. */
  public static function export_rows(int $form_id): array {
    global $wpdb;
    $form = self::get($form_id);
    if (!$form) {
      return [];
    }
    $head = ['date', 'name', 'email'];
    foreach ($form['questions'] as $q) {
      $head[] = $q['text'];
    }
    $out = [$head];
    $rows = $wpdb->get_results($wpdb->prepare('SELECT r.*, u.display_name, u.user_email FROM ' . self::table() . " r LEFT JOIN {$wpdb->users} u ON u.ID = r.user_id WHERE r.form_id = %d ORDER BY r.updated_at", $form_id)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    foreach ($rows ?: [] as $r) {
      $a = json_decode((string) $r->answers, true) ?: [];
      $line = [Time::human($r->updated_at, 'Y-m-d H:i'), $r->display_name, $r->user_email];
      foreach ($form['questions'] as $q) {
        $v = $a[$q['id']] ?? '';
        if (in_array($q['type'], ['choice', 'multi'], true) && $v !== '') {
          $v = implode('; ', array_map(static fn($i) => $q['options'][(int) $i] ?? '', (array) $v));
        }
        $line[] = is_array($v) ? implode('; ', $v) : (string) $v;
      }
      $out[] = $line;
    }
    return $out;
  }

  // ------------------------------------------------------------------ reminders

  public static function url(int $form_id): string {
    return \NirogBhumi\Academy\Frontend\Router::url('form/' . $form_id);
  }

  /** Finishing a lesson may open the week's check-in: tell the person. */
  public static function on_lesson_completed(int $user_id, int $lesson_id, int $programme_id): void {
    $week = nba()->curriculum->module_of($lesson_id);
    foreach (self::for_programme($programme_id) as $f) {
      if ($f['opens'] === 'week_done' && ($f['week'] === $week || !$f['week']) && self::is_open($f, $user_id) && !self::response($f['id'], $user_id)) {
        self::notify($f, $user_id);
      }
    }
  }

  /** Daily: forms that open on a day. */
  public static function notify_due(): void {
    foreach (get_posts(['post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => 200, 'fields' => 'ids']) as $id) {
      $f = self::get((int) $id);
      if (!$f || $f['opens'] !== 'day') {
        continue;
      }
      foreach (nba()->enrollments->all_active($f['programme']) as $e) {
        $uid = (int) $e->user_id;
        if (self::is_open($f, $uid) && !self::response($f['id'], $uid)) {
          self::notify($f, $uid);
        }
      }
    }
  }

  private static function notify(array $f, int $user_id): void {
    nba()->notifications->create(
      $user_id,
      'form',
      /* translators: %s: form title */
      sprintf(__('A short check-in is ready: %s', 'nirog-academy'), $f['title']),
      __('It takes about two minutes and helps us guide you.', 'nirog-academy'),
      self::url($f['id']),
      'form-' . $f['id']
    );
  }
}
