<?php
/** Checks the removal of Event Filters. Run after compat.php and `wp plugin uninstall`. */
defined('ABSPATH') || exit(1);
global $wpdb;
$id = (int) get_option('c2b_test_post');
$options = $wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name IN ('c2b_event_filters_v1','c2b_event_display','c2b_events_progress','c2b_event_last')");
$metas = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key IN ('c2b_event_month','c2b_event_year','c2b_event_year_month','c2b_event_day_filter')");
$results = [
    'settings removed' => !$options,
    'computed fields removed' => $metas === 0,
    'scheduled task removed' => !wp_next_scheduled('c2b_events_rebuild'),
    'source date kept' => $id > 0 && get_post_meta($id, 'date_simple', true) === '20270503',
];
echo "Event Filters removal\n";
foreach ($results as $label => $ok) echo ($ok ? '  ok     ' : '  FAIL   ') . $label . "\n";
if (in_array(false, $results, true)) exit(1);
