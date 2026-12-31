<?php
/**
 * WoW people and Circles: the records, what each person has paid, and how a
 * Circle's price follows the number of people who are really in it.
 *
 * Person status: pending (not paid yet), active, unclaimed (a paid place in a
 * Circle that is waiting for its person), paused (a price difference was never
 * settled), refund_requested, refunded, lapsed (never paid).
 *
 * Circle state: pending (nobody has paid yet), gathering, full, short (too few
 * people for the price they paid), settled (prices are final), closed.
 */

if (!defined('ABSPATH')) {
  exit;
}

const NIROG_WOW_SEATED = ['active', 'unclaimed', 'paused', 'refund_requested'];

function nirog_wow_get($id, $key) {
  return get_post_meta($id, '_' . $key, true);
}

function nirog_wow_set($id, $values) {
  foreach ($values as $key => $value) {
    update_post_meta($id, '_' . $key, is_string($value) ? wp_slash($value) : $value);
  }
  wp_cache_delete('nirog_wow_places');
}

function nirog_wow_log($id, $text) {
  $log = (array) (nirog_wow_get($id, 'log') ?: []);
  $log[] = [time(), $text];
  nirog_wow_set($id, ['log' => array_slice($log, -60)]);
}

/* -------------------------------------------------------------------------
 * People
 * ---------------------------------------------------------------------- */

function nirog_wow_create_member($data) {
  $id = wp_insert_post(['post_type' => 'nb_wow_member', 'post_status' => 'private', 'post_title' => $data['name'] ?: 'Open place'], true);
  if (is_wp_error($id)) {
    return 0;
  }
  nirog_wow_set($id, $data + [
    'status' => 'pending', 'role' => 'solo', 'circle' => 0, 'order' => 0, 'paid' => 0,
    'token' => wp_generate_password(32, false), 'batch' => nirog_wow_setting('batch'), 'created' => time(),
  ]);
  return $id;
}

