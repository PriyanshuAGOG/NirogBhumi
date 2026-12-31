<?php
/**
 * Batches: groups of people who begin WoW together.
 *
 * A batch can exist before its date is decided. People pay, their place is
 * confirmed, and lessons stay closed. When the team saves the date, everyone
 * in the batch gets an email, and the same batch is made in the Courses
 * plugin so that lessons open day by day from the first lesson.
 *
 * Batches are kept in one option, in the order they were made:
 * name => date (Y-m-d or empty), about (words, while there is no date),
 * places (0 for no limit), group (WhatsApp link), cohort (id in Courses).
 */

if (!defined('ABSPATH')) {
  exit;
}

function nirog_wow_batches() {
  $saved = get_option('nirog_wow_batches', []);
  if (!is_array($saved) || !$saved) {
    // Before this list existed, a batch was a name and a date in Settings.
    $dates = array_filter((array) get_option('nirog_wow_batch_dates', []), 'is_string');
    $now = nirog_wow_setting('batch') ?: 'Founding batch';
    $dates += [$now => (string) nirog_wow_setting('start_date')];
    $saved = [];
    foreach ($dates as $name => $date) {
      $saved[$name] = ['date' => $date, 'about' => $date ? '' : 'the first week of February', 'places' => 50];
    }
  }
  return array_map(function ($batch) {
    return wp_parse_args((array) $batch, ['date' => '', 'about' => '', 'places' => 0, 'group' => '', 'cohort' => 0]);
  }, $saved);
}

function nirog_wow_batch($name) {
  return nirog_wow_batches()[$name] ?? ['date' => '', 'about' => '', 'places' => 0, 'group' => '', 'cohort' => 0];
}

function nirog_wow_batch_start($name) {
  return (string) nirog_wow_batch($name)['date'];
}

function nirog_wow_batch_group($name) {
  return nirog_wow_batch($name)['group'] ?: nirog_wow_setting('group_link');
}

/** When a batch begins, as a full sentence. */
function nirog_wow_begins($name) {
  $batch = nirog_wow_batch($name);
  $start = nirog_wow_timestamp($batch['date']);
  if ($start) {
    return $start > time() ? 'We begin on ' . nirog_wow_date($start) . '.' : 'Lessons have begun, so you can start today.';
  }
  return $batch['about'] ? 'We plan to begin in ' . $batch['about'] . '. We will email you as soon as the exact date is fixed.' : 'We will email you as soon as the start date is fixed.';
}

/** The short form, for a row in a table. */
function nirog_wow_begins_short($name) {
  $batch = nirog_wow_batch($name);
  if ($batch['date']) {
    return nirog_wow_date(nirog_wow_timestamp($batch['date']));
  }
  return $batch['about'] ? ucfirst(preg_replace('/^the /i', '', $batch['about'])) . ', date to be confirmed' : 'We will tell you soon';
}

function nirog_wow_batch_members($name, $statuses = NIROG_WOW_SEATED) {
  return nirog_wow_people($statuses, [['key' => '_batch', 'value' => $name]]);
}

/** Places used: people, places kept for friends in open Circles, and people from outside the website in the first batch. */
function nirog_wow_batch_taken($name) {
  $taken = count(nirog_wow_batch_members($name));
  foreach (nirog_wow_circles(['gathering']) as $circle) {
    if (nirog_wow_get($circle, 'batch') === $name) {
      $taken += nirog_wow_circle_held($circle);
    }
  }
  return $taken + (array_key_first(nirog_wow_batches()) === $name ? (int) nirog_wow_setting('extra_joined') : 0);
}

/** Places left in a batch. A batch without a limit always has plenty. */
function nirog_wow_batch_left($name) {
  $places = (int) nirog_wow_batch($name)['places'];
  return $places ? max(0, $places - nirog_wow_batch_taken($name)) : PHP_INT_MAX;
}

/**
 * The batch a new person, or this many people, would join: the one chosen by
 * the team or, when it has too little room, the next one that has enough, so
 * that a Circle is never split. Empty when there is no such batch.
 */
