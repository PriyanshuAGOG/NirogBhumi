<?php
// Load test only: 2,000 participants enrolled in the demo programme.
global $wpdb;
$prog = (int) \NirogBhumi\Academy\Admin\Demo::state()['programme'];
$hash = wp_hash_password('Load-pass-1');
$ack_table = \NirogBhumi\Academy\Install\Installer::table('acknowledgements');
$ack_version = (string) get_post_meta($prog, '_nba_ack_version', true);
$cols = $wpdb->get_col("SHOW COLUMNS FROM $ack_table");
$made = 0;
for ($i = 1; $i <= 2000; $i++) {
  $login = 'load' . $i;
  if (username_exists($login)) { continue; }
  $wpdb->insert($wpdb->users, ['user_login' => $login, 'user_pass' => $hash, 'user_nicename' => $login, 'user_email' => $login . '@load.test', 'user_registered' => current_time('mysql', true), 'display_name' => 'Load ' . $i]);
  $uid = (int) $wpdb->insert_id;
  update_user_meta($uid, $wpdb->prefix . 'capabilities', ['nba_participant' => true]);
  update_user_meta($uid, 'first_name', 'Load');
  nba()->enrollments->create(['user_id' => $uid, 'programme_id' => $prog, 'source' => 'loadtest', 'starts_at' => gmdate('Y-m-d H:i:s', time() - 9 * DAY_IN_SECONDS)]);
  $row = ['user_id' => $uid, 'programme_id' => $prog];
  if (in_array('version', $cols, true)) { $row['version'] = $ack_version; }
  if (in_array('accepted_at', $cols, true)) { $row['accepted_at'] = current_time('mysql', true); }
  if (in_array('ip_hash', $cols, true)) { $row['ip_hash'] = ''; }
  $wpdb->insert($ack_table, $row);
  $made++;
}
echo "made $made\n";
