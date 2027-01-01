<?php
/**
 * Joining WoW: the form, the order, the payment and what happens after it.
 */

if (!defined('ABSPATH')) {
  exit;
}

/* -------------------------------------------------------------------------
 * The forms on /wow/join/, /wow/circle/CODE/ and /wow/my-place/
 * ---------------------------------------------------------------------- */

/** Messages and typed values for the form being shown again after a mistake. */
function nirog_wow_form_state($set = null) {
  static $state = ['errors' => [], 'values' => []];
  if (null !== $set) {
    $state = $set + $state;
  }
  return $state;
}

function nirog_wow_form_value($key, $default = '') {
  $state = nirog_wow_form_state();
  return $state['values'][$key] ?? $default;
}

function nirog_wow_read_form() {
  $text = function ($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim(sanitize_text_field(wp_unslash($_POST[$key]))) : '';
  };
  $values = [
    'people' => 'circle' === $text('who') ? max(2, min((int) nirog_wow_setting('circle_max'), (int) $text('people'))) : 1,
    'pay' => 'all' === $text('pay') ? 'all' : 'each',
    'name' => mb_substr($text('full_name'), 0, 80), // Not "name": WordPress reads that as the name of a post.
    'code' => '+91',
    'phone' => preg_replace('/[^0-9]/', '', $text('phone')),
    'typed_phone' => $text('phone'),
    'email' => strtolower(sanitize_email($text('email'))),
    'health' => !empty($_POST['health']),
    'terms' => !empty($_POST['terms']),
    'consent' => !empty($_POST['data_consent']),
  ];
  // One box for the number. Someone outside India starts it with + and their country code.
  if (preg_match('/^(\+|00)(?!\s*91)/', $values['typed_phone'])) {
    $values['code'] = '+';
    $values['phone'] = preg_replace('/^00/', '', $values['phone']);
  } elseif (preg_match('/^(\+|00)/', $values['typed_phone']) || 12 === strlen($values['phone'])) {
    $values['phone'] = preg_replace('/^(00)?91/', '', $values['phone']);
  }
  $errors = [];
  if ('' === $values['name']) {
    $errors['name'] = 'Please write your name.';
  }
  $digits = strlen($values['phone']);
  if ('+91' === $values['code'] ? !preg_match('/^0?[6-9]\d{9}$/', $values['phone']) : ($digits < 6 || $digits > 14)) {
    $errors['phone'] = '+91' === $values['code'] ? 'Please write your ten-digit WhatsApp number. If it is not from India, begin with + and your country code.' : 'Please check this number.';
  }
  if ('+91' === $values['code']) {
    $values['phone'] = substr($values['phone'], -10);
  }
  if (!is_email($values['email'])) {
    $errors['email'] = 'Please check this email address.';
  }
  if (!$values['health']) {
    $errors['health'] = 'Please confirm this before you join.';
  }
  if (!$values['terms']) {
    $errors['terms'] = 'Please agree to this before you join.';
  }
  if (!$values['consent']) {
    $errors['consent'] = 'Please tick this so that we may use your details.';
  }
  return [$values, $errors];
}

/**
 * Slows down anyone sending the same form again and again. Many phones in
 * India share one address, so the limit for an address alone is kept high.
 */
function nirog_wow_too_many($what, $limit = 12) {
  $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
  $key = 'nb_wow_' . md5($what . '|' . $ip);
  $count = (int) get_transient($key);
  if ($count >= $limit) {
    return true; // Not counted again, so the wait really ends after an hour.
  }
  set_transient($key, $count + 1, HOUR_IN_SECONDS);
  return false;
}

function nirog_wow_handle_forms() {
  if (!is_page(['join', 'circle', 'my-place'])) {
    return;
  }
  // These pages are personal or carry live prices, so no cache may keep them.
  if (!defined('DONOTCACHEPAGE')) {
    define('DONOTCACHEPAGE', true);
  }
  nocache_headers();
  if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || empty($_POST['nb_wow_do'])) {
    return;
  }
  if (!empty($_POST['website'])) {
    return; // Only a robot fills in the hidden field.
  }
  $do = sanitize_key(wp_unslash($_POST['nb_wow_do']));
  if (!isset($_POST['nb_wow_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nb_wow_nonce'])), 'nb_wow_' . $do)) {
    nirog_wow_form_state(['errors' => ['form' => 'This page was open for a long time. Please press the button once more.'], 'values' => 'join' === $do || 'circle' === $do ? nirog_wow_read_form()[0] : []]);
    return;
  }
  if ('join' === $do) {
    nirog_wow_submit_join();
  } elseif ('circle' === $do) {
    nirog_wow_submit_circle();
  } elseif ('decline' === $do) {
    $circle = nirog_wow_circle_by_code(get_query_var('nb_circle'));
    nirog_wow_decline_invite($circle, isset($_POST['i']) ? sanitize_key(wp_unslash($_POST['i'])) : '');
    wp_safe_redirect(add_query_arg('no', 1, nirog_wow_circle_url($circle)));
    exit;
  } elseif ('billing' === $do) {
    nirog_wow_submit_billing();
  } elseif ('find' === $do) {
    nirog_wow_submit_find();
  } else {
    nirog_wow_submit_place($do);
  }
}
add_action('template_redirect', 'nirog_wow_handle_forms', 6);

