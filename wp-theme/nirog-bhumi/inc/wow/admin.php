<?php
/**
 * The WoW screen in wp-admin: what needs doing today, the people, their
 * Circles, every message, and the settings.
 */

if (!defined('ABSPATH')) {
  exit;
}

const NIROG_WOW_STATUS_NAMES = [
  'active' => 'In WoW', 'unclaimed' => 'Paid place, no details yet', 'paused' => 'Paused', 'refund_requested' => 'Refund asked',
  'refunded' => 'Refunded', 'pending' => 'Not paid yet', 'lapsed' => 'Never paid',
];
const NIROG_WOW_STATE_NAMES = [
  'pending' => 'Not paid yet', 'gathering' => 'Filling up', 'full' => 'Complete', 'short' => 'People are choosing', 'settled' => 'Prices final', 'closed' => 'Closed',
];

add_action('admin_menu', function () {
  $waiting = current_user_can('manage_woocommerce') ? count(nirog_wow_askers()) : 0;
  $title = 'WoW' . ($waiting ? ' <span class="awaiting-mod">' . $waiting . '</span>' : '');
  add_menu_page('WoW', $title, 'manage_woocommerce', 'nirog-wow', 'nirog_wow_admin_page', 'dashicons-carrot', 3);
});

/** People whose refund request is waiting for the team. One request can cover several places. */
function nirog_wow_askers() {
  return array_values(array_filter(nirog_wow_people(['refund_requested', 'refunded', 'active']), function ($id) {
    foreach ((array) nirog_wow_get($id, 'refund_seats') as $seat) {
      if ($seat && 'refund_requested' === nirog_wow_get($seat, 'status')) {
        return true;
      }
    }
    return false;
  }));
}

