<?php
/**
 * WoW (What we Eat, Our Way): settings, prices, records and the hidden
 * products its orders use.
 *
 * WoW never goes through the shop cart. The join form creates a WooCommerce
 * order directly and hands it to the payment gateway, so the consultation
 * checkout, which does use the cart, is left completely alone.
 */

if (!defined('ABSPATH')) {
  exit;
}

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function nirog_wow_defaults() {
  return [
    'open' => 'yes',
    'batch' => 'Founding batch',
    'start_date' => '',
    'founding_places' => 50,
    'founding_price' => 990,
    'regular_price' => 1499,
    'circle3' => 10,
    'circle5' => 15,
    'circle_max' => 10,
    'extra_joined' => 0,
    'bar_from' => 10,
    'circle_days' => 7,
    'decide_days' => 7,
    'guarantee_days' => 7,
    'forgive_one' => 'yes',
    'pause_unpaid' => 'yes',
    'auto_refund' => 'no',
    'video_url' => '',
    'group_link' => '',
    'lessons_url' => '',
    'whatsapp' => '919588810249',
    'reply_email' => 'info@nirogbhumi.com',
    'team_email' => '',
    'qualifications' => '',
    'taster_at' => '2027-01-10 11:00',
    'taster_link' => '',
    'sac' => '999293',
    'gst' => 18,
    'webhook_url' => '',
    'webhook_secret' => '',
    'hide_store' => 'yes',
    'hide_programmes' => 'yes',
  ];
}

function nirog_wow_settings() {
  $saved = get_option('nirog_wow_settings', []);
  return wp_parse_args(is_array($saved) ? $saved : [], nirog_wow_defaults());
}

function nirog_wow_setting($key) {
  $settings = nirog_wow_settings();
  return $settings[$key] ?? '';
}

/** The video on the WoW page: a link from Settings, or the one that comes with the theme. */
function nirog_wow_video_url() {
  $url = nirog_wow_setting('video_url');
  if (!$url && is_file(get_template_directory() . '/assets/video/wow.mp4')) {
    $url = get_template_directory_uri() . '/assets/video/wow.mp4';
  }
  return $url;
}

