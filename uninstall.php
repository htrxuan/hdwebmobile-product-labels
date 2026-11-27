<?php

/**
 * Removes the plugin's labels and settings. Products are never touched.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('hdplb_labels');
delete_option('hdplb_settings');
delete_transient('hdplb_bestsellers');