function nirog_wow_joining_batch($people = 1) {
  $names = array_map('strval', array_keys(nirog_wow_batches()));
  $from = array_search((string) nirog_wow_setting('batch'), $names, true);
  foreach (array_slice($names, $from ?: 0) as $name) {
    if (nirog_wow_batch_left($name) >= $people) {
      return $name;
    }
  }
  return '';
}

/** Can someone new join right now? Friends with a Circle link are looked at separately. */
function nirog_wow_is_open() {
  return 'yes' === nirog_wow_setting('open') && '' !== nirog_wow_joining_batch();
}

/* -------------------------------------------------------------------------
 * Changing batches
 * ---------------------------------------------------------------------- */

/** Saves a batch. $was is its present name, or empty for a new one. */
function nirog_wow_save_batch($was, $input) {
  $batches = nirog_wow_batches();
  $name = trim(sanitize_text_field($input['name'] ?? ''));
  $date = (string) ($input['date'] ?? '');
  if ('' === $name || ctype_digit($name)) {
    return new WP_Error('no', 'Please give the batch a name with letters in it, such as "Founding batch".');
  }
  if ('' !== $date && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $d) || !checkdate((int) $d[2], (int) $d[3], (int) $d[1]))) {
    return new WP_Error('no', 'That date could not be read.');
  }
  if ($name !== $was && isset($batches[$name])) {
    return new WP_Error('no', 'There is already a batch with this name.');
  }
  $old = isset($batches[$was]) ? $batches[$was] : ['date' => '', 'cohort' => 0];
  $new = [
    'date' => $date, 'about' => sanitize_text_field(rtrim($input['about'] ?? '', '. ')), 'places' => max(0, (int) ($input['places'] ?? 0)),
    'group' => esc_url_raw(trim($input['group'] ?? '')), 'cohort' => (int) $old['cohort'],
  ];
  if (isset($batches[$was]) && $name !== $was) {
    // Keep the order, and carry the new name to everyone in it.
    $keys = array_map(function ($key) use ($was, $name) { return (string) $key === $was ? $name : $key; }, array_keys($batches));
    $batches = array_combine($keys, array_values($batches));
    foreach (get_posts(['post_type' => ['nb_wow_member', 'nb_wow_circle'], 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_batch', 'meta_value' => $was]) as $id) {
      nirog_wow_set($id, ['batch' => $name]);
    }
    if (nirog_wow_setting('batch') === $was) {
      nirog_wow_point_to_batch($name);
    }
  }
  $batches[$name] = $new;
  update_option('nirog_wow_batches', $batches, false);
  if ($old['date'] !== $date) {
    foreach (nirog_wow_batch_members($name) as $id) {
      // A new date brings its own "we begin tomorrow" and check-in.
      nirog_wow_set($id, ['sent' => array_diff_key((array) (nirog_wow_get($id, 'sent') ?: []), ['starts_tomorrow' => 1, 'check_in' => 1])]);
      nirog_wow_log($id, $date ? 'First lesson set for ' . nirog_wow_date(nirog_wow_timestamp($date)) . '.' : 'The start date was taken away for now.');
    }
  }
  nirog_wow_sync_batch($name, $old['date']);
  nirog_wow_flush();
  return $name;
}

/** Makes a batch the one new people join. */
function nirog_wow_point_to_batch($name) {
  update_option('nirog_wow_settings', ['batch' => $name] + nirog_wow_settings());
}

/** Removes a batch nobody has ever paid for. */
function nirog_wow_remove_batch($name) {
  $batches = nirog_wow_batches();
  if (!isset($batches[$name]) || nirog_wow_setting('batch') === $name || nirog_wow_batch_members($name, array_merge(NIROG_WOW_SEATED, ['pending', 'refunded']))) {
    return new WP_Error('no', 'This batch has people in it, or it is the one people are joining, so it cannot be removed.');
  }
  unset($batches[$name]);
  update_option('nirog_wow_batches', $batches, false);
  return true;
}

/** Moves a person to another batch. A Circle always moves together. */
function nirog_wow_move_to_batch($id, $name) {
  if (!isset(nirog_wow_batches()[$name])) {
    return new WP_Error('no', 'Please choose a batch.');
  }
  $circle = (int) nirog_wow_get($id, 'circle');
  $people = $circle ? nirog_wow_circle_members($circle) : [$id];
  foreach ($people as $person) {
    nirog_wow_set($person, ['batch' => $name, 'sent' => array_diff_key((array) (nirog_wow_get($person, 'sent') ?: []), ['starts_tomorrow' => 1, 'check_in' => 1])]);
    nirog_wow_log($person, 'Moved to ' . $name . '.');
    nirog_wow_place_in_course_batch($person);
  }
  if ($circle) {
    nirog_wow_set($circle, ['batch' => $name]);
  }
  nirog_wow_flush();
  return count($people);
}

/* -------------------------------------------------------------------------
 * The Courses plugin
 * ---------------------------------------------------------------------- */

/** Chooses the programme that WoW opens, or none. */
function nirog_wow_link_programme($programme) {
  $product = nirog_wow_product_id('join');
  if (!nirog_wow_courses_ready() || !$product) {
    return new WP_Error('no', 'The Courses plugin is not switched on.');
  }
  if ($programme && 'nba_programme' !== get_post_type($programme)) {
    return new WP_Error('no', 'That programme was not found.');
  }
  foreach (array_diff(nirog_wow_programmes(), [$programme]) as $other) {
    update_post_meta($other, '_nba_product_ids', array_values(array_diff(array_filter(array_map('intval', (array) get_post_meta($other, '_nba_product_ids', true))), [$product])));
  }
  update_post_meta($product, '_nba_programme_ids', $programme ? [$programme] : []);
  if (!$programme) {
    return true;
  }
  update_post_meta($programme, '_nba_product_ids', array_values(array_unique(array_merge(array_filter(array_map('intval', (array) get_post_meta($programme, '_nba_product_ids', true))), [$product]))));
  // Lessons follow the batch, and WoW decides who is in which batch.
  update_post_meta($programme, '_nba_drip_mode', 'cohort');
  update_post_meta($programme, '_nba_cohort_assignment', 'manual');
  $batches = nirog_wow_batches();
  foreach (array_keys($batches) as $name) {
    nirog_wow_sync_batch($name);
    foreach (nirog_wow_batch_members($name, ['active']) as $id) {
      nirog_wow_open_lessons($id);
    }
  }
  return true;
}

/** Keeps the batch in Courses in step with the batch here. */
function nirog_wow_sync_batch($name, $old_date = '') {
  $programme = nirog_wow_programmes()[0] ?? 0;
  $batches = nirog_wow_batches();
  if (!$programme || !isset($batches[$name])) {
    return;
  }
  $batch = $batches[$name];
  try {
    if ($batch['date']) {
      $cohort = $batch['cohort'] ? nba()->cohorts->get($batch['cohort']) : null;
      $same = $cohort && (int) $cohort->programme_id === $programme;
      $result = nba()->cohorts->save([
        'programme_id' => $programme, 'name' => $name, 'starts_at' => $batch['date'] . 'T00:00', 'capacity' => $batch['places'] ?: null,
        'status' => $same ? $cohort->status : 'open', 'coach_id' => $same ? $cohort->coach_id : null,
      ], $same ? (int) $cohort->id : 0);
      if (is_wp_error($result)) {
        return;
      }
      $batches[$name]['cohort'] = (int) $result;
      update_option('nirog_wow_batches', $batches, false);
    }
    // When a batch moves later, nobody loses days of access.
    $later = $old_date && $batch['date'] ? (int) round((nirog_wow_timestamp($batch['date']) - nirog_wow_timestamp($old_date)) / DAY_IN_SECONDS) : 0;
    foreach (nirog_wow_batch_members($name) as $id) {
      if ($later > 0) {
        foreach (nirog_wow_enrolment_rows($id) as $row) {
          if ('active' === $row->status && (int) $row->programme_id === $programme) {
            nba()->enrollments->extend((int) $row->id, $later);
          }
        }
      }
      nirog_wow_place_in_course_batch($id);
    }
  } catch (\Throwable $error) {
    set_transient('nirog_wow_said_' . get_current_user_id(), ['error', 'The batch is saved, but Courses could not be updated: ' . $error->getMessage()], 60);
  }
}

/** Puts one person in the right batch in Courses, or lets them wait for a date. */
function nirog_wow_place_in_course_batch($id) {
  $batch = nirog_wow_batch(nirog_wow_get($id, 'batch'));
  $cohort = $batch['date'] ? (int) $batch['cohort'] : 0;
  try {
    foreach (nirog_wow_enrolment_rows($id) as $row) {
      if ('cohort' !== get_post_meta((int) $row->programme_id, '_nba_drip_mode', true)) {
        continue;
      }
      if ($cohort && ((int) $row->cohort_id !== $cohort || 'pending' === $row->status)) {
        nba()->enrollments->move_cohort((int) $row->id, $cohort);
        nirog_wow_log($id, 'Lessons are ready for ' . nirog_wow_get($id, 'batch') . '.');
      } elseif (!$cohort && 'active' === $row->status) {
        nba()->enrollments->move_cohort((int) $row->id, 0);
        nba()->enrollments->set_status((int) $row->id, 'pending', 'WoW batch has no date yet');
      }
    }
  } catch (\Throwable $error) {
    nirog_wow_log($id, 'Lessons could not be matched to the batch: ' . $error->getMessage());
  }
}

/* -------------------------------------------------------------------------
 * The screen
 * ---------------------------------------------------------------------- */

function nirog_wow_admin_batches_tab() {
  $batches = nirog_wow_batches();
  $current = nirog_wow_setting('batch');
  $joining = nirog_wow_joining_batch();
  $linked = nirog_wow_programmes()[0] ?? 0;

  echo '<h2>1. The programme</h2>';
  if (!nirog_wow_courses_ready()) {
    echo '<p>The Courses plugin is not switched on. People can join and pay, but lessons cannot open by themselves.</p>';
  } else {
    $programmes = get_posts(['post_type' => 'nba_programme', 'post_status' => ['publish', 'draft'], 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    if (!$programmes) {
      echo '<p>There is no programme yet. Make one with your lessons, then come back and choose it here.</p><p><a class="button button-primary" href="' . esc_url(admin_url('post-new.php?post_type=nba_programme')) . '">Make the WoW programme</a></p>';
    } else {
      nirog_wow_admin_form('programme');
      echo '<p><label for="nbw-programme">People who pay for WoW get </label><select id="nbw-programme" name="programme"><option value="0">Nothing yet</option>';
      foreach ($programmes as $programme) {
        echo '<option value="' . (int) $programme->ID . '"' . selected($linked, $programme->ID, false) . '>' . esc_html($programme->post_title . ('draft' === $programme->post_status ? ' (draft)' : '')) . '</option>';
      }
      echo '</select> <button class="button">Save</button>' . ($linked ? ' <a href="' . esc_url((string) get_edit_post_link($linked)) . '">Edit its lessons</a>' : '') . '</p><p class="description">Lessons of this programme will open day by day, counted from the first lesson of each person’s batch. Until a batch has a date, its people see that their place is confirmed, and lessons stay closed.</p></form>';
      if ($linked && 'publish' !== get_post_status($linked)) {
        echo '<p><strong>This programme is still a draft.</strong> Publish it before the first lesson.</p>';
      }
      if (nba()->settings->get('launch_mode') === 'closed') {
        echo '<p><strong>Courses is closed to participants at the moment.</strong> Open it in Courses, Settings, before the first lesson. Login emails go out when you do.</p>';
      }
    }
  }

  echo '<h2>2. Batches</h2>';
  if ('' === $joining) {
    echo '<div class="notice notice-warning inline"><p>Every batch is full, so new people cannot join now. Add a batch below, and joining opens again.</p></div>';
  } elseif ($joining !== $current) {
    echo '<p>' . esc_html($current) . ' is full, so new people are joining <strong>' . esc_html($joining) . '</strong>.</p>';
  }
  echo '<table class="widefat striped"><thead><tr><th>Batch</th><th>First lesson</th><th>Places taken</th><th>Received, less refunds</th><th>Lessons</th><th></th></tr></thead><tbody>';
  foreach ($batches as $name => $batch) {
    $name = (string) $name;
    $people = nirog_wow_batch_members($name);
    echo '<tr><td><strong>' . esc_html($name) . '</strong>' . ($joining === $name && 'yes' === nirog_wow_setting('open') ? '<br>New people join this batch' : '') . '</td>';
    echo '<td>' . ($batch['date'] ? esc_html(nirog_wow_date(nirog_wow_timestamp($batch['date']), 'j F Y')) : '<strong>Not decided</strong>' . ($batch['about'] ? '<br>People are told: ' . esc_html($batch['about']) : '')) . '</td>';
    echo '<td>' . (int) nirog_wow_batch_taken($name) . ($batch['places'] ? ' of ' . (int) $batch['places'] : ', no limit') . '</td>';
    echo '<td>' . esc_html(nirog_wow_rupees(array_sum(array_map('nirog_wow_member_paid', $people)))) . '</td>';
    echo '<td>' . (!$linked ? 'No programme chosen' : ($batch['date'] && $batch['cohort'] ? 'Open from the first lesson' : 'Waiting for the date')) . '</td><td>';
    echo '<a class="button" style="margin:0 6px 6px 0" href="' . esc_url(nirog_wow_admin_url(['tab' => 'batches', 'edit' => rawurlencode($name)])) . '#nbw-batch">Edit or set the date</a><a class="button" style="margin:0 6px 6px 0" href="' . esc_url(nirog_wow_admin_url(['tab' => 'people', 'batch' => rawurlencode($name)])) . '">See the people</a>';
    if ($current !== $name) {
      nirog_wow_admin_batch_button('batch_current', $name, 'New people join this one');
      if (!$people) {
        nirog_wow_admin_batch_button('batch_remove', $name, 'Remove', 'Remove this empty batch?');
      }
    }
    echo '</td></tr>';
  }
  echo '</tbody></table>';

  $edit = isset($_GET['edit']) ? sanitize_text_field(wp_unslash($_GET['edit'])) : '';
  $edit = isset($batches[$edit]) ? $edit : '';
  $batch = nirog_wow_batch($edit);
  $people = $edit ? count(nirog_wow_batch_members($edit, ['active', 'paused'])) : 0;
  echo '<h2 id="nbw-batch">' . ($edit ? 'Edit ' . esc_html($edit) : 'Add another batch') . '</h2>';
  nirog_wow_admin_form('batch');
  echo '<input type="hidden" name="was" value="' . esc_attr($edit) . '"><table class="form-table"><tbody>';
  foreach ([
    'name' => ['Name', 'text', $edit, 'For example, Founding batch, or April batch.'],
    'date' => ['First lesson', 'date', $batch['date'], 'Leave this empty until you are sure. ' . ($people ? 'When you save a date, ' . $people . (1 === $people ? ' person gets' : ' people get') . ' an email with it, between 9 am and 8 pm.' : 'When you save a date, everyone in the batch gets an email with it.') . ' The 7-day guarantee counts from this day.'],
    'about' => ['Until then, say', 'text', $batch['about'], 'People read "We plan to begin in …", so write something like "the first week of February".'],
    'places' => ['Places', 'number', $edit ? $batch['places'] : 50, 'When they are taken, new people go to the next batch in the list. If there is none, joining closes. Write 0 for no limit.'],
    'group' => ['WhatsApp group link', 'url', $batch['group'], 'Only for this batch. If empty, the link in Settings is used.'],
  ] as $key => [$label, $type, $value, $help]) {
    echo '<tr><th scope="row"><label for="nbw-b-' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td><input class="regular-text" type="' . esc_attr($type) . '" id="nbw-b-' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '"><p class="description">' . esc_html($help) . '</p></td></tr>';
  }
  echo '</tbody></table><button class="button button-primary">' . ($edit ? 'Save this batch' : 'Add this batch') . '</button></form>';
}

function nirog_wow_admin_batch_button($do, $name, $label, $confirm = '') {
  echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin:0 6px 6px 0"' . ($confirm ? ' onsubmit="return confirm(' . esc_attr(wp_json_encode($confirm)) . ')"' : '') . '><input type="hidden" name="action" value="nirog_wow_admin"><input type="hidden" name="do" value="' . esc_attr($do) . '"><input type="hidden" name="name" value="' . esc_attr($name) . '">';
  wp_nonce_field('nirog_wow_admin_' . $do, '_wpnonce', false);
  wp_referer_field();
  echo '<button class="button">' . esc_html($label) . '</button></form>';
}
