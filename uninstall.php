<?php
/**
 * Removes the plugin's settings when it is deleted.
 *
 * @package WPHolidayCard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Keep everything when the site owner chose to keep the data.
$wphc_settings = get_option( 'wphc_schedule', [] );
if ( is_array( $wphc_settings ) && ! empty( $wphc_settings['keep_data'] ) ) {
	return;
}

delete_option( 'wphc_schedule' );
