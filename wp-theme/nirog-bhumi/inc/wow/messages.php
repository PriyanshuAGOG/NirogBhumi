<?php
/**
 * Every message WoW sends by itself, the page where the words can be changed,
 * and the notes the team gets.
 *
 * The words are plain text. A blank line starts a new paragraph. A line like
 * "[Open my page] {{page}}" becomes a button.
 */

if (!defined('ABSPATH')) {
  exit;
}

function nirog_wow_message_defaults() {
  return [
    'welcome_solo' => ['Joining alone, just paid', 'You are in. Welcome to WoW', "Namaste {{name}},\n\nYour place in WoW is confirmed. We have received {{paid}}, and your invoice is attached.\n\n{{start_line}}\n\n{{login_line}}\n\n[Open my WoW page] {{page}}\n\nYour page has everything in one place: your start date, your lessons and your money-back guarantee. Please keep this email, as the link is only for you.\n\nWould you like company? Invite family or friends from your page. When three or more of you stay, each of you gets the Circle price, and we return your difference.\n\nUntil then, eat well and do not worry about getting anything right.\n\nGautam and the Nirog Bhumi team"],
    'welcome_lead' => ['Started a Circle, each person pays', 'Your Circle has begun. Now bring them in', "Namaste {{name}},\n\nYour place is confirmed. We have received {{paid}}, and your invoice is attached.\n\nNow share this link with the people you would like beside you. Each person pays {{each}} and joins you:\n\n{{circle_link}}\n\n[Share it on WhatsApp] {{circle_share}}\n\nYour Circle stays open until {{closes}}, so there is no hurry. If it is smaller than planned after the first week of lessons, we will write to you once, and you can choose what suits you.\n\n{{start_line}}\n\n{{login_line}}\n\nYou can see who has joined on your own page:\n\n[Open my WoW page] {{page}}\n\nGautam and the Nirog Bhumi team"],
    'welcome_lead_all' => ['Paid for a whole Circle', 'All {{size}} places are yours. Now bring them in', "Namaste {{name}},\n\nWhat a lovely thing to do. All {{size}} places are paid and held. We have received {{paid}}, and your invoice is attached.\n\nShare this link so that the others can add their own details. They pay nothing:\n\n{{circle_link}}\n\n[Share it on WhatsApp] {{circle_share}}\n\n{{start_line}}\n\n{{login_line}}\n\n[Open my WoW page] {{page}}\n\nGautam and the Nirog Bhumi team"],
    'welcome_friend' => ['Joined a friend\'s Circle', 'You are in {{lead}}\'s Circle. Welcome to WoW', "Namaste {{name}},\n\nYou have joined {{lead}}'s Circle, and your place in WoW is confirmed. {{paid_line}}\n\n{{start_line}}\n\n{{login_line}}\n\n[Open my WoW page] {{page}}\n\nPlease keep this email, as the link to your page is only for you.\n\nGautam and the Nirog Bhumi team"],
    'friend_joined' => ['To the lead, when a friend joins', '{{friend}} has joined your Circle', "Namaste {{name}},\n\n{{friend}} is in. {{seats_line}}\n\n[See your Circle] {{page}}\n\nThe Nirog Bhumi team"],
    'invite' => ['Invitation to a friend, sent for someone in a Circle', '{{friend}} would like you to join WoW together', "Namaste {{name}},\n\n{{friend}} has joined WoW, an eight-week online programme by Nirog Bhumi to make friends with food again, and has asked us to invite you too. There are no forbidden foods and no calorie counting.\n\n{{price_line}}\n\n{{start_line}}\n\n[See the invitation] {{invite_link}}\n\n{{friend}} gave us your email only for this invitation. We will not add you to any list. If it is not for you, you can say so on that page, and we will not write again.\n\nThe Nirog Bhumi team"],
    'invite_again' => ['The one reminder to an invited friend', '{{friend}} is keeping a place for you in WoW', "Namaste {{name}},\n\nA gentle reminder that {{friend}} would like you to join WoW together.\n\n{{price_line}}\n\n{{start_line}}\n\n[See the invitation] {{invite_link}}\n\nThis is our only reminder.\n\nThe Nirog Bhumi team"],
    'more_places' => ['Paid for more places in a Circle', 'Your new places are ready', "Namaste {{name}},\n\nWe have received {{paid}}, and your invoice is attached. Your Circle now has {{size}} places, and all of them are paid.\n\nShare the same link with your new people. They pay nothing:\n\n{{circle_link}}\n\n[Share it on WhatsApp] {{circle_share}}\n\n[Open my WoW page] {{page}}\n\nThe Nirog Bhumi team"],
    'circle_full' => ['When a Circle fills up', 'Your Circle is complete', "Namaste {{name}},\n\nEveryone is here. Your Circle of {{people}} is complete, and your Circle price is confirmed.\n\n{{start_line}}\n\n[Open my WoW page] {{page}}\n\nGautam and the Nirog Bhumi team"],
    'circle_reminder' => ['Circle still has open places', '{{open_places}} still open in your Circle', "Namaste {{name}},\n\nYour Circle has {{open_places}} open, until {{closes}}. Sometimes people simply miss a message, so a small nudge helps.\n\n[Send the link again] {{circle_share}}\n\nYou can invite anyone. It does not have to be the person you first thought of.\n\n[See your Circle] {{page}}\n\nThe Nirog Bhumi team"],
    'seats_waiting' => ['Paid places without details yet', '{{open_places}} waiting for your people', "Namaste {{name}},\n\nYou have paid for {{open_places}} that nobody has used yet. Your people only need to open the link and add their details. They pay nothing.\n\n[Send the link again] {{circle_share}}\n\n[See your Circle] {{page}}\n\nThe Nirog Bhumi team"],
    'circle_short' => ['Circle is smaller than planned', 'Your Circle is smaller than planned. You choose what happens next', "Namaste {{name}},\n\nThe first week is over, and your Circle has {{people}}. The price you paid was for {{size}} people. Your place is safe, and we only ask this once. Please choose what suits you by {{decide_by}}:\n\n1. Invite someone else. If the place fills, nobody pays anything more.\n\n2. Pay the difference of {{owes}} and carry on.\n\n3. Take a full refund, even though the first week is over. We will not ask why.\n\n[Choose on my page] {{page}}\n\nIf you would like to talk it over, just reply to this email.\n\nThe Nirog Bhumi team"],
    'circle_short_reminder' => ['Reminder to choose', 'A small thing to settle by {{decide_by}}', "Namaste {{name}},\n\nThis is a gentle reminder. Your Circle has {{people}} for now, so your place has a difference of {{owes}}. You can invite someone, pay the difference, or take a full refund. Please choose by {{decide_by}}.\n\n[Choose on my page] {{page}}\n\nThe Nirog Bhumi team"],
    'paused' => ['Lessons paused, difference not paid', 'We have paused your lessons for now', "Namaste {{name}},\n\nWe have not heard from you about your Circle, so your lessons are resting for now. Nothing is lost. The moment you pay the difference of {{owes}}, or a new friend fills the place, they open again.\n\n[Open my WoW page] {{page}}\n\nIf something is making this difficult, please reply and tell us. We would rather find a way than lose you.\n\nThe Nirog Bhumi team"],
    'difference_paid' => ['Difference received', 'Thank you. Your place is settled', "Namaste {{name}},\n\nWe have received {{paid}}, and your invoice is attached. Your place is settled and there is nothing more to do.\n\nIf your Circle fills up again before the first week of lessons is over, we will return this difference to you.\n\n[Open my WoW page] {{page}}\n\nThe Nirog Bhumi team"],
    'unpaid_first' => ['Form filled, payment not finished (1 hour)', 'Your WoW place is not confirmed yet', "Namaste {{name}},\n\nYou filled in the form for WoW, but the payment did not finish. This happens often, and nothing is lost. Your details are saved, so you only need to pay.\n\n[Finish joining] {{page}}\n\nIf money has left your account, please do not pay again. Reply to this email and we will look into it.\n\nYou are covered by our 7-day money-back guarantee.\n\nThe Nirog Bhumi team"],
    'unpaid_last' => ['Form filled, payment not finished (next day)', 'Would you still like to join WoW?', "Namaste {{name}},\n\nYour WoW form is still saved. {{places_line}}\n\n[Finish joining] {{page}}\n\nIf something is holding you back, reply and ask us. A real person will answer. And if WoW is not for you right now, you do not need to do anything. This is our last reminder.\n\nThe Nirog Bhumi team"],
    'start_date' => ['Start date announced or changed', 'Your first WoW lesson is on {{start}}', "Namaste {{name}},\n\nWe begin on {{start}}. Please keep a little time free that day.\n\nYour money-back guarantee runs until {{guarantee}}, so you can try the first week without any worry.\n\n{{login_line}}\n\n[Open my WoW page] {{page}}\n\nGautam and the Nirog Bhumi team"],
    'starts_tomorrow' => ['The day before lessons begin', 'We begin tomorrow', "Namaste {{name}},\n\nWoW begins tomorrow. There is nothing to prepare, nothing to buy and nothing to give up tonight. Eat your dinner in peace.\n\n{{login_line}}\n\n[Open my WoW page] {{page}}\n\nSee you tomorrow,\nGautam and the Nirog Bhumi team"],
    'check_in' => ['Day five of lessons', 'How is your first week?', "Namaste {{name}},\n\nYou are a few days in. How is it going? Reply to this email and tell us. We read every answer.\n\nIf you are behind, that is all right. Just begin again from today's lesson.\n\nAnd if you feel WoW is not for you, your money-back guarantee is open until the end of {{guarantee}}. You can ask on your page, and we will not ask why.\n\n[Open my WoW page] {{page}}\n\nGautam and the Nirog Bhumi team"],
    'refund_asked' => ['Refund requested', 'We have your refund request', "Namaste {{name}},\n\nWe have received your request. {{refund}} will go back to the way it was paid, usually within 7 to 14 working days. Your bank may take a little longer. We will write again when it is on its way.\n\nIf you change your mind before then, you can keep your place from your page.\n\n[Open my WoW page] {{page}}\n\nThank you for giving WoW a try.\n\nThe Nirog Bhumi team"],
    'refund_done' => ['Refund sent', 'Your refund of {{amount}} is on its way', "Namaste {{name}},\n\nWe have sent {{amount}} back to the way it was paid. It usually reaches you within 7 to 14 working days, and your bank may take a little longer.\n\nThank you for trying WoW. You are always welcome back.\n\nThe Nirog Bhumi team"],
    'place_ended' => ['Place in a paid Circle has ended', 'Your place in WoW has ended', "Namaste {{name}},\n\nYour place in {{lead}}'s Circle has ended, and the fee has gone back to the person who paid it. Your lessons are now closed.\n\nIf you would like to carry on by yourself, you are very welcome:\n\n[Join WoW] {{join}}\n\nThe Nirog Bhumi team"],
    'give_back' => ['Circle price came down, difference returned', 'We are returning {{amount}} to you', "Namaste {{name}},\n\nYour Circle came together, so your price has come down. We have sent {{amount}} back to the way you paid. It usually reaches you within 7 to 14 working days.\n\nThe Nirog Bhumi team"],
    'place_link' => ['Link to their page, on request', 'The link to your WoW page', "Namaste {{name}},\n\nHere is the link to your own WoW page. Please keep it to yourself.\n\n[Open my WoW page] {{page}}\n\nIf you did not ask for this, you can ignore it.\n\nThe Nirog Bhumi team"],
  ];
}