/** Someone with the same email whose eight weeks are not over. */
function nirog_wow_already_in($email) {
  foreach (nirog_wow_members_by_email($email, NIROG_WOW_SEATED) as $id) {
    $start = nirog_wow_timestamp(nirog_wow_batch_start(nirog_wow_get($id, 'batch')));
    if (!$start || $start > time() - 8 * WEEK_IN_SECONDS) {
      return $id;
    }
  }
  return 0;
}

function nirog_wow_stop_if_already_in(&$errors, $values) {
  if ($errors) {
    return;
  }
  $existing = nirog_wow_already_in($values['email']);
  if ($existing) {
    if (!nirog_wow_too_many('found|' . $values['email'], 3)) {
      nirog_wow_mail('place_link', $existing);
    }
    $errors['email'] = 'This email already has a place in WoW. We have just emailed you the link to your page. For someone else, please use their own email, as it becomes their login.';
  }
}

/** Clears earlier unpaid tries with the same email, so nobody pays twice. */
function nirog_wow_drop_unpaid_tries($email) {
  foreach (nirog_wow_members_by_email($email, ['pending']) as $id) {
    $order = wc_get_order((int) nirog_wow_get($id, 'order'));
    if ($order && $order->get_date_paid()) {
      continue;
    }
    if ($order && time() - (int) nirog_wow_get($id, 'pay_started') < 15 * MINUTE_IN_SECONDS && nirog_wow_get($id, 'pay_started')) {
      continue; // A payment may still be on its way for this one.
    }
    nirog_wow_set($id, ['status' => 'lapsed']);
    if ($order && $order->has_status(['pending', 'failed'])) {
      $order->update_status('cancelled', 'WoW: replaced by a newer try.');
    }
  }
}

function nirog_wow_submit_join() {
  [$values, $errors] = nirog_wow_read_form();
  if (!nirog_wow_is_open()) {
    $errors['form'] = 'Joining is closed for the moment.';
  } elseif (nirog_wow_too_many('join|' . $values['email'], 12) || nirog_wow_too_many('join', 300)) {
    $errors['form'] = 'That is a lot of tries in a short time. Please wait a little, or write to us on WhatsApp.';
  }
  nirog_wow_stop_if_already_in($errors, $values);
  $people = $values['people'];
  // Each person pays: friends join over time, so only the first ten need room now.
  $batch = nirog_wow_joining_batch('all' === $values['pay'] ? $people : min(10, $people));
  if (!$errors && '' === $batch) {
    $errors['form'] = 'There are only ' . nirog_wow_places_text(nirog_wow_batch_left(nirog_wow_joining_batch())) . ' left in this batch. Please choose a smaller Circle, or write to us on WhatsApp and we will find room for all of you.';
  }
  if ($errors) {
    nirog_wow_form_state(['errors' => $errors, 'values' => $values]);
    return;
  }
  nirog_wow_drop_unpaid_tries($values['email']);

  $prices = nirog_wow_prices();
  $each = nirog_wow_each($prices['base'], $people);
  $member = nirog_wow_create_member([
    'name' => $values['name'], 'email' => $values['email'], 'code' => $values['code'], 'phone' => $values['phone'],
    'base' => $prices['base'], 'each' => $each, 'role' => $people > 1 ? 'lead' : 'solo', 'batch' => $batch,
    'declared_at' => time(), 'terms_at' => time(),
  ]);
  if ($member && $people > 1) {
    $circle = nirog_wow_create_circle($member, $people, $values['pay'], $prices['base']);
    nirog_wow_set($member, ['circle' => $circle]);
  }
  $places = $people > 1 && 'all' === $values['pay'] ? $people : 1;
  $order = $member ? nirog_wow_create_order($member, 'join', $each, $places) : null;
  if (!$order) {
    nirog_wow_form_state(['errors' => ['form' => 'Something went wrong on our side and nothing was charged. Please try again, or write to us on WhatsApp.'], 'values' => $values]);
    return;
  }
  nirog_wow_pay($member, $order);
}