function nirog_wow_sanitize_settings($input) {
  $input = is_array($input) ? $input : [];
  $clean = nirog_wow_defaults();
  foreach (['open', 'forgive_one', 'pause_unpaid', 'auto_refund', 'hide_store', 'hide_programmes'] as $key) {
    $clean[$key] = !empty($input[$key]) && 'no' !== $input[$key] ? 'yes' : 'no';
  }
  $numbers = [
    'founding_places' => [0, 100000], 'founding_price' => [1, 1000000], 'regular_price' => [1, 1000000],
    'circle3' => [0, 90], 'circle5' => [0, 90], 'circle_max' => [5, 50], 'extra_joined' => [0, 100000],
    'bar_from' => [0, 100000], 'circle_days' => [1, 60], 'decide_days' => [1, 60], 'guarantee_days' => [1, 60], 'gst' => [0, 40],
  ];
  foreach ($numbers as $key => [$low, $high]) {
    if (isset($input[$key]) && is_numeric($input[$key])) {
      $clean[$key] = (int) max($low, min($high, (int) $input[$key]));
    }
  }
  foreach (['batch', 'sac', 'webhook_secret'] as $key) {
    if (isset($input[$key])) {
      $clean[$key] = sanitize_text_field($input[$key]);
    }
  }
  if ('' === $clean['batch']) {
    $clean['batch'] = 'Founding batch';
  }
  $clean['qualifications'] = isset($input['qualifications']) ? sanitize_textarea_field($input['qualifications']) : '';
  foreach (['video_url', 'group_link', 'lessons_url', 'taster_link', 'webhook_url'] as $key) {
    $clean[$key] = isset($input[$key]) ? esc_url_raw(trim($input[$key])) : '';
  }
  $clean['whatsapp'] = isset($input['whatsapp']) ? preg_replace('/\D/', '', $input['whatsapp']) : $clean['whatsapp'];
  $clean['reply_email'] = !empty($input['reply_email']) && is_email($input['reply_email']) ? sanitize_email($input['reply_email']) : $clean['reply_email'];
  $clean['team_email'] = isset($input['team_email']) ? implode(', ', array_filter(array_map('sanitize_email', explode(',', $input['team_email'])))) : '';
  $clean['start_date'] = isset($input['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['start_date']) ? $input['start_date'] : '';
  $clean['taster_at'] = isset($input['taster_at']) ? preg_replace('/[^0-9: -]/', '', str_replace('T', ' ', $input['taster_at'])) : '';
  return $clean;
}

/**
 * Each batch keeps its own start date, so moving on to the next batch never
 * shifts the guarantee of the people who joined the last one.
 */
function nirog_wow_remember_batch_date($old, $new) {
  $new = wp_parse_args((array) $new, nirog_wow_defaults());
  $dates = (array) get_option('nirog_wow_batch_dates', []);
  $dates[$new['batch']] = $new['start_date'];
  update_option('nirog_wow_batch_dates', $dates, false);
  nirog_wow_flush();
}
add_action('update_option_nirog_wow_settings', 'nirog_wow_remember_batch_date', 10, 2);
add_action('add_option_nirog_wow_settings', function ($name, $value) {
  nirog_wow_remember_batch_date([], $value);
}, 10, 2);

function nirog_wow_batch_start($batch) {
  $dates = (array) get_option('nirog_wow_batch_dates', []);
  if (array_key_exists($batch, $dates)) {
    return (string) $dates[$batch];
  }
  return nirog_wow_setting('batch') === $batch ? (string) nirog_wow_setting('start_date') : '';
}

/* -------------------------------------------------------------------------
 * Small helpers
 * ---------------------------------------------------------------------- */

/** ₹1,234 in the Indian style. */
function nirog_wow_rupees($amount) {
  $amount = round((float) $amount, 2);
  $whole = (string) (int) floor(abs($amount));
  $last = substr($whole, -3);
  $rest = substr($whole, 0, -3);
  if ('' !== $rest) {
    $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
    $last = $rest . ',' . $last;
  }
  $paise = (int) round((abs($amount) - floor(abs($amount))) * 100);
  return ($amount < 0 ? '-' : '') . '₹' . $last . ($paise ? sprintf('.%02d', $paise) : '');
}

function nirog_wow_date($timestamp, $format = 'l j F') {
  return $timestamp ? wp_date($format, (int) $timestamp) : '';
}

/** Turns a date from settings (site time) into a timestamp. */
function nirog_wow_timestamp($local) {
  if (!$local) {
    return 0;
  }
  $date = date_create($local, wp_timezone());
  return $date ? $date->getTimestamp() : 0;
}

/** The last second of the day, a number of days after a moment. */
function nirog_wow_end_of_day($timestamp, $days = 0) {
  $date = (new DateTime('@' . (int) $timestamp))->setTimezone(wp_timezone());
  $date->modify('+' . (int) $days . ' days')->setTime(23, 59, 59);
  return $date->getTimestamp();
}

function nirog_wow_url($path = '') {
  return home_url('/wow/' . ltrim($path, '/'));
}

/** Prints a link. esc_url() would drop the line breaks in a WhatsApp message. */
function nirog_wow_link($url) {
  return 0 === strpos($url, 'https://wa.me/') ? esc_attr($url) : esc_url($url);
}

function nb_whatsapp_url($text = '') {
  $url = 'https://wa.me/' . nirog_wow_setting('whatsapp');
  return $text ? $url . '?text=' . rawurlencode($text) : $url;
}

function nirog_wow_team_emails() {
  $own = array_filter(array_map('trim', explode(',', (string) nirog_wow_setting('team_email'))));
  return $own ?: nirog_bhumi_lead_notification_recipients();
}

/* -------------------------------------------------------------------------
 * Prices and places
 * ---------------------------------------------------------------------- */

function nirog_wow_circle_percent($people) {
  if ($people >= 5) {
    return (int) nirog_wow_setting('circle5');
  }
  return $people >= 3 ? (int) nirog_wow_setting('circle3') : 0;
}

/** What each person pays when this many join together. */
function nirog_wow_each($base, $people = 1) {
  return (int) floor((int) $base * (100 - nirog_wow_circle_percent($people)) / 100);
}

/**
 * Founding places taken by paid members, and places promised to friends in
 * Circles that are still filling up.
 */
function nirog_wow_places() {
  $cached = wp_cache_get('nirog_wow_places');
  if (is_array($cached)) {
    return $cached;
  }
  global $wpdb;
  $founding = (int) nirog_wow_setting('founding_price');
  $taken = (int) $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
     JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_status' AND s.meta_value IN ('active','unclaimed','paused','refund_requested')
     JOIN {$wpdb->postmeta} b ON b.post_id = p.ID AND b.meta_key = '_base' AND b.meta_value = %s
     WHERE p.post_type = 'nb_wow_member' AND p.post_status = 'private'",
    (string) $founding
  ));
  $taken += (int) nirog_wow_setting('extra_joined');
  $promised = 0;
  $open = get_posts([
    'post_type' => 'nb_wow_circle', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids',
    'meta_query' => [['key' => '_state', 'value' => 'gathering'], ['key' => '_base', 'value' => (string) $founding]],
  ]);
  foreach ($open as $circle_id) {
    $promised += max(0, (int) get_post_meta($circle_id, '_size', true) - nirog_wow_circle_count($circle_id));
  }
  $places = ['taken' => $taken, 'promised' => $promised];
  wp_cache_set('nirog_wow_places', $places);
  return $places;
}

