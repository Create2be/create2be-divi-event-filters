<?php
/**
 * Compatibility tests, run with `wp eval-file tests/compat.php`.
 * Run on a disposable site only: content and settings are created.
 */
defined('ABSPATH') || exit(1);

$failures = 0;
$check = static function ($label, $ok, $detail = null) use (&$failures) {
    echo ($ok ? '  ok     ' : '  FAIL   ') . $label . "\n";
    if (!$ok) {
        $failures++;
        if ($detail !== null) echo '           got: ' . wp_json_encode($detail, JSON_UNESCAPED_UNICODE) . "\n";
    }
};
// A missing dependency is a failure, unless C2B_ALLOW_MISSING=1 (local runs).
$requires = static function ($name, $present) use ($check) {
    if (!$present && getenv('C2B_ALLOW_MISSING')) {
        echo "  skipped $name is missing\n";
        return false;
    }
    $check("$name is active", $present);
    return $present;
};
$guard = static function ($title, callable $test) use ($check) {
    echo "\n$title\n";
    try {
        $test();
    } catch (\Throwable $e) {
        $check('runs without error', false, get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    }
};

echo 'WordPress ' . get_bloginfo('version') . ' · PHP ' . PHP_VERSION . "\n";
require_once ABSPATH . 'wp-admin/includes/plugin.php';
foreach (get_plugins() as $file => $data) {
    if (is_plugin_active($file)) echo "  {$data['Name']} {$data['Version']}\n";
}

$guard('Plugin', static function () use ($check) {
    $check('create2be-divi-event-filters is active', is_plugin_active('create2be-divi-event-filters/create2be-divi-event-filters.php'));
});

$guard('Event Filters and ACF', static function () use ($check, $requires) {
    if (!$requires('ACF', function_exists('acf_add_local_field_group'))) return;
    acf_add_local_field_group(['key' => 'group_c2b', 'title' => 'C2B', 'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'post']]], 'fields' => [
        ['key' => 'field_c2b_datetime', 'name' => 'date_heure_debut', 'label' => 'Start', 'type' => 'date_time_picker'],
        ['key' => 'field_c2b_date', 'name' => 'date_simple', 'label' => 'Date', 'type' => 'date_picker'],
    ]]);
    $read = static fn($id) => array_map(static fn($k) => get_post_meta($id, $k, false)[0] ?? '', Create2be\EventFilters\KEYS);

    update_option('c2b_event_filters_v1', ['post', 'date_heure_debut']);
    $id = wp_insert_post(['post_title' => 'Concert', 'post_status' => 'publish']);
    update_field('field_c2b_datetime', '2027-05-03 20:00:00', $id);
    $check('date and time field indexed', $read($id) === ['05', '2027', '202705', '03/05'], $read($id));
    update_field('field_c2b_datetime', '2028-12-31 23:30:00', $id);
    $check('date changed, index updated', $read($id) === ['12', '2028', '202812', '31/12'], $read($id));
    delete_field('field_c2b_datetime', $id);
    $check('date cleared, index emptied', $read($id) === ['', '', '', ''], $read($id));

    update_option('c2b_event_filters_v1', ['post', 'date_simple']);
    update_field('field_c2b_date', '20270503', $id);
    $check('date field indexed', $read($id) === ['05', '2027', '202705', '03/05'], $read($id));

    // Full reindexing, as done in the background.
    foreach (Create2be\EventFilters\KEYS as $key) delete_post_meta($id, $key);
    Create2be\EventFilters\schedule_index(true);
    for ($i = 0; $i < 50 && !get_option('c2b_events_progress')['done']; $i++) Create2be\EventFilters\advance_index();
    $check('reindexing completed', get_option('c2b_events_progress')['done'] === true, get_option('c2b_events_progress'));
    $check('index rebuilt', $read($id) === ['05', '2027', '202705', '03/05'], $read($id));
    update_option('c2b_test_post', $id); // Used by uninstall.php.
});

echo $failures ? "\n$failures failure(s).\n" : "\nAll tests passed.\n";
if ($failures) exit(1);
