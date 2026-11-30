<?php
/**
 * Removes every option of SMARTini Bedienhilfen when the plugin is deleted.
 * Besides the option there is only the cached release information of the updater.
 * Nothing else is stored: no tables, no post meta, no cron.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $smrt_bh_site_id) {
        switch_to_blog((int) $smrt_bh_site_id);
        delete_option('smrt_bh_settings');
        restore_current_blog();
    }
} else {
    delete_option('smrt_bh_settings');
}
delete_site_transient('smrt_bh_github_release');