function nirog_wow_member_by_token($token) {
  $token = preg_replace('/[^A-Za-z0-9]/', '', (string) $token);
  if (strlen($token) !== 32) {
    return 0;
  }
  $found = get_posts(['post_type' => 'nb_wow_member', 'post_status' => 'private', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_token', 'meta_value' => $token]);
  return $found ? (int) $found[0] : 0;
}

/** People with this email, newest first, in any of the given statuses. */
function nirog_wow_members_by_email($email, $statuses = []) {
  $query = [['key' => '_email', 'value' => strtolower((string) $email)]];
  if ($statuses) {
    $query[] = ['key' => '_status', 'value' => $statuses, 'compare' => 'IN'];
  }
  return $email ? array_map('intval', get_posts(['post_type' => 'nb_wow_member', 'post_status' => 'private', 'numberposts' => 20, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'DESC', 'meta_query' => $query])) : [];
}

function nirog_wow_first_name($id) {
  $parts = preg_split('/\s+/', trim((string) nirog_wow_get($id, 'name')));
  return $parts && '' !== $parts[0] ? $parts[0] : 'A friend';
}

function nirog_wow_place_url($id, $args = []) {
  return add_query_arg(['k' => nirog_wow_get($id, 'token')] + $args, nirog_wow_url('my-place/'));
}

/** The person's phone in the form WhatsApp links need. */
function nirog_wow_member_whatsapp($id) {
  return preg_replace('/\D/', '', nirog_wow_get($id, 'code') . nirog_wow_get($id, 'phone'));
}

/**
 * The last moment of the money-back guarantee: seven days from the first
 * lesson, or from joining for someone who joins after lessons have begun.
 * Zero means the date is still open, because the start is not announced.
 */
function nirog_wow_guarantee_end($id) {
  $start = nirog_wow_timestamp(nirog_wow_batch_start(nirog_wow_get($id, 'batch')));
  if (!$start) {
    return 0;
  }
  $from = max($start, (int) nirog_wow_get($id, 'paid_at'));
  // The first day counts as day one.
  return nirog_wow_end_of_day($from, (int) nirog_wow_setting('guarantee_days') - 1);
}

function nirog_wow_in_guarantee($id) {
  $end = nirog_wow_guarantee_end($id);
  return !$end || time() <= $end;
}

/** Orders that carry money from this person: the joining order and any difference. */
function nirog_wow_member_orders($id) {
  $orders = [];
  foreach (array_merge([nirog_wow_get($id, 'order')], (array) (nirog_wow_get($id, 'difference_orders') ?: [])) as $order_id) {
    $order = $order_id ? wc_get_order($order_id) : null;
    if ($order && $order->get_date_paid()) {
      $orders[] = $order;
    }
  }
  return $orders;
}

/** What this person has paid and not had back, across their orders. */
function nirog_wow_member_paid($id) {
  $paid = (float) nirog_wow_get($id, 'paid_by_hand');
  foreach (nirog_wow_member_orders($id) as $order) {
    $paid += (float) $order->get_total() - (float) $order->get_total_refunded();
  }
  return round($paid, 2);
}

/* -------------------------------------------------------------------------
 * Circles
 * ---------------------------------------------------------------------- */

function nirog_wow_create_circle($lead_id, $size, $pay, $base, $state = 'pending') {
  $letters = strtoupper(preg_replace('/[^A-Za-z]/', '', remove_accents(nirog_wow_first_name($lead_id))));
  $letters = substr($letters ?: 'WOW', 0, 8);
  do {
    $code = $letters . '-' . strtoupper(substr(str_shuffle('ABCDEFGHJKMNPQRSTUVWXYZ23456789'), 0, 4));
  } while (nirog_wow_circle_by_code($code));
  $id = wp_insert_post(['post_type' => 'nb_wow_circle', 'post_status' => 'private', 'post_title' => $code], true);
  if (is_wp_error($id)) {
    return 0;
  }
  nirog_wow_set($id, [
    'code' => $code, 'size' => (int) $size, 'pay' => 'all' === $pay ? 'all' : 'each', 'lead' => (int) $lead_id,
    'base' => (int) $base, 'each' => nirog_wow_each($base, $size), 'state' => $state, 'was_full' => 0,
    'opened_at' => time(), 'closes_at' => nirog_wow_end_of_day(time(), (int) nirog_wow_setting('circle_days')),
    'batch' => nirog_wow_get($lead_id, 'batch'), 'sent' => [],
  ]);
  return $id;
}

function nirog_wow_circle_by_code($code) {
  $code = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string) $code));
  $found = $code ? get_posts(['post_type' => 'nb_wow_circle', 'post_status' => 'private', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_code', 'meta_value' => $code]) : [];
  return $found ? (int) $found[0] : 0;
}

function nirog_wow_circle_url($circle_id) {
  return nirog_wow_url('circle/' . nirog_wow_get($circle_id, 'code') . '/');
}

/** People in the Circle, in the order they joined. */
function nirog_wow_circle_members($circle_id, $statuses = NIROG_WOW_SEATED) {
  if (!$circle_id) {
    return [];
  }
  return array_map('intval', get_posts([
    'post_type' => 'nb_wow_member', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC',
    'meta_query' => [['key' => '_circle', 'value' => (string) (int) $circle_id], ['key' => '_status', 'value' => $statuses, 'compare' => 'IN']],
  ]));
}

function nirog_wow_circle_count($circle_id) {
  return count(nirog_wow_circle_members($circle_id));
}

/** Can one more person join through the link right now? */
function nirog_wow_circle_accepts($circle_id) {
  if (!$circle_id || 'yes' !== nirog_wow_setting('open')) {
    return false;
  }
  if ('all' === nirog_wow_get($circle_id, 'pay')) {
    return (bool) nirog_wow_circle_members($circle_id, ['unclaimed']);
  }
  $state = nirog_wow_get($circle_id, 'state');
  if (in_array($state, ['gathering', 'short'], true)) {
    return true;
  }
  // A full Circle can still welcome more friends at the same price, for as
  // long as it was meant to stay open.
  return 'full' === $state && time() <= (int) nirog_wow_get($circle_id, 'closes_at')
    && nirog_wow_circle_count($circle_id) < (int) nirog_wow_setting('circle_max');
}

/** The price a new friend pays through the Circle link. */
function nirog_wow_circle_join_price($circle_id) {
  $next = nirog_wow_circle_count($circle_id) + 1;
  if ('short' === nirog_wow_get($circle_id, 'state')) {
    return nirog_wow_circle_due_each($circle_id, $next);
  }
  $people = max((int) nirog_wow_get($circle_id, 'size'), $next);
  return nirog_wow_each((int) nirog_wow_get($circle_id, 'base'), $people);
}

/**
 * What each person's place costs with this many people in the Circle.
 *
 * A Circle that was once complete can lose one person without the others
 * paying anything more. Beyond that, the price follows the number of people.
 */
function nirog_wow_circle_due_each($circle_id, $people) {
  $size = (int) nirog_wow_get($circle_id, 'size');
  $base = (int) nirog_wow_get($circle_id, 'base');
  if ($people >= $size) {
    return nirog_wow_each($base, $people);
  }
  if ($people >= $size - 1 && nirog_wow_get($circle_id, 'was_full') && 'yes' === nirog_wow_setting('forgive_one')) {
    return (int) nirog_wow_get($circle_id, 'each');
  }
  return nirog_wow_each($base, $people);
}

/** What this person still has to pay to keep their place. */
function nirog_wow_member_owes($id) {
  $circle_id = (int) nirog_wow_get($id, 'circle');
  if (!$circle_id || 'each' !== nirog_wow_get($circle_id, 'pay') || !in_array(nirog_wow_get($id, 'status'), ['active', 'paused'], true)) {
    return 0;
  }
  if (!in_array(nirog_wow_get($circle_id, 'state'), ['short'], true)) {
    return 0;
  }
  $due = nirog_wow_circle_due_each($circle_id, nirog_wow_circle_count($circle_id));
  return max(0, (int) ceil($due - nirog_wow_member_paid($id)));
}

/**
 * Looks at a Circle after anything changes in it and moves it along.
 * Safe to call as often as you like.
 */
function nirog_wow_review_circle($circle_id) {
  $state = $circle_id ? nirog_wow_get($circle_id, 'state') : '';
  if (!$state || in_array($state, ['pending', 'settled', 'closed'], true)) {
    return;
  }
  $members = nirog_wow_circle_members($circle_id);
  $people = count($members);
  $size = (int) nirog_wow_get($circle_id, 'size');

  if (!$people) {
    nirog_wow_set($circle_id, ['state' => 'closed']);
    return;
  }
  if ($people >= $size) {
    if ('full' !== $state) {
      $first_time = !nirog_wow_get($circle_id, 'was_full');
      nirog_wow_set($circle_id, ['state' => 'full', 'was_full' => 1, 'decide_by' => 0]);
      nirog_wow_log($circle_id, 'The Circle is complete.');
      nirog_wow_wake_paused($circle_id);
      if ($first_time && 'each' === nirog_wow_get($circle_id, 'pay')) {
        foreach ($members as $id) {
          nirog_wow_mail('circle_full', $id);
        }
      }
    }
    return;
  }
  if ('all' === nirog_wow_get($circle_id, 'pay')) {
    return; // One person paid for everyone: refunds already settle the price.
  }
  if ('gathering' === $state && time() <= (int) nirog_wow_get($circle_id, 'closes_at')) {
    return; // Still inside the days it has to fill up.
  }

  $due = nirog_wow_circle_due_each($circle_id, $people);
  $owing = array_filter($members, function ($id) use ($due) {
    return in_array(nirog_wow_get($id, 'status'), ['active', 'paused'], true) && $due - nirog_wow_member_paid($id) > 0;
  });
  if (!$owing) {
    if ('gathering' === $state && 1 === $people) {
      // Someone tried to turn a single place into a Circle and nobody came.
      nirog_wow_set($circle_id, ['state' => 'closed']);
      nirog_wow_set($members[0], ['circle' => 0, 'role' => 'solo']);
      return;
    }
    if ('full' !== $state) {
      nirog_wow_set($circle_id, ['state' => 'full', 'decide_by' => 0]);
      nirog_wow_wake_paused($circle_id);
    }
    return;
  }
  if ('short' !== $state) {
    nirog_wow_set($circle_id, [
      'state' => 'short', 'short_from' => $state,
      'decide_by' => nirog_wow_end_of_day(time(), (int) nirog_wow_setting('decide_days')),
      'sent' => [],
    ]);
    nirog_wow_log($circle_id, sprintf('%d of %d places are filled. People have been asked to choose.', $people, $size));
    foreach ($owing as $id) {
      nirog_wow_mail('circle_short', $id);
    }
  }
}

/** Gives paused people their lessons back once they owe nothing. */
function nirog_wow_wake_paused($circle_id) {
  foreach (nirog_wow_circle_members($circle_id, ['paused']) as $id) {
    if (!nirog_wow_member_owes($id)) {
      nirog_wow_set($id, ['status' => 'active']);
      nirog_wow_lessons($id, 'active', 'Circle price settled');
      nirog_wow_log($id, 'Place opened again.');
    }
  }
}

/**
 * When the guarantee of everyone in the Circle is over, the price is final.
 * Anyone who paid more than the Circle price gets the difference back.
 */
function nirog_wow_settle_circle($circle_id) {
  if ('full' !== nirog_wow_get($circle_id, 'state') || nirog_wow_circle_members($circle_id, ['refund_requested'])) {
    return;
  }
  $members = nirog_wow_circle_members($circle_id);
  foreach ($members as $id) {
    $end = nirog_wow_guarantee_end($id);
    if (!$end || time() <= $end) {
      return;
    }
  }
  nirog_wow_set($circle_id, ['state' => 'settled']);
  nirog_wow_log($circle_id, 'The first week is over and prices are final.');
  if ('each' !== nirog_wow_get($circle_id, 'pay')) {
    return;
  }
  $due = nirog_wow_circle_due_each($circle_id, count($members));
  foreach ($members as $id) {
    $back = floor(nirog_wow_member_paid($id) - $due);
    if ($back >= 1) {
      nirog_wow_set($id, ['give_back' => $back]);
      if ('yes' === nirog_wow_setting('auto_refund')) {
        nirog_wow_send_give_back($id);
      }
    }
  }
}