/** A friend joining through a Circle link. */
function nirog_wow_submit_circle() {
  $circle = nirog_wow_circle_by_code(get_query_var('nb_circle'));
  $invite = isset($_POST['i']) ? sanitize_key(wp_unslash($_POST['i'])) : '';
  [$values, $errors] = nirog_wow_read_form();
  if (!$circle || !nirog_wow_circle_accepts($circle)) {
    return; // The page itself explains what happened to this link.
  }
  if (nirog_wow_too_many('circle|' . $values['email'], 12) || nirog_wow_too_many('circle', 300)) {
    $errors['form'] = 'That is a lot of tries in a short time. Please wait a little, or write to us on WhatsApp.';
  }
  nirog_wow_stop_if_already_in($errors, $values);
  if ($errors) {
    nirog_wow_form_state(['errors' => $errors, 'values' => $values]);
    return;
  }
  $details = [
    'name' => $values['name'], 'email' => $values['email'], 'code' => $values['code'], 'phone' => $values['phone'],
    'declared_at' => time(), 'terms_at' => time(), 'invite' => $invite,
  ];

  if ('all' === nirog_wow_get($circle, 'pay')) {
    $seat = nirog_wow_circle_members($circle, ['unclaimed'])[0] ?? 0;
    if (!$seat || !add_post_meta($seat, '_claimed', 1, true)) {
      nirog_wow_form_state(['errors' => ['form' => 'Someone took this place at the very same moment. Please try once more.'], 'values' => $values]);
      return;
    }
    nirog_wow_set($seat, $details);
    wp_update_post(['ID' => $seat, 'post_title' => $values['name']]);
    nirog_wow_activate($seat);
    wp_safe_redirect(nirog_wow_place_url($seat, ['welcome' => 1]));
    exit;
  }

  nirog_wow_drop_unpaid_tries($values['email']);
  $price = nirog_wow_circle_join_price($circle);
  $member = nirog_wow_create_member($details + [
    'base' => (int) nirog_wow_get($circle, 'base'), 'each' => $price, 'role' => 'friend', 'circle' => $circle, 'batch' => nirog_wow_get($circle, 'batch'),
  ]);
  $order = $member ? nirog_wow_create_order($member, 'join', $price, 1) : null;
  if (!$order) {
    nirog_wow_form_state(['errors' => ['form' => 'Something went wrong on our side and nothing was charged. Please try again.'], 'values' => $values]);
    return;
  }
  nirog_wow_pay($member, $order);
}

/** Emails the private page link to someone who has lost it. */
function nirog_wow_submit_find() {
  $email = isset($_POST['email']) ? strtolower(sanitize_email(wp_unslash($_POST['email']))) : '';
  if (is_email($email) && !nirog_wow_too_many('find|' . $email, 4) && !nirog_wow_too_many('find', 100)) {
    $found = nirog_wow_members_by_email($email, array_merge(NIROG_WOW_SEATED, ['pending', 'refunded']));
    if ($found) {
      nirog_wow_mail('place_link', $found[0]);
    }
  }
  wp_safe_redirect(nirog_wow_url('my-place/?sent=1'));
  exit;
}

