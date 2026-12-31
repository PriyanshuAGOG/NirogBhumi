<?php
/**
 * Leaving WoW: asking for a refund, sending it, and what it means for the
 * other people in a Circle.
 *
 * Whoever paid gets the money back. In a Circle where everyone paid their own
 * way, that is the person leaving, and they always get back all they paid. In
 * a Circle that one person paid for, the payer gets back what they paid less
 * the price of the places that stay, at the price for that many people.
 */

if (!defined('ABSPATH')) {
  exit;
}

/** The person whose order paid for this place. */
function nirog_wow_payer($id) {
  $circle = (int) nirog_wow_get($id, 'circle');
  if ($circle && 'all' === nirog_wow_get($circle, 'pay')) {
    return (int) nirog_wow_get($circle, 'lead');
  }
  return (int) $id;
}

function nirog_wow_can_refund($id) {
  if (!in_array(nirog_wow_get($id, 'status'), ['active', 'paused', 'unclaimed'], true)) {
    return false;
  }
  if (nirog_wow_in_guarantee($id)) {
    return true;
  }
  // The price of their Circle has changed, so this choice stays open to them
  // until they settle it, even if their lessons are already resting.
  return nirog_wow_member_owes($id) > 0;
}

/** Places this person may give back: their own, or any they paid for. */
function nirog_wow_refundable_seats($id) {
  $circle = (int) nirog_wow_get($id, 'circle');
  $all = $circle && 'all' === nirog_wow_get($circle, 'pay') && (int) nirog_wow_get($circle, 'lead') === (int) $id;
  $seats = $all ? nirog_wow_circle_members($circle, ['active', 'paused', 'unclaimed']) : [(int) $id];
  return array_values(array_filter($seats, 'nirog_wow_can_refund'));
}

/** Places this person has already asked to give back, and that are still waiting. */
function nirog_wow_waiting_seats($member) {
  return array_values(array_filter(array_map('intval', (array) nirog_wow_get($member, 'refund_seats')), function ($seat) {
    return $seat && 'refund_requested' === nirog_wow_get($seat, 'status');
  }));
}

/** What giving up these places adds to a request that is already waiting. */
function nirog_wow_refund_adds($member, $seats) {
  $payer = nirog_wow_payer($member);
  $waiting = nirog_wow_waiting_seats($member);
  return nirog_wow_refund_amount($payer, array_merge($waiting, $seats)) - ($waiting ? nirog_wow_refund_amount($payer, $waiting) : 0);
}

/** How much goes back to the payer if these places are given up. */
function nirog_wow_refund_amount($payer, $seats) {
  $circle = (int) nirog_wow_get($payer, 'circle');
  $paid = nirog_wow_member_paid($payer);
  if (!$circle || 'all' !== nirog_wow_get($circle, 'pay')) {
    return $paid;
  }
  $staying = count(array_diff(nirog_wow_circle_members($circle), array_map('intval', $seats)));
  return max(0, round($paid - $staying * nirog_wow_circle_due_each($circle, $staying), 2));
}

/** How a waiting refund was worked out, and what it means for the others, for the team. */
function nirog_wow_refund_story($asker) {
  $seats = nirog_wow_waiting_seats($asker);
  $payer = nirog_wow_payer($asker);
  $circle = (int) nirog_wow_get($payer, 'circle');
  $paid = nirog_wow_member_paid($payer);
  if (!$circle) {
    return ['Paid ' . nirog_wow_rupees($paid) . ', alone. All of it goes back.'];
  }
  $size = (int) nirog_wow_get($circle, 'size');
  if ('all' === nirog_wow_get($circle, 'pay')) {
    $staying = count(array_diff(nirog_wow_circle_members($circle), $seats));
    if (!$staying) {
      return [sprintf('Paid %s for a Circle of %d. Nobody stays, so all of it goes back.', nirog_wow_rupees($paid), $size)];
    }
    $each = nirog_wow_circle_due_each($circle, $staying);
    return [
      sprintf('%s paid %s for a Circle of %d.', nirog_wow_get($payer, 'name'), nirog_wow_rupees($paid), $size),
      1 === $staying ? sprintf('One place stays, at %s.', nirog_wow_rupees($each)) : sprintf('%d places stay, at %s each: %s.', $staying, nirog_wow_rupees($each), nirog_wow_rupees($staying * $each)),
      sprintf('%s less %s is %s.', nirog_wow_rupees($paid), nirog_wow_rupees($staying * $each), nirog_wow_rupees(nirog_wow_refund_amount($payer, $seats))),
    ];
  }
  $staying = count(nirog_wow_circle_members($circle, ['active', 'paused']));
  $lines = [sprintf('Paid %s as their own share in a Circle of %d. All of it goes back.', nirog_wow_rupees($paid), $size)];
  if ($staying) {
    $more = nirog_wow_circle_due_each($circle, $staying) - (int) nirog_wow_get($circle, 'each');
    $lines[] = $more > 0
      ? sprintf('%s: nothing changes now. If the place is still empty after the first week, we ask once for %s%s.', 1 === $staying ? 'One person stays' : $staying . ' people stay', nirog_wow_rupees($more), 1 === $staying ? '' : ' each')
      : sprintf('%s and keep their price.', 1 === $staying ? 'One person stays' : 'The other ' . $staying . ' stay');
  }
  return $lines;
}

