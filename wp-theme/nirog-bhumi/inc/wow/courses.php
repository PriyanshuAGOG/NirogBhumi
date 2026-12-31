<?php
/**
 * Lesson access, through the Nirog Bhumi Courses plugin when it is active.
 *
 * The plugin already opens lessons for the person who pays, as long as the
 * hidden "WoW programme" product is linked to the programme on its Courses
 * tab. This file looks after everyone it cannot see: friends whose place was
 * paid for by someone else, single refunds inside a Circle, and pauses.
 */

if (!defined('ABSPATH')) {
  exit;
}

function nirog_wow_courses_ready() {
  if (!function_exists('nba') || !class_exists('\NirogBhumi\Academy\Enrollment\WooBridge')) {
    return false;
  }
  try {
    return (bool) nba()->enrollments; // Not isset(): the plugin's services do not answer to it.
  } catch (\Throwable $error) {
    return false;
  }
}

/** Programmes linked to the hidden WoW product. */
function nirog_wow_programmes() {
  return nirog_wow_courses_ready() ? \NirogBhumi\Academy\Enrollment\WooBridge::programmes_for_product(nirog_wow_product_id('join')) : [];
}

/** Opens lessons for one person, creating their login if they have none. */
function nirog_wow_open_lessons($id) {
  if (!nirog_wow_programmes()) {
    return;
  }
  $email = nirog_wow_get($id, 'email');
  try {
    $user = get_user_by('email', $email);
    $parts = preg_split('/\s+/', trim((string) nirog_wow_get($id, 'name')), 2);
    $user_id = $user ? $user->ID : \NirogBhumi\Academy\Enrollment\WooBridge::create_user($email, $parts[0] ?? '', $parts[1] ?? '', nirog_wow_get($id, 'code') . nirog_wow_get($id, 'phone'));
    if (!$user_id) {
      nirog_wow_log($id, 'Lessons: a login could not be created. Please add this person in Courses.');
      return;
    }
    nirog_wow_set($id, ['user' => $user_id]);
    foreach (nirog_wow_programmes() as $programme_id) {
      if (nba()->enrollments->current($user_id, $programme_id) && nirog_wow_enrolment_rows($id)) {
        continue; // Already enrolled by the plugin when the order was paid.
      }
      $result = nba()->enrollments->create(['user_id' => $user_id, 'programme_id' => $programme_id, 'source' => 'wow']);
      nirog_wow_log($id, is_wp_error($result) ? 'Lessons: ' . $result->get_error_message() : 'Added to the programme in Courses.');
    }
    nirog_wow_place_in_course_batch($id);
  } catch (\Throwable $error) {
    nirog_wow_log($id, 'Lessons could not be opened automatically: ' . $error->getMessage());
  }
}

/** This person's enrolments in the WoW programmes that are not finished. */
function nirog_wow_enrolment_rows($id) {
  $user_id = (int) nirog_wow_get($id, 'user');
  if (!$user_id) {
    $user = get_user_by('email', nirog_wow_get($id, 'email'));
    $user_id = $user ? $user->ID : 0;
  }
  if (!$user_id || !nirog_wow_courses_ready()) {
    return [];
  }
  $programmes = nirog_wow_programmes();
  return array_filter(nba()->enrollments->for_user($user_id), function ($row) use ($programmes) {
    return in_array((int) $row->programme_id, $programmes, true) && in_array($row->status, ['active', 'paused', 'pending'], true);
  });
}

/** Sets this person's lessons to active, paused or revoked. */
function nirog_wow_lessons($id, $status, $reason) {
  try {
    foreach (nirog_wow_enrolment_rows($id) as $row) {
      if ('pending' === $row->status && 'revoked' !== $status) {
        continue; // Waiting for the team to choose a batch.
      }
      nba()->enrollments->set_status((int) $row->id, $status, $reason);
    }
  } catch (\Throwable $error) {
    nirog_wow_log($id, 'Lesson access could not be changed automatically: ' . $error->getMessage());
  }
}

/** Where a member goes to log in to the lessons. */
function nirog_wow_lessons_url() {
  $own = nirog_wow_setting('lessons_url');
  if ($own) {
    return $own;
  }
  if (nirog_wow_programmes() && class_exists('\NirogBhumi\Academy\Frontend\Router') && 'closed' !== nba()->settings->get('launch_mode')) {
    return \NirogBhumi\Academy\Frontend\Router::url();
  }
  return '';
}