/** Buttons on a person's own page. */
function nirog_wow_submit_place($do) {
  $member = nirog_wow_member_by_token(isset($_POST['k']) ? sanitize_text_field(wp_unslash($_POST['k'])) : '');
  if (!$member) {
    return;
  }
  $status = nirog_wow_get($member, 'status');

  if ('pay' === $do && in_array($status, ['pending', 'lapsed'], true)) {
    $order = nirog_wow_refresh_unpaid_order($member);
    if ($order) {
      nirog_wow_pay($member, $order);
    }
  }

  if ('difference' === $do) {
    $owes = nirog_wow_member_owes($member);
    if ($owes > 0) {
      nirog_wow_drop_unpaid_extras($member);
      $order = nirog_wow_create_order($member, 'difference', $owes, 1);
      if ($order) {
        nirog_wow_pay($member, $order);
      }
    }
  }

  if ('more' === $do) {
    $more = isset($_POST['more']) ? absint($_POST['more']) : 0;
    if ($more && $more <= nirog_wow_more_places($member)) {
      nirog_wow_drop_unpaid_extras($member);
      $order = nirog_wow_create_order($member, 'more', nirog_wow_more_price((int) nirog_wow_get($member, 'circle'), $more), 1, $more);
      if ($order) {
        nirog_wow_pay($member, $order);
      }
    }
  }

  if ('invite' === $do) {
    if (empty($_POST['invite_permission'])) {
      set_transient('nirog_wow_told_' . $member, ['bad', 'Please tick the box to say that you have their permission.'], 300);
      wp_safe_redirect(nirog_wow_place_url($member) . '#invite');
      exit;
    }
    $list = function ($key) { return isset($_POST[$key]) && is_array($_POST[$key]) ? array_filter(wp_unslash($_POST[$key]), 'is_string') : []; };
    $result = nirog_wow_invite_people($member, $list('iname'), $list('iemail'));
    set_transient('nirog_wow_told_' . $member, is_wp_error($result) ? ['bad', $result->get_error_message()] : ['good', 1 === $result ? 'Your invitation is on its way.' : 'Your ' . $result . ' invitations are on their way.'], 300);
    wp_safe_redirect(nirog_wow_place_url($member) . '#invite');
    exit;
  }

  if ('remind' === $do) {
    $sent = nirog_wow_remind_invited($member, isset($_POST['i']) ? sanitize_key(wp_unslash($_POST['i'])) : '');
    set_transient('nirog_wow_told_' . $member, $sent ? ['good', 'Your reminder is on its way.'] : ['bad', 'We could not send this reminder. Please share the link yourself.'], 300);
    wp_safe_redirect(nirog_wow_place_url($member) . '#invite');
    exit;
  }

  if ('start_circle' === $do && 'active' === $status && !nirog_wow_get($member, 'circle') && nirog_wow_can_start_circle($member)) {
    $size = max(2, min((int) nirog_wow_setting('circle_max'), isset($_POST['people']) ? absint($_POST['people']) : 3));
    $circle = nirog_wow_create_circle($member, $size, 'each', (int) nirog_wow_get($member, 'base'), 'gathering');
    if ($circle) {
      nirog_wow_set($member, ['circle' => $circle, 'role' => 'lead']);
      nirog_wow_log($member, 'Turned a single place into a Circle.');
      nirog_wow_flush();
    }
  }

  if ('refund' === $do) {
    $seats = isset($_POST['seats']) ? array_map('absint', (array) wp_unslash($_POST['seats'])) : [];
    $reason = isset($_POST['reason']) ? sanitize_textarea_field(wp_unslash($_POST['reason'])) : '';
    nirog_wow_ask_refund($member, $seats, $reason);
  }

  if ('keep' === $do && 'refund_requested' === $status) {
    nirog_wow_withdraw_refund($member);
  }

  wp_safe_redirect(nirog_wow_place_url($member, ['done' => $do]));
  exit;
}

function nirog_wow_can_start_circle($member) {
  $end = nirog_wow_guarantee_end($member);
  return 'yes' === nirog_wow_setting('open') && (!$end || time() <= $end);
}

/* -------------------------------------------------------------------------
 * Orders and payment
 * ---------------------------------------------------------------------- */

/** Cancels an unpaid price difference, or unpaid extra places, before a newer one. */
function nirog_wow_drop_unpaid_extras($member) {
  foreach ((array) (nirog_wow_get($member, 'difference_orders') ?: []) as $old) {
    $old = $old ? wc_get_order($old) : null;
    if ($old && $old->has_status(['pending', 'failed'])) {
      $old->update_status('cancelled', 'WoW: replaced by a newer one.');
    }
  }
}

