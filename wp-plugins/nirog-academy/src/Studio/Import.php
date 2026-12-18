<?php
namespace NirogBhumi\Academy\Studio;

use NirogBhumi\Academy\Content\PostTypes;
use NirogBhumi\Academy\Feedback\Forms;
use NirogBhumi\Academy\Library\Library;

defined('ABSPATH') || exit;

/**
 * Build a whole programme from one JSON text (Course Studio → Programmes →
 * Import from JSON): weeks, lessons, live sessions and check-ins. Videos,
 * booklets, readings and downloads are matched with the Library by name.
 *
 * Preview first (nothing is saved), then create. The programme is created
 * as a draft, so it can be checked before participants see it.
 */
final class Import {
  public const TYPES = ['video', 'audio', 'booklet', 'reading', 'live'];

  /** An example that shows every field. */
  public static function example(): array {
    return [
      'programme' => [
        'title' => 'Diabetes Reversal — 6 months',
        'title_hi' => 'डायबिटीज़ रिवर्सल — 6 महीने',
        'summary' => 'A daily routine of food, movement, breath and rest, week by week.',
        'summary_hi' => 'खाना, चलना-फिरना, साँस और आराम — हफ़्ते दर हफ़्ते रोज़ की दिनचर्या।',
        'release' => 'self-paced',
        'access_days' => 180,
        'sequential' => false,
        'autonext_seconds' => 8,
        'safety_note' => 'Keep taking your medicines as your doctor advised. If you feel dizzy, shaky or unwell, stop and rest.',
        'safety_note_hi' => 'अपनी दवाइयाँ डॉक्टर की सलाह के अनुसार लेते रहें। चक्कर, कंपकंपी या कमज़ोरी लगे तो रुकें और आराम करें।',
      ],
      'weeks' => [
        [
          'title' => 'Getting started',
          'title_hi' => 'शुरुआत',
          'items' => [
            ['type' => 'video', 'title' => 'Welcome to the programme', 'title_hi' => 'प्रोग्राम में आपका स्वागत है', 'day' => 0, 'video' => 'Welcome to Nirog Bhumi', 'summary' => 'How the six months work.', 'notes' => "<h3>About this video</h3>\n\nHow the programme works.\n\n<div class=\"nba-caution\"><h3>Before you begin</h3><ul><li>Keep taking your medicines as advised.</li></ul></div>"],
            ['type' => 'booklet', 'title' => 'Week 1 booklet', 'day' => 0, 'booklet' => 'Week 1 booklet'],
            ['type' => 'reading', 'title' => 'A simple rhythm for your day', 'day' => 1, 'reading' => 'A simple rhythm'],
            ['type' => 'reading', 'title' => 'Your first week at a glance', 'day' => 1, 'text' => "Wake before sunrise.\n\nWalk for 15 minutes after each meal."],
            ['type' => 'audio', 'title' => 'Guided relaxation', 'day' => 2, 'video' => 'Guided relaxation', 'downloads' => ['Daily tracker']],
            ['type' => 'live', 'title' => 'Week 1 live Q&A', 'starts_at' => '2027-01-10 19:00', 'minutes' => 60, 'join_url' => 'https://meet.google.com/abc-defg-hij'],
          ],
          'checkin' => [
            'title' => 'Week 1 check-in',
            'title_hi' => 'हफ़्ता 1 — आपका अनुभव',
            'opens' => 'after_week',
            'questions' => [
              ['type' => 'rating', 'text' => 'How did this week feel?', 'text_hi' => 'यह हफ़्ता कैसा रहा?', 'required' => true],
              ['type' => 'choice', 'text' => 'During meditation, did your mind stay in place or wander?', 'options' => ['Mostly stayed', 'Wandered sometimes', 'Wandered a lot']],
              ['type' => 'long', 'text' => 'Anything you would like to tell us?'],
            ],
          ],
        ],
      ],
      'bonus' => [
        ['type' => 'video', 'title' => 'Kitchen spices: a short guide', 'video' => 'Kitchen spices', 'category' => 'Recipes'],
      ],
    ];
  }

