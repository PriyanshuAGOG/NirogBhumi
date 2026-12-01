<?php
namespace NirogBhumi\Academy\Media;

use NirogBhumi\Academy\Content\PostTypes;
use NirogBhumi\Academy\Support\Storage;

defined('ABSPATH') || exit;

/**
 * Registers HLS folders uploaded to wp-content/uploads/nirog-academy/media/.
 *
 * For each new folder that holds a master.m3u8:
 *   - moves the encryption key (enc.key) to the private keys/ folder,
 *   - removes ffmpeg's leftover .tmp files,
 *   - reads the total duration and the picture shape from the playlist,
 *   - registers caption files (en.vtt, hi.vtt …) found in the folder,
 *   - creates a Video Library entry.
 */
final class Importer {
  /**
   * @return array<int, array{folder: string, status: string, media_id?: int, message?: string}>
   */
  public static function run(): array {
    Storage::ensure_directories();
    $root = Storage::dir('media');
    $results = [];
    if (!is_dir($root)) {
      return $results;
    }
    $known = [];
    foreach (get_posts(['post_type' => PostTypes::MEDIA, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids']) as $id) {
      $path = (string) get_post_meta($id, '_nba_path', true);
      if ($path !== '') {
        $known[$path] = (int) $id;
      }
    }

    foreach (scandir($root) ?: [] as $entry) {
      if ($entry[0] === '.' || !is_dir($root . '/' . $entry)) {
        continue;
      }
      if (!preg_match('~^[A-Za-z0-9_-]+$~', $entry)) {
        $results[] = ['folder' => $entry, 'status' => 'skipped', 'message' => __('Folder names may only use letters, numbers, - and _.', 'nirog-academy')];
        continue;
      }
      $dir = $root . '/' . $entry;
      if (!is_file($dir . '/master.m3u8')) {
        $results[] = ['folder' => $entry, 'status' => 'skipped', 'message' => __('No master.m3u8 inside.', 'nirog-academy')];
        continue;
      }
      self::cleanup($dir);
      $key_relative = $entry . '.key';
      $key_target = Storage::dir('keys') . '/' . $key_relative;
      foreach (['enc.key', 'key.key', $entry . '.key'] as $candidate) {
        if (is_file($dir . '/' . $candidate)) {
          rename($dir . '/' . $candidate, $key_target);
          break;
        }
      }
      // Any other stray key files must not stay in the public media folder.
      foreach (glob($dir . '/*.key') ?: [] as $stray) {
        unlink($stray);
      }

      if (isset($known[$entry])) {
        if (is_file($key_target)) {
          update_post_meta($known[$entry], '_nba_key_file', $key_relative);
        }
        // Captions or a new audio language may have been added to the folder later.
        $tracks = Tracks::scan_folder($known[$entry], $entry);
        self::poster($known[$entry], $dir);
        update_post_meta($known[$entry], '_nba_aspect', Tracks::aspect_from_master($dir));
        $results[] = ['folder' => $entry, 'status' => 'exists', 'media_id' => $known[$entry]] + ($tracks ? ['message' => sprintf(
          /* translators: %d: number of caption files */
          _n('%d caption file found.', '%d caption files found.', $tracks, 'nirog-academy'),
          $tracks
        )] : []);
        continue;
      }
      if (!is_file($key_target)) {
        $results[] = ['folder' => $entry, 'status' => 'skipped', 'message' => __('No enc.key found. Was the video encoded with the encode-lesson script?', 'nirog-academy')];
        continue;
      }

      $media_id = wp_insert_post([
        'post_type' => PostTypes::MEDIA,
        'post_status' => 'publish',
        'post_title' => ucwords(str_replace(['-', '_'], ' ', $entry)),
      ]);
      if (is_wp_error($media_id)) {
        $results[] = ['folder' => $entry, 'status' => 'error', 'message' => $media_id->get_error_message()];
        continue;
      }
      self::register((int) $media_id, $entry, $key_relative);
      $results[] = ['folder' => $entry, 'status' => 'imported', 'media_id' => (int) $media_id];
    }
    return $results;
  }

  /** Make a media entry play the protected folder media/{$entry}. */
  private static function register(int $media_id, string $entry, string $key_relative): void {
    $dir = Storage::dir('media') . '/' . $entry;
    update_post_meta($media_id, '_nba_provider', 'hls');
    update_post_meta($media_id, '_nba_path', $entry);
    update_post_meta($media_id, '_nba_key_file', $key_relative);
    update_post_meta($media_id, '_nba_duration_sec', self::duration($dir));
    update_post_meta($media_id, '_nba_aspect', Tracks::aspect_from_master($dir));
    Tracks::scan_folder($media_id, $entry);
    self::poster($media_id, $dir);
  }

  /**
   * A finished folder from the processing computer: move it into the media
   * area as media/{$entry}, secure its key and attach it to the video entry
   * that was uploaded. An older folder of the same video is replaced.
   */
  public static function attach_folder(int $media_id, string $source_dir, string $entry): true|\WP_Error {
    Storage::ensure_directories();
    if (!preg_match('~^[a-z0-9_-]+$~', $entry) || !is_file($source_dir . '/master.m3u8') || !is_file($source_dir . '/enc.key')) {
      return new \WP_Error('nba_import', __('The processed video is incomplete (no master.m3u8 or key).', 'nirog-academy'));
    }
    $target = Storage::dir('media') . '/' . $entry;
    $old = (string) get_post_meta($media_id, '_nba_path', true);
    if (is_dir($target)) {
      self::remove_dir($target);
    }
    if (!@rename($source_dir, $target)) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
      return new \WP_Error('nba_import', __('Could not move the processed video into place.', 'nirog-academy'));
    }
    self::cleanup($target);
    $key_relative = $entry . '.key';
    rename($target . '/enc.key', Storage::dir('keys') . '/' . $key_relative);
    foreach (glob($target . '/*.key') ?: [] as $stray) {
      unlink($stray);
    }
    delete_post_meta($media_id, Tracks::META);
    if ($old !== '' && $old !== $entry && is_dir(Storage::dir('media') . '/' . $old)) {
      self::remove_dir(Storage::dir('media') . '/' . $old);
    }
    self::register($media_id, $entry, $key_relative);
    return true;
  }

  public static function remove_dir(string $dir): void {
    if (!is_dir($dir)) {
      return;
    }
    $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
      /** @var \SplFileInfo $f */
      $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($dir);
  }

  /**
   * poster.jpg in the folder (made by the encoding tools) becomes the
   * picture shown before the video plays, stored in the media library.
   */
  private static function poster(int $media_id, string $dir): void {
    $file = null;
    foreach (['poster.jpg', 'poster.jpeg', 'poster.webp', 'poster.png'] as $name) {
      if (is_file($dir . '/' . $name)) {
        $file = $dir . '/' . $name;
        break;
      }
    }
    if (!$file) {
      return;
    }
    if (!get_post_meta($media_id, YouTubeThumb::META, true)) {
      require_once ABSPATH . 'wp-admin/includes/file.php';
      require_once ABSPATH . 'wp-admin/includes/media.php';
      require_once ABSPATH . 'wp-admin/includes/image.php';
      $tmp = wp_tempnam(basename($file));
      copy($file, $tmp);
      $id = media_handle_sideload(['name' => sanitize_file_name(basename($dir) . '-' . basename($file)), 'tmp_name' => $tmp], $media_id, get_the_title($media_id));
      if (is_wp_error($id)) {
        wp_delete_file($tmp);
      } else {
        update_post_meta($media_id, YouTubeThumb::META, (int) $id);
      }
    }
    wp_delete_file($file);
  }

  private static function cleanup(string $dir): void {
    $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
      /** @var \SplFileInfo $file */
      if ($file->isFile() && (str_ends_with($file->getFilename(), '.tmp') || in_array($file->getExtension(), ['php', 'phtml', 'phar', 'mp4', 'mov'], true))) {
        unlink($file->getPathname());
      }
    }
  }

  /**
   * Total seconds of the first rendition playlist.
   */
  public static function duration(string $dir): int {
    $master = (string) file_get_contents($dir . '/master.m3u8');
    $child = null;
    foreach (preg_split('/\r?\n/', $master) as $line) {
      $line = trim($line);
      if ($line !== '' && $line[0] !== '#') {
        $child = $line;
        break;
      }
    }
    $playlist = $child && !str_contains($child, '..') && is_file($dir . '/' . $child) ? (string) file_get_contents($dir . '/' . $child) : $master;
    preg_match_all('/#EXTINF:([\d.]+)/', $playlist, $m);
    return (int) round(array_sum(array_map('floatval', $m[1] ?? [])));
  }
}
