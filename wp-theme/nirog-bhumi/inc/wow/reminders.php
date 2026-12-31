<?php
/**
 * The hourly round: gentle reminders, Circles that ran out of time, prices
 * that become final, and people who never finished paying.
 */

if (!defined('ABSPATH')) {
  exit;
}

function nirog_wow_schedule() {
  if (!wp_next_scheduled('nirog_wow_round')) {
    wp_schedule_event(time() + 300, 'hourly', 'nirog_wow_round');
  }
}
add_action('init', 'nirog_wow_schedule');
add_action('switch_theme', function () {
  wp_clear_scheduled_hook('nirog_wow_round');
});

function nirog_wow_people($statuses, $extra = []) {
  return array_map('intval', get_posts([
    'post_type' => 'nb_wow_member', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC',
    'meta_query' => array_merge([['key' => '_status', 'value' => $statuses, 'compare' => 'IN']], $extra),
  ]));
}

function nirog_wow_circles($states) {
  return array_map('intval', get_posts([
    'post_type' => 'nb_wow_circle', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC',
    'meta_query' => [['key' => '_state', 'value' => $states, 'compare' => 'IN']],
  ]));
}

function nirog_wow_round() {
  if (get_transient('nirog_wow_round_running')) {
    return;
  }
  set_transient('nirog_wow_round_running', 1, 10 * MINUTE_IN_SECONDS);
  // Reminders wait for the daytime. Nobody needs a nudge at two in the night.
  $hour = (int) wp_date('G');
  $daytime = $hour >= 9 && $hour < 20;
  $budget = 60; // Emails per round, so that a mail service is never flooded.
  $now = time();

  $once = function ($key, $id) use (&$budget) {
    if ($budget <= 0 || nirog_wow_was_sent($id, $key)) {
      return;
    }
    $budget--;
    nirog_wow_mail($key, $id);
  };

  // People who filled in the form and did not pay.
  foreach (nirog_wow_people(['pending']) as $id) {
    $age = $now - (int) nirog_wow_get($id, 'created');
    if ($age > 3 * DAY_IN_SECONDS) {
      nirog_wow_set($id, ['status' => 'lapsed']);
      $order = wc_get_order((int) nirog_wow_get($id, 'order'));
      if ($order && $order->has_status(['pending', 'failed'])) {
        $order->update_status('cancelled', 'WoW: never paid.');
      }
      continue;
    }
    $circle = (int) nirog_wow_get($id, 'circle');
    $friend = 'friend' === nirog_wow_get($id, 'role');
    if (!$daytime || nirog_wow_already_in(nirog_wow_get($id, 'email')) || ($friend ? !nirog_wow_circle_accepts($circle) : !nirog_wow_is_open())) {
      continue;
    }
    if ($age > DAY_IN_SECONDS && nirog_wow_was_sent($id, 'unpaid_first')) {
      $once('unpaid_last', $id);
    } elseif ($age > HOUR_IN_SECONDS) {
      $once('unpaid_first', $id);
    }
  }

  // Circles that are filling up, on the third day and shortly before the end.
  foreach (nirog_wow_circles(['gathering', 'full']) as $circle) {
    $paid_all = 'all' === nirog_wow_get($circle, 'pay');
    $lead = (int) nirog_wow_get($circle, 'lead');
    $waiting = $paid_all ? (bool) nirog_wow_circle_members($circle, ['unclaimed']) : 'gathering' === nirog_wow_get($circle, 'state');
    if ($waiting && $daytime && $budget > 0 && 'active' === nirog_wow_get($lead, 'status')) {
      $day = (int) floor(($now - (int) nirog_wow_get($circle, 'opened_at')) / DAY_IN_SECONDS);
      $sent = (array) nirog_wow_get($circle, 'sent');
      $closes = nirog_wow_circle_closes($circle);
      foreach (['last' => $closes && $day >= 2 && $closes - $now < 2 * DAY_IN_SECONDS, 3 => $day >= 3] as $mark => $time) {
        if ($time && empty($sent[$mark]) && ($paid_all || !$closes || $now < $closes)) {
          $sent[$mark] = $sent[3] = $now;
          nirog_wow_set($circle, ['sent' => $sent]);
          nirog_wow_mail($paid_all ? 'seats_waiting' : 'circle_reminder', $lead);
          $budget--;
          break;
        }
      }
    }
    nirog_wow_review_circle($circle);
    nirog_wow_settle_circle($circle);
  }

  // Circles whose people are choosing what to do.
  foreach (nirog_wow_circles(['short']) as $circle) {
    $by = (int) nirog_wow_get($circle, 'decide_by');
    $sent = (array) nirog_wow_get($circle, 'sent');
    $owing = array_filter(nirog_wow_circle_members($circle, ['active']), 'nirog_wow_member_owes');
    if ($now > $by) {
      if ('yes' === nirog_wow_setting('pause_unpaid')) {
        foreach ($owing as $id) {
          nirog_wow_set($id, ['status' => 'paused']);
          nirog_wow_lessons($id, 'paused', 'Circle price not settled');
          nirog_wow_mail('paused', $id);
        }
      }
      continue;
    }
    foreach ([1, 4] as $days_left) {
      if ($daytime && $by - $now <= $days_left * DAY_IN_SECONDS && empty($sent['d' . $days_left])) {
        $sent['d' . $days_left] = $sent['d4'] = $now;
        nirog_wow_set($circle, ['sent' => $sent]);
        foreach ($owing as $id) {
          nirog_wow_mail('circle_short_reminder', $id);
          $budget--;
        }
        break;
      }
    }
  }

  // A refund should never sit unseen. The team hears about it again each day.
  foreach ($daytime ? nirog_wow_askers() : [] as $id) {
    if ($now - max((int) nirog_wow_get($id, 'refund_asked_at'), (int) nirog_wow_get($id, 'refund_nudged')) > DAY_IN_SECONDS) {
      nirog_wow_set($id, ['refund_nudged' => $now]);
      nirog_wow_tell_team('refund_waiting', $id);
    }
  }

  // The start date, the day before, and the first week.
  if ($daytime) {
    foreach (nirog_wow_people(['active']) as $id) {
      $date = nirog_wow_batch_start(nirog_wow_get($id, 'batch'));
      $start = nirog_wow_timestamp($date);
      if (!$start || $budget <= 0) {
        continue;
      }
      $days = (int) round(($start - nirog_wow_timestamp(wp_date('Y-m-d'))) / DAY_IN_SECONDS); // 0 on the first day.
      $told = (string) nirog_wow_get($id, 'told_start');
      if ('' === $told && (int) nirog_wow_get($id, 'joined_at') && nirog_wow_get($id, 'start_at_join') === $date) {
        nirog_wow_set($id, ['told_start' => $date]); // The welcome message already said it.
        $told = $date;
      }
      if ($told !== $date && $days > 1) {
        nirog_wow_set($id, ['told_start' => $date]);
        nirog_wow_mail('start_date', $id);
        $budget--;
      } elseif (1 === $days) {
        $once('starts_tomorrow', $id);
      } elseif ($days <= -4 && $days >= -6 && (int) nirog_wow_get($id, 'joined_at') < $start + 2 * DAY_IN_SECONDS) {
        $once('check_in', $id);
      }
    }
  }
  delete_transient('nirog_wow_round_running');
}
add_action('nirog_wow_round', 'nirog_wow_round');
