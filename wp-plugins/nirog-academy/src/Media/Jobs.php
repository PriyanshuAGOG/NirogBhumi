<?php
namespace NirogBhumi\Academy\Media;

use NirogBhumi\Academy\Content\PostTypes;
use NirogBhumi\Academy\Support\Storage;

defined('ABSPATH') || exit;

/**
 * Videos uploaded in the Course Studio, and the work done on them.
 *
 *   uploading → waiting → transcribing → review → approved → building → ready
 *                                         (a person checks the translation)
 *
 * The website itself only stores files and keeps track. The heavy work
 * (listening, translating, the AI voice, encrypting) is done by the
 * processing computer: tools/ai-lesson/lesson_ai.py in "worker" mode, on the
 * team's own computer or any server. It asks the website for work, sends
 * the results back, and the video is then ready for lessons.
 *
 * State is kept in the video's post meta _nba_job. Files:
 *   incoming/job-{id}/source.{ext}   the uploaded original (private)
 *   incoming/job-{id}/out/…          the finished folder while it arrives
 *   files/transcripts/{id}.json      sentences, times and translations
 */
final class Jobs {
  public const META = '_nba_job';
  public const CHUNK = 8 * 1024 * 1024;

  /** Piece size for uploads: 8 MB, or less when the host allows less per request. */
  public static function chunk(): int {
    $limit = wp_convert_hr_to_bytes((string) ini_get('post_max_size'));
    $size = $limit > 0 ? min(self::CHUNK, $limit - 256 * 1024) : self::CHUNK;
    return max(512 * 1024, (int) $size);
  }
  public const VIDEO_TYPES = ['mp4', 'mov', 'm4v', 'mkv', 'webm', 'avi', '3gp'];
  /** A job the processing computer has not reported on for this long is offered again. */
  public const STALE = 45 * MINUTE_IN_SECONDS;

  public static function get(int $media_id): array {
    $job = get_post_meta($media_id, self::META, true);
    return is_array($job) ? $job : [];
  }

  private static function put(int $media_id, array $job): array {
    $job['updated'] = time();
    update_post_meta($media_id, self::META, $job);
    return $job;
  }

  public static function dir(int $media_id): string {
    return Storage::dir('incoming') . '/job-' . $media_id;
  }

  /** Folder name for the finished video: readable, unique, safe. */
  public static function entry(int $media_id): string {
    $slug = substr(sanitize_title(remove_accents(get_the_title($media_id))), 0, 50);
    $slug = trim(preg_replace('/[^a-z0-9-]+/', '-', $slug), '-') ?: 'video';
    return $slug . '-' . $media_id;
  }

  // ------------------------------------------------------------------ upload (Studio)

  /**
   * @param array{title?: string, name?: string, size?: int, lang?: string, voice?: bool, voice_name?: string} $args
   */
  public static function start_upload(array $args): int|\WP_Error {
    $name = sanitize_file_name((string) ($args['name'] ?? ''));
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $size = (int) ($args['size'] ?? 0);
    $audio = !empty($args['audio']) && in_array($ext, \NirogBhumi\Academy\Library\Library::AUDIO_TYPES, true);
    if (!in_array($ext, self::VIDEO_TYPES, true) && !$audio) {
      return new \WP_Error('nba_upload', __('Choose a video file (MP4, MOV, MKV, WebM).', 'nirog-academy'), ['status' => 400]);
    }
    $max = (int) apply_filters('nba_max_video_upload', 4 * 1024 * 1024 * 1024);
    if ($size < 1 || $size > $max) {
      return new \WP_Error('nba_upload', sprintf(
        /* translators: %s: size like 4 GB */
        __('Videos up to %s can be uploaded.', 'nirog-academy'),
        size_format($max)
      ), ['status' => 400]);
    }
    Storage::ensure_directories();
    $title = sanitize_text_field((string) ($args['title'] ?? '')) ?: \NirogBhumi\Academy\Library\Library::title_from($name);
    $id = wp_insert_post(['post_type' => PostTypes::MEDIA, 'post_status' => 'publish', 'post_title' => $title], true);
    if (is_wp_error($id)) {
      return $id;
    }
    update_post_meta($id, '_nba_provider', 'upload');
    wp_mkdir_p(self::dir($id));
    $file = self::dir($id) . '/source.' . $ext;
    file_put_contents($file, '');
    self::put($id, [
      'state' => 'uploading',
      'source' => 'job-' . $id . '/source.' . $ext,
      'source_name' => $name,
      'size' => $size,
      'received' => 0,
      'options' => self::options($args),
      'direct' => !nba()->settings->get('ai_processing') || $audio,
      'duration' => max(0, (int) ($args['duration'] ?? 0)),
      'width' => max(0, (int) ($args['width'] ?? 0)),
      'height' => max(0, (int) ($args['height'] ?? 0)),
      'by' => get_current_user_id(),
      'created' => time(),
      'log' => [],
    ]);
    return (int) $id;
  }

