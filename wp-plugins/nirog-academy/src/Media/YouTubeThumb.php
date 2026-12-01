<?php
namespace NirogBhumi\Academy\Media;

use NirogBhumi\Academy\Content\PostTypes;

defined('ABSPATH') || exit;

/**
 * A copy of each YouTube video's picture in the site's own media library.
 *
 * Lesson pages show the picture (with a play button) until someone presses
 * play. Served from the site itself, in WordPress's smaller sizes, it loads
 * faster than YouTube's image server and phones get a small file.
 */
final class YouTubeThumb {
  public const META = '_nba_thumb_id';

  /** Attachment ID of the stored picture, fetching it once if needed. */
  public static function ensure(int $media_id): int {
    $existing = (int) get_post_meta($media_id, self::META, true);
    if ($existing && get_post($existing)) {
      return $existing;
    }
    $yt = (string) get_post_meta($media_id, '_nba_youtube_id', true);
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $yt) || get_transient('nba_yt_thumb_fail_' . $media_id)) {
      return 0;
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    // Widescreen picture first; older videos may only have the smaller ones.
    foreach (['maxresdefault', 'sddefault', 'hqdefault'] as $name) {
      $tmp = download_url('https://i.ytimg.com/vi/' . $yt . '/' . $name . '.jpg', 8);
      if (is_wp_error($tmp)) {
        if ($tmp->get_error_code() === 'http_request_failed') {
          break; // YouTube cannot be reached right now: try again later.
        }
        continue;
      }
      $size = @getimagesize($tmp); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
      if (!$size || $size[0] < 400) { // YouTube's 120 px "no picture" placeholder.
        wp_delete_file($tmp);
        continue;
      }
      $id = media_handle_sideload(['name' => 'youtube-' . $yt . '.jpg', 'tmp_name' => $tmp], $media_id, get_the_title($media_id));
      if (is_wp_error($id)) {
        wp_delete_file($tmp);
        continue;
      }
      update_post_meta($media_id, self::META, (int) $id);
      return (int) $id;
    }
    set_transient('nba_yt_thumb_fail_' . $media_id, 1, 6 * HOUR_IN_SECONDS);
    return 0;
  }

  /** Background job: store pictures for YouTube videos that have none yet. */
  public static function fill_missing(int $limit = 5): void {
    $ids = get_posts([
      'post_type' => PostTypes::MEDIA,
      'post_status' => 'any',
      'numberposts' => $limit,
      'fields' => 'ids',
      'meta_query' => [
        ['key' => '_nba_provider', 'value' => 'youtube'],
        ['key' => self::META, 'compare' => 'NOT EXISTS'],
      ],
    ]);
    foreach ($ids as $id) {
      self::ensure((int) $id);
    }
  }
}
