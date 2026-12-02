<?php
namespace NirogBhumi\Academy\Library;

use NirogBhumi\Academy\Content\PostTypes;
use NirogBhumi\Academy\Media\Importer;
use NirogBhumi\Academy\Media\Jobs;
use NirogBhumi\Academy\Media\Tracks;
use NirogBhumi\Academy\Support\Storage;

defined('ABSPATH') || exit;

/**
 * The Library (Course Studio → Library): every video, recording, booklet,
 * reading and file, in folders, ready to be used in lessons.
 *
 * - Videos, audio and live recordings are video-library entries (nba_media).
 * - Booklets, readings and files are library entries (nba_asset).
 * - Folders are a private hierarchical taxonomy (nba_folder) on both.
 *
 * A lesson that uses a library booklet or reading keeps a link to it
 * (_nba_asset_id), so editing the library entry updates every lesson.
 */
final class Library {
  public const TAX = 'nba_folder';
  public const ASSET = 'nba_asset';
  public const AUDIO_TYPES = ['mp3', 'm4a', 'aac', 'wav', 'ogg'];
  public const FILE_TYPES = ['pdf', 'docx', 'doc', 'xlsx', 'xls', 'pptx', 'ppt', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'csv'];
  public const TEXT_TYPES = ['md', 'markdown', 'txt', 'html', 'htm'];
  /** Folders made for each week of a programme. */
  public const WEEK_FOLDERS = ['Videos', 'Live sessions', 'Booklets', 'Readings', 'Files'];

  public static function register(): void {
    add_action('init', static function (): void {
      register_post_type(self::ASSET, [
        'public' => false,
        'show_ui' => false,
        'supports' => ['title', 'editor', 'revisions'],
        'label' => 'Library',
      ]);
      register_taxonomy(self::TAX, [PostTypes::MEDIA, self::ASSET], [
        'public' => false,
        'show_ui' => false,
        'hierarchical' => true,
        'rewrite' => false,
        'label' => 'Library folders',
      ]);
    });
  }

  // ------------------------------------------------------------------ folders

