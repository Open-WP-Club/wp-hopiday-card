<?php
/**
 * Plugin Name: Holiday Card
 * Plugin URI: https://github.com/Open-WP-Club/wp-hopiday-card
 * Description: A holiday message with an interactive calendar of dispatch and delivery dates.
 * Version: 1.4.0
 * Author: Open WP Club
 * Author URI: https://openwpclub.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-hopiday-card
 * Domain Path: /languages
 * Requires at least: 6.8
 * Tested up to: 7.1.4
 * Requires PHP: 8.2
 *
 * @package WPHolidayCard
 */

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;

define( 'WPHC_VERSION', '1.4.0' );
define( 'WPHC_FILE', __FILE__ );
define( 'WPHC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPHC_URL', plugin_dir_url( __FILE__ ) );
define( 'WPHC_REPOSITORY', 'https://github.com/Open-WP-Club/wp-hopiday-card' );

require_once WPHC_DIR . 'includes/i18n.php';
require_once WPHC_DIR . 'includes/settings.php';
require_once WPHC_DIR . 'includes/admin.php';
require_once WPHC_DIR . 'includes/frontend.php';

add_action( 'init', __NAMESPACE__ . '\load_textdomain' );
add_action( 'init', __NAMESPACE__ . '\register_assets' );
add_action( 'admin_init', __NAMESPACE__ . '\register_settings' );
add_action( 'admin_menu', __NAMESPACE__ . '\add_admin_menu' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_assets' );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets' );
add_action( 'wp_body_open', __NAMESPACE__ . '\print_sitewide_card' );
add_shortcode( 'holiday_card', __NAMESPACE__ . '\shortcode' );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), __NAMESPACE__ . '\action_links' );
add_filter( 'plugin_row_meta', __NAMESPACE__ . '\row_meta', 10, 2 );
