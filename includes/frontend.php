<?php
/**
 * The holiday card on the site.
 *
 * @package WPHolidayCard
 */

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the card assets. On init, because block themes render the
 * shortcode before wp_enqueue_scripts runs.
 */
function register_assets(): void {
	wp_register_style( 'wphc', WPHC_URL . 'assets/css/card.css', [], WPHC_VERSION );
	wp_register_script(
		'wphc',
		WPHC_URL . 'assets/js/card.js',
		[],
		WPHC_VERSION,
		[
			'in_footer' => true,
			'strategy'  => 'defer',
		]
	);
}

/**
 * Enqueues the card assets on every page when the card is shown sitewide.
 * The shortcode enqueues them only where it is used.
 */
function enqueue_assets(): void {
	if ( in_array( settings()['placement'], [ 'site', 'floating' ], true ) ) {
		wp_enqueue_style( 'wphc' );
		wp_enqueue_script( 'wphc' );
	}
}

/**
 * The [holiday_card] shortcode.
 */
function shortcode(): string {
	$s = settings();
	return 'shortcode' === $s['placement'] ? render( $s ) : '';
}

/**
 * Prints the sitewide banner or floating button after the opening body tag.
 */
function print_sitewide_card(): void {
	$s = settings();
	if ( in_array( $s['placement'], [ 'site', 'floating' ], true ) ) {
		echo render( $s, $s['placement'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template escapes every value.
	}
}

/**
 * Strings the calendar script writes, in the card language.
 *
 * @return array<string, string|string[]>
 */
function script_strings(): array {
	return [
		'weekdays'   => [
			_x( 'Sun', 'calendar weekday', 'wp-hopiday-card' ),
			_x( 'Mon', 'calendar weekday', 'wp-hopiday-card' ),
			_x( 'Tue', 'calendar weekday', 'wp-hopiday-card' ),
			_x( 'Wed', 'calendar weekday', 'wp-hopiday-card' ),
			_x( 'Thu', 'calendar weekday', 'wp-hopiday-card' ),
			_x( 'Fri', 'calendar weekday', 'wp-hopiday-card' ),
			_x( 'Sat', 'calendar weekday', 'wp-hopiday-card' ),
		],
		'months'     => [
			_x( 'Jan', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Feb', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Mar', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Apr', 'calendar month', 'wp-hopiday-card' ),
			_x( 'May', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Jun', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Jul', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Aug', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Sep', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Oct', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Nov', 'calendar month', 'wp-hopiday-card' ),
			_x( 'Dec', 'calendar month', 'wp-hopiday-card' ),
		],
		'today'      => _x( 'today', 'calendar day', 'wp-hopiday-card' ),
		'noDate'     => __( 'No scheduled date', 'wp-hopiday-card' ),
		'orderToday' => __( 'If you order today', 'wp-hopiday-card' ),
		/* translators: %s: order date, such as "Mon, Jan 5". */
		'orderOn'    => __( 'If you order on %s', 'wp-hopiday-card' ),
		'working'    => _x( 'dispatch day', 'calendar day', 'wp-hopiday-card' ),
		'closed'     => _x( 'no dispatch', 'calendar day', 'wp-hopiday-card' ),
	];
}

/**
 * The card markup. The calendar is filled in by assets/js/card.js.
 *
 * @param array<string, mixed> $s         Settings.
 * @param string               $placement site, floating or empty for the shortcode.
 */
function render( array $s, string $placement = '' ): string {
	wp_enqueue_style( 'wphc' );
	wp_enqueue_script( 'wphc' );

	$language = 'auto' === $s['language'] ? current_language() : $s['language'];
	$config   = array_intersect_key( $s, array_flip( [ 'start', 'end', 'dispatch', 'delivery', 'office', 'address', 'auto' ] ) );
	foreach ( DATE_LIST_KEYS as $key ) {
		$config[ $key ] = date_list( $s[ $key ] );
	}
	$config['timezone'] = wp_timezone_string();
	$config['language'] = $language;
	$config['campaign'] = md5( wp_json_encode( $s ) );
	$config['text']     = in_language( $language, __NAMESPACE__ . '\script_strings' );

	$copy         = card_copy( $s )[ $language ];
	$illustration = $s['illustration'];
	$custom_id    = $s['images'][ $illustration ] ?? 0;
	$custom_image = $custom_id ? wp_get_attachment_image(
		$custom_id,
		'large',
		false,
		[
			'class' => 'wphc-art',
			'alt'   => '',
		]
	) : '';
	$id           = wp_unique_id( 'wphc-dialog-' );

	return in_language(
		$language,
		static function () use ( $config, $copy, $illustration, $custom_image, $id, $placement, $language ) {
			ob_start();
			require WPHC_DIR . 'views/card.php';
			return (string) ob_get_clean();
		}
	);
}
