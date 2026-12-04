<?php
namespace NirogBhumi\Academy\Support;

defined('ABSPATH') || exit;

/**
 * The Help centre: guides for participants (/courses/help/) and for the
 * team (Course Studio → Help centre). Built-in guides are Markdown files in
 * docs/; the team can edit them, hide them, or write their own articles,
 * which are kept as private posts (nba_doc) and survive plugin updates.
 *
 * Each article starts with front matter:
 *   ---
 *   id: participant-your-device
 *   title: Using Nirog Bhumi Courses on your device
 *   audience: participant
 *   order: 20
 *   ---
 *
 * Hindi translations sit next to the English file with a .hi.md suffix and
 * are used when the participant has chosen Hindi.
 */
final class Docs {
  public const POST_TYPE = 'nba_doc';
  public const HIDDEN = 'nba_docs_hidden';

  /** Sections of the Help centre, in order. Built-in guides are placed here by name. */
  public const CATEGORIES = [
    'participant' => [
      'Getting started' => ['getting-started', 'your-device'],
      'Lessons and progress' => ['watching-lessons', 'progress'],
      'Live sessions and messages' => ['live-sessions', 'notifications'],
      'If something does not work' => ['troubleshooting', 'faq'],
    ],
    'admin' => [
      'Start here' => ['setup-checklist', 'using-the-studio', 'the-library', 'demo-programme'],
      'Programmes and lessons' => ['create-a-programme', 'import-from-json', 'check-ins', 'booklets', 'batches-and-release', 'live-sessions'],
      'Videos' => ['upload-and-process-videos', 'prepare-and-upload-videos', 'processing-computer'],
      'Participants' => ['enrollments-and-payments', 'device-requests', 'announcements-and-emails', 'reports-and-roles'],
      'Running safely' => ['security-and-backups', 'incident-playbook'],
    ],
  ];

  public static function register(): void {
    add_action('init', static function (): void {
      register_post_type(self::POST_TYPE, [
        'public' => false,
        'show_ui' => false,
        'show_in_rest' => false,
        'supports' => ['title', 'editor', 'revisions'],
        'capability_type' => 'post',
        'label' => 'Help articles',
      ]);
    });
  }

  /** @return array<string, array{id:string, title:string, summary:string, path:string, order:int, slug:string, category:string, source:string, post:int}> */
  public static function participant(): array {
    return self::collect('participant');
  }

  /** @return array<string, array{id:string, title:string, summary:string, path:string, order:int, slug:string, category:string, source:string, post:int}> */
  public static function admin(): array {
    return self::collect('admin');
  }

