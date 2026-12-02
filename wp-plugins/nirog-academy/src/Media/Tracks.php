<?php
namespace NirogBhumi\Academy\Media;

use NirogBhumi\Academy\Support\Storage;

defined('ABSPATH') || exit;

/**
 * Captions and transcripts for a video, one WebVTT file per language.
 *
 * Protected videos: put en.vtt, hi.vtt … next to master.m3u8 (or in a subs/
 * folder) before uploading; "Find newly uploaded videos" picks them up.
 * Any video, YouTube included: upload a .vtt or .srt file in the Studio.
 *
 * The files stay private. Participants receive them through a signed link
 * that passes the same access check as the video.
 *
 * Stored as post meta on the video: a list of
 * ['lang' => 'hi', 'area' => 'media'|'files', 'file' => relative path].
 */
final class Tracks {
  public const META = '_nba_tracks';
  public const MAX_BYTES = 2 * 1024 * 1024;

  /** Languages we show labels for. Others still work, labelled by code. */
  public static function names(): array {
    return [
      'en' => 'English',
      'hi' => 'हिन्दी',
      'mr' => 'मराठी',
      'gu' => 'ગુજરાતી',
      'pa' => 'ਪੰਜਾਬੀ',
      'bn' => 'বাংলা',
      'ta' => 'தமிழ்',
      'te' => 'తెలుగు',
      'kn' => 'ಕನ್ನಡ',
      'ml' => 'മലയാളം',
      'ur' => 'اردو',
    ];
  }

  public static function label(string $lang): string {
    return self::names()[$lang] ?? strtoupper($lang);
  }

  /**
   * @return array<int, array{lang: string, label: string, path: string}>
   */
  public static function all(int $media_id): array {
    $out = [];
    foreach ((array) get_post_meta($media_id, self::META, true) as $t) {
      if (!is_array($t) || !self::valid_lang((string) ($t['lang'] ?? ''))) {
        continue;
      }
      $path = Storage::resolve(($t['area'] ?? '') === 'media' ? 'media' : 'files', (string) ($t['file'] ?? ''));
      if ($path && is_file($path)) {
        $out[$t['lang']] = ['lang' => $t['lang'], 'label' => self::label($t['lang']), 'path' => $path];
      }
    }
    // English first, then Hindi, then the rest: the order of the menu.
    uksort($out, static fn($a, $b) => (self::rank($a) <=> self::rank($b)) ?: strcmp($a, $b));
    return array_values($out);
  }

  public static function path(int $media_id, string $lang): ?string {
    foreach (self::all($media_id) as $t) {
      if ($t['lang'] === $lang) {
        return $t['path'];
      }
    }
    return null;
  }

  /**
   * Importer: register the .vtt files found in an uploaded HLS folder.
   * Names like en.vtt, hi.vtt, captions-hi.vtt or lesson.hi.vtt work.
   */
  public static function scan_folder(int $media_id, string $folder): int {
    $dir = Storage::resolve('media', $folder);
    if (!$dir || !is_dir($dir)) {
      return 0;
    }
    $found = [];
    foreach (array_merge(glob($dir . '/*.vtt') ?: [], glob($dir . '/subs/*.vtt') ?: []) as $file) {
      $lang = self::lang_from_name(basename($file));
      if ($lang === '' || filesize($file) > self::MAX_BYTES) {
        continue;
      }
      $found[$lang] = ['lang' => $lang, 'area' => 'media', 'file' => $folder . '/' . ltrim(substr($file, strlen($dir)), '/')];
    }
    if (!$found) {
      return 0;
    }
    $keep = array_filter((array) get_post_meta($media_id, self::META, true), static fn($t) => is_array($t) && !isset($found[$t['lang'] ?? '']));
    update_post_meta($media_id, self::META, array_values(array_merge($keep, $found)));
    return count($found);
  }

