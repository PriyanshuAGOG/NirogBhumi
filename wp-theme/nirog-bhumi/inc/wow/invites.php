<?php
/**
 * Inviting people to a Circle.
 *
 * Anyone in a Circle can share its link. They can also give us a name and an
 * email, and we write to that person for them: one invitation and at most one
 * reminder. The invited person can say "not this time", and then we never
 * write to that address about an invitation again.
 *
 * Invitations are kept on the Circle as key => name, email, by, at, again,
 * member (once they join) or no (once they decline). They are deleted when
 * the Circle's price is final.
 */

if (!defined('ABSPATH')) {
  exit;
}

function nirog_wow_invites($circle) {
  return array_filter((array) (nirog_wow_get($circle, 'invites') ?: []), 'is_array');
}

function nirog_wow_invite_mark($email) {
  return wp_hash('invite|' . strtolower(trim($email)));
}

/** What the lead sees next to each person they invited. */
function nirog_wow_invite_status($invite) {
  if (!empty($invite['member'])) {
    return 'Joined';
  }
  if (!empty($invite['no'])) {
    return 'Not this time';
  }
  return !empty($invite['again']) ? 'Reminded on ' . nirog_wow_date($invite['again'], 'j F') : 'Invited on ' . nirog_wow_date($invite['at'], 'j F');
}

/** Can we still write to this person once more? */
function nirog_wow_can_remind($invite) {
  return empty($invite['member']) && empty($invite['no']) && empty($invite['again']) && time() - (int) $invite['at'] > DAY_IN_SECONDS;
}

/** Sends the invitation, or its one reminder. */
function nirog_wow_send_invite($circle, $key, $again = false) {
  $invites = nirog_wow_invites($circle);
  $invite = $invites[$key] ?? null;
  $message = nirog_wow_messages()[$again ? 'invite_again' : 'invite'];
  if (!$invite || $message['off'] || in_array(nirog_wow_invite_mark($invite['email']), (array) get_option('nirog_wow_no_invites', []), true)) {
    return false;
  }
  $gift = 'all' === nirog_wow_get($circle, 'pay');
  $price = nirog_wow_circle_join_price($circle);
  $regular = (int) nirog_wow_setting('regular_price');
  $words = [
    'name' => preg_split('/\s+/', trim($invite['name']))[0],
    'friend' => nirog_wow_first_name((int) $invite['by']),
    'price_line' => $gift
      ? 'Your place is already paid for, so you only need to add your details.'
      : 'With this invitation your price is ' . nirog_wow_rupees($price) . ($price < $regular ? ' instead of ' . nirog_wow_rupees($regular) : '') . ', for all eight weeks. You also have a 7-day money-back guarantee, counted from the first lesson.',
    'start_line' => nirog_wow_begins(nirog_wow_get($circle, 'batch')),
    'invite_link' => add_query_arg('i', $key, nirog_wow_circle_url($circle)),
  ];
  return wp_mail($invite['email'], nirog_wow_fill($message['subject'], $words), nirog_wow_message_html(nirog_wow_fill($message['body'], $words)), [
    'Content-Type: text/html; charset=UTF-8',
    'Reply-To: Nirog Bhumi <' . nirog_wow_setting('reply_email') . '>',
  ]);
}

/** Someone in the Circle asks us to write to their friends. Returns how many were invited, or an error. */
function nirog_wow_invite_people($member, $names, $emails) {
  $circle = (int) nirog_wow_get($member, 'circle');
  if (!$circle || 'active' !== nirog_wow_get($member, 'status') || !nirog_wow_circle_accepts($circle)) {
    return new WP_Error('closed', 'This Circle cannot take more people now.');
  }
  $invites = nirog_wow_invites($circle);
  $known = array_column($invites, 'email');
  $new = [];
  foreach (array_slice(array_values($emails), 0, 10) as $n => $email) {
    $typed = trim((string) $email);
    $name = mb_substr(trim(sanitize_text_field((string) (array_values($names)[$n] ?? ''))), 0, 60);
    if ('' === $typed && '' === $name) {
      continue;
    }
    $email = strtolower(sanitize_email($typed));
    if (!is_email($email) || '' === $name) {
      return new WP_Error('fields', 'Please write a name and a full email address for each person. Nothing has been sent yet.');
    }
    if (!in_array($email, $known, true) && $email !== nirog_wow_get($member, 'email')) {
      $known[] = $email;
      $new[] = ['name' => $name, 'email' => $email, 'by' => (int) $member, 'at' => time()];
    }
  }
  if (!$new) {
    return new WP_Error('none', 'You have already invited these people. You can send each of them one reminder below.');
  }
  if (count($invites) + count($new) > 100 || nirog_wow_too_many('invite|' . $member, 10)) {
    return new WP_Error('many', 'That is a lot of invitations in a short time. Please share the link on WhatsApp instead.');
  }
  $keys = [];
  foreach ($new as $invite) {
    $keys[] = $key = strtolower(wp_generate_password(20, false));
    $invites[$key] = $invite;
  }
  nirog_wow_set($circle, ['invites' => $invites]);
  $sent = 0;
  foreach ($keys as $key) {
    $sent += nirog_wow_send_invite($circle, $key) ? 1 : 0;
  }
  nirog_wow_log($member, sprintf('Invited %s by email.', nirog_wow_people_text(count($keys))));
  return count($keys);
}

