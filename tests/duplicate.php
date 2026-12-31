<?php
/** Checks that deleting a duplicate copy keeps the data. Run after compat.php. */
defined('ABSPATH') || exit(1);
$id = (int) get_option('c2b_test_post');
$results = [
    'duplicate deleted' => !is_dir(WP_PLUGIN_DIR . '/create2be-divi-event-filters-main'),
    'settings kept' => get_option('c2b_event_filters_v1') === ['post', 'date_simple'],
    'computed fields kept' => $id > 0 && get_post_meta($id, 'c2b_event_month', false) === ['05'],
];
echo "Duplicate copy removal\n";
foreach ($results as $label => $ok) echo ($ok ? '  ok     ' : '  FAIL   ') . $label . "\n";
if (in_array(false, $results, true)) exit(1);