  /** Text to paste into ChatGPT or Claude together with the programme. */
  public static function prompt(): string {
    $example = (string) wp_json_encode(self::example(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return "Turn the programme below into JSON for the Nirog Bhumi Courses importer. Reply with the JSON only, no other text.\n\n"
      . "Rules:\n"
      . "- Use exactly the structure of the example. Leave out fields you do not know.\n"
      . "- \"weeks\" is the list of weeks in order. Each week has \"title\" and \"items\" in the order participants should follow them.\n"
      . "- Item \"type\" is one of: video, audio, booklet, reading, live.\n"
      . "- \"day\" is the day the item opens, counted from the participant's start (0 = first day, 7 = second week). Programmes call their first day Day 0 (a welcome day), so \"day\" matches the day names. Set \"day_zero\": false only if the first day should be called Day 1. Set \"open_access\": true on the programme if every logged-in person may join without being enrolled.\n"
      . "- \"video\", \"booklet\" and \"reading\" are the NAMES of files already in our Library (as close to the file name as possible). For a reading written here, use \"text\" instead (blank lines between paragraphs).\n"
      . "- \"downloads\" is a list of Library file names (worksheets, charts).\n"
      . "- For a YouTube video, put the link in \"youtube\" instead of \"video\".\n"
      . "- \"live\" items need \"starts_at\" as \"YYYY-MM-DD HH:MM\" (India time) and \"minutes\".\n"
      . "- Each week may have a \"checkin\" with \"questions\". Question \"type\" is one of: rating (1–5), scale (0–10), choice, multi, yesno, text, long. \"choice\" and \"multi\" need \"options\".\n"
      . "- Add Hindi in the *_hi fields (simple everyday Hindi) where you can.\n"
      . "- \"release\" is self-paced, batch or all-at-once. \"autonext_seconds\" (0, 5, 8, 10 or 15) starts the next lesson after a countdown when a video ends; 0 stays on the lesson.\n"
      . "- \"notes\" on a video or audio is the text shown below it: what it is about, precautions in <div class=\"nba-caution\">…</div> and sources in <div class=\"nba-sources\">…</div>. Only list sources given in the programme; never invent one.\n\n"
      . "Example:\n" . $example . "\n\nThe programme:\n";
  }

  // ------------------------------------------------------------------ reading the JSON

  /** @return array|\WP_Error The JSON as an array. */
  public static function parse(string $json): array|\WP_Error {
    $json = trim($json);
    // Accept text pasted with ``` fences around it.
    $json = (string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $json);
    $data = json_decode($json, true);
    if (!is_array($data)) {
      return new \WP_Error('nba_import', sprintf(
        /* translators: %s: JSON error */
        __('This is not valid JSON (%s). Check that you copied all of it.', 'nirog-academy'),
        json_last_error_msg()
      ), ['status' => 400]);
    }
    if (isset($data['weeks']) && !isset($data['programme'])) {
      $data['programme'] = [];
    }
    if (!isset($data['weeks']) || !is_array($data['weeks'])) {
      return new \WP_Error('nba_import', __('The JSON needs a "weeks" list.', 'nirog-academy'), ['status' => 400]);
    }
    return $data;
  }

  /** Comparable form of a name: lower case, no extension, no punctuation. */
  public static function norm(string $s): string {
    $s = strtolower(remove_accents(html_entity_decode($s, ENT_QUOTES)));
    $s = (string) preg_replace('/\.(mp4|mov|m4v|mkv|webm|mp3|m4a|wav|pdf|docx?|xlsx?|pptx?|png|jpe?g|txt|md)$/', '', $s);
    return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s));
  }

  /**
   * The Library item that best matches a name, of the right kinds.
   *
   * @param array<int, array> $items Library items.
   * @param string[] $kinds
   * @return array{id: int, title: string, kind: string, score: float}|null
   */
  public static function match(string $name, array $kinds, array $items): ?array {
    $want = self::norm($name);
    if ($want === '') {
      return null;
    }
    // "Week 1/Videos/Breath" means: the item "Breath" in a folder ending with that path.
    $path = '';
    if (str_contains($name, '/')) {
      $parts = explode('/', $name);
      $want = self::norm((string) array_pop($parts));
      $path = self::norm(implode(' ', $parts));
    }
    $want_words = array_filter(explode(' ', $want));
    $best = null;
    foreach ($items as $i) {
      if (!in_array($i['kind'], $kinds, true) || (($i['type'] ?? '') === 'asset' && ($i['state'] ?? 'ready') !== 'ready')) {
        continue;
      }
      $have = self::norm($i['title']);
      if ($path !== '' && !str_contains(self::norm(Library::folder_path((int) $i['folder'])), $path)) {
        continue;
      }
      if ($have === $want) {
        $score = 1.0;
      } elseif ($have !== '' && (str_starts_with($have, $want) || str_starts_with($want, $have))) {
        $score = 0.9;
      } else {
        $have_words = array_filter(explode(' ', $have));
        $common = count(array_intersect($want_words, $have_words));
        $score = $common ? $common / max(count($want_words), count($have_words)) * 0.85 : 0.0;
      }
      if ($score >= 0.6 && (!$best || $score > $best['score'])) {
        $best = ['id' => (int) $i['id'], 'title' => $i['title'], 'kind' => $i['kind'], 'score' => round($score, 2)];
      }
    }
    return $best;
  }

