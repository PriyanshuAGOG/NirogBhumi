<?php
namespace NirogBhumi\Academy\Support;

defined('ABSPATH') || exit;

/**
 * Your own wording for anything participants read (Course Studio → Wording).
 *
 * The plugin's sentences stay in the code; a change made in the Studio is
 * kept in the option nba_wording, per language, and used instead of the
 * built-in English or Hindi. Clearing a change brings back the original.
 * Plugin updates never overwrite your wording.
 */
final class Wording {
  public const OPTION = 'nba_wording';

  /** @var array{en?: array<string,string>, hi?: array<string,string>}|null */
  private static ?array $map = null;
  private static ?string $lang = null;

  public static function register(): void {
    $map = self::map();
    if (empty($map['en']) && empty($map['hi'])) {
      return; // Nothing changed: no work at all for each sentence.
    }
    add_filter('gettext_nirog-academy', [self::class, 'gettext'], 20, 2);
    add_filter('ngettext_nirog-academy', [self::class, 'ngettext'], 20, 4);
    add_action('change_locale', static function (): void {
      self::$lang = null;
    });
  }

  private static function map(): array {
    if (self::$map === null) {
      $saved = get_option(self::OPTION, []);
      self::$map = is_array($saved) ? $saved : [];
    }
    return self::$map;
  }

  private static function lang(): string {
    return self::$lang ??= str_starts_with(determine_locale(), 'hi') ? 'hi' : 'en';
  }

  public static function gettext(string $translation, string $text): string {
    return self::$map[self::lang()][$text] ?? $translation;
  }

  public static function ngettext(string $translation, string $single, string $plural, $number): string {
    $text = ((int) $number === 1 || (self::lang() === 'hi' && (int) $number <= 1)) ? $single : $plural;
    return self::$map[self::lang()][$text] ?? $translation;
  }

  /** Sentences by screen, with the built-in Hindi and any changes. */
  public static function catalog(): array {
    $groups = is_readable(NBA_DIR . 'languages/wording.php') ? (array) include NBA_DIR . 'languages/wording.php' : [];
    $hindi = is_readable(NBA_DIR . 'languages/nirog-academy-hi_IN.l10n.php') ? ((array) include NBA_DIR . 'languages/nirog-academy-hi_IN.l10n.php')['messages'] ?? [] : [];
    $map = self::map();
    $out = [];
    foreach ($groups as $key => $g) {
      $items = [];
      foreach ($g['texts'] as $text) {
        $hi = $hindi[$text] ?? '';
        if (is_array($hi)) {
          $hi = (string) reset($hi);
        } elseif (str_contains($hi, "\0")) {
          $hi = explode("\0", $hi)[0];
        }
        $items[] = [
          'text' => $text,
          'hi' => $hi,
          'en_custom' => $map['en'][$text] ?? '',
          'hi_custom' => $map['hi'][$text] ?? '',
        ];
      }
      $out[] = ['key' => $key, 'label' => $g['label'], 'items' => $items];
    }
    return $out;
  }

  /**
   * @param array<int, array{text: string, lang: string, value: string}> $changes
   * @return array{saved: int, errors: array<int, array{text: string, lang: string, message: string}>}
   */
  public static function save(array $changes): array {
    $known = [];
    foreach (self::catalog() as $g) {
      foreach ($g['items'] as $it) {
        $known[$it['text']] = true;
      }
    }
    $map = self::map();
    $saved = 0;
    $errors = [];
    foreach ($changes as $c) {
      $text = (string) ($c['text'] ?? '');
      $lang = ($c['lang'] ?? '') === 'hi' ? 'hi' : 'en';
      if (!isset($known[$text])) {
        continue;
      }
      $value = trim(wp_kses_post((string) ($c['value'] ?? '')));
      if ($value === '' || $value === $text) {
        unset($map[$lang][$text]);
        $saved++;
        continue;
      }
      if (self::placeholders($value) !== self::placeholders($text)) {
        $errors[] = ['text' => $text, 'lang' => $lang, 'message' => sprintf(
          /* translators: %s: placeholders like %s, %d */
          __('Keep these markers exactly as they are: %s. They are replaced with names, dates or numbers.', 'nirog-academy'),
          implode(' ', self::placeholders($text)) ?: '—'
        )];
        continue;
      }
      $map[$lang][$text] = $value;
      $saved++;
    }
    $map = array_filter($map);
    update_option(self::OPTION, $map, true);
    self::$map = $map;
    // Pages cached by the host (for example the public log-in page) show the new words.
    do_action('litespeed_purge_all');
    return ['saved' => $saved, 'errors' => $errors];
  }

  /** %s, %d, %1$s … in a sentence, sorted, so order changes are allowed. */
  public static function placeholders(string $s): array {
    preg_match_all('/%(?:\d+\$)?[sdf]/', $s, $m);
    $list = $m[0];
    // Numbered markers may move; plain %s must keep their count.
    sort($list);
    return $list;
  }

  public static function changed_count(): int {
    $map = self::map();
    return count($map['en'] ?? []) + count($map['hi'] ?? []);
  }
}