  public static function options(array $args, array $old = []): array {
    $voices = ['hf_alpha', 'hf_beta', 'hm_omega', 'hm_psi', 'af_heart', 'am_michael'];
    return [
      'lang' => in_array($args['lang'] ?? ($old['lang'] ?? 'auto'), ['auto', 'en', 'hi'], true) ? ($args['lang'] ?? ($old['lang'] ?? 'auto')) : 'auto',
      'voice' => isset($args['voice']) ? (bool) $args['voice'] : (bool) ($old['voice'] ?? true),
      'voice_name' => in_array($args['voice_name'] ?? '', $voices, true) ? $args['voice_name'] : ($old['voice_name'] ?? ''),
    ];
  }

  /** Append one piece of the file. Pieces must arrive in order. */
  public static function append(int $media_id, int $offset, string $bytes): array|\WP_Error {
    $job = self::get($media_id);
    if (($job['state'] ?? '') !== 'uploading') {
      return new \WP_Error('nba_upload', __('This upload is already finished.', 'nirog-academy'), ['status' => 409]);
    }
    if ($offset !== (int) $job['received']) {
      // The browser lost track (for example after a dropped connection): tell it where to continue.
      return ['received' => (int) $job['received']];
    }
    if (strlen($bytes) > self::CHUNK || $offset + strlen($bytes) > (int) $job['size']) {
      return new \WP_Error('nba_upload', 'Bad piece', ['status' => 400]);
    }
    $path = Storage::dir('incoming') . '/' . $job['source'];
    $fh = fopen($path, 'c');
    if (!$fh) {
      return new \WP_Error('nba_upload', __('Could not save the file on the server.', 'nirog-academy'), ['status' => 500]);
    }
    fseek($fh, $offset);
    $written = fwrite($fh, $bytes);
    fclose($fh);
    if ($written !== strlen($bytes)) {
      return new \WP_Error('nba_upload', __('The server is out of space or cannot write the file.', 'nirog-academy'), ['status' => 507]);
    }
    $job['received'] = $offset + $written;
    self::put($media_id, $job);
    return ['received' => $job['received']];
  }

  public static function finish_upload(int $media_id): array|\WP_Error {
    $job = self::get($media_id);
    clearstatcache();
    $path = Storage::dir('incoming') . '/' . ($job['source'] ?? '');
    if (($job['state'] ?? '') !== 'uploading' || !is_file($path) || filesize($path) !== (int) $job['size']) {
      return new \WP_Error('nba_upload', __('The upload is not complete yet.', 'nirog-academy'), ['status' => 409]);
    }
    $job['log'][] = [time(), 'uploaded'];
    if (!empty($job['direct'])) {
      return self::make_direct($media_id, $job);
    }
    $job['state'] = 'waiting';
    return self::put($media_id, $job);
  }