/** Builds the WooCommerce order for a place, a price difference, or more places in a paid Circle. */
function nirog_wow_create_order($member, $kind, $each, $places, $more = 0) {
  if (!function_exists('wc_create_order')) {
    return null;
  }
  $product = wc_get_product(nirog_wow_product_id('join' === $kind ? 'join' : 'difference'));
  if (!$product) {
    return null;
  }
  $order = wc_create_order(['created_via' => 'nirog-wow', 'customer_id' => 0]);
  if (is_wp_error($order)) {
    return null;
  }
  $total = $each * $places;
  $item = new WC_Order_Item_Product();
  $item->set_product($product);
  $item->set_name('more' === $kind ? 'WoW programme, ' . (1 === $more ? 'one more place' : $more . ' more places') . ' in the Circle' : ('difference' === $kind ? 'WoW programme, Circle price difference' : ($places > 1 ? 'WoW programme, eight weeks online (Circle of ' . $places . ')' : 'WoW programme, eight weeks online')));
  $item->set_quantity($places);
  $item->set_subtotal($total);
  $item->set_total($total);
  $item->add_meta_data('_nb_hsn', nirog_wow_setting('sac'), true);
  $item->add_meta_data('_nb_gst_rate', (string) nirog_wow_setting('gst'), true);
  $order->add_item($item);

  $parts = preg_split('/\s+/', nirog_wow_get($member, 'name'), 2);
  $order->set_billing_first_name($parts[0] ?? '');
  $order->set_billing_last_name($parts[1] ?? '');
  $order->set_billing_email(nirog_wow_get($member, 'email'));
  $order->set_billing_phone('+91' === nirog_wow_get($member, 'code') ? nirog_wow_get($member, 'phone') : nirog_wow_get($member, 'code') . nirog_wow_get($member, 'phone'));
  $order->set_billing_country('IN');
  // Billing details given once are used again for later payments.
  $earlier = wc_get_order((int) nirog_wow_get($member, 'order'));
  if ($earlier && $earlier->get_billing_address_1()) {
    foreach (['first_name', 'last_name', 'address_1', 'city', 'state', 'postcode', 'country'] as $field) {
      $order->{'set_billing_' . $field}($earlier->{'get_billing_' . $field}());
    }
    $order->update_meta_data('_nb_customer_gstin', $earlier->get_meta('_nb_customer_gstin'));
  }
  $order->set_currency('INR');
  $order->update_meta_data('_nb_wow', $kind);
  $order->update_meta_data('_nb_wow_member', $member);
  if ($more) {
    $order->update_meta_data('_nb_wow_more', $more);
  }
  $order->calculate_totals(false);
  $order->save();

  if ('join' !== $kind) {
    $orders = array_filter((array) (nirog_wow_get($member, 'difference_orders') ?: []));
    $orders[] = $order->get_id();
    nirog_wow_set($member, ['difference_orders' => $orders]);
  } else {
    nirog_wow_set($member, ['order' => $order->get_id()]);
  }
  return $order;
}

/**
 * Checks an unpaid place against today's price before someone pays for it
 * later. A friend's price is held by their Circle and never moves here.
 */
function nirog_wow_refresh_unpaid_order($member) {
  $order = wc_get_order((int) nirog_wow_get($member, 'order'));
  if ($order && $order->get_date_paid()) {
    return null;
  }
  $circle = (int) nirog_wow_get($member, 'circle');
  if ('friend' === nirog_wow_get($member, 'role')) {
    if (!nirog_wow_circle_accepts($circle)) {
      return null;
    }
    $base = (int) nirog_wow_get($circle, 'base');
    $each = nirog_wow_circle_join_price($circle);
    $places = 1;
  } else {
    if (!nirog_wow_is_open()) {
      return null;
    }
    $need = $circle ? (int) nirog_wow_get($circle, 'size') : 1;
    $batch = nirog_wow_joining_batch($circle && 'each' === nirog_wow_get($circle, 'pay') ? min(10, $need) : $need);
    if ('' === $batch) {
      return null;
    }
    nirog_wow_set($member, ['batch' => $batch]);
    $base = nirog_wow_prices()['base'];
    $size = $circle ? (int) nirog_wow_get($circle, 'size') : 1;
    $each = nirog_wow_each($base, $size);
    $places = $circle && 'all' === nirog_wow_get($circle, 'pay') ? $size : 1;
    if ($circle) {
      nirog_wow_set($circle, ['base' => $base, 'each' => $each, 'batch' => $batch]);
    }
  }
  nirog_wow_set($member, ['base' => $base, 'each' => $each, 'status' => 'pending']);
  if ($order && $order->has_status(['pending', 'failed']) && (float) $order->get_total() === (float) ($each * $places)) {
    return $order;
  }
  if ($order && $order->has_status(['pending', 'failed'])) {
    $order->update_status('cancelled', 'WoW: the price changed before payment.');
  }
  return nirog_wow_create_order($member, 'join', $each, $places);
}

/**
 * Sends the person to pay. With one payment method switched on, they go
 * straight to it. With several, or if the direct route fails for any reason,
 * WooCommerce's own payment page takes over.
 */