  /**
   * Built-in guides (Markdown files in docs/) and the team's own articles
   * (written in Course Studio → Help centre). An article with the same name
   * as a built-in guide replaces it; built-in guides can also be hidden.
   */
  public static function collect(string $audience, bool $with_hidden = false): array {
    $hindi = I18n::current() === 'hi_IN';
    $hidden = (array) get_option(self::HIDDEN, []);
    $out = [];
    foreach (glob(NBA_DIR . 'docs/' . $audience . '/*.md') ?: [] as $path) {
      if (str_ends_with($path, '.hi.md')) {
        continue;
      }
      $slug = sanitize_title(basename($path, '.md'));
      $is_hidden = in_array($audience . '/' . $slug, $hidden, true);
      if ($is_hidden && !$with_hidden) {
        continue;
      }
      if ($hindi && is_readable(substr($path, 0, -3) . '.hi.md')) {
        $path = substr($path, 0, -3) . '.hi.md';
      }
      $meta = self::front_matter((string) file_get_contents($path));
      $out[$slug] = [
        'id' => $meta['id'] ?? $slug,
        'title' => $meta['title'] ?? ucwords(str_replace('-', ' ', $slug)),
        'summary' => $meta['summary'] ?? '',
        'path' => $path,
        'order' => (int) ($meta['order'] ?? 100),
        'slug' => $slug,
        'category' => $meta['category'] ?? self::category_of($audience, $slug),
        'source' => 'builtin',
        'post' => 0,
        'hidden' => $is_hidden,
        'updated' => (string) ($meta['last_reviewed'] ?? ''),
      ];
    }
    $posts = get_posts([
      'post_type' => self::POST_TYPE,
      'post_status' => $with_hidden ? ['publish', 'draft'] : ['publish'],
      'numberposts' => 500,
      'meta_key' => '_nba_audience',
      'meta_value' => $audience,
    ]);
    foreach ($posts as $p) {
      $slug = $p->post_name ?: 'article-' . $p->ID;
      $title = $hindi ? ((string) get_post_meta($p->ID, '_nba_title_hi', true) ?: $p->post_title) : $p->post_title;
      $summary = (string) get_post_meta($p->ID, $hindi ? '_nba_summary_hi' : '_nba_summary', true) ?: (string) get_post_meta($p->ID, '_nba_summary', true);
      $in_list = in_array($audience . '/' . $slug, $hidden, true);
      if ($in_list && !$with_hidden) {
        continue;
      }
      $replaces = isset($out[$slug]) && $out[$slug]['source'] === 'builtin';
      $out[$slug] = [
        'id' => $slug,
        'title' => $title,
        'summary' => $summary,
        'path' => '',
        'order' => (int) get_post_meta($p->ID, '_nba_order', true) ?: ($replaces ? $out[$slug]['order'] : 100),
        'slug' => $slug,
        'category' => (string) get_post_meta($p->ID, '_nba_category', true) ?: ($replaces ? $out[$slug]['category'] : self::category_of($audience, $slug)),
        'source' => $replaces || is_readable(NBA_DIR . 'docs/' . $audience . '/' . $slug . '.md') ? 'edited' : 'custom',
        'post' => $p->ID,
        'hidden' => $p->post_status !== 'publish' || $in_list,
        'updated' => get_post_modified_time('Y-m-d', true, $p),
      ];
    }
    $order = array_keys(self::CATEGORIES[$audience] ?? []);
    uasort($out, static function ($a, $b) use ($order) {
      $ca = array_search($a['category'], $order, true);
      $cb = array_search($b['category'], $order, true);
      $ca = $ca === false ? 99 : $ca;
      $cb = $cb === false ? 99 : $cb;
      return [$ca, $a['category'], $a['order'], $a['title']] <=> [$cb, $b['category'], $b['order'], $b['title']];
    });
    return $out;
  }

  /** Section names in the reader's language. */
  public static function category_label(string $name): string {
    $labels = [
      'Getting started' => __('Getting started', 'nirog-academy'),
      'Lessons and progress' => __('Lessons and progress', 'nirog-academy'),
      'Live sessions and messages' => __('Live sessions and messages', 'nirog-academy'),
      'If something does not work' => __('If something does not work', 'nirog-academy'),
      'More help' => __('More help', 'nirog-academy'),
    ];
    return $labels[$name] ?? $name;
  }

  public static function category_of(string $audience, string $slug): string {
    foreach (self::CATEGORIES[$audience] ?? [] as $name => $slugs) {
      if (in_array($slug, $slugs, true)) {
        return $name;
      }
    }
    return $audience === 'admin' ? 'More guides' : 'More help';
  }

  /** The article as HTML, in Hindi when the reader chose Hindi and it exists. */
  public static function html(array $doc, ?callable $link_resolver = null): string {
    if (!empty($doc['post'])) {
      $body = I18n::current() === 'hi_IN' ? (string) get_post_meta((int) $doc['post'], '_nba_body_hi', true) : '';
      if ($body === '') {
        $body = (string) get_post_field('post_content', (int) $doc['post']);
      }
      return Markdown::to_html($body, $link_resolver);
    }
    return self::render($doc['path'], $link_resolver);
  }