  /**
   * What would be created, with the Library matches and anything to check.
   */
  public static function plan(array $data): array {
    $items = Library::items();
    $warnings = [];
    $p = (array) ($data['programme'] ?? []);
    $plan = ['programme' => ['title' => sanitize_text_field((string) ($p['title'] ?? '')) ?: __('Imported programme', 'nirog-academy'), 'release' => self::release($p['release'] ?? '')], 'weeks' => [], 'bonus' => [], 'warnings' => []];
    $count = ['lessons' => 0, 'live' => 0, 'checkins' => 0, 'matched' => 0, 'missing' => 0];

    $item_plan = function (array $it, string $where) use ($items, &$warnings, &$count): array {
      $type = in_array($it['type'] ?? '', self::TYPES, true) ? $it['type'] : 'video';
      $title = sanitize_text_field((string) ($it['title'] ?? ''));
      $row = ['type' => $type, 'title' => $title ?: '(no title)', 'day' => isset($it['day']) ? (int) $it['day'] : null, 'links' => []];
      if ($type === 'live') {
        $count['live']++;
        if (empty($it['starts_at']) || !strtotime((string) $it['starts_at'])) {
          $warnings[] = sprintf('%s: "%s" has no valid "starts_at"; it will be set one week from now.', $where, $row['title']);
        }
        return $row;
      }
      $count['lessons']++;
      $refs = [];
      if (in_array($type, ['video', 'audio'], true)) {
        if (!empty($it['youtube'])) {
          $row['links'][] = ['field' => 'youtube', 'ref' => (string) $it['youtube'], 'match' => ['title' => 'YouTube video', 'kind' => 'video', 'score' => 1]];
        } else {
          $refs[] = ['video', (string) ($it['video'] ?? $it['audio'] ?? ''), $type === 'audio' ? ['audio', 'video', 'recording'] : ['video', 'recording', 'audio']];
        }
      }
      if ($type === 'booklet') {
        $refs[] = ['booklet', (string) ($it['booklet'] ?? $title), ['booklet']];
      }
      if ($type === 'reading' && empty($it['text'])) {
        $refs[] = ['reading', (string) ($it['reading'] ?? $title), ['reading']];
      }
      foreach ((array) ($it['downloads'] ?? []) as $d) {
        $refs[] = ['download', (string) $d, ['file', 'booklet']];
      }
      foreach ($refs as [$field, $ref, $kinds]) {
        if ($ref === '') {
          $warnings[] = sprintf('%s: "%s" names no %s.', $where, $row['title'], $field);
          $count['missing']++;
          $row['links'][] = ['field' => $field, 'ref' => '', 'match' => null];
          continue;
        }
        $m = self::match($ref, $kinds, $items);
        $m ? $count['matched']++ : $count['missing']++;
        if (!$m) {
          $warnings[] = sprintf('%s: no %s called "%s" in the Library. The lesson is made without it; add it later.', $where, $field, $ref);
        }
        $row['links'][] = ['field' => $field, 'ref' => $ref, 'match' => $m];
      }
      return $row;
    };

    foreach (array_values((array) $data['weeks']) as $n => $w) {
      $w = (array) $w;
      $where = 'Week ' . ($n + 1);
      $week = ['title' => sanitize_text_field((string) ($w['title'] ?? '')) ?: $where, 'items' => [], 'checkins' => []];
      foreach ((array) ($w['items'] ?? []) as $it) {
        $week['items'][] = $item_plan((array) $it, $where);
      }
      foreach (self::checkins($w) as $c) {
        $week['checkins'][] = ['title' => (string) ($c['title'] ?? 'Check-in'), 'questions' => count((array) ($c['questions'] ?? []))];
        $count['checkins']++;
      }
      $plan['weeks'][] = $week;
    }
    foreach ((array) ($data['bonus'] ?? []) as $it) {
      $plan['bonus'][] = $item_plan((array) $it, 'Bonus');
    }
    $plan['warnings'] = $warnings;
    $plan['count'] = $count;
    return $plan;
  }