/** Has this person had a full refund before, in this batch or another? */
function nirog_wow_used_guarantee($id) {
  foreach (['email', 'phone'] as $key) {
    $value = (string) nirog_wow_get($id, $key);
    if ('' === $value) {
      continue;
    }
    $found = get_posts(['post_type' => 'nb_wow_member', 'post_status' => 'private', 'numberposts' => 1, 'fields' => 'ids', 'exclude' => [$id], 'meta_query' => [
      ['key' => '_' . $key, 'value' => $value], ['key' => '_status', 'value' => 'refunded'], ['key' => '_refund_seen_lessons', 'value' => '1'],
    ]]);
    if ($found) {
      return true;
    }
  }
  return false;
}

function nirog_wow_ask_refund($member, $seats, $reason) {
  $allowed = nirog_wow_refundable_seats($member);
  $seats = count($allowed) > 1 ? array_values(array_intersect($allowed, array_map('intval', $seats))) : $allowed;
  if (!$seats) {
    return false;
  }
  $payer = nirog_wow_payer($member);
  $waiting = nirog_wow_waiting_seats($member);
  $amount = nirog_wow_refund_amount($payer, array_merge($waiting, $seats));
  foreach ($seats as $seat) {
    nirog_wow_set($seat, ['status_before' => nirog_wow_get($seat, 'status'), 'status' => 'refund_requested', 'refund_by' => $member]);
  }
  // A second request joins the first one, so that nothing is lost.
  $seats = array_merge($waiting, $seats);
  nirog_wow_set($member, ['refund_seats' => $seats, 'refund_amount' => $amount, 'refund_asked_at' => time(), 'refund_reason' => $reason]);
  nirog_wow_log($member, sprintf('Asked for a refund of %s for %d place(s).', nirog_wow_rupees($amount), count($seats)));
  nirog_wow_mail('refund_asked', $member);
  nirog_wow_tell_team('refund_asked', $member);
  if ('yes' === nirog_wow_setting('auto_refund') && !nirog_wow_used_guarantee($member)) {
    nirog_wow_send_refund($member);
  }
  nirog_wow_flush();
  return true;
}

function nirog_wow_withdraw_refund($member) {
  $asker = (int) nirog_wow_get($member, 'refund_by') ?: $member;
  foreach ((array) nirog_wow_get($asker, 'refund_seats') as $seat) {
    if ('refund_requested' === nirog_wow_get($seat, 'status')) {
      nirog_wow_set($seat, ['status' => nirog_wow_get($seat, 'status_before') ?: 'active', 'refund_by' => 0]);
    }
  }
  nirog_wow_set($asker, ['refund_seats' => []]);
  nirog_wow_log($asker, 'Decided to stay. The refund request was withdrawn.');
  nirog_wow_tell_team('stayed', $asker);
}

/** True while this file is making a refund itself, so its own hook waits. */
function nirog_wow_refunding($set = null) {
  static $busy = false;
  if (null !== $set) {
    $busy = $set;
  }
  return $busy;
}

/**
 * Sends money back across a person's orders, newest first.
 * Returns true, or a WP_Error saying what the gateway answered.
 */
function nirog_wow_return_money($payer, $amount, $reason, $by_hand = false) {
  $left = round((float) $amount, 2);
  nirog_wow_refunding(true);
  try {
    foreach (array_reverse(nirog_wow_member_orders($payer)) as $order) {
      $here = min($left, round((float) $order->get_total() - (float) $order->get_total_refunded(), 2));
      if ($here <= 0) {
        continue;
      }
      $refund = wc_create_refund(['amount' => $here, 'reason' => $reason, 'order_id' => $order->get_id(), 'refund_payment' => !$by_hand]);
      if (is_wp_error($refund)) {
        return $refund;
      }
      $left = round($left - $here, 2);
    }
    if ($left > 0 && (float) nirog_wow_get($payer, 'paid_by_hand') > 0) {
      if (!$by_hand) {
        return new WP_Error('by_hand', 'This person did not pay on the website. Please send the money yourself, then press "I have sent it myself".');
      }
      nirog_wow_set($payer, ['paid_by_hand' => max(0, (float) nirog_wow_get($payer, 'paid_by_hand') - $left)]);
    }
  } catch (\Throwable $error) {
    return new WP_Error('refund', $error->getMessage());
  } finally {
    nirog_wow_refunding(false);
  }
  return true;
}

