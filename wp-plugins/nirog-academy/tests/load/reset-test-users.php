<?php
global $wpdb;
$ids = $wpdb->get_col("SELECT ID FROM {$wpdb->users} WHERE user_login LIKE 'load%'");
if ($ids) {
  $in = implode(',', array_map('intval', $ids));
  foreach (['devices', 'progress', 'device_requests'] as $t) { $wpdb->query('DELETE FROM ' . \NirogBhumi\Academy\Install\Installer::table($t) . " WHERE user_id IN ($in)"); }
  $wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE user_id IN ($in) AND meta_key IN ('session_tokens','nba_stream','nba_stream_at')");
}
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient%nba\\_rl%' OR option_name LIKE '\\_transient\\_timeout%nba\\_rl%'");
echo count($ids), " load users reset\n";
