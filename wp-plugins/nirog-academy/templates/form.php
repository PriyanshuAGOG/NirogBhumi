<?php
/**
 * A check-in form (designed by the programme team for a week).
 *
 * @var array $form
 * @var bool  $open
 * @var array $answers
 * @var bool  $done
 * @var array $errors
 */
use NirogBhumi\Academy\Frontend\Router;

defined('ABSPATH') || exit;

if (!empty($errors['_answers'])) {
  $answers = json_decode((string) $errors['_answers'], true) ?: [];
}
$rate_words = [1 => __('Not good', 'nirog-academy'), 2 => __('Could be better', 'nirog-academy'), 3 => __('Okay', 'nirog-academy'), 4 => __('Good', 'nirog-academy'), 5 => __('Very good', 'nirog-academy')];
?>
<div class="nba-wrap nba-page nba-form-page">
  <a class="nba-crumb" href="<?php echo esc_url(Router::url()); ?>">← <?php esc_html_e('Today', 'nirog-academy'); ?></a>
  <header class="nba-pagehead nba-form-head">
    <span class="nba-eyebrow"><?php esc_html_e('Check-in', 'nirog-academy'); ?></span>
    <h1 class="nba-title"><?php echo esc_html($form['title']); ?></h1>
    <?php if ($form['intro'] !== '') : ?><p class="nba-lead"><?php echo nl2br(esc_html($form['intro'])); ?></p><?php endif; ?>
  </header>

  <?php if (!$open) : ?>
    <p class="nba-flash"><?php echo in_array($form['opens'], ['day', 'now'], true)
      ? esc_html__('This check-in opens later in the week.', 'nirog-academy')
      : esc_html__('This check-in opens when you finish this week\'s lessons.', 'nirog-academy'); ?></p>
  <?php else : ?>
    <?php if ($done && !$errors) : ?><p class="nba-flash nba-flash-ok"><?php esc_html_e('You have already sent this check-in. You can change your answers and send it again.', 'nirog-academy'); ?></p><?php endif; ?>
    <?php if ($errors) : ?><p class="nba-flash nba-flash-error" role="alert"><?php esc_html_e('A few questions still need an answer.', 'nirog-academy'); ?></p><?php endif; ?>

    <form method="post" class="nba-checkin" novalidate>
      <input type="hidden" name="nba_action" value="form">
      <input type="hidden" name="form_id" value="<?php echo (int) $form['id']; ?>">
      <?php wp_nonce_field('nba_form', '_nbanonce'); ?>
      <?php foreach ($form['questions'] as $n => $q) :
        $name = 'a[' . $q['id'] . ']';
        $value = $answers[$q['id']] ?? null;
        $err = $errors[$q['id']] ?? '';
        $labels = $q['labels'] ?? ($q['options'] ?? []);
        $legend_id = 'q-' . $q['id']; ?>
        <fieldset class="nba-q<?php echo $err ? ' has-error' : ''; ?>" aria-labelledby="<?php echo esc_attr($legend_id); ?>">
          <legend id="<?php echo esc_attr($legend_id); ?>"><span class="nba-q-no"><?php echo (int) $n + 1; ?></span> <?php echo esc_html($q['text']); ?><?php if ($q['required']) : ?> <span class="nba-q-req" aria-label="<?php esc_attr_e('required', 'nirog-academy'); ?>">*</span><?php endif; ?></legend>
          <?php if ($q['help'] !== '') : ?><p class="nba-q-help"><?php echo esc_html($q['help']); ?></p><?php endif; ?>

          <?php if ($q['type'] === 'rating') : ?>
            <div class="nba-opts nba-opts-5">
              <?php foreach ($rate_words as $i => $word) : ?>
                <label><input type="radio" name="<?php echo esc_attr($name); ?>" value="<?php echo (int) $i; ?>"<?php checked((int) $value, $i); ?>><span><b><?php echo (int) $i; ?></b><small><?php echo esc_html($i === 1 && !empty($q['low']) ? $q['low'] : ($i === 5 && !empty($q['high']) ? $q['high'] : $word)); ?></small></span></label>
              <?php endforeach; ?>
            </div>
          <?php elseif ($q['type'] === 'scale') : ?>
            <div class="nba-opts nba-opts-scale">
              <?php for ($i = 0; $i <= 10; $i++) : ?>
                <label><input type="radio" name="<?php echo esc_attr($name); ?>" value="<?php echo (int) $i; ?>"<?php checked($value !== null && (int) $value === $i); ?>><span><b><?php echo (int) $i; ?></b></span></label>
              <?php endfor; ?>
            </div>
            <?php if (!empty($q['low']) || !empty($q['high'])) : ?><p class="nba-scale-ends"><span>0 = <?php echo esc_html($q['low'] ?? ''); ?></span><span>10 = <?php echo esc_html($q['high'] ?? ''); ?></span></p><?php endif; ?>
          <?php elseif ($q['type'] === 'yesno') : ?>
            <div class="nba-opts nba-opts-2">
              <label><input type="radio" name="<?php echo esc_attr($name); ?>" value="yes"<?php checked($value, 'yes'); ?>><span><?php esc_html_e('Yes', 'nirog-academy'); ?></span></label>
              <label><input type="radio" name="<?php echo esc_attr($name); ?>" value="no"<?php checked($value, 'no'); ?>><span><?php esc_html_e('No', 'nirog-academy'); ?></span></label>
            </div>
          <?php elseif ($q['type'] === 'choice' || $q['type'] === 'multi') : ?>
            <div class="nba-opts nba-opts-list">
              <?php foreach ($labels as $i => $label) :
                $is = $q['type'] === 'multi' ? in_array((string) $i, array_map('strval', (array) $value), true) : ($value !== null && (string) $value === (string) $i); ?>
                <label><input type="<?php echo $q['type'] === 'multi' ? 'checkbox' : 'radio'; ?>" name="<?php echo esc_attr($name . ($q['type'] === 'multi' ? '[]' : '')); ?>" value="<?php echo (int) $i; ?>"<?php checked($is); ?>><span><?php echo esc_html($label); ?></span></label>
              <?php endforeach; ?>
            </div>
          <?php elseif ($q['type'] === 'long') : ?>
            <textarea name="<?php echo esc_attr($name); ?>" rows="4" aria-labelledby="<?php echo esc_attr($legend_id); ?>"><?php echo esc_textarea((string) $value); ?></textarea>
          <?php else : ?>
            <input type="text" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr((string) $value); ?>" aria-labelledby="<?php echo esc_attr($legend_id); ?>">
          <?php endif; ?>
          <?php if ($err) : ?><p class="nba-q-error"><?php echo esc_html($err); ?></p><?php endif; ?>
        </fieldset>
      <?php endforeach; ?>
      <button type="submit" class="nba-btn nba-btn-block"><?php echo $done ? esc_html__('Send again', 'nirog-academy') : esc_html__('Send', 'nirog-academy'); ?></button>
      <p class="nba-meta"><?php esc_html_e('Only our team sees your answers. For anything urgent about your health, call your doctor.', 'nirog-academy'); ?></p>
    </form>
  <?php endif; ?>
</div>
