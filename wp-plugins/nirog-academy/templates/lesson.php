<?php
/**
 * One lesson: recorded video, audio practice, booklet or reading.
 *
 * @var WP_Post     $lesson
 * @var string      $type
 * @var array|null  $booklet
 * @var int         $week_index
 * @var int         $programme_id
 * @var int         $module_id
 * @var array|null  $player
 * @var object|null $progress
 * @var array       $notes    ['text' => string, 'marks' => list of ['t' => seconds, 'x' => text]]
 * @var object|null $feedback
 * @var array       $resources
 * @var int         $prev
 * @var int         $next
 * @var bool        $next_open
 * @var string      $watermark
 * @var bool        $is_bonus
 */
use NirogBhumi\Academy\Frontend\Router;
use NirogBhumi\Academy\Frontend\View;
use NirogBhumi\Academy\Support\I18n;

defined('ABSPATH') || exit;

$completed = $progress && $progress->status === 'completed';
$labels = View::type_labels();
$safety = I18n::field($lesson->ID, 'safety_note');
$summary = I18n::field($lesson->ID, 'summary');
$minutes = (int) get_post_meta($lesson->ID, '_nba_duration_min', true);
$content = trim((string) $lesson->post_content);
$manual_complete = $type === 'reading' || ($type !== 'booklet' && (!$player || !$player['trackable']));
$crumb_url = $is_bonus ? add_query_arg('tab', 'bonus', Router::url('library')) : Router::programme_url($programme_id) . ($week_index ? '#week-' . $week_index : '');
$crumb = $is_bonus ? __('Bonus', 'nirog-academy') : ($week_index ? sprintf(
  /* translators: 1: week number, 2: week title */
  __('Week %1$d · %2$s', 'nirog-academy'),
  $week_index,
  View::week_title($module_id, $week_index)
) : I18n::field($programme_id, 'title'));
$tracks = $player ? ($player['tracks'] ?? []) : [];
$audio_langs = $player ? ($player['audio'] ?? []) : [];
$portrait = $player && $player['type'] === 'video' && !empty($player['aspect']) && $player['aspect'] < 1;
$timed = $player && $player['type'] === 'video' || ($player && $player['type'] === 'audio');
$feedback = $feedback ?? null;
$study_tabs = array_filter([
  'transcript' => $tracks ? __('Transcript', 'nirog-academy') : '',
  'notes' => __('My notes', 'nirog-academy'),
  'ask' => __('Ask & feedback', 'nirog-academy'),
  'files' => $resources ? sprintf(
    /* translators: %d: number of files */
    __('Downloads (%d)', 'nirog-academy'),
    count($resources)
  ) : '',
]);
$prose = static function () use ($content, $resources, $type): void {
  if ($content !== '') {
    echo '<section class="nba-about"><div class="nba-prose">' . wp_kses_post(wpautop($content)) . '</div></section>';
  } elseif (!$resources && !in_array($type, ['reading', 'booklet'], true)) {
    echo '<p class="nba-about nba-muted">' . esc_html__('Take your time with this practice. Come back to it as often as you like.', 'nirog-academy') . '</p>';
  }
};
$prose_first = !$player && $type !== 'booklet';
$config = $player ? [
  'lesson' => $lesson->ID,
  'kind' => $player['kind'],
  'yt' => $player['yt'] ?? '',
  'src' => $player['src'],
  'type' => $player['type'],
  'trackable' => $player['trackable'],
  'resume' => $progress ? (int) $progress->position_sec : 0,
  'completed' => $completed,
  'tracks' => $tracks,
  'audio' => $audio_langs,
] : null;
?>
<article class="nba-wrap nba-page nba-lesson-page nba-lesson-<?php echo esc_attr($player ? $player['type'] : $type); ?>" data-lesson="<?php echo (int) $lesson->ID; ?>">
  <a class="nba-crumb" href="<?php echo esc_url($crumb_url); ?>">← <?php echo esc_html($crumb); ?></a>

  <?php if ($type === 'booklet' && $booklet) :
    $pages = (int) get_post_meta($lesson->ID, '_nba_pages', true);
    $resume_page = $progress && $progress->status !== 'completed' ? (int) $progress->position_sec : 0; ?>
    <section class="nba-bookhero">
      <a class="nba-bookhero-obj" href="#read" data-open-reader aria-label="<?php echo esc_attr($resume_page > 1 ? __('Continue reading', 'nirog-academy') : __('Start reading', 'nirog-academy')); ?>"><?php View::include('parts/cover', ['lesson' => $lesson->ID, 'hero' => true]); ?></a>
      <div>
        <span class="nba-eyebrow"><?php echo esc_html($labels['booklet'] . ($week_index ? ' · ' . sprintf(
          /* translators: %d: week number */
          __('Week %d', 'nirog-academy'),
          $week_index
        ) : '')); ?></span>
        <h1 class="nba-title"><?php echo esc_html(I18n::field($lesson->ID, 'title')); ?></h1>
        <?php if ($summary) : ?><p class="nba-lead"><?php echo esc_html($summary); ?></p><?php endif; ?>
        <div class="nba-bookhero-facts">
          <?php if ($pages) : ?><span><?php echo esc_html(sprintf(
            /* translators: %d: pages */
            _n('%d page', '%d pages', $pages, 'nirog-academy'),
            $pages
          )); ?></span><?php endif; ?>
          <?php if ($resume_page > 1) : ?><span><?php echo esc_html(sprintf(
            /* translators: %d: page number */
            __('You stopped on page %d.', 'nirog-academy'),
            $resume_page
          )); ?></span><?php endif; ?>
          <span class="nba-done-tag nba-complete-badge"<?php echo $completed ? '' : ' hidden'; ?>><?php echo View::icon('check', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e('Completed', 'nirog-academy'); ?></span>
        </div>
        <div class="nba-bookhero-actions">
          <a class="nba-btn" href="#read" data-open-reader><?php echo esc_html($resume_page > 1 ? __('Continue reading', 'nirog-academy') : __('Start reading', 'nirog-academy')); ?></a>
          <?php if ($booklet['download']) : ?><a class="nba-link" href="<?php echo esc_url($booklet['url']); ?>" download><?php esc_html_e('Download PDF', 'nirog-academy'); ?></a><?php endif; ?>
        </div>
      </div>
    </section>
  <?php else : ?>
  <header class="nba-lesson-head">
    <span class="nba-eyebrow"><?php echo esc_html($labels[$type] ?? ''); ?><?php echo $minutes && $type !== 'booklet' ? ' · ' . esc_html(View::minutes($minutes)) : ''; ?></span>
    <h1 class="nba-title"><?php echo esc_html(I18n::field($lesson->ID, 'title')); ?></h1>
    <?php if ($summary) : ?><p class="nba-lead"><?php echo esc_html($summary); ?></p><?php endif; ?>
    <span class="nba-done-tag nba-complete-badge"<?php echo $completed ? '' : ' hidden'; ?>><?php echo View::icon('check', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e('Completed', 'nirog-academy'); ?></span>
  </header>
  <?php endif; ?>

  <?php if ($safety) : ?>
    <aside class="nba-safety" role="note">
      <span class="nba-eyebrow"><?php esc_html_e('Before you start', 'nirog-academy'); ?></span>
      <p><?php echo nl2br(esc_html($safety)); ?></p>
    </aside>
  <?php endif; ?>

  <?php if ($prose_first) { $prose(); } ?>

  <div class="nba-watch<?php echo $portrait ? ' is-portrait' : ''; ?>">
  <?php if ($type === 'booklet') : ?>
    <?php if ($booklet) : ?>
      <div class="nba-reader" id="nba-reader" hidden role="dialog" aria-modal="true" aria-label="<?php echo esc_attr(I18n::field($lesson->ID, 'title')); ?>" data-config="<?php echo esc_attr((string) wp_json_encode([
        'lesson' => $lesson->ID,
        'url' => $booklet['url'],
        'resume' => $progress ? max(1, (int) $progress->position_sec) : 1,
        'read' => $progress && $progress->watched ? (string) $progress->watched : '',
        'completed' => $completed,
        'cover' => $booklet['cover'] ?? '',
      ])); ?>">
        <div class="nba-rd-stage"></div>
        <div class="nba-rd-scroll" tabindex="-1"></div>
        <p class="nba-rd-msg"><?php esc_html_e('Opening the booklet…', 'nirog-academy'); ?></p>

        <button type="button" class="nba-rd-fab nba-rd-back" data-act="close"><span aria-hidden="true">←</span> <span><?php esc_html_e('Back', 'nirog-academy'); ?></span></button>

        <div class="nba-rd-dock" role="toolbar" aria-label="<?php esc_attr_e('Booklet', 'nirog-academy'); ?>">
          <button type="button" data-act="prev" aria-label="<?php esc_attr_e('Previous page', 'nirog-academy'); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
          <span class="nba-rd-count" aria-live="polite"></span>
          <button type="button" data-act="next" aria-label="<?php esc_attr_e('Next page', 'nirog-academy'); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
          <span class="nba-rd-sep" aria-hidden="true"></span>
          <button type="button" data-act="zoom" aria-pressed="false" aria-label="<?php esc_attr_e('Magnify', 'nirog-academy'); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/><path class="nba-rd-plus" d="M10.5 7.5v6M7.5 10.5h6"/></svg></button>
          <button type="button" data-act="sound" aria-pressed="true" aria-label="<?php esc_attr_e('Page sound', 'nirog-academy'); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10v4h4l5 4V6L8 10H4z"/><path class="nba-rd-wave" d="M16.5 8.5a5 5 0 010 7"/><path class="nba-rd-mute" d="M16 9l5 6M21 9l-5 6"/></svg></button>
          <button type="button" data-act="full" aria-label="<?php esc_attr_e('Full screen', 'nirog-academy'); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="nba-rd-expand" d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/><path class="nba-rd-shrink" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg></button>
        </div>

        <div class="nba-rd-endpill" hidden>
          <span><?php esc_html_e('You have read every page.', 'nirog-academy'); ?></span>
          <?php if ($next && $next_open) : ?><a href="<?php echo esc_url(Router::lesson_url($next)); ?>"><?php esc_html_e('Next lesson', 'nirog-academy'); ?> →</a><?php endif; ?>
        </div>
      </div>
      <p class="nba-player-status nba-reader-status" role="status" aria-live="polite"></p>
    <?php else : ?>
      <p class="nba-lead"><?php esc_html_e('This booklet is being prepared. Please check back soon.', 'nirog-academy'); ?></p>
    <?php endif; ?>
  <?php elseif ($player) : ?>
    <div class="nba-player nba-player-<?php echo esc_attr($player['type']); ?>" data-config="<?php echo esc_attr((string) wp_json_encode($config)); ?>">
      <?php if ($player['kind'] === 'youtube') : ?>
        <div class="nba-player-frame nba-yt" data-yt="<?php echo esc_attr($player['yt']); ?>">
          <?php // The video's picture shows at once; YouTube's player loads right after the page. ?>
          <div class="nba-yt-mount">
            <button type="button" class="nba-yt-poster" aria-label="<?php echo esc_attr(sprintf(
              /* translators: %s: lesson title */
              __('Play: %s', 'nirog-academy'),
              I18n::field($lesson->ID, 'title')
            )); ?>">
              <?php if (!empty($player['thumb']) && wp_get_attachment_image_url((int) $player['thumb'], 'medium_large')) :
                View::preload_image((int) $player['thumb'], 'large', '(max-width: 820px) 100vw, 760px');
                echo wp_get_attachment_image((int) $player['thumb'], 'large', false, ['alt' => '', 'sizes' => '(max-width: 820px) 100vw, 760px', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
              else : ?>
              <img src="https://i.ytimg.com/vi/<?php echo esc_attr($player['yt']); ?>/hqdefault.jpg" srcset="https://i.ytimg.com/vi/<?php echo esc_attr($player['yt']); ?>/mqdefault.jpg 320w, https://i.ytimg.com/vi/<?php echo esc_attr($player['yt']); ?>/hqdefault.jpg 480w" sizes="(max-width: 820px) 100vw, 760px" alt="" width="480" height="360" fetchpriority="high" decoding="async">
              <?php endif; ?>
              <span class="nba-yt-play" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg></span>
            </button>
            <noscript><iframe src="<?php echo esc_url($player['src']); ?>" title="<?php echo esc_attr(I18n::field($lesson->ID, 'title')); ?>" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></noscript>
          </div>
        </div>
      <?php elseif ($player['type'] === 'audio') : ?>
        <div class="nba-audio">
          <p class="nba-lead" style="margin:0"><?php esc_html_e('Find a comfortable position and close your eyes.', 'nirog-academy'); ?></p>
          <audio class="nba-media" controls preload="metadata" controlsList="nodownload"></audio>
          <p class="nba-meta"><?php esc_html_e('You can lock your phone. The audio keeps playing.', 'nirog-academy'); ?></p>
        </div>
      <?php else : ?>
        <div class="nba-player-frame">
          <?php
          $poster = !empty($player['thumb']) ? (string) wp_get_attachment_image_url((int) $player['thumb'], $portrait ? 'medium_large' : 'large') : '';
          if ($poster) {
            View::preload_image((int) $player['thumb'], $portrait ? 'medium_large' : 'large', $portrait ? '400px' : '(max-width: 820px) 100vw, 1024px');
          } ?>
          <video class="nba-media" controls playsinline preload="metadata" controlsList="nodownload" disablePictureInPicture<?php echo $poster ? ' poster="' . esc_url($poster) . '"' : ''; ?>>
            <?php foreach ($tracks as $t) : ?><track kind="captions" srclang="<?php echo esc_attr($t['lang']); ?>" label="<?php echo esc_attr($t['label']); ?>" src="<?php echo esc_url($t['src']); ?>"><?php endforeach; ?>
          </video>
          <?php if ($watermark) : ?><div class="nba-watermark" aria-hidden="true"><?php echo esc_html($watermark); ?></div><?php endif; ?>
        </div>
      <?php endif; ?>
      <div class="nba-pctl" role="group" aria-label="<?php esc_attr_e('Playback', 'nirog-academy'); ?>">
        <button type="button" data-seek="-10" aria-label="<?php esc_attr_e('Back 10 seconds', 'nirog-academy'); ?>">↺ 10<?php esc_html_e('s', 'nirog-academy'); ?></button>
        <button type="button" data-speed aria-label="<?php esc_attr_e('Playback speed', 'nirog-academy'); ?>">1×</button>
        <button type="button" data-seek="10" aria-label="<?php esc_attr_e('Forward 10 seconds', 'nirog-academy'); ?>">10<?php esc_html_e('s', 'nirog-academy'); ?> ↻</button>
        <?php if ($tracks) : ?><button type="button" data-cc aria-pressed="false" aria-label="<?php esc_attr_e('Captions', 'nirog-academy'); ?>">CC</button><?php endif; ?>
      </div>
      <?php if ($audio_langs || count($tracks) > 1) : ?>
        <div class="nba-langbar">
          <?php if ($audio_langs) : ?>
            <label><span><?php esc_html_e('Listen in', 'nirog-academy'); ?></span>
              <select data-audio-lang><?php foreach ($audio_langs as $a) : ?><option value="<?php echo esc_attr($a['lang']); ?>"><?php echo esc_html($a['label']); ?></option><?php endforeach; ?></select></label>
          <?php endif; ?>
          <?php if (count($tracks) > 1) : ?>
            <label><span><?php esc_html_e('Read in', 'nirog-academy'); ?></span>
              <select data-text-lang><?php foreach ($tracks as $t) : ?><option value="<?php echo esc_attr($t['lang']); ?>"><?php echo esc_html($t['label']); ?></option><?php endforeach; ?></select></label>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <p class="nba-player-status" role="status" aria-live="polite"></p>
    </div>
  <?php elseif ($type !== 'reading') : ?>
    <p class="nba-lead"><?php esc_html_e('This lesson is being prepared. Please check back soon.', 'nirog-academy'); ?></p>
  <?php endif; ?>

  <div class="nba-actions">
    <?php if (!$completed) : ?>
      <button type="button" class="nba-btn<?php echo $manual_complete ? '' : ' nba-btn-line'; ?> nba-complete" data-manual="<?php echo $manual_complete ? '1' : '0'; ?>"><?php esc_html_e('Mark as done', 'nirog-academy'); ?></button>
    <?php endif; ?>
    <?php if ($next && $next_open) : ?>
      <a class="nba-link" href="<?php echo esc_url(Router::lesson_url($next)); ?>"><?php esc_html_e('Next lesson', 'nirog-academy'); ?> →</a>
    <?php elseif ($next) : ?>
      <span class="nba-meta"><?php esc_html_e('The next lesson opens later.', 'nirog-academy'); ?></span>
    <?php endif; ?>
  </div>

  <section class="nba-study" id="study" aria-label="<?php esc_attr_e('Study tools', 'nirog-academy'); ?>" data-study="<?php echo esc_attr((string) wp_json_encode([
    'lesson' => $lesson->ID,
    'timed' => (bool) $timed,
    'tracks' => array_map(static fn($t) => ['lang' => $t['lang'], 'label' => $t['label'], 'src' => $t['src']], $tracks),
    'marks' => $notes['marks'],
    'title' => I18n::field($lesson->ID, 'title'),
    'ui' => I18n::current() === 'hi_IN' ? 'hi' : 'en',
  ])); ?>">
    <div class="nba-study-tabs" role="tablist" aria-label="<?php esc_attr_e('Study tools', 'nirog-academy'); ?>">
      <?php $first = true; foreach ($study_tabs as $key => $label) : ?>
        <button type="button" role="tab" id="study-tab-<?php echo esc_attr($key); ?>" aria-controls="study-<?php echo esc_attr($key); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-tab="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></button>
      <?php $first = false; endforeach; ?>
    </div>
    <?php $first_key = (string) array_key_first($study_tabs); ?>

    <?php if (isset($study_tabs['transcript'])) : ?>
      <div class="nba-study-panel nba-transcript" role="tabpanel" id="study-transcript" aria-labelledby="study-tab-transcript"<?php echo $first_key === 'transcript' ? '' : ' hidden'; ?>>
        <div class="nba-study-tools">
          <label class="nba-search-field"><span class="screen-reader-text"><?php esc_html_e('Search the transcript', 'nirog-academy'); ?></span>
            <input type="search" class="nba-ts-search" placeholder="<?php esc_attr_e('Search the transcript', 'nirog-academy'); ?>" autocomplete="off"></label>
          <label class="nba-check nba-ts-follow"><input type="checkbox" checked> <?php esc_html_e('Follow the video', 'nirog-academy'); ?></label>
          <button type="button" class="nba-link-btn" data-download="transcript"><?php esc_html_e('Download', 'nirog-academy'); ?></button>
        </div>
        <ol class="nba-ts-list" aria-live="off"><li class="nba-muted"><?php esc_html_e('Loading the transcript…', 'nirog-academy'); ?></li></ol>
        <noscript><p class="nba-muted"><?php esc_html_e('Turn on JavaScript to read the transcript.', 'nirog-academy'); ?></p></noscript>
      </div>
    <?php endif; ?>

    <div class="nba-study-panel nba-notes" role="tabpanel" id="study-notes" aria-labelledby="study-tab-notes"<?php echo $first_key === 'notes' ? '' : ' hidden'; ?>>
      <?php if ($timed) : ?>
        <form class="nba-mark-form">
          <label for="nba-mark-input" class="nba-mark-label"><?php esc_html_e('Note at', 'nirog-academy'); ?> <span class="nba-mark-time">0:00</span></label>
          <div class="nba-mark-row">
            <input id="nba-mark-input" type="text" maxlength="1000" autocomplete="off" placeholder="<?php esc_attr_e('Write what you want to remember from this moment', 'nirog-academy'); ?>">
            <button type="submit" class="nba-btn nba-btn-sm"><?php esc_html_e('Add', 'nirog-academy'); ?></button>
          </div>
        </form>
        <ol class="nba-marks"></ol>
      <?php endif; ?>
      <label class="nba-eyebrow" for="nba-note"><?php echo $timed ? esc_html__('Other notes', 'nirog-academy') : esc_html__('My notes', 'nirog-academy'); ?></label>
      <textarea id="nba-note" class="nba-note" rows="5" placeholder="<?php esc_attr_e('Only you can see these. How did the practice feel?', 'nirog-academy'); ?>"><?php echo esc_textarea($notes['text']); ?></textarea>
      <div class="nba-study-foot">
        <p class="nba-note-status" role="status" aria-live="polite"></p>
        <button type="button" class="nba-link-btn" data-download="notes"><?php esc_html_e('Download my notes', 'nirog-academy'); ?></button>
      </div>
    </div>

    <div class="nba-study-panel nba-ask" role="tabpanel" id="study-ask" aria-labelledby="study-tab-ask"<?php echo $first_key === 'ask' ? '' : ' hidden'; ?>>
      <?php if ($feedback && $feedback->question !== '' && $feedback->question !== null) : ?>
        <div class="nba-qa">
          <p class="nba-eyebrow"><?php esc_html_e('Your question', 'nirog-academy'); ?></p>
          <p><?php echo nl2br(esc_html((string) $feedback->question)); ?></p>
          <?php if (!empty($feedback->answer)) : ?>
            <div class="nba-qa-answer">
              <p class="nba-eyebrow"><?php esc_html_e('Answer from our team', 'nirog-academy'); ?></p>
              <p><?php echo nl2br(esc_html((string) $feedback->answer)); ?></p>
            </div>
          <?php else : ?>
            <p class="nba-meta"><?php esc_html_e('Our team will answer here. You will also get a notification.', 'nirog-academy'); ?></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <form class="nba-feedback">
        <fieldset class="nba-rate">
          <legend><?php esc_html_e('How useful was this lesson?', 'nirog-academy'); ?></legend>
          <div class="nba-rate-row">
            <?php
            $rate_words = [1 => __('Not useful', 'nirog-academy'), 2 => __('A little', 'nirog-academy'), 3 => __('Useful', 'nirog-academy'), 4 => __('Very useful', 'nirog-academy'), 5 => __('Excellent', 'nirog-academy')];
            foreach ($rate_words as $n => $word) : ?>
              <label><input type="radio" name="rating" value="<?php echo (int) $n; ?>"<?php checked($feedback ? (int) $feedback->rating : 0, $n); ?>><span><b><?php echo (int) $n; ?></b><small><?php echo esc_html($word); ?></small></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <fieldset class="nba-rate nba-rate-3">
          <legend><?php esc_html_e('Was it easy to understand?', 'nirog-academy'); ?></legend>
          <div class="nba-rate-row">
            <?php foreach ([1 => __('Yes', 'nirog-academy'), 2 => __('Partly', 'nirog-academy'), 3 => __('No', 'nirog-academy')] as $n => $word) : ?>
              <label><input type="radio" name="clear" value="<?php echo (int) $n; ?>"<?php checked($feedback ? (int) $feedback->clear : 0, $n); ?>><span><?php echo esc_html($word); ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <label for="nba-improve"><?php esc_html_e('What could we explain better?', 'nirog-academy'); ?> <span class="nba-meta"><?php esc_html_e('(optional)', 'nirog-academy'); ?></span></label>
        <textarea id="nba-improve" name="improve" rows="3" maxlength="2000"><?php echo esc_textarea((string) ($feedback->improve ?? '')); ?></textarea>
        <label for="nba-question"><?php esc_html_e('A question for our team', 'nirog-academy'); ?> <span class="nba-meta"><?php esc_html_e('(optional)', 'nirog-academy'); ?></span></label>
        <textarea id="nba-question" name="question" rows="3" maxlength="2000" placeholder="<?php esc_attr_e('For example: Can I do this practice after meals?', 'nirog-academy'); ?>"><?php echo esc_textarea((string) ($feedback->question ?? '')); ?></textarea>
        <p class="nba-meta"><?php esc_html_e('For anything urgent about your health, please call your doctor. Questions here are answered by our team within a few days.', 'nirog-academy'); ?></p>
        <div class="nba-study-foot">
          <button type="submit" class="nba-btn"><?php echo $feedback ? esc_html__('Update', 'nirog-academy') : esc_html__('Send', 'nirog-academy'); ?></button>
          <p class="nba-fb-status" role="status" aria-live="polite"></p>
        </div>
      </form>
    </div>

    <?php if ($resources) : ?>
      <div class="nba-study-panel" role="tabpanel" id="study-files" aria-labelledby="study-tab-files"<?php echo $first_key === 'files' ? '' : ' hidden'; ?>>
        <ul class="nba-files">
          <?php foreach ($resources as $r) : ?>
            <li><a href="<?php echo esc_url($r['url']); ?>" rel="nofollow"><?php echo esc_html($r['name']); ?></a><?php if ($r['size']) : ?><span class="nba-meta"><?php echo esc_html(size_format($r['size'])); ?></span><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </section>
  </div>

  <?php if (!$prose_first) { $prose(); } ?>

  <?php if ($prev || ($next && $next_open)) : ?>
    <nav class="nba-pager" aria-label="<?php esc_attr_e('Lessons', 'nirog-academy'); ?>">
      <?php if ($prev) : ?>
        <a href="<?php echo esc_url(Router::lesson_url($prev)); ?>"><span>← <?php esc_html_e('Previous', 'nirog-academy'); ?></span><strong><?php echo esc_html(I18n::field($prev, 'title')); ?></strong></a>
      <?php else : ?><span></span><?php endif; ?>
      <?php if ($next && $next_open) : ?>
        <a href="<?php echo esc_url(Router::lesson_url($next)); ?>"><span><?php esc_html_e('Next', 'nirog-academy'); ?> →</span><strong><?php echo esc_html(I18n::field($next, 'title')); ?></strong></a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</article>