function nirog_wow_pay($member, $order) {
  setcookie('nb_wow_place', nirog_wow_get($member, 'token'), time() + 60 * DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
  // The invoice needs an address, so it is asked for once before paying.
  if (!$order->get_billing_address_1()) {
    wp_safe_redirect(nirog_wow_billing_url($member, $order));
    exit;
  }
  nirog_wow_set($member, ['pay_started' => time()]);
  $fallback = $order->get_checkout_payment_url();

  $gateways = WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : [];
  if (1 === count($gateways) && apply_filters('nirog_wow_pay_directly', true, $order)) {
    $gateway = reset($gateways);
    if (!$gateway->has_fields() || 'phonepe' === $gateway->id) {
      try {
        $order->set_payment_method($gateway);
        $order->save();
        $result = $gateway->process_payment($order->get_id());
        if (is_array($result) && 'success' === ($result['result'] ?? '') && !empty($result['redirect'])) {
          wp_redirect($result['redirect']); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The gateway's own address.
          exit;
        }
      } catch (\Throwable $error) {
        nirog_wow_log($member, 'Direct payment did not start, so the payment page was used: ' . $error->getMessage());
      }
      wc_clear_notices();
    }
  }
  wp_safe_redirect($fallback);
  exit;
}

function nirog_wow_billing_url($member, $order) {
  return nirog_wow_place_url($member, ['step' => 'billing', 'o' => $order->get_id()]);
}

/** The order a person may still add billing details to and pay, or null. */
function nirog_wow_billing_order($member, $order_id) {
  $order = $order_id ? wc_get_order((int) $order_id) : null;
  return $member && nirog_wow_is_order($order) && (int) $order->get_meta('_nb_wow_member') === (int) $member && $order->has_status(['pending', 'failed']) ? $order : null;
}

/** Saves the details for the invoice, then sends the person to pay. */
function nirog_wow_submit_billing() {
  $member = nirog_wow_member_by_token(isset($_POST['k']) ? sanitize_text_field(wp_unslash($_POST['k'])) : '');
  $order = nirog_wow_billing_order($member, isset($_POST['o']) ? absint($_POST['o']) : 0);
  if (!$order) {
    return;
  }
  $values = [];
  foreach (['bill_name', 'bill_address', 'bill_city', 'bill_state', 'bill_postcode', 'bill_country', 'bill_gstin'] as $key) {
    $values[$key] = isset($_POST[$key]) && is_string($_POST[$key]) ? trim(sanitize_text_field(wp_unslash($_POST[$key]))) : '';
  }
  $values['bill_gstin'] = strtoupper(preg_replace('/\s+/', '', $values['bill_gstin']));
  $india = 'IN' === $values['bill_country'];
  $states = (array) (WC()->countries->get_states($values['bill_country']) ?: []);
  $errors = [];
  if ('' === $values['bill_name']) {
    $errors['bill_name'] = 'Please write the name for the invoice.';
  }
  if ('' === $values['bill_address']) {
    $errors['bill_address'] = 'Please write your address.';
  }
  if ('' === $values['bill_city']) {
    $errors['bill_city'] = 'Please write your city.';
  }
  if (!isset(WC()->countries->get_countries()[$values['bill_country']])) {
    $errors['bill_country'] = 'Please choose your country.';
  }
  if ($states && !isset($states[$values['bill_state']])) {
    $errors['bill_state'] = 'Please choose your state.';
  }
  // Some countries have no postal codes, so only India's is required.
  if ($india && !preg_match('/^[1-9][0-9]{5}$/', str_replace(' ', '', $values['bill_postcode']))) {
    $errors['bill_postcode'] = 'Please write your six-digit PIN code.';
  }
  if ('' !== $values['bill_gstin'] && !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', $values['bill_gstin'])) {
    $errors['bill_gstin'] = 'A GSTIN has 15 letters and numbers. Please check it, or leave this empty.';
  }
  if (empty($_POST['data_consent'])) {
    $errors['consent'] = 'Please tick the box so that we may use these details for your invoice.';
  }
  if ($errors) {
    nirog_wow_form_state(['errors' => $errors, 'values' => $values]);
    return;
  }
  $parts = preg_split('/\s+/', $values['bill_name'], 2);
  $order->set_billing_first_name($parts[0]);
  $order->set_billing_last_name($parts[1] ?? '');
  $order->set_billing_address_1($values['bill_address']);
  $order->set_billing_city($values['bill_city']);
  $order->set_billing_country($values['bill_country']);
  $order->set_billing_state($values['bill_state']);
  $order->set_billing_postcode($india ? str_replace(' ', '', $values['bill_postcode']) : $values['bill_postcode']);
  $order->update_meta_data('_nb_customer_gstin', $values['bill_gstin']);
  $order->update_meta_data('_nb_billing_consent_at', time());
  $order->save();
  nirog_wow_pay($member, $order);
}

/** WooCommerce's own payment page asks for no address, so send people to ours first. */
function nirog_wow_billing_before_order_pay() {
  if (!function_exists('is_wc_endpoint_url') || !is_wc_endpoint_url('order-pay') || 'GET' !== ($_SERVER['REQUEST_METHOD'] ?? '')) {
    return;
  }
  $order = wc_get_order(absint(get_query_var('order-pay')));
  $key = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
  if (nirog_wow_is_order($order) && !$order->get_billing_address_1() && $order->has_status(['pending', 'failed']) && hash_equals($order->get_order_key(), $key)) {
    wp_safe_redirect(nirog_wow_billing_url((int) $order->get_meta('_nb_wow_member'), $order));
    exit;
  }
}
add_action('template_redirect', 'nirog_wow_billing_before_order_pay', 5);

/** After payment, people land on their own WoW page, not the shop's. */
function nirog_wow_after_payment_page() {
  if (!function_exists('is_wc_endpoint_url') || !is_wc_endpoint_url('order-received')) {
    return;
  }
  $order = wc_get_order(absint(get_query_var('order-received')));
  $key = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
  if (!nirog_wow_is_order($order) || !hash_equals($order->get_order_key(), $key)) {
    return;
  }
  $member = (int) $order->get_meta('_nb_wow_member');
  wp_safe_redirect(nirog_wow_place_url($member, ['join' === $order->get_meta('_nb_wow') ? 'welcome' : 'done' => 'join' === $order->get_meta('_nb_wow') ? 1 : $order->get_meta('_nb_wow')]));
  exit;
}
add_action('template_redirect', 'nirog_wow_after_payment_page', 7);

/**
 * Some gateways return people to the cart or checkout when a payment fails or
 * is cancelled. Those are empty for WoW, so bring them back to their page.
 */
function nirog_wow_rescue_failed_payment() {
  // A failed payment that comes back to WooCommerce's own payment page. With
  // several gateways that page is needed, so people stay on it.
  if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('order-pay') && 'GET' === ($_SERVER['REQUEST_METHOD'] ?? '')) {
    $order = wc_get_order(absint(get_query_var('order-pay')));
    $key = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
    if (nirog_wow_is_order($order) && $order->has_status('failed') && hash_equals($order->get_order_key(), $key) && 1 === count(WC()->payment_gateways()->get_available_payment_gateways())) {
      wp_safe_redirect(nirog_wow_place_url((int) $order->get_meta('_nb_wow_member')));
      exit;
    }
  }
  if (!function_exists('is_cart') || (!is_cart() && !(is_checkout() && !is_wc_endpoint_url())) || !WC()->cart || !WC()->cart->is_empty()) {
    return;
  }
  $member = nirog_wow_member_by_token(isset($_COOKIE['nb_wow_place']) ? sanitize_text_field(wp_unslash($_COOKIE['nb_wow_place'])) : '');
  if ($member && time() - (int) nirog_wow_get($member, 'pay_started') < DAY_IN_SECONDS) {
    wp_safe_redirect(nirog_wow_place_url($member));
    exit;
  }
}
add_action('template_redirect', 'nirog_wow_rescue_failed_payment', 4);

