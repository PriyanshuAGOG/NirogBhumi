<?php
/**
 * Joining a programme that is open to everyone: email, then a 6-digit code.
 * Phone first: cover, title, one clear step at a time.
 *
 * @var WP_Post $programme
 * @var string  $step   email|code
 * @var string  $email
 */
use NirogBhumi\Academy\Frontend\OpenJoin;
use NirogBhumi\Academy\Frontend\Router;
use NirogBhumi\Academy\Frontend\View;
use NirogBhumi\Academy\Support\I18n;

defined('ABSPATH') || exit;
$action = OpenJoin::url($programme->ID);
$title = I18n::field($programme->ID, 'title');
$summary = (string) I18n::field($programme->ID, 'summary');
$cover = (string) get_the_post_thumbnail_url($programme->ID, 'large');
$cover = $cover !== '' ? $cover : (string) apply_filters('nba_landing_image', (string) nba()->settings->get('landing_image') ?: NBA_URL . 'assets/img/landing.jpg?ver=' . NBA_VERSION);
$masked = '';
if ($email !== '') {
  [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
  $masked = mb_substr($local, 0, 2) . str_repeat('•', max(1, min(6, mb_strlen($local) - 2))) . '@' . $domain;
}
?>
<div class="nba-wrap nba-join">
  <figure class="nba-join-cover">
    <img src="<?php echo esc_url($cover); ?>" alt="" width="900" height="600" fetchpriority="high" decoding="async">
  </figure>

  <section class="nba-join-card" aria-live="polite">
    <ol class="nba-join-steps" aria-label="<?php esc_attr_e('Steps', 'nirog-academy'); ?>">
      <li class="<?php echo $step === 'email' ? 'is-now' : 'is-done'; ?>"><span>1</span> <?php esc_html_e('Email', 'nirog-academy'); ?></li>
      <li class="<?php echo $step === 'code' ? 'is-now' : ''; ?>"><span>2</span> <?php esc_html_e('Code', 'nirog-academy'); ?></li>
      <li><span>3</span> <?php esc_html_e('Start', 'nirog-academy'); ?></li>
    </ol>

    <?php if ($step === 'email') : ?>
      <span class="nba-eyebrow"><?php esc_html_e('Free programme', 'nirog-academy'); ?></span>
      <h1 class="nba-join-title"><?php echo esc_html($title); ?></h1>
      <?php if ($summary !== '') : ?><p class="nba-join-lead"><?php echo esc_html($summary); ?></p><?php endif; ?>
      <form method="post" class="nba-form nba-join-form" action="<?php echo esc_url($action); ?>">
        <input type="hidden" name="nba_action" value="join_request">
        <?php wp_nonce_field('nba_join_request', '_nbanonce'); ?>
        <label for="nba-join-name"><?php esc_html_e('Your name', 'nirog-academy'); ?></label>
        <input id="nba-join-name" type="text" name="name" autocomplete="name" maxlength="80" placeholder="<?php esc_attr_e('How should we call you?', 'nirog-academy'); ?>">
        <label for="nba-join-email"><?php esc_html_e('Your email', 'nirog-academy'); ?></label>
        <input id="nba-join-email" type="email" name="email" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" placeholder="you@example.com" required>
        <button class="nba-btn nba-btn-block" type="submit"><?php esc_html_e('Send me the code', 'nirog-academy'); ?></button>
      </form>
      <ul class="nba-join-points">
        <li><?php esc_html_e('Free', 'nirog-academy'); ?></li>
        <li><?php esc_html_e('No password', 'nirog-academy'); ?></li>
        <li><?php esc_html_e('Works on your phone', 'nirog-academy'); ?></li>
      </ul>
    <?php else : ?>
      <div class="nba-join-mail" aria-hidden="true"><?php echo View::icon('mail', 28); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
      <h1 class="nba-join-title nba-join-title-sm"><?php esc_html_e('Check your email', 'nirog-academy'); ?></h1>
      <p class="nba-join-lead"><?php
        /* translators: %s: masked email address */
        echo esc_html(sprintf(__('We sent a 6-digit code to %s. It works for 10 minutes.', 'nirog-academy'), $masked)); ?></p>
      <form method="post" class="nba-form nba-join-form" action="<?php echo esc_url($action); ?>" data-nba-otp>
        <input type="hidden" name="nba_action" value="join_verify">
        <?php wp_nonce_field('nba_join_verify', '_nbanonce'); ?>
        <label class="screen-reader-text" for="nba-join-code"><?php esc_html_e('6-digit code', 'nirog-academy'); ?></label>
        <input id="nba-join-code" class="nba-otp-input" type="text" name="code" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="6" placeholder="••••••" required autofocus>
        <button class="nba-btn nba-btn-block" type="submit"><?php esc_html_e('Verify and start', 'nirog-academy'); ?></button>
      </form>
      <form method="post" class="nba-join-resend" action="<?php echo esc_url($action); ?>">
        <input type="hidden" name="nba_action" value="join_request">
        <input type="hidden" name="email" value="<?php echo esc_attr($email); ?>">
        <?php wp_nonce_field('nba_join_request', '_nbanonce'); ?>
        <span><?php esc_html_e('Did not get it?', 'nirog-academy'); ?></span>
        <button type="submit" class="nba-join-pill" data-nba-resend="30" data-label="<?php esc_attr_e('Send again', 'nirog-academy'); ?>" data-wait="<?php esc_attr_e('Send again in %ds', 'nirog-academy'); ?>"><?php esc_html_e('Send again', 'nirog-academy'); ?></button>
        <a class="nba-join-pill nba-join-pill-quiet" href="<?php echo esc_url(add_query_arg('restart', '1', $action)); ?>"><?php esc_html_e('Change email', 'nirog-academy'); ?></a>
      </form>
      <p class="nba-meta nba-join-tip"><?php esc_html_e('Check your spam or promotions folder too.', 'nirog-academy'); ?></p>
    <?php endif; ?>

    <p class="nba-join-login"><?php esc_html_e('Already have a password?', 'nirog-academy'); ?> <a class="nba-link" href="<?php echo esc_url(Router::url('login')); ?>"><?php esc_html_e('Log in', 'nirog-academy'); ?></a></p>
  </section>
</div>