  /** The article as plain words, for searching. */
  public static function plain(array $doc, int $max = 4000): string {
    return mb_substr(trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags(self::html($doc)))), 0, $max);
  }

  /** The text of an article for editing (Markdown, without the header block). */
  public static function source(string $audience, string $slug): ?array {
    $all = self::collect($audience, true);
    if (!isset($all[$slug])) {
      return null;
    }
    $doc = $all[$slug];
    if ($doc['post']) {
      $id = (int) $doc['post'];
      return $doc + [
        'body' => (string) get_post_field('post_content', $id),
        'title_en' => get_the_title($id),
        'summary_en' => (string) get_post_meta($id, '_nba_summary', true),
        'title_hi' => (string) get_post_meta($id, '_nba_title_hi', true),
        'summary_hi' => (string) get_post_meta($id, '_nba_summary_hi', true),
        'body_hi' => (string) get_post_meta($id, '_nba_body_hi', true),
      ];
    }
    $file = NBA_DIR . 'docs/' . $audience . '/' . $slug . '.md';
    $text = (string) file_get_contents($file);
    $meta = self::front_matter($text);
    return $doc + [
      'body' => trim((string) preg_replace('/^---\s*\n.*?\n---\s*\n/s', '', $text)),
      'title_en' => $meta['title'] ?? $doc['title'],
      'summary_en' => $meta['summary'] ?? '',
      'title_hi' => '', 'summary_hi' => '', 'body_hi' => '',
    ];
  }

  /**
   * Save an article from the Studio. Editing a built-in guide saves your
   * version under the same name; "Back to the original" deletes it.
   */
  public static function save(string $audience, string $slug, array $f): array|\WP_Error {
    if (!in_array($audience, ['participant', 'admin'], true)) {
      return new \WP_Error('nba_doc', 'Bad audience', ['status' => 400]);
    }
    $title = sanitize_text_field((string) ($f['title'] ?? ''));
    if ($title === '') {
      return new \WP_Error('nba_doc', __('Give the article a title.', 'nirog-academy'), ['status' => 400]);
    }
    $slug = sanitize_title($slug !== '' ? $slug : $title);
    $all = self::collect($audience, true);
    $existing = $all[$slug]['post'] ?? 0;
    $data = [
      'post_type' => self::POST_TYPE,
      'post_title' => $title,
      'post_name' => $slug,
      'post_content' => wp_kses_post((string) ($f['body'] ?? '')),
      'post_status' => !empty($f['hidden']) ? 'draft' : 'publish',
    ];
    if ($existing) {
      $data['ID'] = $existing;
    }
    $id = $existing ? wp_update_post($data, true) : wp_insert_post($data, true);
    if (is_wp_error($id)) {
      return $id;
    }
    // WordPress may add -2 to a name in use; keep ours, it is unique per audience.
    if (get_post_field('post_name', $id) !== $slug) {
      global $wpdb;
      $wpdb->update($wpdb->posts, ['post_name' => $slug], ['ID' => $id]);
      clean_post_cache($id);
    }
    update_post_meta($id, '_nba_audience', $audience);
    update_post_meta($id, '_nba_summary', sanitize_textarea_field((string) ($f['summary'] ?? '')));
    update_post_meta($id, '_nba_category', sanitize_text_field((string) ($f['category'] ?? '')));
    update_post_meta($id, '_nba_order', (int) ($f['order'] ?? 100));
    update_post_meta($id, '_nba_title_hi', sanitize_text_field((string) ($f['title_hi'] ?? '')));
    update_post_meta($id, '_nba_summary_hi', sanitize_textarea_field((string) ($f['summary_hi'] ?? '')));
    update_post_meta($id, '_nba_body_hi', wp_kses_post((string) ($f['body_hi'] ?? '')));
    self::set_hidden($audience, $slug, !empty($f['hidden']));
    return self::source($audience, $slug) ?? [];
  }

  /** Delete the team's article (a built-in guide of the same name comes back). */
  public static function remove(string $audience, string $slug): void {
    $all = self::collect($audience, true);
    if (!empty($all[$slug]['post'])) {
      wp_delete_post((int) $all[$slug]['post'], true);
    }
  }

  public static function set_hidden(string $audience, string $slug, bool $hidden): void {
    $all = self::collect($audience, true);
    if (!isset($all[$slug])) {
      return;
    }
    if ($all[$slug]['post']) {
      wp_update_post(['ID' => (int) $all[$slug]['post'], 'post_status' => $hidden ? 'draft' : 'publish']);
    }
    $list = array_values(array_diff((array) get_option(self::HIDDEN, []), [$audience . '/' . $slug]));
    if ($hidden) {
      $list[] = $audience . '/' . $slug;
    }
    update_option(self::HIDDEN, $list, false);
  }

  /** @return array<string, string> */
  public static function front_matter(string $text): array {
    if (!preg_match('/^---\s*\n(.*?)\n---\s*\n/s', $text, $m)) {
      return [];
    }
    $meta = [];
    foreach (explode("\n", $m[1]) as $line) {
      if (preg_match('/^([a-z_]+):\s*(.*)$/', trim($line), $kv)) {
        $meta[$kv[1]] = trim($kv[2], " \"'");
      }
    }
    return $meta;
  }

  public static function render(string $path, ?callable $link_resolver = null): string {
    $text = (string) file_get_contents($path);
    $text = (string) preg_replace('/^---\s*\n.*?\n---\s*\n/s', '', $text);
    return Markdown::to_html($text, $link_resolver);
  }
}