function nirog_wow_give_backs() {
  return array_map('intval', get_posts(['post_type' => 'nb_wow_member', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => [['key' => '_give_back', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC']]]));
}

/* -------------------------------------------------------------------------
 * Actions
 * ---------------------------------------------------------------------- */

/** One small form with one button. */
function nirog_wow_admin_button($do, $id, $label, $class = 'button', $confirm = '') {
  echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin:0 6px 6px 0"' . ($confirm ? ' onsubmit="return confirm(' . esc_attr(wp_json_encode($confirm)) . ')"' : '') . '>';
  echo '<input type="hidden" name="action" value="nirog_wow_admin"><input type="hidden" name="do" value="' . esc_attr($do) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
  wp_nonce_field('nirog_wow_admin_' . $do, '_wpnonce', false);
  wp_referer_field();
  echo '<button class="' . esc_attr($class) . '">' . esc_html($label) . '</button></form>';
}

function nirog_wow_admin_form($do, $id = 0) {
  echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="nirog_wow_admin"><input type="hidden" name="do" value="' . esc_attr($do) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
  wp_nonce_field('nirog_wow_admin_' . $do);
}

function nirog_wow_admin_action() {
  $do = isset($_REQUEST['do']) ? sanitize_key($_REQUEST['do']) : '';
  if (!current_user_can('manage_woocommerce')) {
    wp_die('You do not have permission to do this.');
  }
  check_admin_referer('nirog_wow_admin_' . $do);
  $id = isset($_REQUEST['id']) ? absint($_REQUEST['id']) : 0;
  $type = $id ? get_post_type($id) : '';
  $in = wp_unslash($_POST);
  $back = wp_get_referer() ?: nirog_wow_admin_url();
  $said = 'Saved.';
  $result = true;
  $who = wp_get_current_user()->display_name;

  if ('csv' === $do) {
    nirog_wow_admin_csv();
  }
  if ('settings' === $do) {
    update_option('nirog_wow_settings', nirog_wow_sanitize_settings((array) ($in['wow'] ?? [])));
  } elseif ('messages' === $do) {
    nirog_wow_admin_save_messages((array) ($in['message'] ?? []));
  } elseif ('programme' === $do) {
    $result = nirog_wow_link_programme(absint($in['programme'] ?? 0));
    $said = empty($in['programme']) ? 'No programme is linked now.' : 'The programme is linked, and everyone who has paid is in it.';
  } elseif ('batch' === $do) {
    $result = nirog_wow_save_batch(sanitize_text_field($in['was'] ?? ''), $in);
    $back = nirog_wow_admin_url(['tab' => 'batches']);
    $said = 'The batch is saved.';
  } elseif ('batch_current' === $do) {
    $name = sanitize_text_field($in['name'] ?? '');
    $result = isset(nirog_wow_batches()[$name]) ? true : new WP_Error('no', 'That batch was not found.');
    if (true === $result) {
      nirog_wow_point_to_batch($name);
      nirog_wow_flush();
    }
    $said = 'New people now join ' . $name . '.';
  } elseif ('batch_remove' === $do) {
    $result = nirog_wow_remove_batch(sanitize_text_field($in['name'] ?? ''));
    $said = 'The batch is removed.';
  } elseif ('add' === $do) {
    $result = nirog_wow_admin_add($in);
    if (!is_wp_error($result)) {
      $back = nirog_wow_admin_url(['person' => $result]);
      $said = 'The place is open and the welcome email has been sent.';
    }
  } elseif ('nb_wow_member' === $type) {
    switch ($do) {
      case 'refund':
        $result = nirog_wow_send_refund($id);
        $said = 'The refund has been sent.';
        break;
      case 'refund_by_hand':
        $result = nirog_wow_send_refund($id, true);
        $said = 'Marked as refunded, and the place is closed.';
        break;
      case 'keep':
        nirog_wow_withdraw_refund($id);
        $said = 'The request is withdrawn and the place is open again.';
        break;
      case 'give_back':
        $result = nirog_wow_send_give_back($id);
        $said = 'The difference has been returned.';
        break;
      case 'give_back_by_hand':
        $result = nirog_wow_send_give_back($id, true);
        $said = 'Marked as returned.';
        break;
      case 'ask_refund':
        $result = nirog_wow_ask_refund($id, nirog_wow_refundable_seats($id), 'Opened by ' . $who) ?: new WP_Error('no', 'This place cannot be refunded here, because the guarantee is over. You can still refund the order in WooCommerce.');
        $said = 'The request is open. Approve it below to send the money.';
        break;
      case 'paid':
        $order = wc_get_order((int) nirog_wow_get($id, 'order'));
        if (!$order || $order->is_paid() || !in_array(nirog_wow_get($id, 'status'), ['pending', 'lapsed'], true)) {
          $result = new WP_Error('no', 'There is no unpaid order for this person.');
          break;
        }
        $order->add_order_note('Marked as paid by ' . $who . '. The money arrived another way.');
        $order->payment_complete();
        $said = 'Marked as paid. The place is open and the welcome email has been sent.';
        break;
      case 'pause':
        nirog_wow_set($id, ['status' => 'paused']);
        nirog_wow_lessons($id, 'paused', 'Paused by the team');
        nirog_wow_log($id, 'Paused by ' . $who . '.');
        break;
      case 'open':
        nirog_wow_set($id, ['status' => 'active']);
        nirog_wow_lessons($id, 'active', 'Opened by the team');
        nirog_wow_log($id, 'Opened by ' . $who . '.');
        break;
      case 'lessons':
        nirog_wow_open_lessons($id);
        $said = 'Done. See the history below for the result.';
        break;
      case 'link':
        nirog_wow_mail('place_link', $id);
        $said = 'The link has been emailed.';
        break;
      case 'greeted':
        nirog_wow_set($id, ['greeted' => nirog_wow_get($id, 'greeted') ? 0 : time()]);
        break;
      case 'move':
        $result = nirog_wow_move_to_batch($id, sanitize_text_field($in['batch'] ?? ''));
        $said = is_int($result) && $result > 1 ? 'The whole Circle has moved, ' . $result . ' places in all.' : 'Moved.';
        break;
      case 'edit':
        $email = strtolower(sanitize_email($in['email'] ?? ''));
        $name = sanitize_text_field($in['name'] ?? '');
        if (!is_email($email) || '' === $name) {
          $result = new WP_Error('no', 'Please write a name and a full email address.');
          break;
        }
        nirog_wow_set($id, ['name' => $name, 'email' => $email, 'code' => '+' . preg_replace('/\D/', '', $in['code'] ?? '91'), 'phone' => preg_replace('/\D/', '', $in['phone'] ?? ''), 'note' => sanitize_textarea_field($in['note'] ?? '')]);
        wp_update_post(['ID' => $id, 'post_title' => $name]);
        break;
      default:
        $result = new WP_Error('no', 'Nothing was changed.');
    }
  } elseif ('nb_wow_circle' === $type && 'more_time' === $do) {
    $from = max(time(), nirog_wow_circle_closes($id), (int) nirog_wow_get($id, 'decide_by'));
    nirog_wow_set($id, ['closes_at' => nirog_wow_end_of_day($from, 7), 'sent' => []] + ('short' === nirog_wow_get($id, 'state') ? ['decide_by' => nirog_wow_end_of_day($from, 7)] : []));
    nirog_wow_log($id, 'Given seven more days by ' . $who . '.');
    $said = 'This Circle has seven more days.';
  } elseif ('nb_wow_circle' === $type && 'accept' === $do) {
    nirog_wow_set($id, ['state' => 'settled', 'decide_by' => 0]);
    nirog_wow_wake_paused($id);
    nirog_wow_log($id, $who . ' let everyone keep the price they paid.');
    $said = 'Everyone in this Circle keeps the price they paid.';
  }

  $text = is_wp_error($result) ? $result->get_error_message() : $said;
  set_transient('nirog_wow_said_' . get_current_user_id(), [is_wp_error($result) ? 'error' : 'success', $text], 60);
  wp_safe_redirect($back);
  exit;
}
add_action('admin_post_nirog_wow_admin', 'nirog_wow_admin_action');

/** Adds someone who paid by UPI, cash or bank transfer. */
function nirog_wow_admin_add($in) {
  $email = strtolower(sanitize_email($in['email'] ?? ''));
  $name = sanitize_text_field($in['name'] ?? '');
  $amount = max(0, (float) ($in['amount'] ?? 0));
  if (!is_email($email) || '' === $name) {
    return new WP_Error('no', 'Please write a name and a full email address.');
  }
  if (nirog_wow_already_in($email)) {
    return new WP_Error('no', 'Someone with this email already has a place.');
  }
  $circle = 0;
  if (!empty($in['circle'])) {
    $circle = nirog_wow_circle_by_code(sanitize_text_field($in['circle']));
    if (!$circle || 'each' !== nirog_wow_get($circle, 'pay') || !nirog_wow_circle_accepts($circle)) {
      return new WP_Error('no', 'That Circle code is wrong, or the Circle has no open place.');
    }
  }
  $id = nirog_wow_create_member([
    'name' => $name, 'email' => $email, 'code' => '+' . preg_replace('/\D/', '', $in['code'] ?? '91'), 'phone' => preg_replace('/\D/', '', $in['phone'] ?? ''),
    'base' => nirog_wow_prices()['base'], 'each' => $amount, 'role' => $circle ? 'friend' : 'solo', 'circle' => $circle,
    'batch' => $circle ? nirog_wow_get($circle, 'batch') : (nirog_wow_joining_batch() ?: nirog_wow_setting('batch')),
    'paid_by_hand' => $amount, 'paid' => $amount, 'note' => sanitize_textarea_field($in['note'] ?? ''),
  ]);
  if (!$id) {
    return new WP_Error('no', 'The person could not be saved.');
  }
  nirog_wow_log($id, sprintf('Added by %s. Paid %s outside the website.', wp_get_current_user()->display_name, nirog_wow_rupees($amount)));
  nirog_wow_activate($id);
  return $id;
}

/** Keeps only what differs from the original wording, so later improvements still arrive. */
function nirog_wow_admin_save_messages($input) {
  $saved = [];
  foreach (nirog_wow_message_defaults() as $key => [, $subject, $body]) {
    $new = (array) ($input[$key] ?? []);
    $typed_subject = sanitize_text_field($new['subject'] ?? '');
    $typed_body = trim(str_replace("\r\n", "\n", sanitize_textarea_field($new['body'] ?? '')));
    $row = array_filter([
      'subject' => $typed_subject !== $subject ? $typed_subject : '',
      'body' => $typed_body !== trim($body) ? $typed_body : '',
      'off' => empty($new['on']) ? 1 : 0,
    ]);
    if ($row) {
      $saved[$key] = $row;
    }
  }
  update_option('nirog_wow_messages', $saved, false);
}

function nirog_wow_admin_csv() {
  nocache_headers();
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="wow-people-' . wp_date('Y-m-d') . '.csv"');
  $out = fopen('php://output', 'w');
  fwrite($out, "\xEF\xBB\xBF");
  fputcsv($out, ['Name', 'Email', 'WhatsApp', 'Status', 'Paid', 'Circle', 'Role', 'Batch', 'Joined', 'Note'], ',', '"', '');
  foreach (nirog_wow_people(array_keys(NIROG_WOW_STATUS_NAMES)) as $id) {
    $circle = (int) nirog_wow_get($id, 'circle');
    $row = [
      nirog_wow_get($id, 'name'), nirog_wow_get($id, 'email'), nirog_wow_member_whatsapp($id), NIROG_WOW_STATUS_NAMES[nirog_wow_get($id, 'status')] ?? '',
      nirog_wow_member_paid($id), $circle ? nirog_wow_get($circle, 'code') : '', nirog_wow_get($id, 'role'), nirog_wow_get($id, 'batch'),
      nirog_wow_get($id, 'joined_at') ? wp_date('Y-m-d H:i', (int) nirog_wow_get($id, 'joined_at')) : '', nirog_wow_get($id, 'note'),
    ];
    // A name that starts with "=" must not run as a formula in a spreadsheet.
    fputcsv($out, array_map(function ($cell) { return preg_match('/^[=+\-@\t]/', (string) $cell) ? "'" . $cell : $cell; }, $row), ',', '"', '');
  }
  exit;
}

/* -------------------------------------------------------------------------
 * Screens
 * ---------------------------------------------------------------------- */

function nirog_wow_admin_page() {
  if (!current_user_can('manage_woocommerce')) {
    return;
  }
  $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : '';
  $person = isset($_GET['person']) ? absint($_GET['person']) : 0;
  $tabs = ['' => 'Today', 'batches' => 'Programme and batches', 'people' => 'People', 'circles' => 'Circles', 'add' => 'Add a person', 'messages' => 'Messages', 'settings' => 'Settings'];
  echo '<div class="wrap"><h1>WoW</h1><style>.nbw{max-width:1100px}.nbw table{margin:12px 0 24px}.nbw td,.nbw th{vertical-align:top}.nbw-numbers{display:flex;flex-wrap:wrap;gap:28px 48px;margin:20px 0 28px}.nbw-numbers strong{display:block;font-size:28px;line-height:36px}.nbw h2{margin-top:28px}.nbw textarea.large-text{font-family:inherit}.nbw details{background:#fff;border:1px solid #c3c4c7;margin:0 0 8px;padding:10px 14px}.nbw summary{cursor:pointer;font-weight:600}</style>';
  $said = get_transient('nirog_wow_said_' . get_current_user_id());
  if ($said) {
    delete_transient('nirog_wow_said_' . get_current_user_id());
    echo '<div class="notice notice-' . esc_attr($said[0]) . '"><p>' . esc_html($said[1]) . '</p></div>';
  }
  echo '<nav class="nav-tab-wrapper">';
  foreach ($tabs as $key => $label) {
    echo '<a class="nav-tab' . (!$person && $tab === $key ? ' nav-tab-active' : '') . '" href="' . esc_url(nirog_wow_admin_url($key ? ['tab' => $key] : [])) . '">' . esc_html($label) . '</a>';
  }
  echo '</nav><div class="nbw">';
  if ($person && 'nb_wow_member' === get_post_type($person)) {
    nirog_wow_admin_person($person);
  } elseif (isset($tabs[$tab]) && $tab) {
    ('nirog_wow_admin_' . $tab . '_tab')();
  } else {
    nirog_wow_admin_today();
  }
  echo '</div></div>';
}

function nirog_wow_admin_person_link($id) {
  return '<a href="' . esc_url(nirog_wow_admin_url(['person' => $id])) . '"><strong>' . esc_html(nirog_wow_get($id, 'name') ?: 'Open place') . '</strong></a>';
}

/** Things that stop WoW from working fully, in the order they matter. */
function nirog_wow_admin_missing() {
  $settings = nirog_wow_settings();
  $missing = [];
  if (!WC()->payment_gateways()->get_available_payment_gateways()) {
    $missing[] = 'No payment method is switched on, so nobody can pay. Open WooCommerce, Settings, Payments.';
  }
  $joining = nirog_wow_joining_batch();
  if ('' === $joining) {
    $missing[] = 'Every batch is full, so nobody new can join. Add the next one in Programme and batches.';
  } else {
    $batch = nirog_wow_batch($joining);
    $left = $batch['places'] - nirog_wow_batch_taken($joining);
    if (!$batch['date']) {
      $missing[] = $joining . ' has no start date yet. People are told: "' . nirog_wow_begins($joining) . '" Set the date in Programme and batches.';
    }
    if ($batch['places'] && $left <= 10 && array_key_last(nirog_wow_batches()) === $joining) {
      $missing[] = $joining . ' has ' . nirog_wow_places_text($left) . ' left. Add the next batch, or joining will close when it is full.';
    }
  }
  if (!nirog_wow_batch_group($joining)) {
    $missing[] = 'There is no WhatsApp group link, so people do not see a group on their page. Add it to the batch.';
  }
  if (!nirog_wow_programmes()) {
    $missing[] = 'No programme is chosen, so lessons are not opened automatically. Choose it in Programme and batches.';
  }
  if (!nirog_wow_video_url()) {
    $missing[] = 'There is no WoW video link, so the WoW page shows Gautam’s photo without a play button.';
  }
  return $missing;
}

function nirog_wow_admin_today() {
  $prices = nirog_wow_prices();
  $people = nirog_wow_people(NIROG_WOW_SEATED);
  $unpaid = nirog_wow_people(['pending']);
  $money = array_sum(array_map('nirog_wow_member_paid', $people));
  $week = count(array_filter($people, function ($id) { return (int) nirog_wow_get($id, 'joined_at') > time() - WEEK_IN_SECONDS; }));
  echo '<div class="nbw-numbers">';
  foreach ([
    'places taken' => count($people), 'joined in the last 7 days' => $week, 'received, less refunds' => nirog_wow_rupees($money),
    'founding places left' => $prices['left'], 'filled in the form, not paid' => count($unpaid),
  ] as $label => $number) {
    echo '<p style="margin:0"><strong>' . esc_html($number) . '</strong>' . esc_html($label) . '</p>';
  }
  echo '</div>';

  $missing = nirog_wow_admin_missing();
  if ($missing) {
    echo '<h2>To finish setting up</h2><ul style="list-style:disc;padding-left:20px"><li>' . implode('</li><li>', array_map('esc_html', $missing)) . '</li></ul>';
  }

  $askers = nirog_wow_askers();
  echo '<h2>Refunds to approve</h2>';
  if ($askers) {
    echo '<table class="widefat striped"><thead><tr><th>Person</th><th>To return</th><th>How we got there</th><th>Asked on</th><th>Their words</th><th></th></tr></thead><tbody>';
    foreach ($askers as $id) {
      $seats = array_filter((array) nirog_wow_get($id, 'refund_seats'), function ($seat) { return 'refund_requested' === nirog_wow_get($seat, 'status'); });
      echo '<tr><td>' . nirog_wow_admin_person_link($id) . (nirog_wow_used_guarantee($id) ? '<br>Has used the guarantee before' : '') . '</td><td><strong>' . esc_html(nirog_wow_rupees(nirog_wow_refund_amount(nirog_wow_payer($id), $seats))) . '</strong><br>' . count($seats) . (1 === count($seats) ? ' place' : ' places') . '</td><td>' . implode('<br>', array_map('esc_html', nirog_wow_refund_story($id))) . '</td><td>' . esc_html(nirog_wow_date((int) nirog_wow_get($id, 'refund_asked_at'))) . (time() - (int) nirog_wow_get($id, 'refund_asked_at') > 2 * DAY_IN_SECONDS ? '<br><strong>Waiting ' . (int) floor((time() - (int) nirog_wow_get($id, 'refund_asked_at')) / DAY_IN_SECONDS) . ' days</strong>' : '') . '</td><td>' . nl2br(esc_html(nirog_wow_get($id, 'refund_reason'))) . '</td><td>';
      nirog_wow_admin_refund_buttons($id);
      echo '</td></tr>';
    }
    echo '</tbody></table>';
  } else {
    echo '<p>Nothing is waiting.</p>';
  }

  $backs = nirog_wow_give_backs();
  if ($backs) {
    echo '<h2>Differences to return</h2><p>These people paid more than their final Circle price.</p><table class="widefat striped"><tbody>';
    foreach ($backs as $id) {
      echo '<tr><td>' . nirog_wow_admin_person_link($id) . '</td><td>' . esc_html(nirog_wow_rupees(nirog_wow_get($id, 'give_back'))) . '</td><td>';
      nirog_wow_admin_button('give_back', $id, 'Send it back', 'button button-primary', 'Send this money back now?');
      nirog_wow_admin_button('give_back_by_hand', $id, 'I have sent it myself');
      echo '</td></tr>';
    }
    echo '</tbody></table>';
  }

  $greet = array_filter(nirog_wow_people(['active']), function ($id) { return !nirog_wow_get($id, 'greeted'); });
  echo '<h2>Say welcome on WhatsApp</h2>';
  if ($greet) {
    echo '<p>The message is written for you. Open it, press send, then mark it as sent.</p><table class="widefat striped"><tbody>';
    foreach (array_slice($greet, 0, 30) as $id) {
      echo '<tr><td>' . nirog_wow_admin_person_link($id) . '</td><td>' . esc_html(trim(nirog_wow_get($id, 'code') . ('+' === nirog_wow_get($id, 'code') ? '' : ' ') . nirog_wow_get($id, 'phone'))) . '</td><td><a class="button" target="_blank" rel="noopener" href="' . nirog_wow_link(nirog_wow_whatsapp_welcome($id)) . '" style="margin-right:6px">Open WhatsApp</a>';
      nirog_wow_admin_button('greeted', $id, 'Mark as sent');
      echo '</td></tr>';
    }
    echo '</tbody></table>';
  } else {
    echo '<p>Everyone has been welcomed.</p>';
  }

  $short = nirog_wow_circles(['short']);
  if ($short) {
    echo '<h2>Circles where people are choosing</h2>';
    nirog_wow_admin_circle_table($short);
  }
}

function nirog_wow_admin_refund_buttons($id) {
  nirog_wow_admin_button('refund', $id, 'Approve and send', 'button button-primary', 'Send this refund now? The place will close.');
  nirog_wow_admin_button('refund_by_hand', $id, 'I have sent it myself', 'button', 'Mark this refund as already sent? The place will close.');
  nirog_wow_admin_button('keep', $id, 'They are staying');
  $text = 'Namaste' . (nirog_wow_get($id, 'name') ? ' ' . nirog_wow_first_name($id) : '') . ', this is Nirog Bhumi. We have your refund request, and we will take care of it. Before we send it, is there anything we could have done better, or anything we can help with?';
  echo '<a class="button" style="margin:0 6px 6px 0" target="_blank" rel="noopener" href="' . nirog_wow_link('https://wa.me/' . nirog_wow_member_whatsapp($id) . '?text=' . rawurlencode($text)) . '">Write to them first</a>';
}

function nirog_wow_admin_people_tab() {
  $status = isset($_GET['status']) ? sanitize_key($_GET['status']) : '';
  $search = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
  $page = max(1, isset($_GET['paged']) ? (int) $_GET['paged'] : 1);
  $query = [['key' => '_status', 'value' => isset(NIROG_WOW_STATUS_NAMES[$status]) ? [$status] : array_keys(NIROG_WOW_STATUS_NAMES), 'compare' => 'IN']];
  $batch = isset($_GET['batch']) ? sanitize_text_field(wp_unslash($_GET['batch'])) : '';
  if ('' !== $batch) {
    $query[] = ['key' => '_batch', 'value' => $batch];
  }
  if ('' !== $search) {
    $digits = preg_replace('/\D/', '', $search);
    $query[] = array_filter(['relation' => 'OR', ['key' => '_name', 'value' => $search, 'compare' => 'LIKE'], ['key' => '_email', 'value' => $search, 'compare' => 'LIKE'], $digits ? ['key' => '_phone', 'value' => $digits, 'compare' => 'LIKE'] : null]);
  }
  $found = new WP_Query(['post_type' => 'nb_wow_member', 'post_status' => 'private', 'posts_per_page' => 50, 'paged' => $page, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'DESC', 'meta_query' => $query]);
  echo '<form method="get" style="margin:18px 0"><input type="hidden" name="page" value="nirog-wow"><input type="hidden" name="tab" value="people"><label>Status <select name="status"><option value="">Everyone</option>';
  foreach (NIROG_WOW_STATUS_NAMES as $key => $label) {
    echo '<option value="' . esc_attr($key) . '"' . selected($status, $key, false) . '>' . esc_html($label) . '</option>';
  }
  echo '</select></label> <label>Batch <select name="batch"><option value="">All</option>';
  foreach (array_keys(nirog_wow_batches()) as $name) {
    echo '<option' . selected($batch, (string) $name, false) . '>' . esc_html($name) . '</option>';
  }
  echo '</select></label> <label class="screen-reader-text" for="nbw-q">Name, email or phone</label><input id="nbw-q" type="search" name="q" value="' . esc_attr($search) . '" placeholder="Name, email or phone"> <button class="button">Show</button> <a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=nirog_wow_admin&do=csv'), 'nirog_wow_admin_csv')) . '">Download everyone (CSV)</a></form>';
  echo '<p>' . (int) $found->found_posts . ' found</p><table class="widefat striped"><thead><tr><th>Person</th><th>Contact</th><th>Status</th><th>Paid</th><th>Batch</th><th>Circle</th><th>Joined</th></tr></thead><tbody>';
  foreach ($found->posts as $id) {
    $circle = (int) nirog_wow_get($id, 'circle');
    echo '<tr><td>' . nirog_wow_admin_person_link($id) . '</td><td>' . esc_html(nirog_wow_get($id, 'email')) . '<br>' . esc_html(trim(nirog_wow_get($id, 'code') . ('+' === nirog_wow_get($id, 'code') ? '' : ' ') . nirog_wow_get($id, 'phone'))) . '</td><td>' . esc_html(NIROG_WOW_STATUS_NAMES[nirog_wow_get($id, 'status')] ?? '') . '</td><td>' . esc_html(nirog_wow_rupees(nirog_wow_member_paid($id))) . '</td><td>' . esc_html(nirog_wow_get($id, 'batch')) . '</td><td>' . ($circle ? esc_html(nirog_wow_get($circle, 'code') . ', ' . nirog_wow_circle_count($circle) . ' of ' . nirog_wow_get($circle, 'size')) : '') . '</td><td>' . (nirog_wow_get($id, 'joined_at') ? esc_html(nirog_wow_date((int) nirog_wow_get($id, 'joined_at'))) : '') . '</td></tr>';
  }
  echo '</tbody></table>' . wp_kses_post((string) paginate_links(['base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $page, 'total' => max(1, $found->max_num_pages)]));
}

function nirog_wow_admin_circles_tab() {
  nirog_wow_admin_circle_table(array_reverse(nirog_wow_circles(['gathering', 'short', 'full', 'settled'])));
}

function nirog_wow_admin_circle_table($circles) {
  if (!$circles) {
    echo '<p style="margin-top:20px">There are no Circles yet.</p>';
    return;
  }
  echo '<table class="widefat striped" style="margin-top:20px"><thead><tr><th>Circle</th><th>People</th><th>State</th><th>Price each</th><th></th></tr></thead><tbody>';
  foreach ($circles as $circle) {
    $state = nirog_wow_get($circle, 'state');
    echo '<tr><td><a href="' . esc_url(nirog_wow_circle_url($circle)) . '" target="_blank" rel="noopener">' . esc_html(nirog_wow_get($circle, 'code')) . '</a><br>' . ('all' === nirog_wow_get($circle, 'pay') ? 'One person paid' : 'Each person pays') . '</td><td>' . nirog_wow_circle_count($circle) . ' of ' . (int) nirog_wow_get($circle, 'size') . '<br>';
    foreach (nirog_wow_circle_members($circle) as $id) {
      $owes = nirog_wow_member_owes($id);
      echo nirog_wow_admin_person_link($id) . ($owes ? ' (difference ' . esc_html(nirog_wow_rupees($owes)) . ')' : '') . '<br>';
    }
    $invites = nirog_wow_invites($circle);
    if ($invites) {
      echo esc_html(sprintf('%d invited by email, %d joined', count($invites), count(array_filter(array_column($invites, 'member')))));
    }
    echo '</td><td>' . esc_html(NIROG_WOW_STATE_NAMES[$state] ?? $state);
    if ('gathering' === $state) {
      $closes = nirog_wow_circle_closes($circle);
      echo '<br>Open until ' . esc_html($closes ? nirog_wow_date($closes) : 'lessons begin');
    } elseif ('short' === $state) {
      echo '<br>Choose by ' . esc_html(nirog_wow_date((int) nirog_wow_get($circle, 'decide_by')));
    }
    echo '</td><td>' . esc_html(nirog_wow_rupees(nirog_wow_get($circle, 'each'))) . '</td><td>';
    if (in_array($state, ['gathering', 'short'], true)) {
      nirog_wow_admin_button('more_time', $circle, 'Give 7 more days');
    }
    if ('short' === $state) {
      nirog_wow_admin_button('accept', $circle, 'Let them keep the price', 'button', 'Let everyone in this Circle keep the price they paid? This is final.');
    }
    echo '</td></tr>';
  }
  echo '</tbody></table>';
}

function nirog_wow_admin_person($id) {
  $status = nirog_wow_get($id, 'status');
  $circle = (int) nirog_wow_get($id, 'circle');
  $end = nirog_wow_guarantee_end($id);
  echo '<h2>' . esc_html(nirog_wow_get($id, 'name') ?: 'Open place') . '</h2><table class="widefat striped" style="max-width:720px"><tbody>';
  $rows = [
    'Status' => esc_html(NIROG_WOW_STATUS_NAMES[$status] ?? $status),
    'Paid' => esc_html(nirog_wow_rupees(nirog_wow_member_paid($id))),
    'Batch' => esc_html(nirog_wow_get($id, 'batch')),
    'Guarantee' => $end ? 'Until ' . esc_html(nirog_wow_date($end)) : 'Open. It counts from the first lesson',
  ];
  if ($owes = nirog_wow_member_owes($id)) {
    $rows['Circle difference'] = esc_html(nirog_wow_rupees($owes));
  }
  if ($circle) {
    $rows['Circle'] = esc_html(nirog_wow_get($circle, 'code') . ', ' . nirog_wow_circle_count($circle) . ' of ' . nirog_wow_get($circle, 'size') . ', ' . strtolower(NIROG_WOW_STATE_NAMES[nirog_wow_get($circle, 'state')] ?? ''));
  }
  $orders = [];
  foreach (array_filter(array_merge([nirog_wow_get($id, 'order')], (array) (nirog_wow_get($id, 'difference_orders') ?: []))) as $order_id) {
    if ($order = wc_get_order($order_id)) {
      $orders[] = '<a href="' . esc_url($order->get_edit_order_url()) . '">Order ' . esc_html($order->get_order_number()) . '</a>, ' . esc_html(nirog_wow_rupees($order->get_total()) . ', ' . wc_get_order_status_name($order->get_status()));
    }
  }
  if ($orders) {
    $rows['Orders'] = implode('<br>', $orders);
  }
  foreach ($rows as $label => $value) {
    echo '<tr><th scope="row" style="width:160px">' . esc_html($label) . '</th><td>' . $value . '</td></tr>'; // Escaped above.
  }
  echo '</tbody></table><div>';
  if ('refund_requested' === $status) {
    nirog_wow_admin_refund_buttons((int) nirog_wow_get($id, 'refund_by') ?: $id);
  }
  if ((float) nirog_wow_get($id, 'give_back') > 0) {
    nirog_wow_admin_button('give_back', $id, 'Return ' . nirog_wow_rupees(nirog_wow_get($id, 'give_back')), 'button button-primary', 'Send this money back now?');
  }
  if (in_array($status, ['active', 'paused'], true)) {
    echo '<a class="button" style="margin:0 6px 6px 0" target="_blank" rel="noopener" href="' . nirog_wow_link(nirog_wow_whatsapp_welcome($id)) . '">Welcome on WhatsApp</a>';
    nirog_wow_admin_button('link', $id, 'Email them their page link');
    nirog_wow_admin_button('active' === $status ? 'pause' : 'open', $id, 'active' === $status ? 'Pause' : 'Open again');
    if (nirog_wow_programmes()) {
      nirog_wow_admin_button('lessons', $id, 'Open lessons again');
    }
    if (nirog_wow_can_refund($id)) {
      nirog_wow_admin_button('ask_refund', $id, 'Start a refund');
    }
  }
  if (in_array($status, ['pending', 'lapsed'], true) && nirog_wow_get($id, 'order')) {
    nirog_wow_admin_button('paid', $id, 'Mark as paid and open the place', 'button button-primary', 'Has the money really arrived? The place will open and an invoice will be sent.');
  }
  echo '</div>';
  if (in_array($status, NIROG_WOW_SEATED, true) && count(nirog_wow_batches()) > 1) {
    nirog_wow_admin_form('move', $id);
    echo '<p><label>Move to <select name="batch">';
    foreach (array_keys(nirog_wow_batches()) as $name) {
      echo '<option' . selected(nirog_wow_get($id, 'batch'), (string) $name, false) . '>' . esc_html($name) . '</option>';
    }
    echo '</select></label> <button class="button">Move</button>' . ($circle ? ' Their whole Circle moves with them.' : '') . '</p></form>';
  }
  if ('unclaimed' !== $status) {
    echo '<h2>Details</h2>';
    nirog_wow_admin_form('edit', $id);
    echo '<table class="form-table"><tbody>';
    foreach (['name' => 'Name', 'email' => 'Email', 'code' => 'Country code', 'phone' => 'WhatsApp number'] as $key => $label) {
      echo '<tr><th><label for="nbw-' . $key . '">' . $label . '</label></th><td><input class="regular-text" id="nbw-' . $key . '" name="' . $key . '" value="' . esc_attr(nirog_wow_get($id, $key)) . '"></td></tr>';
    }
    echo '<tr><th><label for="nbw-note">Private note</label></th><td><textarea class="large-text" rows="3" id="nbw-note" name="note">' . esc_textarea(nirog_wow_get($id, 'note')) . '</textarea></td></tr></tbody></table><button class="button">Save details</button></form>';
  }
  echo '<h2>History</h2><table class="widefat striped" style="max-width:720px"><tbody>';
  foreach (array_reverse((array) (nirog_wow_get($id, 'log') ?: [])) as [$at, $text]) {
    echo '<tr><td style="width:160px">' . esc_html(wp_date('j M Y, g:i a', $at)) . '</td><td>' . esc_html($text) . '</td></tr>';
  }
  echo '</tbody></table>';
}

function nirog_wow_admin_add_tab() {
  echo '<h2>Add someone who paid another way</h2><p>For UPI, cash or a bank transfer. Their place opens at once and they get the welcome email. The website does not make a GST invoice for this payment, so please make one yourself.</p>';
  nirog_wow_admin_form('add');
  echo '<table class="form-table"><tbody>';
  foreach (['name' => ['Name', ''], 'email' => ['Email', ''], 'code' => ['Country code', '+91'], 'phone' => ['WhatsApp number', ''], 'amount' => ['Amount paid (₹)', nirog_wow_prices()['base']], 'circle' => ['Circle code, if they are joining one', '']] as $key => [$label, $value]) {
    echo '<tr><th><label for="nbw-' . $key . '">' . esc_html($label) . '</label></th><td><input class="regular-text" id="nbw-' . $key . '" name="' . $key . '" value="' . esc_attr($value) . '"></td></tr>';
  }
  echo '<tr><th><label for="nbw-note">Private note</label></th><td><textarea class="large-text" rows="3" id="nbw-note" name="note"></textarea></td></tr></tbody></table><button class="button button-primary">Open their place</button></form>';
}

function nirog_wow_admin_messages_tab() {
  echo '<h2>Emails people receive</h2><p>Words in double curly brackets, such as {{name}}, are filled in for each person. A line like [Open my WoW page] {{page}} becomes a button. Empty a box and save to bring back the original words.</p>';
  nirog_wow_admin_form('messages');
  foreach (nirog_wow_messages() as $key => $message) {
    $base = 'message[' . $key . ']';
    echo '<details><summary>' . esc_html($message['when']) . ($message['off'] ? ' (switched off)' : '') . '</summary><p><label><input type="checkbox" name="' . esc_attr($base) . '[on]" value="1"' . checked(!$message['off'], true, false) . '> Send this email</label></p><p><label>Subject<br><input class="large-text" name="' . esc_attr($base) . '[subject]" value="' . esc_attr($message['subject']) . '"></label></p><p><label>Message<br><textarea class="large-text" rows="14" name="' . esc_attr($base) . '[body]">' . esc_textarea($message['body']) . '</textarea></label></p></details>';
  }
  echo '<p><button class="button button-primary">Save messages</button></p></form>';
}

function nirog_wow_admin_settings_tab() {
  $settings = nirog_wow_settings();
  $groups = [
    'Joining' => [
      'open' => ['People can join', 'check', 'Untick to close joining. The page then offers a WhatsApp message instead.'],
      'group_link' => ['WhatsApp group link', 'url', 'For batches that do not have a group link of their own. Dates and places are in Programme and batches.'],
      'lessons_url' => ['Lessons link', 'url', 'Only needed if lessons are not in the Courses plugin.'],
    ],
    'Prices' => [
      'regular_price' => ['Regular price (₹)', 'number', ''],
      'founding_price' => ['Founding price (₹)', 'number', ''],
      'founding_places' => ['Founding places', 'number', 'When these are taken, the site changes to the regular price by itself.'],
      'extra_joined' => ['Places already taken outside the website', 'number', 'Only count real people. They are added to the number on the site.'],
      'bar_from' => ['Show the count of places from', 'number', 'Until this many people have joined, the site only says how many places there are.'],
      'circle3' => ['Extra off for a Circle of three or four (%)', 'number', ''],
      'circle5' => ['Extra off for a Circle of five or more (%)', 'number', ''],
    ],
    'Circles and refunds' => [
      'guarantee_days' => ['Money-back guarantee (days)', 'number', 'The website says 7 days in several places. Change the words too if you change this.'],
      'circle_days' => ['Days a Circle has to fill up, at least', 'number', 'A Circle can always fill up until the first day of lessons. This is for Circles that begin later.'],
      'decide_days' => ['Days to choose when a Circle is too small', 'number', ''],
      'circle_max' => ['Most people in one Circle', 'number', 'A Circle can have any number from two up to this.'],
      'forgive_one' => ['If one person leaves a complete Circle, the others pay nothing more', 'check', ''],
      'pause_unpaid' => ['Pause lessons if the difference is not settled in time', 'check', ''],
      'auto_refund' => ['Send refunds by itself, without approval', 'check', 'We suggest leaving this off until a few refunds have gone well.'],
    ],
    'On the website' => [
      'video_url' => ['WoW video link', 'url', 'Leave empty to show the video that comes with the theme. To use another one, paste a YouTube, Vimeo or mp4 link.'],
      'qualifications' => ['Gautam’s qualifications', 'textarea', 'Shown on the Founder’s story page once you add them.'],
      'hide_store' => ['Hide the store', 'check', ''],
      'hide_programmes' => ['Hide the older programme pages', 'check', ''],
    ],
    'Contact and tax' => [
      'whatsapp' => ['Team WhatsApp number, with country code', 'text', ''],
      'reply_email' => ['Replies go to', 'text', ''],
      'team_email' => ['Tell these people about joins and refunds', 'text', 'Separate several emails with commas. If empty, the site’s admin email is used.'],
      'gst' => ['GST included in the price (%)', 'number', 'Please confirm this with your accountant.'],
      'sac' => ['SAC code on the invoice', 'text', 'Please confirm this with your accountant.'],
      'webhook_url' => ['Webhook link', 'url', 'Optional. Sends each event to a WhatsApp or automation service.'],
      'webhook_secret' => ['Webhook secret', 'text', ''],
    ],
  ];
  nirog_wow_admin_form('settings');
  foreach ($groups as $title => $fields) {
    echo '<h2>' . esc_html($title) . '</h2><table class="form-table"><tbody>';
    foreach ($fields as $key => [$label, $type, $help]) {
      $name = 'wow[' . $key . ']';
      $value = $settings[$key];
      echo '<tr><th scope="row"><label for="nbw-' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
      if ('check' === $type) {
        echo '<input type="checkbox" id="nbw-' . esc_attr($key) . '" name="' . esc_attr($name) . '" value="yes"' . checked($value, 'yes', false) . '>';
      } elseif ('textarea' === $type) {
        echo '<textarea class="large-text" rows="3" id="nbw-' . esc_attr($key) . '" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>';
      } else {
        echo '<input class="regular-text" type="' . esc_attr($type) . '" id="nbw-' . esc_attr($key) . '" name="' . esc_attr($name) . '" value="' . esc_attr('datetime-local' === $type ? str_replace(' ', 'T', $value) : $value) . '">';
      }
      echo ($help ? '<p class="description">' . esc_html($help) . '</p>' : '') . '</td></tr>';
    }
    echo '</tbody></table>';
  }
  echo '<p><button class="button button-primary">Save settings</button></p></form>';
}
