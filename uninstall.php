<?php
/**
 * HrefMaster – Uninstall
 *
 * Cleans up plugin options when the plugin is deleted via the WordPress admin.
 *
 * @package HrefMaster
 * @since   3.0.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Only allow admins.
if ( ! current_user_can( 'manage_options' ) ) {
    error_log( 'HrefMaster: unauthorised uninstall attempt.' );
    exit;
}

// Remove plugin options.
$options = array(
    'hrefmaster_post_types',
    'hrefmaster_enable_admin_bar',
    'hrefmaster_enable_html_lang',
    'hrefmaster_woo_shop_page',
    'hrefmaster_color_scheme',
    'hrefmaster_meta_key_migrated',
    'hrefmaster_bulk_per_page',
);

foreach ( $options as $opt ) {
    delete_option( $opt );
}

// Remove dismissed-notice flags.
global $wpdb;
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'hrefmaster_dismissed_%'"
);

// Also clean up legacy options from the old plugin.
delete_option( 'hreflang-enable-admin-menu' );
delete_option( 'hreflang_post_types' );
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'hreflangtags_dismissed_%'"
);