  /**
   * A video already on the server (for example from an unpacked ZIP) goes
   * the same way as an upload: played directly, or queued for processing.
   */
  public static function from_file(string $path, string $name, string $title): int|\WP_Error {
    $size = (int) filesize($path);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $id = self::start_upload(['name' => $name, 'size' => max(1, $size), 'title' => $title, 'audio' => true]);
    if (is_wp_error($id)) {
      return $id;
    }
    $job = self::get($id);
    $target = Storage::dir('incoming') . '/' . $job['source'];
    if (!@rename($path, $target)) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
      wp_delete_post($id, true);
      return new \WP_Error('nba_upload', 'Could not move the file', ['status' => 500]);
    }
    $job['received'] = $size;
    $job['size'] = $size;
    if (in_array($ext, \NirogBhumi\Academy\Library\Library::AUDIO_TYPES, true)) {
      $job['direct'] = true;
    }
    self::put($id, $job);
    $done = self::finish_upload($id);
    return is_wp_error($done) ? $done : $id;
  }

  /**
   * Without a processing computer the video plays as it was uploaded: a
   * private file, streamed only to participants who may watch the lesson.
   */
  private static function make_direct(int $media_id, array $job): array|\WP_Error {
    $from = Storage::dir('incoming') . '/' . $job['source'];
    $ext = strtolower(pathinfo($from, PATHINFO_EXTENSION));
    $relative = 'videos/' . $media_id . '.' . $ext;
    $to = Storage::dir('files') . '/' . $relative;
    wp_mkdir_p(dirname($to));
    if (!@rename($from, $to)) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
      return new \WP_Error('nba_upload', __('Could not move the video into place.', 'nirog-academy'), ['status' => 500]);
    }
    Importer::remove_dir(self::dir($media_id));
    update_post_meta($media_id, '_nba_provider', 'file');
    update_post_meta($media_id, '_nba_file', $relative);
    if (!empty($job['duration'])) {
      update_post_meta($media_id, '_nba_duration_sec', (int) $job['duration']);
    }
    if (!empty($job['width']) && !empty($job['height'])) {
      update_post_meta($media_id, '_nba_aspect', round($job['width'] / $job['height'], 4));
    }
    $job['state'] = 'ready';
    $job['source'] = '';
    $job['ready_at'] = time();
    return self::put($media_id, $job);
  }

  /** A file the reviewer can watch in the Studio: the original, or the private video itself. */
  public static function preview_path(int $media_id): ?string {
    $path = self::source_path($media_id);
    if ($path) {
      return $path;
    }
    if ((string) get_post_meta($media_id, '_nba_provider', true) === 'file') {
      $file = Storage::resolve('files', (string) get_post_meta($media_id, '_nba_file', true));
      return $file && is_file($file) ? $file : null;
    }
    return null;
  }

  // ------------------------------------------------------------------ the processing computer

  /** The next piece of work, marked as taken. */
  public static function next(): ?array {
    $ids = get_posts([
      'post_type' => PostTypes::MEDIA,
      'post_status' => 'any',
      'numberposts' => 50,
      'fields' => 'ids',
      'orderby' => 'date',
      'order' => 'ASC',
      'meta_key' => '_nba_provider',
      'meta_value' => 'upload',
    ]);
    // Also videos already in use whose voice or captions are being remade.
    $ids = array_merge($ids, get_posts([
      'post_type' => PostTypes::MEDIA, 'post_status' => 'any', 'numberposts' => 50, 'fields' => 'ids',
      'meta_query' => [['key' => self::META, 'value' => '"approved"', 'compare' => 'LIKE']],
    ]));
    foreach (array_unique($ids) as $id) {
      $id = (int) $id;
      $job = self::get($id);
      $state = $job['state'] ?? '';
      $stale = in_array($state, ['transcribing', 'building'], true) && time() - (int) ($job['updated'] ?? 0) > self::STALE;
      if ($state === 'waiting' || ($stale && $state === 'transcribing')) {
        $job['state'] = 'transcribing';
        $kind = 'prepare';
      } elseif ($state === 'approved' || ($stale && $state === 'building')) {
        $job['state'] = 'building';
        $kind = 'build';
      } else {
        continue;
      }
      $job['progress'] = ['pct' => 0, 'message' => ''];
      $job['log'][] = [time(), $kind . ' started'];
      self::put($id, $job);
      return self::payload($id, $kind);
    }
    return null;
  }

  public static function payload(int $id, string $kind): array {
    $job = self::get($id);
    $out = [
      'id' => $id,
      'kind' => $kind,
      'title' => get_the_title($id),
      'entry' => self::entry($id),
      'options' => $job['options'] ?? self::options([]),
      'source' => ['name' => $job['source_name'] ?? '', 'size' => (int) ($job['size'] ?? 0), 'ext' => pathinfo((string) ($job['source'] ?? ''), PATHINFO_EXTENSION)],
      'glossary' => self::glossary(),
    ];
    if ($kind === 'build') {
      $out['transcript'] = self::transcript($id);
    }
    return $out;
  }

  public static function source_path(int $media_id): ?string {
    $job = self::get($media_id);
    $path = isset($job['source']) ? Storage::resolve('incoming', (string) $job['source']) : null;
    return $path && is_file($path) ? $path : null;
  }

  public static function progress(int $media_id, int $pct, string $message): void {
    $job = self::get($media_id);
    if (!in_array($job['state'] ?? '', ['transcribing', 'building'], true)) {
      return;
    }
    $job['progress'] = ['pct' => max(0, min(100, $pct)), 'message' => mb_substr(sanitize_text_field($message), 0, 200)];
    self::put($media_id, $job);
  }

  public static function fail(int $media_id, string $message): void {
    $job = self::get($media_id);
    $job['failed_from'] = $job['state'] ?? '';
    $job['state'] = 'failed';
    $job['error'] = mb_substr(sanitize_textarea_field($message), 0, 2000);
    $job['log'][] = [time(), 'failed'];
    self::put($media_id, $job);
  }

  /** Try a failed step again. */
  public static function retry(int $media_id): array|\WP_Error {
    $job = self::get($media_id);
    if (($job['state'] ?? '') !== 'failed') {
      return new \WP_Error('nba_job', 'Not failed', ['status' => 409]);
    }
    $job['state'] = ($job['failed_from'] ?? '') === 'building' ? 'approved' : 'waiting';
    unset($job['error']);
    return self::put($media_id, $job);
  }

  /** The processing computer listened and translated: wait for a person. */
  public static function submit_transcript(int $media_id, array $data): array|\WP_Error {
    $job = self::get($media_id);
    if (($job['state'] ?? '') !== 'transcribing') {
      return new \WP_Error('nba_job', 'Not expecting a transcript', ['status' => 409]);
    }
    $clean = self::clean_transcript($data);
    if (!$clean['segments']) {
      return new \WP_Error('nba_job', 'Empty transcript', ['status' => 400]);
    }
    self::save_transcript($media_id, $clean);
    if (!empty($data['duration'])) {
      update_post_meta($media_id, '_nba_duration_sec', (int) round((float) $data['duration']));
    }
    if (!empty($data['width']) && !empty($data['height'])) {
      update_post_meta($media_id, '_nba_aspect', round((int) $data['width'] / max(1, (int) $data['height']), 4));
    }
    $job['state'] = 'review';
    $job['progress'] = ['pct' => 100, 'message' => ''];
    $job['log'][] = [time(), 'transcript ready'];
    $job = self::put($media_id, $job);
    /** Transcript and translation are ready for a person to check. */
    do_action('nba_job_review', $media_id);
    return $job;
  }

  /** One piece of one finished file. */
  public static function put_file(int $media_id, string $relative, int $offset, string $bytes): array|\WP_Error {
    $job = self::get($media_id);
    if (($job['state'] ?? '') !== 'building') {
      return new \WP_Error('nba_job', 'Not building', ['status' => 409]);
    }
    if (!preg_match('~^(?:[A-Za-z0-9_-]+/){0,2}[A-Za-z0-9_.-]+\.(m3u8|ts|m4s|vtt|key|jpg|txt)$~', $relative) || str_contains($relative, '..')) {
      return new \WP_Error('nba_job', 'Bad file name', ['status' => 400]);
    }
    $path = self::dir($media_id) . '/out/' . $relative;
    wp_mkdir_p(dirname($path));
    if ($offset === 0) {
      file_put_contents($path, '');
    }
    clearstatcache();
    if (!is_file($path) || filesize($path) !== $offset) {
      return ['received' => is_file($path) ? (int) filesize($path) : 0];
    }
    if (file_put_contents($path, $bytes, FILE_APPEND) !== strlen($bytes)) {
      return new \WP_Error('nba_job', 'Out of space', ['status' => 507]);
    }
    return ['received' => $offset + strlen($bytes)];
  }

  /** Every file has arrived: put the video in place. */
  public static function done(int $media_id): array|\WP_Error {
    $job = self::get($media_id);
    if (($job['state'] ?? '') !== 'building') {
      return new \WP_Error('nba_job', 'Not building', ['status' => 409]);
    }
    $out = self::dir($media_id) . '/out';
    $attached = Importer::attach_folder($media_id, $out, self::entry($media_id));
    if (is_wp_error($attached)) {
      self::fail($media_id, $attached->get_error_message());
      return $attached;
    }
    // Captions the processing computer did not send are written from the checked text.
    $folder = (string) get_post_meta($media_id, '_nba_path', true);
    $transcript = self::transcript($media_id);
    foreach (self::languages($transcript) as $lang) {
      $vtt = Storage::dir('media') . '/' . $folder . '/subs/' . $lang . '.vtt';
      if (!is_file($vtt)) {
        wp_mkdir_p(dirname($vtt));
        file_put_contents($vtt, self::vtt($transcript, $lang));
      }
    }
    Tracks::scan_folder($media_id, $folder);
    $job['state'] = 'ready';
    $job['ready_at'] = time();
    $job['progress'] = ['pct' => 100, 'message' => ''];
    $job['log'][] = [time(), 'ready'];
    if (!nba()->settings->get('keep_originals')) {
      self::delete_source($media_id, $job);
    }
    return self::put($media_id, $job);
  }

  public static function delete_source(int $media_id, ?array &$job = null): void {
    $own = $job === null;
    $job ??= self::get($media_id);
    $path = self::source_path($media_id);
    if ($path) {
      wp_delete_file($path);
    }
    $job['source_deleted'] = true;
    if ($own) {
      self::put($media_id, $job);
    }
  }

  /** Remove the work folder (when the video entry is deleted). */
  public static function forget(int $media_id): void {
    Importer::remove_dir(self::dir($media_id));
    $t = Storage::resolve('files', 'transcripts/' . $media_id . '.json');
    if ($t) {
      wp_delete_file($t);
    }
  }

  // ------------------------------------------------------------------ review (Studio)

  public static function transcript(int $media_id): array {
    $path = Storage::resolve('files', 'transcripts/' . $media_id . '.json');
    $data = $path ? json_decode((string) file_get_contents($path), true) : null;
    return is_array($data) ? $data : ['source_lang' => '', 'targets' => [], 'segments' => []];
  }

  private static function save_transcript(int $media_id, array $data): void {
    Storage::ensure_directories();
    wp_mkdir_p(Storage::dir('files') . '/transcripts');
    file_put_contents(Storage::dir('files') . '/transcripts/' . $media_id . '.json', wp_json_encode($data, JSON_UNESCAPED_UNICODE));
  }

  public static function clean_transcript(array $data): array {
    $src = Tracks::valid_lang((string) ($data['source_lang'] ?? '')) ? $data['source_lang'] : 'en';
    $targets = array_values(array_filter(array_map('strval', (array) ($data['targets'] ?? [])), static fn($l) => Tracks::valid_lang($l) && $l !== $src));
    $segments = [];
    foreach (array_slice((array) ($data['segments'] ?? []), 0, 5000) as $s) {
      if (!is_array($s)) {
        continue;
      }
      $text = [];
      foreach (array_merge([$src], $targets) as $lang) {
        $text[$lang] = trim(sanitize_textarea_field(mb_substr((string) ($s['text'][$lang] ?? ''), 0, 2000)));
      }
      if (implode('', $text) === '') {
        continue;
      }
      $words = [];
      foreach (array_slice((array) ($s['words'] ?? []), 0, 400) as $w) {
        if (is_array($w) && count($w) === 3) {
          $words[] = [round((float) $w[0], 2), round((float) $w[1], 2), mb_substr(wp_strip_all_tags((string) $w[2]), 0, 60)];
        }
      }
      $segments[] = [
        'start' => round(max(0, (float) ($s['start'] ?? 0)), 2),
        'end' => round(max(0, (float) ($s['end'] ?? 0)), 2),
        'src' => isset($s['src']) ? trim(sanitize_textarea_field((string) $s['src'])) : $text[$src],
        'text' => $text,
        'flag' => mb_substr(sanitize_text_field((string) ($s['flag'] ?? '')), 0, 300),
        'words' => $words,
      ];
    }
    usort($segments, static fn($a, $b) => $a['start'] <=> $b['start']);
    return ['source_lang' => $src, 'targets' => $targets, 'segments' => $segments];
  }

  /**
   * A person corrected lines. Only the text changes; times stay as heard.
   *
   * @param array<int, array<string, string>> $edits index => [lang => text]
   */
  public static function edit_transcript(int $media_id, array $edits): array|\WP_Error {
    $t = self::transcript($media_id);
    if (!$t['segments']) {
      return new \WP_Error('nba_job', __('There is no transcript for this video yet.', 'nirog-academy'), ['status' => 404]);
    }
    $langs = self::languages($t);
    foreach ($edits as $i => $by_lang) {
      if (!isset($t['segments'][(int) $i]) || !is_array($by_lang)) {
        continue;
      }
      foreach ($by_lang as $lang => $text) {
        if (in_array($lang, $langs, true)) {
          $t['segments'][(int) $i]['text'][$lang] = trim(sanitize_textarea_field(mb_substr((string) $text, 0, 2000)));
          if ($lang !== $t['source_lang'] || $text !== '') {
            $t['segments'][(int) $i]['flag'] = '';
          }
        }
      }
    }
    self::save_transcript($media_id, $t);
    if ((self::get($media_id)['state'] ?? 'ready') !== 'review') {
      self::publish_captions($media_id, $t);
    }
    return $t;
  }

  /**
   * The subtitle editor saves every line at once (text and times, lines
   * added or removed). Captions change for participants straight away,
   * except while a processing computer's translation waits for approval.
   */
  public static function save_full(int $media_id, array $data): array {
    $t = self::clean_transcript($data);
    self::save_transcript($media_id, $t);
    if ((self::get($media_id)['state'] ?? 'ready') !== 'review') {
      self::publish_captions($media_id, $t);
    }
    return $t;
  }

  /** Write the English and Hindi caption files from the lines. */
  public static function publish_captions(int $media_id, array $t): void {
    $folder = (string) get_post_meta($media_id, '_nba_path', true);
    $dir = $folder !== '' && (string) get_post_meta($media_id, '_nba_provider', true) === 'hls' ? Storage::resolve('media', $folder) : null;
    foreach (self::languages($t) as $lang) {
      $has = (bool) array_filter($t['segments'], static fn($s) => trim((string) ($s['text'][$lang] ?? '')) !== '');
      if (!$has) {
        Tracks::remove($media_id, $lang);
        if ($dir && is_file($dir . '/subs/' . $lang . '.vtt')) {
          wp_delete_file($dir . '/subs/' . $lang . '.vtt');
        }
        continue;
      }
      if ($dir) {
        wp_mkdir_p($dir . '/subs');
        file_put_contents($dir . '/subs/' . $lang . '.vtt', self::vtt($t, $lang));
      } else {
        Tracks::put($media_id, $lang, self::vtt($t, $lang));
      }
    }
    if ($dir) {
      delete_post_meta($media_id, Tracks::META);
      Tracks::scan_folder($media_id, $folder);
    }
  }

  /**
   * The lines for the editor. A video that only has caption files (uploaded
   * earlier, or from a protected folder) starts from those files.
   */
  public static function lines(int $media_id): array {
    $t = self::transcript($media_id);
    if ($t['segments']) {
      return $t;
    }
    $tracks = Tracks::all($media_id);
    $langs = array_column($tracks, 'lang');
    $src = in_array('en', $langs, true) || !$langs ? 'en' : $langs[0];
    $t = ['source_lang' => $src, 'targets' => [$src === 'hi' ? 'en' : 'hi'], 'segments' => []];
    foreach ($tracks as $tr) {
      $t = self::merge_cues($t, $tr['lang'], Tracks::cues((string) file_get_contents($tr['path'])));
    }
    return $t;
  }

  /**
   * Put a caption file's lines into one language column. Lines are matched
   * by time to the lines already there; extra lines become new lines.
   *
   * @param array<int, array{0: float, 1: float, 2: string}> $cues
   */
  public static function merge_cues(array $t, string $lang, array $cues): array {
    if (!in_array($lang, self::languages($t), true)) {
      $t['targets'][] = $lang;
    }
    $segs = $t['segments'];
    if (!$segs) {
      foreach ($cues as [$a, $b, $x]) {
        $segs[] = ['start' => round($a, 2), 'end' => round($b, 2), 'src' => '', 'text' => [$lang => $x], 'flag' => '', 'words' => []];
      }
    } else {
      foreach ($segs as &$s) {
        $s['text'][$lang] = '';
      }
      unset($s);
      $count = array_fill(0, count($segs), 0);
      foreach ($cues as [$a, $b, $x]) {
        $best = -1;
        $best_overlap = 0.0;
        foreach ($segs as $i => $s) {
          $overlap = min($b, (float) $s['end']) - max($a, (float) $s['start']);
          if ($overlap > $best_overlap) {
            $best_overlap = $overlap;
            $best = $i;
          }
        }
        if ($best === -1) {
          $segs[] = ['start' => round($a, 2), 'end' => round($b, 2), 'src' => '', 'text' => [$lang => $x], 'flag' => '', 'words' => []];
        } else {
          $segs[$best]['text'][$lang] = trim($segs[$best]['text'][$lang] . ' ' . $x);
          $count[$best] = ($count[$best] ?? 0) + 1;
        }
      }
      // Files with other timings cannot be matched line for line: say where to look.
      $name = Tracks::label($lang);
      foreach ($count as $i => $n) {
        if (!isset($segs[$i])) {
          continue;
        }
        if ($n === 0) {
          $segs[$i]['flag'] = sprintf('no %s line matched this time — write it or move it here', $name);
        } elseif ($n > 1) {
          $segs[$i]['flag'] = sprintf('%d %s lines were joined here — check the split', $n, $name);
        }
      }
      usort($segs, static fn($p, $q) => $p['start'] <=> $q['start']);
    }
    $t['segments'] = $segs;
    return $t;
  }

  /** The translation is checked: make the voice and the protected video. */
  public static function approve(int $media_id, array $options): array|\WP_Error {
    $job = self::get($media_id);
    if (!in_array($job['state'] ?? '', ['review', 'ready', 'failed'], true)) {
      return new \WP_Error('nba_job', __('This video is still being processed.', 'nirog-academy'), ['status' => 409]);
    }
    if (!self::source_path($media_id)) {
      return new \WP_Error('nba_job', __('The original video file is no longer on the website. Upload it again to remake this video.', 'nirog-academy'), ['status' => 409]);
    }
    $job['options'] = self::options($options, $job['options'] ?? []);
    $job['state'] = 'approved';
    $job['approved_by'] = get_current_user_id();
    $job['log'][] = [time(), 'approved'];
    unset($job['error']);
    return self::put($media_id, $job);
  }

  public static function languages(array $t): array {
    return array_values(array_filter(array_merge([(string) $t['source_lang']], (array) $t['targets'])));
  }

  /** Captions for one language from the checked sentences. */
  public static function vtt(array $t, string $lang): string {
    $lines = ['WEBVTT', ''];
    foreach ($t['segments'] as $s) {
      $text = trim((string) ($s['text'][$lang] ?? ''));
      if ($text === '') {
        continue;
      }
      foreach (self::split($text, (float) $s['start'], max((float) $s['end'], (float) $s['start'] + 0.5)) as [$a, $b, $part]) {
        $lines[] = self::stamp($a) . ' --> ' . self::stamp($b);
        $lines[] = str_replace('-->', '→', $part);
        $lines[] = '';
      }
    }
    return implode("\n", $lines);
  }

  /** A sentence in caption-sized pieces of about equal length. */
  private static function split(string $text, float $start, float $end, int $max = 84): array {
    $len = mb_strlen($text);
    $n = max(1, (int) ceil($len / $max));
    $target = $len / $n;
    $parts = [];
    $cur = '';
    foreach (preg_split('/\s+/u', $text) as $w) {
      if ($cur !== '' && count($parts) < $n - 1 && mb_strlen($cur) + 1 + mb_strlen($w) / 2 > $target) {
        $parts[] = $cur;
        $cur = $w;
      } else {
        $cur = trim($cur . ' ' . $w);
      }
    }
    if ($cur !== '') {
      $parts[] = $cur;
    }
    $total = array_sum(array_map('mb_strlen', $parts)) ?: 1;
    $out = [];
    $t = $start;
    foreach ($parts as $p) {
      $d = ($end - $start) * mb_strlen($p) / $total;
      $out[] = [$t, $t + $d, $p];
      $t += $d;
    }
    return $out;
  }

  private static function stamp(float $t): string {
    $h = (int) floor($t / 3600);
    $m = (int) floor(fmod($t, 3600) / 60);
    return sprintf('%02d:%02d:%06.3f', $h, $m, fmod($t, 60));
  }

  // ------------------------------------------------------------------ key words and the computer

  /** Key words the translation must get right (English,Hindi|other spelling). */
  public static function glossary(): string {
    $saved = (string) get_option('nba_glossary', '');
    if ($saved !== '') {
      return $saved;
    }
    $file = NBA_DIR . 'tools/ai-lesson/glossary.csv';
    return is_readable($file) ? (string) file_get_contents($file) : '';
  }

  /** @return array{connected: bool, online: bool, last_seen: int, name: string, version: string} */
  public static function worker_status(): array {
    $w = (array) get_option('nba_worker', []);
    $seen = (int) ($w['last_seen'] ?? 0);
    return [
      'connected' => !empty($w['hash']),
      'online' => $seen > time() - 120,
      'last_seen' => $seen,
      'name' => (string) ($w['name'] ?? ''),
      'version' => (string) ($w['version'] ?? ''),
    ];
  }

  /** A new key for the processing computer. Shown once; only its hash is kept. */
  public static function new_worker_key(): string {
    $key = 'nbw_' . wp_generate_password(40, false, false);
    update_option('nba_worker', ['hash' => hash('sha256', $key), 'created' => time(), 'last_seen' => 0], false);
    return $key;
  }

  public static function check_worker_key(string $key): bool {
    $w = (array) get_option('nba_worker', []);
    if (empty($w['hash']) || $key === '' || !hash_equals((string) $w['hash'], hash('sha256', $key))) {
      return false;
    }
    if (time() - (int) ($w['last_seen'] ?? 0) > 20) {
      $w['last_seen'] = time();
      update_option('nba_worker', $w, false);
    }
    return true;
  }

  public static function worker_hello(string $name, string $version): void {
    $w = (array) get_option('nba_worker', []);
    $w['name'] = mb_substr(sanitize_text_field($name), 0, 80);
    $w['version'] = mb_substr(sanitize_text_field($version), 0, 20);
    $w['last_seen'] = time();
    update_option('nba_worker', $w, false);
  }

  /** For the Studio list. */
  public static function summary(int $media_id): ?array {
    $job = self::get($media_id);
    if (!$job) {
      return null;
    }
    $t = in_array($job['state'], ['review', 'approved', 'building', 'ready', 'failed'], true) ? self::transcript($media_id) : null;
    return [
      'state' => $job['state'],
      'pct' => $job['state'] === 'uploading' ? (int) round(100 * (int) $job['received'] / max(1, (int) $job['size'])) : (int) ($job['progress']['pct'] ?? 0),
      'message' => (string) ($job['progress']['message'] ?? ''),
      'error' => (string) ($job['error'] ?? ''),
      'options' => $job['options'] ?? [],
      'received' => (int) ($job['received'] ?? 0),
      'size' => (int) ($job['size'] ?? 0),
      'source_name' => (string) ($job['source_name'] ?? ''),
      'has_source' => (bool) self::source_path($media_id),
      'lines' => $t ? count($t['segments']) : 0,
      'flags' => $t ? count(array_filter($t['segments'], static fn($s) => ($s['flag'] ?? '') !== '')) : 0,
      'languages' => $t ? self::languages($t) : [],
    ];
  }
}