function nirog_wow_messages() {
  $saved = (array) get_option('nirog_wow_messages', []);
  $messages = [];
  foreach (nirog_wow_message_defaults() as $key => [$when, $subject, $body]) {
    $messages[$key] = [
      'when' => $when,
      'subject' => !empty($saved[$key]['subject']) ? $saved[$key]['subject'] : $subject,
      'body' => !empty($saved[$key]['body']) ? $saved[$key]['body'] : $body,
      'off' => !empty($saved[$key]['off']),
    ];
  }
  return $messages;
}

/** "one place", "2 places": counts read better in words at the start. */
function nirog_wow_places_text($count) {
  return 1 === (int) $count ? 'one place' : (int) $count . ' places';
}

function nirog_wow_people_text($count) {
  return 1 === (int) $count ? 'one person' : (int) $count . ' people';
}

/** The WhatsApp message a lead sends to friends. */
function nirog_wow_share_url($circle) {
  $lead = (int) nirog_wow_get($circle, 'lead');
  $paid = 'all' === nirog_wow_get($circle, 'pay');
  $text = $paid
    ? "I have joined WoW, an eight-week online programme by Nirog Bhumi to make friends with food again, and I have kept a place for you. It is already paid. Add your details here:\n"
    : "I have joined WoW, an eight-week online programme by Nirog Bhumi to make friends with food again. No forbidden foods and no calorie counting. Would you do it with me? Your price with this link is " . nirog_wow_rupees(nirog_wow_circle_join_price($circle)) . ":\n";
  return 'https://wa.me/?text=' . rawurlencode($text . nirog_wow_circle_url($circle));
}

