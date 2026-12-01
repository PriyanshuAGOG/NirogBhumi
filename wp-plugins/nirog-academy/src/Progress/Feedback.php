<?php
namespace NirogBhumi\Academy\Progress;

use NirogBhumi\Academy\Install\Installer;
use NirogBhumi\Academy\Support\Time;

defined('ABSPATH') || exit;

/**
 * Feedback and questions after a lesson.
 *
 * One row per participant per lesson: a rating (1–5), whether the lesson was
 * easy to understand, what could be better, and an optional question for the
 * team. Staff answer questions in Courses → Feedback; the answer appears
 * under the lesson and as a notification.
 */
final class Feedback {
  public const CLEAR = [1 => 'yes', 2 => 'partly', 3 => 'no'];

  public static function table(): string {
    return Installer::table('feedback');
  }

  public static function get(int $user_id, int $lesson_id): ?object {
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE user_id = %d AND lesson_id = %d', $user_id, $lesson_id)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    return $row ?: null;
  }

  /**
   * @param array{rating?: int, clear?: int, improve?: string, question?: string} $data
   */
  public static function save(int $user_id, int $lesson_id, int $programme_id, array $data): object {
    global $wpdb;
    $old = self::get($user_id, $lesson_id);
    $question = sanitize_textarea_field(mb_substr((string) ($data['question'] ?? ''), 0, 2000));
    $row = [
      'user_id' => $user_id,
      'lesson_id' => $lesson_id,
      'programme_id' => $programme_id,
      'rating' => max(0, min(5, (int) ($data['rating'] ?? 0))),
      'clear' => isset(self::CLEAR[(int) ($data['clear'] ?? 0)]) ? (int) $data['clear'] : 0,
      'improve' => sanitize_textarea_field(mb_substr((string) ($data['improve'] ?? ''), 0, 2000)),
      'question' => $question,
      'answer' => $old->answer ?? null,
      'answered_by' => (int) ($old->answered_by ?? 0),
      'answered_at' => $old->answered_at ?? null,
      'created_at' => $old->created_at ?? Time::now(),
      'updated_at' => Time::now(),
    ];
    // A new or changed question needs a new answer.
    if ($old && trim((string) $old->question) !== trim($question)) {
      $row['answer'] = null;
      $row['answered_by'] = 0;
      $row['answered_at'] = null;
    }
    $wpdb->replace(self::table(), $row);
    if ($question !== '' && (!$old || trim((string) $old->question) !== trim($question))) {
      /** A participant asked something under a lesson. */
      do_action('nba_feedback_question', $user_id, $lesson_id, $question);
    }
    return (object) $row;
  }

  public static function answer(int $user_id, int $lesson_id, string $answer, int $staff_id): bool {
    global $wpdb;
    $answer = sanitize_textarea_field(mb_substr($answer, 0, 4000));
    $ok = (bool) $wpdb->update(self::table(), [
      'answer' => $answer !== '' ? $answer : null,
      'answered_by' => $answer !== '' ? $staff_id : 0,
      'answered_at' => $answer !== '' ? Time::now() : null,
    ], ['user_id' => $user_id, 'lesson_id' => $lesson_id]);
    if ($ok && $answer !== '') {
      $url = \NirogBhumi\Academy\Frontend\Router::lesson_url($lesson_id) . '#study-ask';
      nba()->notifications->create(
        $user_id,
        'answer',
        /* translators: %s: lesson title */
        sprintf(__('Our team answered your question on “%s”', 'nirog-academy'), get_the_title($lesson_id)),
        wp_trim_words($answer, 30),
        $url,
        'answer-' . $lesson_id . '-' . md5($answer)
      );
    }
    return $ok;
  }

  /**
   * @param array{programme_id?: int, lesson_id?: int, only?: string, page?: int, per_page?: int} $args
   * @return array{rows: object[], total: int}
   */
  public static function query(array $args): array {
    global $wpdb;
    $where = ['1=1'];
    $params = [];
    if (!empty($args['programme_id'])) {
      $where[] = 'f.programme_id = %d';
      $params[] = (int) $args['programme_id'];
    }
    if (!empty($args['lesson_id'])) {
      $where[] = 'f.lesson_id = %d';
      $params[] = (int) $args['lesson_id'];
    }
    if (($args['only'] ?? '') === 'unanswered') {
      $where[] = "f.question <> '' AND f.answered_at IS NULL";
    } elseif (($args['only'] ?? '') === 'questions') {
      $where[] = "f.question <> ''";
    } elseif (($args['only'] ?? '') === 'low') {
      $where[] = 'f.rating BETWEEN 1 AND 2';
    }
    $per = max(1, min(200, (int) ($args['per_page'] ?? 30)));
    $offset = (max(1, (int) ($args['page'] ?? 1)) - 1) * $per;
    $sql_where = implode(' AND ', $where);
    $table = self::table();
    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- table name and fixed clauses only; values are prepared.
    $total = (int) $wpdb->get_var($params ? $wpdb->prepare("SELECT COUNT(*) FROM {$table} f WHERE {$sql_where}", $params) : "SELECT COUNT(*) FROM {$table} f WHERE {$sql_where}");
    $rows = $wpdb->get_results($wpdb->prepare(
      "SELECT f.*, u.display_name, u.user_email FROM {$table} f LEFT JOIN {$wpdb->users} u ON u.ID = f.user_id WHERE {$sql_where} ORDER BY (f.question <> '' AND f.answered_at IS NULL) DESC, f.updated_at DESC LIMIT %d OFFSET %d",
      array_merge($params, [$per, $offset])
    ));
    // phpcs:enable
    return ['rows' => $rows ?: [], 'total' => $total];
  }

  /** Questions still waiting for an answer, for the admin menu badge. */
  public static function unanswered(): int {
    global $wpdb;
    return (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . self::table() . " WHERE question <> '' AND answered_at IS NULL"); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
  }

  /**
   * Average rating and counts per lesson.
   *
   * @return array<int, array{count: int, avg: float, unclear: int}>
   */
  public static function lesson_stats(int $programme_id): array {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
      'SELECT lesson_id, COUNT(*) n, AVG(NULLIF(rating, 0)) avg_rating, SUM(clear = 3) unclear FROM ' . self::table() . ' WHERE programme_id = %d GROUP BY lesson_id', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
      $programme_id
    ));
    $out = [];
    foreach ($rows ?: [] as $r) {
      $out[(int) $r->lesson_id] = ['count' => (int) $r->n, 'avg' => round((float) $r->avg_rating, 1), 'unclear' => (int) $r->unclear];
    }
    return $out;
  }
}