/* -------------------------------------------------------------------------
 * When money arrives
 * ---------------------------------------------------------------------- */

function nirog_wow_order_paid($order_id) {
  $order = wc_get_order($order_id);
  if (!nirog_wow_is_order($order) || !$order->is_paid()) {
    return;
  }
  // One request at a time: a gateway's callback and the person's own return
  // often arrive together.
  $lock = 'nirog_wow_paid_' . $order->get_id();
  if (!add_option($lock, time(), '', false)) {
    return;
  }
  $order = wc_get_order($order_id);
  $member = (int) $order->get_meta('_nb_wow_member');
  nirog_bhumi_assign_woocommerce_order_invoice($order_id);

  if ('difference' === $order->get_meta('_nb_wow')) {
    nirog_wow_log($member, sprintf('Paid the Circle difference of %s.', nirog_wow_rupees($order->get_total())));
    $circle = (int) nirog_wow_get($member, 'circle');
    if (!nirog_wow_member_owes($member) && 'paused' === nirog_wow_get($member, 'status')) {
      nirog_wow_set($member, ['status' => 'active']);
      nirog_wow_lessons($member, 'active', 'Circle price settled');
    }
    nirog_wow_mail('difference_paid', $member, ['order' => $order_id]);
    nirog_wow_review_circle($circle);
  } elseif ('more' === $order->get_meta('_nb_wow')) {
    $circle = (int) nirog_wow_get($member, 'circle');
    $more = (int) $order->get_meta('_nb_wow_more');
    $people = nirog_wow_circle_count($circle) + $more;
    nirog_wow_set($circle, ['size' => $people, 'each' => nirog_wow_each((int) nirog_wow_get($circle, 'base'), $people)]);
    nirog_wow_add_seats($circle, $more);
    nirog_wow_log($member, sprintf('Paid %s for %s in the Circle.', nirog_wow_rupees($order->get_total()), 1 === $more ? 'one more place' : $more . ' more places'));
    nirog_wow_mail('more_places', $member, ['order' => $order_id]);
    nirog_wow_review_circle($circle);
  } elseif (($other = nirog_wow_already_in(nirog_wow_get($member, 'email'))) && $other !== $member) {
    // An old payment page was used after a newer one had already gone through.
    nirog_wow_set($member, ['status' => 'lapsed']);
    nirog_wow_log($member, 'Paid, but this person already has a place. Please check and return this payment.');
    nirog_wow_tell_team('paid_twice', $member);
  } else {
    $circle = (int) nirog_wow_get($member, 'circle');
    nirog_wow_set($member, ['paid' => (float) $order->get_total()]);
    if ($circle && 'pending' === nirog_wow_get($circle, 'state')) {
      nirog_wow_set($circle, [
        'state' => 'gathering', 'opened_at' => time(),
        'closes_at' => nirog_wow_end_of_day(time(), (int) nirog_wow_setting('circle_days')),
      ]);
      if ('all' === nirog_wow_get($circle, 'pay')) {
        nirog_wow_add_seats($circle, (int) nirog_wow_get($circle, 'size') - 1);
      }
    }
    nirog_wow_activate($member);
  }
  // Nothing is shipped, so a paid WoW order is a finished order.
  $order = wc_get_order($order_id);
  if ($order->has_status('processing')) {
    $order->update_status('completed', 'WoW: nothing to ship.');
  }
  nirog_wow_flush();
}
add_action('woocommerce_payment_complete', 'nirog_wow_order_paid', 30);
add_action('woocommerce_order_status_processing', 'nirog_wow_order_paid', 30);
add_action('woocommerce_order_status_completed', 'nirog_wow_order_paid', 30);

