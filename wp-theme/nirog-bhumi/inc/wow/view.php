<?php
/** Small pieces of the WoW pages that appear in more than one place. */

if (!defined('ABSPATH')) {
  exit;
}

/** The founding places bar, or a plain line while few have joined. */
function nirog_wow_places_html() {
  $p = nirog_wow_prices();
  if (!$p['founding']) {
    return;
  }
  if (!$p['counted']) {
    echo '<p class="nw-places__text"><strong class="nw-strong">Only ' . (int) $p['total_places'] . ' places</strong> at this price.</p>';
    return;
  }
  $left = 1 === $p['left'] ? '1 place left' : (int) $p['left'] . ' places left';
  echo '<div class="nw-places"><div class="nw-places__bar" role="img" aria-label="' . (int) $p['filled'] . '% of the ' . (int) $p['total_places'] . ' founding places are taken"><div style="width:' . (int) $p['filled'] . '%"></div></div>'
    . '<p class="nw-places__text"><strong class="nw-strong">' . (int) $p['taken'] . ' people have joined. Only ' . esc_html($left) . '</strong> at this price.</p></div>';
}

/** A price with the regular price crossed out beside it, when it is lower. */
function nirog_wow_price_html($price, $off, $class = '', $each = false) {
  $p = nirog_wow_prices();
  $lower = $price < $p['regular'];
  echo '<div class="nw-price ' . esc_attr($class) . '">'
    . ($lower ? '<s class="nw-was"><span class="nw-sr">Regular price </span>' . esc_html(nirog_wow_rupees($p['regular'])) . '</s>' : '')
    . '<strong class="nw-price__now">' . esc_html(nirog_wow_rupees($price)) . '</strong>'
    . ($each ? '<span>each</span>' : '')
    . ($lower ? '<span class="nw-off">' . esc_html($off) . '</span>' : '') . '</div>';
}

function nirog_wow_error_html($field) {
  $error = nirog_wow_form_state()['errors'][$field] ?? '';
  return $error ? '<p class="nw-error" id="e-' . esc_attr($field) . '">' . esc_html($error) . '</p>' : '';
}

/** Name, WhatsApp number and email, the same on every WoW form. */
function nirog_wow_detail_fields($email_label = 'Email, for your receipt and login') {
  $errors = nirog_wow_form_state()['errors'];
  $bad = function ($field) use ($errors) {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="e-' . $field . '"' : '';
  };
  ?>
  <div><label for="w-name" class="nw-label">Your name</label><input id="w-name" name="full_name" type="text" autocomplete="name" required maxlength="80" class="nw-input" value="<?php echo esc_attr(nirog_wow_form_value('name')); ?>"<?php echo $bad('name'); ?>><?php echo nirog_wow_error_html('name'); ?></div>
  <div><label for="w-phone" class="nw-label">WhatsApp number</label><input id="w-phone" name="phone" type="tel" autocomplete="tel" required class="nw-input" value="<?php echo esc_attr(nirog_wow_form_value('typed_phone')); ?>"<?php echo $bad('phone'); ?>><?php echo nirog_wow_error_html('phone'); ?></div>
  <div><label for="w-email" class="nw-label"><?php echo esc_html($email_label); ?></label><input id="w-email" name="email" type="email" autocomplete="email" required class="nw-input" value="<?php echo esc_attr(nirog_wow_form_value('email')); ?>"<?php echo $bad('email'); ?>><?php echo nirog_wow_error_html('email'); ?></div>
  <p class="nw-trap" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
  <?php
}

function nirog_wow_declaration_fields() {
  ?>
  <div><label class="nw-check"><input type="checkbox" name="health" value="1" required class="nw-check__box"<?php checked(nirog_wow_form_value('health')); ?>><span>I am 18 or older and I am not pregnant (for females). If I have a health condition, I will keep my doctor informed and will not change any medicine or diet on my own.</span></label><?php echo nirog_wow_error_html('health'); ?></div>
  <div><label class="nw-check"><input type="checkbox" name="terms" value="1" required class="nw-check__box"<?php checked(nirog_wow_form_value('terms')); ?>><span>I agree to the <a target="_blank" rel="noopener" href="<?php echo esc_url(home_url('/terms-and-conditions/')); ?>">terms</a>, <a target="_blank" rel="noopener" href="<?php echo esc_url(home_url('/cancellation-refund-policy/')); ?>">refund</a> and <a target="_blank" rel="noopener" href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">privacy policies</a>, and to receive programme messages on WhatsApp.</span></label><?php echo nirog_wow_error_html('terms'); ?></div>
  <div><?php nirog_consent_html('your name, WhatsApp number, email and health declaration', 'to give you your place and lessons, take payment, send receipts and programme messages, and support you'); echo nirog_wow_error_html('consent'); ?></div>
  <?php
}

/** Any message at the top of a form, for example when joining is closed. */
function nirog_wow_form_alert() {
  $errors = nirog_wow_form_state()['errors'];
  if (!$errors) {
    return;
  }
  echo '<p class="nw-alert" role="alert">' . esc_html($errors['form'] ?? 'One or two things need your attention below. Nothing has been charged.') . '</p>';
}