  /** @return array<int, array{id: int, name: string, parent: int}> */
  public static function folders(): array {
    $terms = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'orderby' => 'name']);
    $out = [];
    foreach (is_array($terms) ? $terms : [] as $t) {
      $out[] = ['id' => (int) $t->term_id, 'name' => $t->name, 'parent' => (int) $t->parent];
    }
    // Natural order, so "Week 2" comes before "Week 10".
    usort($out, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
    return $out;
  }

  public static function folder_exists(int $id): bool {
    return $id === 0 || (bool) get_term($id, self::TAX);
  }

  /** The folder with this name inside $parent, made if needed. */
  public static function ensure_folder(string $name, int $parent = 0): int {
    $name = trim(sanitize_text_field($name)) ?: __('New folder', 'nirog-academy');
    foreach (get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'parent' => $parent]) ?: [] as $t) {
      if (strcasecmp($t->name, $name) === 0) {
        return (int) $t->term_id;
      }
    }
    // Term slugs must be unique; the name shown is what matters.
    $made = wp_insert_term($name, self::TAX, ['parent' => $parent, 'slug' => sanitize_title($name) . '-' . wp_generate_password(6, false, false)]);
    return is_wp_error($made) ? 0 : (int) $made['term_id'];
  }

  /** @param string[] $names A path such as ["Programme", "Week 1", "Videos"]. */
  public static function ensure_path(array $names, int $parent = 0): int {
    foreach ($names as $name) {
      if (trim($name) === '') {
        continue;
      }
      $parent = self::ensure_folder($name, $parent);
    }
    return $parent;
  }

  public static function create_folder(string $name, int $parent): int|\WP_Error {
    if (!self::folder_exists($parent)) {
      return new \WP_Error('nba_folder', 'No such folder', ['status' => 404]);
    }
    foreach (get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'parent' => $parent]) ?: [] as $t) {
      if (strcasecmp($t->name, trim($name)) === 0) {
        return new \WP_Error('nba_folder', __('There is already a folder with this name here.', 'nirog-academy'), ['status' => 409]);
      }
    }
    return self::ensure_folder($name, $parent);
  }

  public static function update_folder(int $id, ?string $name, ?int $parent): true|\WP_Error {
    $term = get_term($id, self::TAX);
    if (!$term || is_wp_error($term)) {
      return new \WP_Error('nba_folder', 'No such folder', ['status' => 404]);
    }
    $args = [];
    if ($name !== null && trim($name) !== '') {
      $args['name'] = sanitize_text_field($name);
      if ($parent === null && self::find_child((int) $term->parent, $args['name'], $id)) {
        return new \WP_Error('nba_folder', __('There is already a folder with this name here.', 'nirog-academy'), ['status' => 409]);
      }
    }
    if ($parent !== null) {
      // A folder cannot go inside itself or one of its own folders.
      for ($p = $parent; $p; $p = (int) (get_term($p, self::TAX)->parent ?? 0)) {
        if ($p === $id) {
          return new \WP_Error('nba_folder', __('A folder cannot be moved into itself.', 'nirog-academy'), ['status' => 400]);
        }
      }
      if (!self::folder_exists($parent)) {
        return new \WP_Error('nba_folder', 'No such folder', ['status' => 404]);
      }
      if (self::find_child($parent, $args['name'] ?? $term->name, $id)) {
        return new \WP_Error('nba_folder', __('There is already a folder with this name there.', 'nirog-academy'), ['status' => 409]);
      }
      $args['parent'] = $parent;
    }
    $r = wp_update_term($id, self::TAX, $args);
    return is_wp_error($r) ? $r : true;
  }

  /** Delete a folder; what was inside moves up one level. */
  public static function delete_folder(int $id): void {
    $term = get_term($id, self::TAX);
    if (!$term || is_wp_error($term)) {
      return;
    }
    $parent = (int) $term->parent;
    self::merge_into($id, $parent);
    wp_delete_term($id, self::TAX);
  }

  /**
   * Move everything inside folder $from into folder $to. A folder with the
   * same name already in $to is merged with it, so names stay unique.
   */
  private static function merge_into(int $from, int $to): void {
    foreach (self::posts_in($from) as $post_id) {
      self::set_folder($post_id, $to);
    }
    foreach (get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'parent' => $from]) ?: [] as $child) {
      $twin = self::find_child($to, $child->name, (int) $child->term_id);
      if ($twin) {
        self::merge_into((int) $child->term_id, $twin);
        wp_delete_term((int) $child->term_id, self::TAX);
      } else {
        wp_update_term((int) $child->term_id, self::TAX, ['parent' => $to]);
      }
    }
  }

  private static function find_child(int $parent, string $name, int $except = 0): int {
    foreach (get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'parent' => $parent]) ?: [] as $t) {
      if ((int) $t->term_id !== $except && strcasecmp($t->name, trim($name)) === 0) {
        return (int) $t->term_id;
      }
    }
    return 0;
  }

  /** @return int[] */
  private static function posts_in(int $folder): array {
    return get_posts([
      'post_type' => [PostTypes::MEDIA, self::ASSET],
      'post_status' => 'any',
      'numberposts' => -1,
      'fields' => 'ids',
      'tax_query' => [['taxonomy' => self::TAX, 'terms' => [$folder], 'include_children' => false]],
    ]);
  }

  public static function set_folder(int $post_id, int $folder): void {
    wp_set_object_terms($post_id, $folder ? [$folder] : [], self::TAX, false);
  }

  public static function folder_of(int $post_id): int {
    $terms = wp_get_object_terms($post_id, self::TAX, ['fields' => 'ids']);
    return is_array($terms) && $terms ? (int) $terms[0] : 0;
  }

  /**
   * Folders for a programme: Programme / Week n · title / Videos, Live
   * sessions, Booklets, Readings, Files, and a Bonus folder.
   */
  public static function programme_folders(int $programme_id): int {
    $root = self::ensure_folder(get_the_title($programme_id));
    $tree = nba()->curriculum->tree($programme_id);
    foreach ($tree['modules'] as $i => $m) {
      $title = trim((string) ($m['title'] ?? get_the_title((int) $m['id'])));
      $week = self::ensure_folder(sprintf('Week %d', $i + 1) . ($title !== '' && !preg_match('/^week\s*\d+$/i', $title) ? ' · ' . $title : ''), $root);
      foreach (self::WEEK_FOLDERS as $name) {
        self::ensure_folder($name, $week);
      }
    }
    self::ensure_folder('Bonus', $root);
    return $root;
  }

  // ------------------------------------------------------------------ items

  public static function is_item(int $id): bool {
    return in_array(get_post_type($id), [PostTypes::MEDIA, self::ASSET], true);
  }

  public static function kind(int $id): string {
    $kind = (string) get_post_meta($id, '_nba_kind', true);
    if (get_post_type($id) === self::ASSET) {
      return in_array($kind, ['booklet', 'reading', 'file', 'zip'], true) ? $kind : 'file';
    }
    if (in_array($kind, ['video', 'audio', 'recording'], true)) {
      return $kind;
    }
    $file = (string) get_post_meta($id, '_nba_file', true);
    return in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::AUDIO_TYPES, true) ? 'audio' : 'video';
  }

  /** Lessons (titles and ids) that use this item. */
  public static function usage(int $id): array {
    if (get_post_type($id) === PostTypes::MEDIA) {
      $meta = ['relation' => 'OR', ['key' => '_nba_media_id', 'value' => $id], ['key' => '_nba_media_id_hi', 'value' => $id]];
    } else {
      $meta = [['key' => '_nba_asset_id', 'value' => $id]];
      $att = (int) get_post_meta($id, '_nba_attachment_id', true);
      if ($att) {
        $meta = ['relation' => 'OR', $meta[0], ['key' => '_nba_resources', 'value' => 'i:' . $att . ';', 'compare' => 'LIKE']];
      }
    }
    $ids = get_posts(['post_type' => PostTypes::LESSON, 'post_status' => ['publish', 'draft', 'private'], 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => $meta]);
    // Live sessions that link to the recording are counted too.
    return array_map(static fn($l) => ['id' => (int) $l, 'title' => get_the_title($l)], $ids);
  }

  /** Everything in the Library, in a compact form for the Studio. */
  public static function items(): array {
    $folders = [];
    foreach (get_terms(['taxonomy' => self::TAX, 'hide_empty' => false]) ?: [] as $t) {
      $folders[(int) $t->term_id] = true;
    }
    $out = [];
    $posts = get_posts(['post_type' => [PostTypes::MEDIA, self::ASSET], 'post_status' => ['publish', 'draft'], 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    update_object_term_cache(wp_list_pluck($posts, 'ID'), [PostTypes::MEDIA, self::ASSET]);
    foreach ($posts as $p) {
      $item = self::item($p);
      if ($item) {
        $out[] = $item;
      }
    }
    return $out;
  }

  public static function item(\WP_Post|int $p): ?array {
    $p = get_post($p);
    if (!$p || !self::is_item($p->ID)) {
      return null;
    }
    $kind = self::kind($p->ID);
    $terms = get_the_terms($p->ID, self::TAX);
    $base = [
      'id' => $p->ID,
      'title' => $p->post_title,
      'kind' => $kind,
      'folder' => is_array($terms) && $terms ? (int) $terms[0]->term_id : 0,
      'used_in' => self::usage($p->ID),
      'updated' => get_post_modified_time('U', true, $p),
    ];
    if ($p->post_type === PostTypes::MEDIA) {
      $provider = (string) get_post_meta($p->ID, '_nba_provider', true) ?: 'hls';
      $file = $provider === 'file' ? Storage::resolve('files', (string) get_post_meta($p->ID, '_nba_file', true)) : null;
      return $base + [
        'type' => 'media',
        'provider' => $provider,
        'duration' => (int) get_post_meta($p->ID, '_nba_duration_sec', true),
        'size' => $file && is_file($file) ? (int) filesize($file) : 0,
        'thumb' => (string) wp_get_attachment_image_url((int) get_post_meta($p->ID, '_nba_thumb_id', true), 'medium')
          ?: ($provider === 'youtube' ? 'https://i.ytimg.com/vi/' . rawurlencode((string) get_post_meta($p->ID, '_nba_youtube_id', true)) . '/mqdefault.jpg' : ''),
        'tracks' => array_column(Tracks::all($p->ID), 'lang'),
        'job' => Jobs::summary($p->ID),
        'preview' => $provider === 'file' && $file ? add_query_arg('_wpnonce', wp_create_nonce('wp_rest'), rest_url('nirog-academy/v1/studio/media/' . $p->ID . '/source')) : '',
      ];
    }
    $upload = (array) get_post_meta($p->ID, '_nba_upload', true);
    $base += [
      'type' => 'asset',
      'state' => (string) ($upload['state'] ?? 'ready'),
      'pct' => !empty($upload['size']) ? (int) round(100 * ((int) ($upload['received'] ?? 0)) / (int) $upload['size']) : 0,
    ];
    if ($kind === 'booklet') {
      $path = Storage::resolve('files', (string) get_post_meta($p->ID, '_nba_file', true));
      return $base + [
        'size' => $path && is_file($path) ? (int) filesize($path) : 0,
        'pages' => (int) get_post_meta($p->ID, '_nba_pages', true),
        'thumb' => (string) wp_get_attachment_image_url((int) get_post_meta($p->ID, '_nba_cover_id', true), 'medium'),
        'file_url' => $path ? add_query_arg('_wpnonce', wp_create_nonce('wp_rest'), rest_url('nirog-academy/v1/studio/library/assets/' . $p->ID . '/file')) : '',
      ];
    }
    if ($kind === 'reading') {
      return $base + ['words' => str_word_count(wp_strip_all_tags($p->post_content)), 'has_hi' => (string) get_post_meta($p->ID, '_nba_body_hi', true) !== ''];
    }
    $att = (int) get_post_meta($p->ID, '_nba_attachment_id', true);
    $path = $att ? get_attached_file($att) : '';
    return $base + [
      'size' => $path && is_file($path) ? (int) filesize($path) : (int) ($upload['size'] ?? 0),
      'ext' => strtolower(pathinfo((string) ($path ?: ($upload['name'] ?? '')), PATHINFO_EXTENSION)),
      'thumb' => $att && wp_attachment_is_image($att) ? (string) wp_get_attachment_image_url($att, 'medium') : '',
    ];
  }

  public static function move(array $ids, int $folder): int {
    if (!self::folder_exists($folder)) {
      return 0;
    }
    $n = 0;
    foreach ($ids as $id) {
      if (self::is_item((int) $id)) {
        self::set_folder((int) $id, $folder);
        $n++;
      }
    }
    return $n;
  }

  public static function update_item(int $id, array $data): true|\WP_Error {
    if (!self::is_item($id)) {
      return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    }
    if (isset($data['title']) && trim((string) $data['title']) !== '') {
      wp_update_post(['ID' => $id, 'post_title' => sanitize_text_field((string) $data['title'])]);
    }
    if (isset($data['kind'])) {
      $kind = (string) $data['kind'];
      if (get_post_type($id) === PostTypes::MEDIA && in_array($kind, ['video', 'recording'], true) && self::kind($id) !== 'audio') {
        update_post_meta($id, '_nba_kind', $kind);
      }
    }
    if (isset($data['folder'])) {
      self::move([$id], (int) $data['folder']);
    }
    self::sync($id);
    return true;
  }

  public static function delete_item(int $id): true|\WP_Error {
    if (!self::is_item($id)) {
      return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    }
    if (self::usage($id)) {
      return new \WP_Error('nba_in_use', __('This is used in a lesson. Choose something else in those lessons first.', 'nirog-academy'), ['status' => 409]);
    }
    if (get_post_type($id) === PostTypes::MEDIA) {
      \NirogBhumi\Academy\Studio\Studio::delete_media($id);
      return true;
    }
    $file = Storage::resolve('files', (string) get_post_meta($id, '_nba_file', true));
    if ($file) {
      wp_delete_file($file);
    }
    foreach (['_nba_cover_id', '_nba_attachment_id'] as $key) {
      $att = (int) get_post_meta($id, $key, true);
      if ($att) {
        wp_delete_attachment($att, true);
      }
    }
    Importer::remove_dir(self::upload_dir($id));
    wp_delete_post($id, true);
    return true;
  }

  // ------------------------------------------------------------------ uploads

  public static function upload_dir(int $id): string {
    return Storage::dir('incoming') . '/asset-' . $id;
  }

  /**
   * Start uploading any file. Videos and audio go to the video library
   * (with the same resumable upload); everything else becomes a library entry.
   *
   * @param array{name?: string, size?: int, title?: string, folder?: int, kind?: string, duration?: int, width?: int, height?: int} $args
   * @return array{id: int, chunk: int, type: string}|\WP_Error
   */
  public static function start_upload(array $args): array|\WP_Error {
    $name = sanitize_file_name((string) ($args['name'] ?? ''));
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $folder = (int) ($args['folder'] ?? 0);
    if (!self::folder_exists($folder)) {
      $folder = 0;
    }
    if (in_array($ext, Jobs::VIDEO_TYPES, true) || in_array($ext, self::AUDIO_TYPES, true)) {
      if (in_array($ext, self::AUDIO_TYPES, true)) {
        $args['name'] = $name; // Jobs accepts video types; audio is handled the same way.
      }
      $id = Jobs::start_upload($args + ['audio' => in_array($ext, self::AUDIO_TYPES, true)]);
      if (is_wp_error($id)) {
        return $id;
      }
      self::set_folder($id, $folder);
      $kind = in_array($ext, self::AUDIO_TYPES, true) ? 'audio' : (($args['kind'] ?? '') === 'recording' ? 'recording' : 'video');
      update_post_meta($id, '_nba_kind', $kind);
      return ['id' => $id, 'chunk' => Jobs::chunk(), 'type' => 'media'];
    }
    if (!in_array($ext, array_merge(self::FILE_TYPES, self::TEXT_TYPES, ['zip']), true)) {
      return new \WP_Error('nba_upload', sprintf(
        /* translators: %s: file extension */
        __('Files of type .%s cannot be added to the Library.', 'nirog-academy'),
        $ext ?: '?'
      ), ['status' => 400]);
    }
    $size = (int) ($args['size'] ?? 0);
    $max = (int) apply_filters('nba_max_library_upload', 4 * 1024 * 1024 * 1024);
    if ($size < 1 || $size > $max) {
      return new \WP_Error('nba_upload', __('This file is empty or too large.', 'nirog-academy'), ['status' => 400]);
    }
    $title = sanitize_text_field((string) ($args['title'] ?? '')) ?: self::title_from($name);
    $id = wp_insert_post(['post_type' => self::ASSET, 'post_status' => 'publish', 'post_title' => $title], true);
    if (is_wp_error($id)) {
      return $id;
    }
    $kind = $ext === 'zip' ? 'zip' : (in_array($ext, self::TEXT_TYPES, true) ? 'reading' : ($ext === 'pdf' && ($args['kind'] ?? '') !== 'file' ? 'booklet' : 'file'));
    update_post_meta($id, '_nba_kind', $kind);
    self::set_folder($id, $folder);
    Storage::ensure_directories();
    wp_mkdir_p(self::upload_dir($id));
    file_put_contents(self::upload_dir($id) . '/upload.' . $ext, '');
    update_post_meta($id, '_nba_upload', ['state' => 'uploading', 'name' => $name, 'size' => $size, 'received' => 0, 'kind_hint' => (string) ($args['kind'] ?? '')]);
    return ['id' => (int) $id, 'chunk' => Jobs::chunk(), 'type' => 'asset'];
  }

  public static function append(int $id, int $offset, string $bytes): array|\WP_Error {
    if (get_post_type($id) === PostTypes::MEDIA) {
      return Jobs::append($id, $offset, $bytes);
    }
    $u = (array) get_post_meta($id, '_nba_upload', true);
    if (($u['state'] ?? '') !== 'uploading') {
      return new \WP_Error('nba_upload', 'Not uploading', ['status' => 409]);
    }
    if ($offset !== (int) $u['received']) {
      return ['received' => (int) $u['received']];
    }
    if (strlen($bytes) > Jobs::CHUNK || $offset + strlen($bytes) > (int) $u['size']) {
      return new \WP_Error('nba_upload', 'Bad piece', ['status' => 400]);
    }
    $path = self::upload_dir($id) . '/upload.' . strtolower(pathinfo((string) $u['name'], PATHINFO_EXTENSION));
    if (file_put_contents($path, $bytes, FILE_APPEND) !== strlen($bytes)) {
      return new \WP_Error('nba_upload', __('The server is out of space or cannot write the file.', 'nirog-academy'), ['status' => 507]);
    }
    $u['received'] = $offset + strlen($bytes);
    update_post_meta($id, '_nba_upload', $u);
    return ['received' => $u['received']];
  }

  /** @return array{item: array|null, unpack?: bool}|\WP_Error */
  public static function finish_upload(int $id): array|\WP_Error {
    if (get_post_type($id) === PostTypes::MEDIA) {
      $r = Jobs::finish_upload($id);
      return is_wp_error($r) ? $r : ['item' => self::item($id)];
    }
    $u = (array) get_post_meta($id, '_nba_upload', true);
    $path = self::upload_dir($id) . '/upload.' . strtolower(pathinfo((string) ($u['name'] ?? ''), PATHINFO_EXTENSION));
    clearstatcache();
    if (($u['state'] ?? '') !== 'uploading' || !is_file($path) || filesize($path) !== (int) $u['size']) {
      return new \WP_Error('nba_upload', __('The upload is not complete yet.', 'nirog-academy'), ['status' => 409]);
    }
    if (self::kind($id) === 'zip') {
      $u['state'] = 'unpacking';
      $u['zip'] = $path;
      $u['index'] = 0;
      update_post_meta($id, '_nba_upload', $u);
      return ['item' => self::item($id), 'unpack' => true];
    }
    $r = self::finalize_asset($id, $path, (string) $u['name'], (string) ($u['kind_hint'] ?? ''));
    return is_wp_error($r) ? $r : ['item' => self::item($id)];
  }

  /** Turn an uploaded file into a booklet, reading or file. */
  private static function finalize_asset(int $id, string $path, string $name, string $hint = ''): true|\WP_Error {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if ($ext === 'pdf' && $hint !== 'file' && self::looks_like_pdf($path)) {
      $relative = 'library/' . $id . '-' . wp_generate_password(8, false, false) . '.pdf';
      wp_mkdir_p(Storage::dir('files') . '/library');
      if (!@rename($path, Storage::dir('files') . '/' . $relative)) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        return new \WP_Error('nba_upload', __('Could not save the file on the server.', 'nirog-academy'), ['status' => 500]);
      }
      update_post_meta($id, '_nba_kind', 'booklet');
      update_post_meta($id, '_nba_file', $relative);
      update_post_meta($id, '_nba_file_name', sanitize_file_name($name));
    } elseif (in_array($ext, self::TEXT_TYPES, true)) {
      $text = (string) file_get_contents($path, false, null, 0, 2 * 1024 * 1024);
      $text = in_array($ext, ['html', 'htm'], true) ? wp_kses_post($text) : wp_kses_post(\NirogBhumi\Academy\Support\Markdown::to_html($text));
      wp_update_post(['ID' => $id, 'post_content' => $text]);
      update_post_meta($id, '_nba_kind', 'reading');
      wp_delete_file($path);
    } else {
      $att = self::make_attachment($path, $name, $id);
      if (is_wp_error($att)) {
        return $att;
      }
      update_post_meta($id, '_nba_kind', 'file');
      update_post_meta($id, '_nba_attachment_id', $att);
    }
    delete_post_meta($id, '_nba_upload');
    Importer::remove_dir(self::upload_dir($id));
    return true;
  }

  private static function looks_like_pdf(string $path): bool {
    $fh = fopen($path, 'rb');
    $head = $fh ? (string) fread($fh, 5) : '';
    if ($fh) {
      fclose($fh);
    }
    return $head === '%PDF-';
  }

  /** A private download (like lesson worksheets), stored with WordPress's media records. */
  private static function make_attachment(string $path, string $name, int $parent): int|\WP_Error {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, self::FILE_TYPES, true)) {
      return new \WP_Error('nba_upload', 'Type not allowed', ['status' => 400]);
    }
    // Worked out before the filter is added: Storage asks WordPress for the
    // uploads folder, which would run this filter again (endless loop).
    $dir = Storage::dir('files') . '/lessons';
    $url = Storage::base_url() . '/files/lessons';
    wp_mkdir_p($dir);
    $private = static function (array $u) use ($dir, $url): array {
      $u['path'] = $dir;
      $u['url'] = $url;
      $u['subdir'] = '/nirog-academy/files/lessons';
      return $u;
    };
    add_filter('upload_dir', $private, 99);
    $id = media_handle_sideload(['name' => sanitize_file_name($name), 'tmp_name' => $path], $parent, self::title_from($name));
    remove_filter('upload_dir', $private, 99);
    return is_wp_error($id) ? $id : (int) $id;
  }

  public static function title_from(string $name): string {
    $base = pathinfo($name, PATHINFO_FILENAME);
    $base = trim((string) preg_replace('/\s+/', ' ', str_replace(['-', '_'], ' ', $base)));
    return $base !== '' ? ucfirst($base) : __('Untitled', 'nirog-academy');
  }

  /**
   * Unpack an uploaded ZIP a few files at a time (each call stays well within
   * the host's time limit). Its folders become Library folders.
   *
   * @return array{done: bool, index: int, total: int, created: int, skipped: string[]}|\WP_Error
   */
  public static function unpack_step(int $id, int $budget = 15): array|\WP_Error {
    $u = (array) get_post_meta($id, '_nba_upload', true);
    if (($u['state'] ?? '') !== 'unpacking' || !class_exists('ZipArchive')) {
      return new \WP_Error('nba_zip', class_exists('ZipArchive') ? 'Nothing to unpack' : __('This hosting cannot open ZIP files. Upload the folder instead.', 'nirog-academy'), ['status' => 409]);
    }
    $zip = new \ZipArchive();
    if ($zip->open((string) $u['zip']) !== true) {
      return new \WP_Error('nba_zip', __('This ZIP file could not be opened.', 'nirog-academy'), ['status' => 400]);
    }
    $base = self::folder_of($id);
    $root_name = self::title_from((string) $u['name']);
    $total = min($zip->numFiles, 5000);
    $start = time();
    $i = (int) $u['index'];
    $u['created'] = (int) ($u['created'] ?? 0);
    $u['skipped'] = (array) ($u['skipped'] ?? []);
    $tmp_dir = self::upload_dir($id) . '/x';
    wp_mkdir_p($tmp_dir);
    // A ZIP whose files all sit in one top folder: that folder is the root.
    $single_root = $u['single_root'] ?? null;
    if ($single_root === null) {
      $tops = [];
      for ($k = 0; $k < $total; $k++) {
        $n = str_replace('\\', '/', (string) $zip->getNameIndex($k));
        if (!self::skip_entry($n)) {
          $tops[explode('/', $n)[0] . (str_contains($n, '/') ? '/' : '')] = true;
        }
      }
      $single_root = count($tops) === 1 && str_ends_with((string) array_key_first($tops), '/') ? rtrim((string) array_key_first($tops), '/') : '';
      $u['single_root'] = $single_root;
    }
    $root = self::ensure_folder($single_root !== '' ? $single_root : $root_name, $base);
    for (; $i < $total; $i++) {
      if (time() - $start >= $budget) {
        break;
      }
      $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
      if (self::skip_entry($name) || str_ends_with($name, '/')) {
        continue;
      }
      $parts = array_values(array_filter(explode('/', $name), static fn($p) => $p !== '' && $p !== '.' && $p !== '..'));
      if ($single_root !== '' && ($parts[0] ?? '') === $single_root) {
        array_shift($parts);
      }
      $file = (string) array_pop($parts);
      $folder = self::ensure_path($parts, $root);
      $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
      if (!in_array($ext, array_merge(Jobs::VIDEO_TYPES, self::AUDIO_TYPES, self::FILE_TYPES, self::TEXT_TYPES), true)) {
        $u['skipped'][] = $name;
        continue;
      }
      $target = $tmp_dir . '/' . md5($name) . '.' . $ext;
      $in = $zip->getStream($zip->getNameIndex($i));
      $out = fopen($target, 'wb');
      if (!$in || !$out) {
        $u['skipped'][] = $name;
        continue;
      }
      stream_copy_to_stream($in, $out);
      fclose($in);
      fclose($out);
      $made = self::add_file($target, $file, $folder);
      if (is_wp_error($made)) {
        $u['skipped'][] = $name . ' (' . $made->get_error_message() . ')';
        wp_delete_file($target);
      } else {
        $u['created']++;
      }
    }
    $zip->close();
    $u['index'] = $i;
    $u['skipped'] = array_slice($u['skipped'], 0, 200);
    $done = $i >= $total;
    if ($done) {
      // The ZIP itself is not kept; its contents are now in the Library.
      Importer::remove_dir(self::upload_dir($id));
      wp_delete_post($id, true);
    } else {
      update_post_meta($id, '_nba_upload', $u);
    }
    return ['done' => $done, 'index' => $i, 'total' => $total, 'created' => $u['created'], 'skipped' => $u['skipped'], 'folder' => $root];
  }

  private static function skip_entry(string $name): bool {
    $base = basename(rtrim($name, '/'));
    return $name === '' || str_starts_with($name, '__MACOSX') || str_starts_with($base, '.') || str_contains($name, '../') || in_array(strtolower($base), ['thumbs.db', 'desktop.ini'], true);
  }

  /** A file already on the server becomes a Library item in $folder. */
  public static function add_file(string $path, string $name, int $folder): int|\WP_Error {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $title = self::title_from($name);
    if (in_array($ext, Jobs::VIDEO_TYPES, true) || in_array($ext, self::AUDIO_TYPES, true)) {
      $id = Jobs::from_file($path, $name, $title);
      if (is_wp_error($id)) {
        return $id;
      }
      self::set_folder($id, $folder);
      update_post_meta($id, '_nba_kind', in_array($ext, self::AUDIO_TYPES, true) ? 'audio' : (preg_match('/\blive|recording|session\b/i', $name . ' ' . self::folder_path($folder)) ? 'recording' : 'video'));
      return $id;
    }
    $id = wp_insert_post(['post_type' => self::ASSET, 'post_status' => 'publish', 'post_title' => $title], true);
    if (is_wp_error($id)) {
      return $id;
    }
    self::set_folder($id, $folder);
    $r = self::finalize_asset($id, $path, $name);
    if (is_wp_error($r)) {
      wp_delete_post($id, true);
      return $r;
    }
    return (int) $id;
  }

  public static function folder_path(int $folder): string {
    $names = [];
    for ($f = $folder; $f; $f = (int) (get_term($f, self::TAX)->parent ?? 0)) {
      $t = get_term($f, self::TAX);
      if (!$t || is_wp_error($t)) {
        break;
      }
      array_unshift($names, $t->name);
    }
    return implode(' / ', $names);
  }

  // ------------------------------------------------------------------ readings and booklets

  public static function reading(int $id): ?array {
    if (get_post_type($id) !== self::ASSET || self::kind($id) !== 'reading') {
      return null;
    }
    return [
      'id' => $id,
      'title' => get_the_title($id),
      'body' => (string) get_post_field('post_content', $id),
      'title_hi' => (string) get_post_meta($id, '_nba_title_hi', true),
      'body_hi' => (string) get_post_meta($id, '_nba_body_hi', true),
      'folder' => self::folder_of($id),
      'used_in' => self::usage($id),
    ];
  }

  public static function save_reading(int $id, array $data): int|\WP_Error {
    $title = sanitize_text_field((string) ($data['title'] ?? ''));
    if ($title === '') {
      return new \WP_Error('nba_reading', __('Give the reading a title.', 'nirog-academy'), ['status' => 400]);
    }
    $post = ['post_title' => $title, 'post_content' => wp_kses_post((string) ($data['body'] ?? '')), 'post_type' => self::ASSET, 'post_status' => 'publish'];
    if ($id) {
      if (get_post_type($id) !== self::ASSET) {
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
    update_post_meta($id, '_nba_kind', 'reading');
    update_post_meta($id, '_nba_title_hi', sanitize_text_field((string) ($data['title_hi'] ?? '')));
    update_post_meta($id, '_nba_body_hi', wp_kses_post((string) ($data['body_hi'] ?? '')));
    if (isset($data['folder'])) {
      self::move([$id], (int) $data['folder']);
    }
    self::sync($id);
    return $id;
  }

  /** The booklet's PDF, for the Studio to draw its cover. */
  public static function booklet_path(int $id): ?string {
    if (get_post_type($id) !== self::ASSET || self::kind($id) !== 'booklet') {
      return null;
    }
    $path = Storage::resolve('files', (string) get_post_meta($id, '_nba_file', true));
    return $path && is_file($path) ? $path : null;
  }

  public static function save_cover(int $id, array $file, int $pages): true|\WP_Error {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $check = wp_check_filetype_and_ext($file['tmp_name'], $file['name'], ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp']);
    if (empty($check['ext'])) {
      return new \WP_Error('nba_type', __('Covers must be JPG, PNG or WebP images.', 'nirog-academy'), ['status' => 400]);
    }
    $file['name'] = 'library-cover-' . $id . '.' . $check['ext'];
    $att = media_handle_sideload($file, $id, sprintf('Booklet cover: %s', get_the_title($id)));
    if (is_wp_error($att)) {
      return $att;
    }
    $old = (int) get_post_meta($id, '_nba_cover_id', true);
    if ($old && (int) wp_get_post_parent_id($old) === $id) {
      wp_delete_attachment($old, true);
    }
    update_post_meta($id, '_nba_cover_id', (int) $att);
    if ($pages > 0) {
      update_post_meta($id, '_nba_pages', min(2000, $pages));
    }
    self::sync($id);
    return true;
  }

  // ------------------------------------------------------------------ using items in lessons

  /**
   * Put a Library item into a lesson.
   *
   * @param string $slot media|media_hi|booklet|reading|file
   */
  public static function use_in_lesson(int $lesson_id, int $item_id, string $slot): true|\WP_Error {
    if (get_post_type($lesson_id) !== PostTypes::LESSON || !self::is_item($item_id)) {
      return new \WP_Error('nba_not_found', 'Not found', ['status' => 404]);
    }
    $kind = self::kind($item_id);
    if (in_array($slot, ['media', 'media_hi'], true)) {
      if (get_post_type($item_id) !== PostTypes::MEDIA) {
        return new \WP_Error('nba_library', __('Choose a video or audio.', 'nirog-academy'), ['status' => 400]);
      }
      update_post_meta($lesson_id, $slot === 'media' ? '_nba_media_id' : '_nba_media_id_hi', $item_id);
      if ($slot === 'media' && !(int) get_post_meta($lesson_id, '_nba_duration_min', true) && ($sec = (int) get_post_meta($item_id, '_nba_duration_sec', true))) {
        update_post_meta($lesson_id, '_nba_duration_min', max(1, (int) round($sec / 60)));
      }
    } elseif ($slot === 'booklet' || $slot === 'reading') {
      if ($kind !== $slot) {
        return new \WP_Error('nba_library', $slot === 'booklet' ? __('Choose a booklet.', 'nirog-academy') : __('Choose a reading.', 'nirog-academy'), ['status' => 400]);
      }
      // The lesson's own booklet file (uploaded before) is no longer needed.
      if ($slot === 'booklet' && !get_post_meta($lesson_id, '_nba_asset_id', true)) {
        $own = (string) get_post_meta($lesson_id, '_nba_file', true);
        $own_path = $own !== '' && str_starts_with($own, 'booklets/') ? Storage::resolve('files', $own) : null;
        if ($own_path) {
          wp_delete_file($own_path);
        }
      }
      update_post_meta($lesson_id, '_nba_asset_id', $item_id);
      self::apply_to_lesson($item_id, $lesson_id);
    } elseif ($slot === 'file') {
      $att = (int) get_post_meta($item_id, '_nba_attachment_id', true);
      if ($kind !== 'file' || !$att) {
        return new \WP_Error('nba_library', __('Choose a file.', 'nirog-academy'), ['status' => 400]);
      }
      $ids = array_values(array_filter(array_map('intval', (array) get_post_meta($lesson_id, '_nba_resources', true))));
      if (!in_array($att, $ids, true)) {
        $ids[] = $att;
      }
      update_post_meta($lesson_id, '_nba_resources', $ids);
    } else {
      return new \WP_Error('nba_library', 'Bad slot', ['status' => 400]);
    }
    nba()->curriculum->flush((int) get_post_meta($lesson_id, '_nba_programme_id', true));
    return true;
  }

  /** Stop following the Library: the lesson keeps a copy of the text, or no booklet. */
  public static function unlink(int $lesson_id): void {
    $asset = (int) get_post_meta($lesson_id, '_nba_asset_id', true);
    delete_post_meta($lesson_id, '_nba_asset_id');
    if ($asset && self::kind($asset) === 'booklet') {
      foreach (['_nba_file', '_nba_file_name', '_nba_pages', '_nba_cover_id'] as $k) {
        delete_post_meta($lesson_id, $k);
      }
    }
  }

  private static function apply_to_lesson(int $asset, int $lesson_id): void {
    if (self::kind($asset) === 'booklet') {
      update_post_meta($lesson_id, '_nba_type', 'booklet');
      foreach (['_nba_file', '_nba_file_name', '_nba_pages', '_nba_cover_id'] as $k) {
        $v = get_post_meta($asset, $k, true);
        $v === '' ? delete_post_meta($lesson_id, $k) : update_post_meta($lesson_id, $k, $v);
      }
    } elseif (self::kind($asset) === 'reading') {
      update_post_meta($lesson_id, '_nba_type', 'reading');
      wp_update_post(['ID' => $lesson_id, 'post_content' => (string) get_post_field('post_content', $asset)]);
    }
  }

  /** After a booklet or reading changes, every lesson using it follows. */
  public static function sync(int $asset): void {
    if (get_post_type($asset) !== self::ASSET) {
      return;
    }
    $lessons = get_posts(['post_type' => PostTypes::LESSON, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_nba_asset_id', 'meta_value' => $asset]);
    foreach ($lessons as $l) {
      self::apply_to_lesson($asset, (int) $l);
    }
  }
}