/** Values for the {{words}} in messages about this person. */
function nirog_wow_message_words($id, $extra = []) {
  $circle = (int) nirog_wow_get($id, 'circle');
  $start = nirog_wow_timestamp(nirog_wow_batch_start(nirog_wow_get($id, 'batch')));
  $order = !empty($extra['order']) ? wc_get_order($extra['order']) : wc_get_order((int) nirog_wow_get($id, 'order'));
  $group = nirog_wow_batch_group(nirog_wow_get($id, 'batch'));
  $lessons = nirog_wow_lessons_url();
  $owes = nirog_wow_member_owes($id);
  $prices = nirog_wow_prices();

  $login = $lessons ? 'You will find your lessons here: ' . $lessons . '. Log in with this email address.' : 'We will send your login before the first lesson.';
  if ($group) {
    $login .= "\n\nThis is our WhatsApp group: " . $group;
  }
  $words = [
    'name' => nirog_wow_get($id, 'name') ? nirog_wow_first_name($id) : '',
    'page' => nirog_wow_place_url($id),
    'join' => nirog_wow_url('join/'),
    'paid' => $order ? nirog_wow_rupees($order->get_total()) : '',
    'paid_line' => $order ? 'We have received ' . nirog_wow_rupees($order->get_total()) . ', and your invoice is attached.' : 'Your place was a gift, so there is nothing to pay.',
    'start' => $start ? nirog_wow_date($start) : 'a date we will tell you soon',
    'batch' => nirog_wow_get($id, 'batch'),
    'start_line' => nirog_wow_begins(nirog_wow_get($id, 'batch')) . ($start ? '' : ' Your 7-day money-back guarantee only begins with the first lesson, and you can also change your mind before that.'),
    'login_line' => $login,
    'guarantee' => nirog_wow_guarantee_end($id) ? nirog_wow_date(nirog_wow_guarantee_end($id)) : 'seven days after the first lesson',
    'owes' => $owes ? nirog_wow_rupees($owes) : '',
    'refund' => nirog_wow_rupees((float) nirog_wow_get((int) nirog_wow_get($id, 'refund_by') ?: $id, 'refund_amount')),
    'amount' => isset($extra['amount']) ? nirog_wow_rupees($extra['amount']) : '',
    'friend' => !empty($extra['friend']) ? nirog_wow_first_name($extra['friend']) : '',
    'places_line' => $prices['counted'] ? 'Only ' . nirog_wow_places_text($prices['left']) . ' left at the founding price.' : ($prices['founding'] ? 'The founding price of ' . nirog_wow_rupees($prices['base']) . ' is for the first ' . $prices['total_places'] . ' people.' : ''),
    'lead' => 'your friend', 'size' => '', 'people' => '', 'others' => '', 'each' => '', 'closes' => '', 'decide_by' => '',
    'open_places' => '', 'seats_line' => '', 'circle_link' => '', 'circle_share' => '',
  ];
  if ($circle) {
    $paid_all = 'all' === nirog_wow_get($circle, 'pay');
    $size = (int) nirog_wow_get($circle, 'size');
    $people = nirog_wow_circle_count($circle);
    $open = $paid_all ? count(nirog_wow_circle_members($circle, ['unclaimed'])) : max(0, $size - $people);
    $words = [
      'lead' => nirog_wow_first_name((int) nirog_wow_get($circle, 'lead')),
      'size' => (string) $size,
      'people' => 'circle_full' === ($extra['key'] ?? '') ? (string) $people : nirog_wow_people_text($people),
      'others' => (string) ($size - 1),
      'each' => nirog_wow_rupees(nirog_wow_circle_join_price($circle)),
      'closes' => nirog_wow_circle_closes($circle) ? nirog_wow_date(nirog_wow_circle_closes($circle)) : 'lessons begin',
      'decide_by' => nirog_wow_date(nirog_wow_get($circle, 'decide_by')),
      'open_places' => nirog_wow_places_text($open),
      'seats_line' => $open ? ucfirst(nirog_wow_places_text($open)) . (1 === $open ? ' is' : ' are') . ' still waiting.' : 'There are now ' . $people . ' of you.',
      'circle_link' => nirog_wow_circle_url($circle),
      'circle_share' => nirog_wow_share_url($circle),
    ] + $words;
  }
  return $words;
}