/** Approves a refund request: the money goes back and the places close. */
function nirog_wow_send_refund($member, $by_hand = false) {
  $asker = (int) nirog_wow_get($member, 'refund_by') ?: $member;
  $seats = array_filter((array) nirog_wow_get($asker, 'refund_seats'), function ($seat) {
    return 'refund_requested' === nirog_wow_get($seat, 'status');
  });
  if (!$seats) {
    return new WP_Error('none', 'There is no open refund request here.');
  }
  if (!add_post_meta($asker, '_refund_lock', time(), true)) {
    if ((int) nirog_wow_get($asker, 'refund_lock') > time() - 120) {
      return new WP_Error('busy', 'This refund is already being sent.');
    }
    update_post_meta($asker, '_refund_lock', time());
  }
  $payer = nirog_wow_payer($asker);
  $amount = nirog_wow_refund_amount($payer, $seats);
  $result = nirog_wow_return_money($payer, $amount, 'WoW money-back guarantee', $by_hand);
  if (is_wp_error($result)) {
    delete_post_meta($asker, '_refund_lock');
    nirog_wow_log($asker, 'The refund did not go through: ' . $result->get_error_message());
    return $result;
  }
  nirog_wow_close_places($seats, $payer, $amount);
  delete_post_meta($asker, '_refund_lock');
  return true;
}

/** Closes places after their money has gone back. */
function nirog_wow_close_places($seats, $payer, $amount) {
  $circle = (int) nirog_wow_get($payer, 'circle');
  $start = nirog_wow_timestamp(nirog_wow_batch_start(nirog_wow_get($payer, 'batch')));
  foreach ($seats as $seat) {
    nirog_wow_set($seat, [
      'status' => 'refunded', 'refunded_at' => time(), 'refund_amount' => (int) $seat === (int) $payer || count($seats) === 1 ? $amount : 0,
      'refund_seen_lessons' => $start && time() >= $start ? '1' : '0',
    ]);
    if (nirog_wow_get($seat, 'email')) {
      nirog_wow_lessons($seat, 'revoked', 'WoW refund');
      if ((int) $seat !== (int) $payer) {
        nirog_wow_mail('place_ended', $seat);
      }
    }
    nirog_wow_log($seat, 'Place closed after a refund.');
  }
  nirog_wow_mail('refund_done', $payer, ['amount' => $amount, 'places' => count($seats)]);
  nirog_wow_review_circle($circle);
  nirog_wow_flush();
}

/** Returns what someone paid above the final Circle price. */
function nirog_wow_send_give_back($id, $by_hand = false) {
  $amount = (float) nirog_wow_get($id, 'give_back');
  if ($amount <= 0) {
    return new WP_Error('none', 'Nothing is owed to this person.');
  }
  nirog_wow_set($id, ['give_back' => 0]);
  $result = nirog_wow_return_money($id, $amount, 'WoW Circle price', $by_hand);
  if (is_wp_error($result)) {
    nirog_wow_set($id, ['give_back' => $amount]);
    return $result;
  }
  nirog_wow_log($id, sprintf('Returned %s, as the Circle price came down.', nirog_wow_rupees($amount)));
  nirog_wow_mail('give_back', $id, ['amount' => $amount]);
  return true;
}

/** A refund made straight from WooCommerce, or by the payment company. */
function nirog_wow_outside_refund($order_id) {
  $order = wc_get_order($order_id);
  if (nirog_wow_refunding() || !nirog_wow_is_order($order)) {
    return;
  }
  $member = (int) $order->get_meta('_nb_wow_member');
  if ('join' !== $order->get_meta('_nb_wow')) {
    nirog_wow_log($member, sprintf('A refund was made in WooCommerce on order %s. No place was closed, so please check this person.', $order->get_order_number()));
    return;
  }
  $circle = (int) nirog_wow_get($member, 'circle');
  $returned = (float) $order->get_total_refunded();
  $requested = 'refund_requested' === nirog_wow_get($member, 'status') ? (int) nirog_wow_get($member, 'refund_by') ?: $member : 0;

  if ($returned >= (float) $order->get_total() - 0.01) {
    $seats = $circle && 'all' === nirog_wow_get($circle, 'pay') && (int) nirog_wow_get($circle, 'lead') === $member ? nirog_wow_circle_members($circle) : [$member];
    $seats = array_filter($seats, function ($seat) {
      return in_array(nirog_wow_get($seat, 'status'), NIROG_WOW_SEATED, true);
    });
    if ($seats) {
      nirog_wow_close_places($seats, $member, $returned);
    }
    return;
  }
  if ($requested && abs($returned - (float) nirog_wow_get($requested, 'refund_amount')) < 0.01) {
    nirog_wow_close_places((array) nirog_wow_get($requested, 'refund_seats'), $member, $returned);
    return;
  }
  nirog_wow_log($member, sprintf('A part refund was made in WooCommerce. %s returned so far. No place was closed.', nirog_wow_rupees($returned)));
}
add_action('woocommerce_order_refunded', 'nirog_wow_outside_refund', 30);