  private static function checkins(array $week): array {
    $list = [];
    if (!empty($week['checkin']) && is_array($week['checkin'])) {
      $list[] = $week['checkin'];
    }
    foreach ((array) ($week['checkins'] ?? []) as $c) {
      if (is_array($c)) {
        $list[] = $c;
      }
    }
    return $list;
  }

  private static function release(mixed $v): string {
    $v = strtolower((string) $v);
    return str_contains($v, 'batch') || $v === 'cohort' ? 'cohort' : (str_contains($v, 'all') || $v === 'none' ? 'none' : 'enrollment');
  }

  // ------------------------------------------------------------------ creating

  /**
   * Create the programme (as a draft), or add the weeks to an existing one.
   *
   * @return array{programme: int, lessons: int, live: int, checkins: int}|\WP_Error
   */
  public static function apply(array $data, int $into = 0): array|\WP_Error {
    $items = Library::items();
    $p = (array) ($data['programme'] ?? []);
    if ($into) {
      if (get_post_type($into) !== PostTypes::PROGRAMME) {
        return new \WP_Error('nba_import', 'No such programme', ['status' => 404]);
      }
      $pid = $into;
    } else {
      $pid = Studio::create_programme(sanitize_text_field((string) ($p['title'] ?? '')) ?: __('Imported programme', 'nirog-academy'));
      if (is_wp_error($pid)) {
        return $pid;
      }
      Studio::update_programme($pid, array_filter([
        'title_hi' => $p['title_hi'] ?? null,
        'summary' => $p['summary'] ?? null,
        'summary_hi' => $p['summary_hi'] ?? null,
        'access_days' => $p['access_days'] ?? null,
        'drip' => isset($p['release']) ? self::release($p['release']) : null,
        'sequential' => isset($p['sequential']) ? (bool) $p['sequential'] : null,
        'autonext' => isset($p['autonext_seconds']) ? (int) $p['autonext_seconds'] : null,
        'day_zero' => isset($p['day_zero']) ? (bool) $p['day_zero'] : null,
        'open_access' => isset($p['open_access']) ? (bool) $p['open_access'] : null,
        'ack' => isset($p['safety_note']) ? wpautop(esc_html((string) $p['safety_note'])) : null,
        'ack_label' => isset($p['safety_confirm']) ? (string) $p['safety_confirm'] : null,
        'ack_label_hi' => isset($p['safety_confirm_hi']) ? (string) $p['safety_confirm_hi'] : null,
        'ack_hi' => isset($p['safety_note_hi']) ? wpautop(esc_html((string) $p['safety_note_hi'])) : null,
      ], static fn($v) => $v !== null));
    }
    // A new programme starts with an empty "Week 1": the first imported week takes its place.
    $existing = get_posts(['post_type' => PostTypes::MODULE, 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_nba_programme_id', 'meta_value' => $pid, 'orderby' => 'menu_order', 'order' => 'ASC']);
    $reuse = !$into && count($existing) === 1 ? (int) $existing[0] : 0;
    $done = ['programme' => $pid, 'lessons' => 0, 'live' => 0, 'checkins' => 0];

    foreach (array_values((array) $data['weeks']) as $n => $w) {
      $w = (array) $w;
      $title = sanitize_text_field((string) ($w['title'] ?? '')) ?: sprintf(__('Week %d', 'nirog-academy'), $n + 1);
      if ($reuse) {
        wp_update_post(['ID' => $reuse, 'post_title' => $title]);
        $week = $reuse;
        $reuse = 0;
      } else {
        $week = Studio::add_week($pid, $title);
      }
      if (!empty($w['title_hi'])) {
        update_post_meta($week, '_nba_title_hi', sanitize_text_field((string) $w['title_hi']));
      }
      $week_index = (int) get_post_field('menu_order', $week);
      foreach ((array) ($w['items'] ?? []) as $it) {
        self::make_item($pid, $week, $week_index, (array) $it, $items, $done);
      }
      foreach (self::checkins($w) as $c) {
        $saved = Forms::save($pid, [
          'title' => (string) ($c['title'] ?? sprintf('Week %d check-in', $n + 1)),
          'title_hi' => (string) ($c['title_hi'] ?? ''),
          'intro' => (string) ($c['intro'] ?? ''),
          'intro_hi' => (string) ($c['intro_hi'] ?? ''),
          'week' => $week,
          'opens' => Forms::opens_mode((string) ($c['opens'] ?? '')),
          'day' => (int) ($c['day'] ?? 0),
          'questions' => (array) ($c['questions'] ?? []),
        ]);
        if (!is_wp_error($saved)) {
          $done['checkins']++;
        }
      }
    }
    foreach ((array) ($data['bonus'] ?? []) as $it) {
      self::make_item($pid, 0, 0, (array) $it, $items, $done, true);
    }
    nba()->curriculum->flush($pid);
    nba()->audit->log('programme.imported', 0, 'programme', $pid, $done);
    return $done;
  }

  private static function make_item(int $pid, int $week, int $week_index, array $it, array $items, array &$done, bool $bonus = false): void {
    $type = in_array($it['type'] ?? '', self::TYPES, true) ? $it['type'] : 'video';
    $title = sanitize_text_field((string) ($it['title'] ?? ''));
    $day = isset($it['day']) ? max(0, (int) $it['day']) : $week_index * 7;
    if ($type === 'live') {
      $id = Studio::save_live($pid, [
        'title' => $title ?: __('Live session', 'nirog-academy'),
        'description' => (string) ($it['description'] ?? $it['summary'] ?? ''),
        'starts_at' => (string) ($it['starts_at'] ?? ''),
        'duration' => (int) ($it['minutes'] ?? $it['duration'] ?? 60),
        'join_url' => (string) ($it['join_url'] ?? ''),
        'week' => $week,
      ]);
      if (!is_wp_error($id)) {
        $done['live']++;
      }
      return;
    }
    $id = Studio::create_item($pid, ['type' => $type, 'title' => $title, 'week' => $week, 'placement' => $bonus ? 'bonus' : 'curriculum', 'category' => (string) ($it['category'] ?? '')]);
    if (is_wp_error($id)) {
      return;
    }
    $done['lessons']++;
    Studio::update_item($id, array_filter([
      'day' => $bonus ? null : $day,
      'duration' => $it['minutes'] ?? null,
      'summary' => $it['summary'] ?? null,
      'summary_hi' => $it['summary_hi'] ?? null,
      'safety' => $it['safety'] ?? $it['safety_note'] ?? null,
      'safety_hi' => $it['safety_hi'] ?? $it['safety_note_hi'] ?? null,
      'title_hi' => $it['title_hi'] ?? null,
      'required' => isset($it['required']) ? (bool) $it['required'] : null,
      'body' => $it['notes'] ?? null,
      'status' => 'publish',
    ], static fn($v) => $v !== null));
    if ($type === 'reading' && !empty($it['text'])) {
      wp_update_post(['ID' => $id, 'post_content' => wp_kses_post(wpautop((string) $it['text']))]);
    }
    if (in_array($type, ['video', 'audio'], true)) {
      if (!empty($it['youtube'])) {
        $yt = \NirogBhumi\Academy\Content\MetaBoxes::youtube_id((string) $it['youtube']);
        if ($yt !== '') {
          $media = wp_insert_post(['post_type' => PostTypes::MEDIA, 'post_status' => 'publish', 'post_title' => $title ?: 'YouTube ' . $yt]);
          update_post_meta($media, '_nba_provider', 'youtube');
          update_post_meta($media, '_nba_youtube_id', $yt);
          update_post_meta($id, '_nba_media_id', (int) $media);
        }
      } elseif ($m = self::match((string) ($it['video'] ?? $it['audio'] ?? ''), $type === 'audio' ? ['audio', 'video', 'recording'] : ['video', 'recording', 'audio'], $items)) {
        Library::use_in_lesson($id, $m['id'], 'media');
      }
    }
    if ($type === 'booklet' && ($m = self::match((string) ($it['booklet'] ?? $title), ['booklet'], $items))) {
      Library::use_in_lesson($id, $m['id'], 'booklet');
    }
    if ($type === 'reading' && empty($it['text']) && ($m = self::match((string) ($it['reading'] ?? $title), ['reading'], $items))) {
      Library::use_in_lesson($id, $m['id'], 'reading');
    }
    foreach ((array) ($it['downloads'] ?? []) as $d) {
      if ($m = self::match((string) $d, ['file'], $items)) {
        Library::use_in_lesson($id, $m['id'], 'file');
      }
    }
  }
}
