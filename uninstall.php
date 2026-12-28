<?php
/**
 * Removes the plugin's settings when it is deleted.
 *
 * @package WPHolidayCard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wphc_schedule' );
