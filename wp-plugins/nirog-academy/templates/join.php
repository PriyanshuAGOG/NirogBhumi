<?php
/**
 * Joining a programme that is open to everyone: email, then a 6-digit code.
 *
 * @var WP_Post $programme
 * @var string  $step   email|code
 * @var string  $email
 * @var string  $error
 * @var string  $notice
 */
use NirogBhumi\Academy\Frontend\OpenJoin;
use NirogBhumi\Academy\Frontend\Router;
use NirogBhumi\Academy\Support\I18n;

defined('ABSPATH') || exit;
$action = OpenJoin::url($programme->ID);
$title = I18n::field($programme->ID, 'title');
$summary = (string) I18n::field($programme->ID, 'summary');
?>
<div class="nba-wrap nba-page">
  <div class="nba-split">
    <section class="nba-split-intro">
      <span class="nba-eyebrow"><?php esc_html_e('Free programme', 'nirog-academy'); ?></span>
      <h1 class="nba-title"><?php echo esc_html($title); ?></h1>
      <?php if ($summary !== '') : ?><p class="nba-lead"><?php echo esc_html($summary); ?></p><?php endif; ?>
    </section>
    <section class="nba-panel">
      <?php if ($step === 'email') : ?>
        <form method="post" class="nba-form" action="<?php echo esc_url($action); ?>">
          <input type="hidden" name="nba_action" value="join_request">
          <?php wp_nonce_field('nba_join_request', '_nbanonce'); ?>
          <label for="nba-join-name"><?php esc_html_e('Your name', 'nirog-academy'); ?></label>
          <input id="nba-join-name" type="text" name="name" autocomplete="name" maxlength="80">
          <label for="nba-join-email"><?php esc_html_e('Your email', 'nirog-academy'); ?></label>
          <input id="nba-join-email" type="email" name="email" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" required>
          <p class="nba-meta"><?php esc_html_e('We will email you a 6-digit code. There is no password to remember.', 'nirog-academy'); ?></p>
          <button class="nba-btn nba-btn-block" type="submit"><?php esc_html_e('Send me the code', 'nirog-academy'); ?></button>
        </form>
      <?php else : ?>
        <form method="post" class="nba-form" action="<?php echo esc_url($action); ?>">
          <input type="hidden" name="nba_action" value="join_verify">
          <?php wp_nonce_field('nba_join_verify', '_nbanonce'); ?>
          <label for="nba-join-code"><?php
            /* translators: %s: email address */
            echo esc_html(sprintf(__('Enter the 6-digit code we sent to %s', 'nirog-academy'), $email)); ?></label>
          <input id="nba-join-code" class="nba-code-input" type="text" name="code" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="6" required autofocus>
          <button class="nba-btn nba-btn-block" type="submit"><?php esc_html_e('Verify and join', 'nirog-academy'); ?></button>
        </form>
        <form method="post" action="<?php echo esc_url($action); ?>">
          <input type="hidden" name="nba_action" value="join_request">
          <input type="hidden" name="email" value="<?php echo esc_attr($email); ?>">
          <?php wp_nonce_field('nba_join_request', '_nbanonce'); ?>
          <button class="nba-link" type="submit"><?php esc_html_e('Send a new code', 'nirog-academy'); ?></button>
          ·
          <a class="nba-link" href="<?php echo esc_url(add_query_arg('restart', '1', $action)); ?>"><?php esc_html_e('Use a different email', 'nirog-academy'); ?></a>
        </form>
      <?php endif; ?>
      <p class="nba-meta"><?php esc_html_e('Already have an account?', 'nirog-academy'); ?> <a class="nba-link" href="<?php echo esc_url(Router::url('login')); ?>"><?php esc_html_e('Log in', 'nirog-academy'); ?></a></p>
    </section>
  </div>
</div>