/** Opens a place: status, lessons, messages and the Circle. */
function nirog_wow_activate($member) {
  $circle = (int) nirog_wow_get($member, 'circle');
  nirog_wow_set($member, ['status' => 'active', 'joined_at' => time(), 'start_at_join' => nirog_wow_batch_start(nirog_wow_get($member, 'batch')), 'paid_at' => (int) nirog_wow_get($member, 'paid_at') ?: time()]);
  nirog_wow_log($member, 'Joined WoW.');
  nirog_wow_open_lessons($member);

  $lead = $circle ? (int) nirog_wow_get($circle, 'lead') : 0;
  if ('friend' === nirog_wow_get($member, 'role')) {
    nirog_wow_mail('welcome_friend', $member);
    nirog_wow_invite_joined($circle, $member);
    // When a Circle fills for the first time, everyone hears about that instead.
    $completes = !nirog_wow_get($circle, 'was_full') && nirog_wow_circle_count($circle) >= (int) nirog_wow_get($circle, 'size');
    if ($lead && 'active' === nirog_wow_get($lead, 'status') && (!$completes || 'all' === nirog_wow_get($circle, 'pay'))) {
      nirog_wow_mail('friend_joined', $lead, ['friend' => $member]);
    }
  } elseif ($circle) {
    nirog_wow_mail('all' === nirog_wow_get($circle, 'pay') ? 'welcome_lead_all' : 'welcome_lead', $member);
  } else {
    nirog_wow_mail('welcome_solo', $member);
  }
  nirog_wow_tell_team('joined', $member);
  nirog_wow_review_circle($circle);
  nirog_wow_flush();
}

/** WoW orders have their own emails, so the shop's stay quiet. */
function nirog_wow_mute_shop_email($order_id) {
  $order = wc_get_order($order_id);
  if (nirog_wow_is_order($order) && !$order->get_meta('_nb_store_email_sent')) {
    $order->update_meta_data('_nb_store_email_sent', 'wow');
    $order->save();
  }
}
add_action('woocommerce_payment_complete', 'nirog_wow_mute_shop_email', 24);

foreach (['new_order', 'cancelled_order', 'failed_order', 'customer_refunded_order', 'customer_partially_refunded_order', 'customer_on_hold_order', 'customer_failed_order', 'customer_cancelled_order'] as $nirog_wow_email_id) {
  add_filter('woocommerce_email_enabled_' . $nirog_wow_email_id, function ($enabled, $order = null) {
    return nirog_wow_is_order($order) ? false : $enabled;
  }, 20, 2);
}
unset($nirog_wow_email_id);
