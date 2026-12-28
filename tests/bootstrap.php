<?php
/**
 * Runs the plugin without WordPress: the WordPress functions it calls are
 * replaced by the small stand-ins below.
 *
 * @package WPHolidayCard
 */

$autoloader = dirname( __DIR__ ) . '/vendor/autoload.php';
if ( ! file_exists( $autoloader ) ) {
	echo 'Please run `composer install` before running tests.' . PHP_EOL;
	exit( 1 );
}
require_once $autoloader;

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['wphc_test_filters'] = [];

function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['wphc_test_filters'][ $hook ][] = $callback;
}
function remove_filter( $hook, $callback, $priority = 10 ) {
	$GLOBALS['wphc_test_filters'][ $hook ] = array_filter(
		$GLOBALS['wphc_test_filters'][ $hook ] ?? [],
		static fn ( $added ) => $added !== $callback
	);
}
function apply_filters( $hook, $value, ...$args ) {
	foreach ( $GLOBALS['wphc_test_filters'][ $hook ] ?? [] as $callback ) {
		$value = $callback( $value, ...$args );
	}
	return $value;
}
// Gettext as WordPress runs it: the loaded translation of the site locale,
// then the gettext filters.
function __( $text, $domain ) {
	$translation = 'bg' === WPHolidayCard\current_language() ? WPHolidayCard\bulgarian( $text ) : $text;
	return apply_filters( "gettext_{$domain}", $translation, $text, $domain );
}
function _x( $text, $context, $domain ) {
	$translation = 'bg' === WPHolidayCard\current_language() ? WPHolidayCard\bulgarian( $text, $context ) : $text;
	return apply_filters( "gettext_with_context_{$domain}", $translation, $text, $context, $domain );
}
function determine_locale() { return $GLOBALS['wphc_test_locale'] ?? 'bg_BG'; }
function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.com/wp-content/plugins/wp-hopiday-card/'; }
function plugin_basename( $file ) { return 'wp-hopiday-card/' . basename( $file ); }
function sanitize_text_field( $value ) { return is_string( $value ) ? trim( strip_tags( $value ) ) : ''; }
function sanitize_textarea_field( $value ) { return sanitize_text_field( $value ); }
function wp_parse_args( $options, $defaults ) { return array_merge( $defaults, $options ); }
function get_option( $key, $default ) { return $GLOBALS['wphc_test_saved'] ?? $default; }
function add_settings_error( $setting, $code, $message ) { $GLOBALS['wphc_test_errors'][] = $code; }
function absint( $value ) { return abs( (int) $value ); }
function wp_attachment_is_image( $id ) { return 7 === $id; }

/**
 * The part of WordPress' translation controller the plugin uses.
 */
final class WP_Translation_Controller {
	private array $messages = [];

	public static function get_instance(): self {
		static $instance;
		return $instance ??= new self();
	}

	public function load_file( string $file, string $textdomain = 'default', ?string $locale = null ): bool {
		$this->messages = ( require $file )['messages'];
		return true;
	}

	public function translate( string $text, string $context = '', string $textdomain = 'default', ?string $locale = null ) {
		return $this->messages[ ( '' === $context ? '' : $context . "\4" ) . $text ] ?? false;
	}
}

require dirname( __DIR__ ) . '/wp-hopiday-card.php';