function nirog_wow_fill($text, $words) {
  if (isset($words['name']) && '' === $words['name']) {
    $text = preg_replace('/Namaste \{\{name\}\}[,.]?\s*/', '', $text); // No greeting when we do not know the name.
  }
  $pairs = [];
  foreach ($words as $key => $value) {
    $pairs['{{' . $key . '}}'] = (string) $value;
  }
  return strtr($text, $pairs);
}

/** Turns the plain words into the email people see. */
function nirog_wow_message_html($text) {
  $html = '';
  foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $text))) as $block) {
    $block = trim($block);
    if ('' === $block) {
      continue;
    }
    if (preg_match('/^\[([^\]]+)\]\s*(https?:\S+)$/', $block, $match)) {
      $html .= '<p style="margin:26px 0"><a href="' . nirog_wow_link($match[2]) . '" style="display:inline-block;background:#314936;color:#f8f6ef;text-decoration:none;font-weight:600;font-size:17px;line-height:24px;padding:14px 26px;border-radius:2px">' . esc_html($match[1]) . '</a></p>';
      continue;
    }
    $html .= '<p style="margin:0 0 18px">' . nl2br(make_clickable(esc_html($block))) . '</p>';
  }
  return '<!doctype html><html lang="en"><body style="margin:0;background:#eee8dc"><div style="padding:28px 14px"><div style="max-width:560px;margin:0 auto;background:#f8f6ef;padding:34px 30px;font-family:Mukta,Segoe UI,Arial,sans-serif;font-size:17px;line-height:28px;color:#304535">'
    . '<p style="margin:0 0 26px"><img src="' . esc_url(get_template_directory_uri() . '/assets/img/site/logo.png') . '" alt="Nirog Bhumi" width="150" style="display:block;width:150px;height:auto;border:0"></p>'
    . $html
    . '<p style="margin:30px 0 0;padding-top:18px;border-top:1px solid #d8d0c0;font-size:14px;line-height:22px;color:#5d6b5f">Nirog Bhumi Private Limited, Jaipur. Questions? Reply to this email, or message us on <a href="' . esc_url(nb_whatsapp_url()) . '" style="color:#304535">WhatsApp</a>.</p>'
    . '</div></div></body></html>';
}