/** Everything a page needs to show today's price. */
function nirog_wow_prices() {
  $settings = nirog_wow_settings();
  $places = nirog_wow_places();
  $total = (int) $settings['founding_places'];
  $left = max(0, $total - $places['taken'] - $places['promised']);
  $founding = $left > 0;
  $regular = (int) $settings['regular_price'];
  $base = $founding ? (int) $settings['founding_price'] : $regular;
  $each3 = nirog_wow_each($base, 3);
  $each5 = nirog_wow_each($base, 5);
  $off = function ($price) use ($regular) {
    return (int) round((1 - $price / $regular) * 100) . '% off';
  };
  return [
    'founding' => $founding, 'base' => $base, 'regular' => $regular,
    'each3' => $each3, 'each5' => $each5,
    'off1' => $off($base), 'off3' => $off($each3), 'off5' => $off($each5),
    'total_places' => $total, 'taken' => $places['taken'], 'left' => $left,
    'filled' => $total ? min(100, (int) round(($total - $left) / $total * 100)) : 100,
    'counted' => $founding && $places['taken'] >= (int) $settings['bar_from'],
  ];
}

/** Clears the cached count here and in any page cache the site uses. */
function nirog_wow_flush() {
  wp_cache_delete('nirog_wow_places');
  if (function_exists('wp_cache_clear_cache')) {
    wp_cache_clear_cache();
  }
  do_action('litespeed_purge_all');
}

/* -------------------------------------------------------------------------
 * Records
 * ---------------------------------------------------------------------- */

function nirog_wow_register_records() {
  $args = [
    'public' => false, 'show_ui' => false, 'show_in_rest' => false, 'exclude_from_search' => true,
    'publicly_queryable' => false, 'supports' => ['title'], 'can_export' => false,
  ];
  register_post_type('nb_wow_member', $args + ['label' => 'WoW people']);
  register_post_type('nb_wow_circle', $args + ['label' => 'WoW Circles']);
}
add_action('init', 'nirog_wow_register_records');

/* -------------------------------------------------------------------------
 * Hidden products: one for a place in WoW, one for a price difference
 * ---------------------------------------------------------------------- */

function nirog_wow_product_id($kind = 'join') {
  $ids = (array) get_option('nirog_wow_products', []);
  $id = (int) ($ids[$kind] ?? 0);
  if ($id && 'publish' === get_post_status($id)) {
    return $id;
  }
  return 0;
}

function nirog_wow_ensure_products() {
  if (!class_exists('WC_Product_Simple') || (nirog_wow_product_id('join') && nirog_wow_product_id('difference'))) {
    return;
  }
  if (!add_option('nirog_wow_product_lock', time(), '', false)) {
    if ((int) get_option('nirog_wow_product_lock') < time() - 60) {
      delete_option('nirog_wow_product_lock');
    }
    return;
  }
  $ids = (array) get_option('nirog_wow_products', []);
  $wanted = [
    'join' => ['NB-WOW', 'WoW programme, eight weeks online', (string) nirog_wow_setting('regular_price')],
    'difference' => ['NB-WOW-DIFFERENCE', 'WoW programme, price difference', ''],
  ];
  foreach ($wanted as $kind => [$sku, $name, $price]) {
    if (nirog_wow_product_id($kind)) {
      continue;
    }
    global $wpdb;
    $id = (int) $wpdb->get_var($wpdb->prepare(
      "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value = %s ORDER BY post_id ASC LIMIT 1", $sku
    ));
    $product = $id ? wc_get_product($id) : null;
    $product = $product ?: new WC_Product_Simple();
    $product->set_name($name);
    $product->set_status('publish');
    $product->set_catalog_visibility('hidden');
    $product->set_virtual(true);
    $product->set_reviews_allowed(false);
    $product->set_regular_price($price);
    if (!$product->get_sku()) {
      $product->set_sku($sku);
    }
    $ids[$kind] = $product->save();
  }
  update_option('nirog_wow_products', $ids);
  delete_option('nirog_wow_product_lock');
}
add_action('init', 'nirog_wow_ensure_products', 40);

function nirog_wow_is_order($order) {
  return $order instanceof WC_Order && (string) $order->get_meta('_nb_wow') !== '';
}