  /**
   * Studio: store an uploaded .vtt or .srt file for one language.
   *
   * @param array{name?: string, tmp_name?: string, size?: int, error?: int} $file
   */
  public static function save_upload(int $media_id, string $lang, array $file): true|\WP_Error {
    if (!self::valid_lang($lang)) {
      return new \WP_Error('nba_track', __('Choose a language.', 'nirog-academy'), ['status' => 400]);
    }
    if (!empty($file['error']) || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
      return new \WP_Error('nba_track', __('The file did not upload. Please try again.', 'nirog-academy'), ['status' => 400]);
    }
    if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
      return new \WP_Error('nba_track', __('That file is too large for captions.', 'nirog-academy'), ['status' => 400]);
    }
    $vtt = self::to_vtt((string) file_get_contents($file['tmp_name']));
    if ($vtt === '') {
      return new \WP_Error('nba_track', __('This does not look like a caption file (.vtt or .srt).', 'nirog-academy'), ['status' => 400]);
    }
    Storage::ensure_directories();
    $relative = 'tracks/' . $media_id . '/' . $lang . '.vtt';
    $target = Storage::dir('files') . '/' . $relative;
    wp_mkdir_p(dirname($target));
    if (file_put_contents($target, $vtt) === false) {
      return new \WP_Error('nba_track', __('Could not save the file.', 'nirog-academy'), ['status' => 500]);
    }
    $keep = array_filter((array) get_post_meta($media_id, self::META, true), static fn($t) => is_array($t) && ($t['lang'] ?? '') !== $lang);
    $keep[] = ['lang' => $lang, 'area' => 'files', 'file' => $relative];
    update_post_meta($media_id, self::META, array_values($keep));
    return true;
  }

  /** Store captions for one language (written in the Studio). */
  public static function put(int $media_id, string $lang, string $vtt): void {
    Storage::ensure_directories();
    $relative = 'tracks/' . $media_id . '/' . $lang . '.vtt';
    $target = Storage::dir('files') . '/' . $relative;
    wp_mkdir_p(dirname($target));
    file_put_contents($target, $vtt);
    $keep = array_filter((array) get_post_meta($media_id, self::META, true), static fn($t) => is_array($t) && ($t['lang'] ?? '') !== $lang);
    $keep[] = ['lang' => $lang, 'area' => 'files', 'file' => $relative];
    update_post_meta($media_id, self::META, array_values($keep));
  }

  /**
   * Cues of a caption file.
   *
   * @return array<int, array{0: float, 1: float, 2: string}>
   */
  public static function cues(string $text): array {
    $vtt = self::to_vtt($text);
    $out = [];
    foreach (preg_split('/\n{2,}/', $vtt) as $block) {
      $lines = explode("\n", trim($block));
      if (count($lines) < 2 || !preg_match('/^(\S+)\s+-->\s+(\S+)/', $lines[0], $m)) {
        continue;
      }
      $out[] = [self::seconds($m[1]), self::seconds($m[2]), trim(implode(' ', array_slice($lines, 1)))];
    }
    return $out;
  }

  private static function seconds(string $t): float {
    $p = array_map('floatval', explode(':', $t));
    return count($p) === 3 ? $p[0] * 3600 + $p[1] * 60 + $p[2] : $p[0] * 60 + ($p[1] ?? 0);
  }

  public static function remove(int $media_id, string $lang): void {
    $keep = [];
    foreach ((array) get_post_meta($media_id, self::META, true) as $t) {
      if (!is_array($t)) {
        continue;
      }
      if (($t['lang'] ?? '') === $lang) {
        // Only files the Studio stored are deleted; uploaded HLS folders stay as they are.
        if (($t['area'] ?? '') === 'files') {
          $path = Storage::resolve('files', (string) $t['file']);
          if ($path) {
            wp_delete_file($path);
          }
        }
        continue;
      }
      $keep[] = $t;
    }
    update_post_meta($media_id, self::META, $keep);
  }

  /**
   * Spoken languages inside a protected video (HLS alternate audio).
   *
   * @return array<int, array{lang: string, label: string}>
   */
  public static function audio_languages(int $media_id): array {
    $folder = (string) get_post_meta($media_id, '_nba_path', true);
    $dir = $folder !== '' ? Storage::resolve('media', $folder) : null;
    if (!$dir || !is_file($dir . '/master.m3u8')) {
      return [];
    }
    $out = [];
    preg_match_all('/^#EXT-X-MEDIA:(.*TYPE=AUDIO.*)$/mi', (string) file_get_contents($dir . '/master.m3u8'), $m);
    foreach ($m[1] as $attrs) {
      $lang = preg_match('/LANGUAGE="([a-z]{2,3})/i', $attrs, $l) ? strtolower($l[1]) : '';
      if ($lang !== '') {
        $out[$lang] = ['lang' => $lang, 'label' => self::label($lang)];
      }
    }
    return count($out) > 1 ? array_values($out) : [];
  }

  /**
   * Width ÷ height of the largest rendition, from the master playlist.
   * Below 1 means an upright (phone) video.
   */
  public static function aspect_from_master(string $dir): float {
    $best = 0;
    $aspect = 0.0;
    if (preg_match_all('/RESOLUTION=(\d+)x(\d+)/', (string) @file_get_contents($dir . '/master.m3u8'), $m, PREG_SET_ORDER)) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
      foreach ($m as $r) {
        $w = (int) $r[1];
        $h = (int) $r[2];
        if ($h > 0 && $w * $h > $best) {
          $best = $w * $h;
          $aspect = round($w / $h, 4);
        }
      }
    }
    return $aspect;
  }

  /** SRT or VTT text → clean VTT, or '' if no cues were found. */
  public static function to_vtt(string $text): string {
    $text = str_replace(["\r\n", "\r"], "\n", preg_replace('/^\xEF\xBB\xBF/', '', $text));
    if (!preg_match('/\d{1,2}:\d{2}(?::\d{2})?[.,]\d{3}\s+-->\s+\d{1,2}:\d{2}(?::\d{2})?[.,]\d{3}/', $text)) {
      return '';
    }
    $out = ["WEBVTT", ''];
    foreach (preg_split('/\n{2,}/', trim($text)) as $block) {
      $lines = explode("\n", trim($block));
      $i = 0;
      while ($i < count($lines) && !str_contains($lines[$i], '-->')) {
        $i++;
      }
      if ($i >= count($lines)) {
        continue;
      }
      $timing = preg_replace('/(\d),(\d{3})/', '$1.$2', $lines[$i]);
      if (!preg_match('/^(\S+)\s+-->\s+(\S+)/', $timing, $tm)) {
        continue;
      }
      $cue = array_slice($lines, $i + 1);
      // Plain text only: participants' browsers never see markup from a file.
      $cue = array_filter(array_map(static fn($l) => trim(wp_strip_all_tags(html_entity_decode($l, ENT_QUOTES | ENT_HTML5, 'UTF-8'))), $cue), 'strlen');
      if (!$cue) {
        continue;
      }
      $out[] = self::stamp($tm[1]) . ' --> ' . self::stamp($tm[2]);
      foreach ($cue as $l) {
        $out[] = str_replace('-->', '→', $l);
      }
      $out[] = '';
    }
    return count($out) > 2 ? implode("\n", $out) : '';
  }

  private static function stamp(string $t): string {
    $parts = explode(':', $t);
    if (count($parts) === 2) {
      array_unshift($parts, '0');
    }
    return sprintf('%02d:%02d:%06.3f', (int) $parts[0], (int) $parts[1], (float) $parts[2]);
  }

  public static function valid_lang(string $lang): bool {
    return (bool) preg_match('/^[a-z]{2,3}$/', $lang);
  }

  private static function lang_from_name(string $name): string {
    $base = strtolower(preg_replace('/\.vtt$/i', '', $name));
    if (preg_match('/(?:^|[._-])([a-z]{2,3})$/', $base, $m) && self::valid_lang($m[1])) {
      return $m[1];
    }
    return '';
  }

  private static function rank(string $lang): int {
    return ['en' => 0, 'hi' => 1][$lang] ?? 2;
  }
}