function nirog_wow_remind_invited($member, $key) {
  $circle = (int) nirog_wow_get($member, 'circle');
  $invites = nirog_wow_invites($circle);
  if (!isset($invites[$key]) || (int) $invites[$key]['by'] !== (int) $member || !nirog_wow_can_remind($invites[$key]) || !nirog_wow_circle_accepts($circle)) {
    return false;
  }
  $invites[$key]['again'] = time();
  nirog_wow_set($circle, ['invites' => $invites]);
  return nirog_wow_send_invite($circle, $key, true);
}

/** The invited person said no. Their address is only kept as a mark we cannot read back. */
function nirog_wow_decline_invite($circle, $key) {
  $invites = nirog_wow_invites($circle);
  if (!isset($invites[$key]) || !empty($invites[$key]['member'])) {
    return false;
  }
  $marks = (array) get_option('nirog_wow_no_invites', []);
  $marks[] = nirog_wow_invite_mark($invites[$key]['email']);
  update_option('nirog_wow_no_invites', array_values(array_unique($marks)), false);
  $invites[$key] = ['no' => time(), 'email' => ''] + $invites[$key];
  nirog_wow_set($circle, ['invites' => $invites]);
  return true;
}

/** Marks an invitation as used when its person joins. */
function nirog_wow_invite_joined($circle, $member) {
  $invites = nirog_wow_invites($circle);
  $email = nirog_wow_get($member, 'email');
  $used = (string) nirog_wow_get($member, 'invite');
  foreach ($invites as $key => $invite) {
    if (empty($invite['member']) && ($key === $used || ($email && $invite['email'] === $email))) {
      $invites[$key]['member'] = (int) $member;
      nirog_wow_set($circle, ['invites' => $invites]);
      return;
    }
  }
}

/* -------------------------------------------------------------------------
 * More paid places, for someone who pays for the whole Circle
 * ---------------------------------------------------------------------- */

/** What this many more places cost: the new total for everyone, less what is already paid. */
function nirog_wow_more_price($circle, $more) {
  $people = nirog_wow_circle_count($circle) + $more;
  $total = $people * nirog_wow_each((int) nirog_wow_get($circle, 'base'), $people);
  return max(0, (int) ceil($total - nirog_wow_member_paid((int) nirog_wow_get($circle, 'lead'))));
}

/** How many more places this person can pay for now. */
function nirog_wow_more_places($member) {
  $circle = (int) nirog_wow_get($member, 'circle');
  if (!$circle || 'all' !== nirog_wow_get($circle, 'pay') || (int) nirog_wow_get($circle, 'lead') !== (int) $member || 'active' !== nirog_wow_get($member, 'status')
    || 'yes' !== nirog_wow_setting('open') || !in_array(nirog_wow_get($circle, 'state'), ['gathering', 'full'], true) || nirog_wow_circle_members($circle, ['refund_requested'])) {
    return 0;
  }
  $closes = nirog_wow_circle_closes($circle);
  if ($closes && time() > $closes) {
    return 0;
  }
  return max(0, min(20, nirog_wow_batch_left(nirog_wow_get($circle, 'batch')), (int) nirog_wow_setting('circle_max') - nirog_wow_circle_count($circle)));
}

/** Paid places without a person yet. */
function nirog_wow_add_seats($circle, $count) {
  for ($seat = 0; $seat < $count; $seat++) {
    nirog_wow_create_member([
      'name' => '', 'email' => '', 'code' => '', 'phone' => '', 'status' => 'unclaimed', 'role' => 'friend', 'circle' => $circle,
      'base' => (int) nirog_wow_get($circle, 'base'), 'each' => (int) nirog_wow_get($circle, 'each'),
      'batch' => nirog_wow_get($circle, 'batch'), 'paid_at' => time(),
    ]);
  }
}