function nirog_wow_message_text($text) {
  return trim(preg_replace('/^\[([^\]]+)\]\s*(https?:\S+)$/m', '$1: $2', $text));
}

function nirog_wow_mail($key, $id, $extra = []) {
  $message = nirog_wow_messages()[$key] ?? null;
  $email = nirog_wow_get($id, 'email');
  if (!$message || $message['off'] || !is_email($email)) {
    return false;
  }
  $words = nirog_wow_message_words($id, $extra + ['key' => $key]);
  $subject = nirog_wow_fill($message['subject'], $words);
  // Places that open with a count read better as a sentence.
  $subject = mb_strtoupper(mb_substr($subject, 0, 1)) . mb_substr($subject, 1);
  $body = nirog_wow_fill($message['body'], $words);

  $files = [];
  if (in_array($key, ['welcome_solo', 'welcome_lead', 'welcome_lead_all', 'welcome_friend', 'difference_paid', 'more_places'], true)) {
    $order_id = (int) ($extra['order'] ?? nirog_wow_get($id, 'order'));
    $path = $order_id ? nirog_bhumi_create_order_invoice_pdf($order_id) : '';
    if ($path && is_readable($path)) {
      $files['Nirog-Bhumi-invoice.pdf'] = $path;
    }
  }
  $sent = wp_mail($email, $subject, nirog_wow_message_html($body), [
    'Content-Type: text/html; charset=UTF-8',
    'Reply-To: Nirog Bhumi <' . nirog_wow_setting('reply_email') . '>',
  ], $files);
  $marks = (array) (nirog_wow_get($id, 'sent') ?: []);
  $marks[$key] = time();
  nirog_wow_set($id, ['sent' => $marks]);
  nirog_wow_log($id, ($sent ? 'Email sent: ' : 'Email could NOT be sent: ') . $message['when'] . '.');
  nirog_wow_webhook('message.' . $key, $id, ['subject' => $subject, 'text' => nirog_wow_message_text($body)]);
  return $sent;
}

function nirog_wow_was_sent($id, $key) {
  $marks = (array) (nirog_wow_get($id, 'sent') ?: []);
  return !empty($marks[$key]);
}

/**
 * Sends each event to an address of your choice, so a WhatsApp service or a
 * spreadsheet tool can act on it. Off until an address is saved in Settings.
 */
