<?php
/**
 * Supprime les réglages et les champs dérivés. La date source ACF n'est jamais touchée.
 */
defined('WP_UNINSTALL_PLUGIN') || exit;

// Une autre copie de l'extension utilise les mêmes données : ne rien effacer.
foreach (glob(WP_PLUGIN_DIR . '/*/create2be-divi-event-filters.php') ?: [] as $c2b_copy) {
    if (realpath(dirname($c2b_copy)) !== realpath(__DIR__)) return;
}

$c2b_cleanup = static function () {
    wp_clear_scheduled_hook('c2b_events_rebuild');
    foreach (['c2b_event_filters_v1','c2b_event_display','c2b_events_progress','c2b_event_last'] as $option) {
        delete_option($option);
    }
    foreach (['c2b_event_month','c2b_event_year','c2b_event_year_month','c2b_event_day_filter'] as $key) {
        delete_post_meta_by_key($key);
    }
};

if (is_multisite()) {
    foreach (get_sites(['fields'=>'ids','number'=>0]) as $site_id) {
        switch_to_blog($site_id);
        $c2b_cleanup();
        restore_current_blog();
    }
} else {
    $c2b_cleanup();
}
