<?php
namespace NirogBhumi\Academy\Support;

defined('ABSPATH') || exit;

/**
 * The hidden trace mark on videos and booklet pages.
 *
 * Each participant gets a short code (for example "NB-K7MRXA"). It is tiled
 * across the video at about 1% strength: too faint to notice while watching,
 * but a screenshot or a frame from a screen recording shows it again when the
 * contrast is boosted (Academy → Trace a recording). The code is looked up
 * here to find the participant.
 */
final class Trace {
  /** Letters and digits that cannot be mistaken for each other. */
  private const ALPHABET = 'ACDEFHJKLMNPRTUVWXY34679';
  private const META = 'nba_trace_code';

  /** Watermark setting: "trace" (hidden mark, default), "name" (visible name) or "off". */
  public static function mode(): string {
    $v = nba()->settings->get('watermark', 'trace');
    if ($v === 'name' || $v === 'off') {
      return $v;
    }
    return ($v === 0 || $v === '0') ? 'off' : 'trace';
  }

  public static function code(int $user_id): string {
    $code = (string) get_user_meta($user_id, self::META, true);
    if ($code !== '') {
      return $code;
    }
    do {
      $code = '';
      for ($i = 0; $i < 6; $i++) {
        $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
      }
    } while (self::owner($code));
    update_user_meta($user_id, self::META, $code);
    return $code;
  }

  /** The participant a code belongs to, or 0. Accepts "NB-K7MRXA", "k7mrxa", "K7M RXA". */
  public static function owner(string $code): int {
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    if (str_starts_with($code, 'NB') && strlen($code) === 8) {
      $code = substr($code, 2);
    }
    // Common misreadings of faint text.
    $code = strtr($code, ['0' => 'D', 'O' => 'D', '1' => 'L', 'I' => 'L', '5' => 'Y', '8' => 'R', 'B' => 'R', 'G' => 'C', 'S' => 'Y', 'Z' => '7', '2' => '7']);
    if (strlen($code) !== 6) {
      return 0;
    }
    $ids = get_users(['meta_key' => self::META, 'meta_value' => $code, 'fields' => 'ID', 'number' => 1]);
    return $ids ? (int) $ids[0] : 0;
  }

  /** A CSS url() for the tiled mark. $dark is for light pages such as booklets. */
  public static function background(int $user_id, bool $dark = false): string {
    $text = 'NB-' . self::code($user_id);
    $light = $dark ? 'rgba(0,0,0,.012)' : 'rgba(255,255,255,.012)';
    $shade = $dark ? 'rgba(255,255,255,.012)' : 'rgba(0,0,0,.012)';
    // Two offset rows; the second row's text wraps across the tile edge so the tiling is seamless.
    // The overlay itself is rotated in CSS.
    $row = static fn(int $x, int $y): string => '<text x="' . ($x + 2) . '" y="' . ($y + 2) . '" fill="' . $shade . '">' . $text . '</text><text x="' . $x . '" y="' . $y . '" fill="' . $light . '">' . $text . '</text>';
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="150">'
      . '<g font-family="Arial,Helvetica,sans-serif" font-size="30" font-weight="700" letter-spacing="2">'
      . $row(10, 55) . $row(160, 130) . $row(-140, 130)
      . '</g></svg>';
    return 'url("data:image/svg+xml,' . rawurlencode($svg) . '")';
  }
}