function nirog_wow_webhook($event, $id, $extra = []) {
  $url = nirog_wow_setting('webhook_url');
  if (!$url) {
    return;
  }
  $circle = (int) nirog_wow_get($id, 'circle');
  $body = wp_json_encode($extra + [
    'event' => $event, 'time' => gmdate('c'),
    'name' => nirog_wow_get($id, 'name'), 'email' => nirog_wow_get($id, 'email'), 'whatsapp' => nirog_wow_member_whatsapp($id),
    'status' => nirog_wow_get($id, 'status'), 'circle' => $circle ? nirog_wow_get($circle, 'code') : '',
    'page' => nirog_wow_place_url($id),
  ]);
  wp_safe_remote_post($url, [
    'blocking' => false, 'timeout' => 5, 'body' => $body,
    'headers' => ['Content-Type' => 'application/json', 'X-Nirog-Signature' => hash_hmac('sha256', $body, (string) nirog_wow_setting('webhook_secret'))],
  ]);
}

/* -------------------------------------------------------------------------
 * Notes to the team
 * ---------------------------------------------------------------------- */

function nirog_wow_admin_url($args = []) {
  return add_query_arg(['page' => 'nirog-wow'] + $args, admin_url('admin.php'));
}

/** A WhatsApp welcome, ready to send with one tap from the team's phone. */
function nirog_wow_whatsapp_welcome($id) {
  $words = nirog_wow_message_words($id);
  $text = 'Namaste' . ('' === $words['name'] ? '' : ' ' . $words['name']) . ", this is Nirog Bhumi. Your place in WoW is confirmed. {$words['start_line']}\n\n{$words['login_line']}\n\nYour own WoW page: {$words['page']}";
  return 'https://wa.me/' . nirog_wow_member_whatsapp($id) . '?text=' . rawurlencode($text);
}

function nirog_wow_tell_team($event, $id) {
  $circle = (int) nirog_wow_get($id, 'circle');
  $name = nirog_wow_get($id, 'name');
  $titles = [
    'joined' => 'WoW: ' . $name . ' has joined',
    'refund_asked' => 'WoW: ' . $name . ' would like a refund',
    'refund_waiting' => 'WoW: ' . $name . ' is still waiting for a refund',
    'stayed' => 'WoW: ' . $name . ' has decided to stay',
    'paid_twice' => 'WoW: ' . $name . ' seems to have paid twice. Please check',
  ];
  $lines = [
    'Name: ' . $name,
    'WhatsApp: ' . trim(nirog_wow_get($id, 'code') . ('+' === nirog_wow_get($id, 'code') ? '' : ' ') . nirog_wow_get($id, 'phone')),
    'Email: ' . nirog_wow_get($id, 'email'),
    'Paid: ' . nirog_wow_rupees(nirog_wow_member_paid($id)),
  ];
  if ($circle) {
    $lines[] = sprintf('Circle: %s, %d of %d places filled, %s', nirog_wow_get($circle, 'code'), nirog_wow_circle_count($circle) - count(nirog_wow_circle_members($circle, ['unclaimed'])), nirog_wow_get($circle, 'size'), 'all' === nirog_wow_get($circle, 'pay') ? 'paid by one person' : 'each person pays');
  }
  $body = implode("\n", $lines);
  if ('joined' === $event) {
    $body .= "\n\n[Send the welcome on WhatsApp] " . nirog_wow_whatsapp_welcome($id);
  }
  if (in_array($event, ['refund_asked', 'refund_waiting'], true)) {
    $body .= "\n\n" . implode("\n", nirog_wow_refund_story($id));
    $body .= "\n\nTo return: " . nirog_wow_rupees((float) nirog_wow_get($id, 'refund_amount')) . '. Nothing is sent until you approve it.';
    if (nirog_wow_get($id, 'refund_reason')) {
      $body .= "\n\nTheir words: " . nirog_wow_get($id, 'refund_reason');
    }
    if (nirog_wow_used_guarantee($id)) {
      $body .= "\n\nPlease note: someone with this email or number has used the money-back guarantee before.";
    }
  }
  if ('paid_twice' === $event) {
    $body .= "\n\nThis person already has a place, and a second payment has just arrived. The second one was not given a place. Please check it, and return it from the order in WooCommerce.";
  }
  $body .= "\n\n[Open in WordPress] " . nirog_wow_admin_url(['person' => $id]);
  wp_mail(nirog_wow_team_emails(), $titles[$event] ?? 'WoW', nirog_wow_message_html($body), ['Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . nirog_wow_get($id, 'email')]);
  nirog_wow_webhook('team.' . $event, $id);
}
