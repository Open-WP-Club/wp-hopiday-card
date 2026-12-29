<?php
/**
 * Settings: defaults, validation and the card's copy.
 *
 * @package WPHolidayCard
 */

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;

/**
 * Option that holds every setting.
 */
const OPTION = 'wphc_schedule';

/**
 * Card texts the administrator can change.
 */
const COPY_KEYS = [ 'label', 'title', 'message', 'note' ];

/**
 * Exception date lists, one date per line.
 */
const DATE_LIST_KEYS = [ 'closed', 'open', 'delivery_closed', 'delivery_open' ];

/**
 * The default card texts in the current gettext language.
 *
 * @return array<string, string>
 */
function default_copy(): array {
	return [
		'label'   => __( 'Holiday opening hours', 'wp-hopiday-card' ),
		'title'   => __( 'Happy holidays!', 'wp-hopiday-card' ),
		'message' => '',
		'note'    => __( 'Dates are estimates and depend on the courier’s schedule.', 'wp-hopiday-card' ),
	];
}

/**
 * Settings of a new installation. The card texts without a suffix are the
 * Bulgarian ones, the _en texts the English ones.
 *
 * @return array<string, mixed>
 */
function defaults(): array {
	return [
		'placement'       => 'off',
		'illustration'    => 'christmas',
		'images'          => [],
		'language'        => 'auto',
		'label_en'        => '',
		'title_en'        => '',
		'message_en'      => '',
		'note_en'         => '',
		'start'           => '',
		'end'             => '',
		'dispatch'        => [ 1, 2, 3, 4, 5 ],
		'delivery'        => [ 1, 2, 3, 4, 5 ],
		'closed'          => '',
		'open'            => '',
		'delivery_closed' => '',
		'delivery_open'   => '',
		'office'          => 1,
		'address'         => 1,
		'auto'            => 0,
		'keep_data'       => 0,
	] + in_language( 'bg', __NAMESPACE__ . '\default_copy' );
}

/**
 * The saved settings, completed with the defaults.
 *
 * @return array<string, mixed>
 */
function settings(): array {
	return wp_parse_args( (array) get_option( OPTION, [] ), defaults() );
}

/**
 * Registers the option with its sanitize callback.
 */
function register_settings(): void {
	register_setting(
		'wphc',
		OPTION,
		[
			'type'              => 'array',
			'sanitize_callback' => __NAMESPACE__ . '\sanitize',
		]
	);
}

/**
 * A YYYY-MM-DD date if it exists in the calendar, else an empty string.
 *
 * @param string $value Date to check.
 */
function date_value( string $value ): string {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts ) ) {
		return '';
	}
	return checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ? $value : '';
}

/**
 * The valid dates of a list separated by spaces, commas or semicolons,
 * sorted and without duplicates.
 *
 * @param string $value Date list.
 * @return string[]
 */
function date_list( string $value ): array {
	$dates = array_filter( array_map( __NAMESPACE__ . '\date_value', preg_split( '/[\s,;]+/', $value ) ) );
	$dates = array_unique( $dates );
	sort( $dates );
	return $dates;
}

/**
 * Validates the settings form. An invalid date keeps the saved settings
 * and reports the error.
 *
 * @param mixed $input Submitted settings.
 * @return array<string, mixed>
 */
function sanitize( $input ): array {
	$input  = is_array( $input ) ? $input : [];
	$result = defaults();

	foreach ( [ 'label', 'title' ] as $key ) {
		$result[ $key ] = sanitize_text_field( $input[ $key ] ?? '' ) ?: $result[ $key ];
	}
	foreach ( [ 'message', 'note' ] as $key ) {
		$result[ $key ] = sanitize_textarea_field( $input[ $key ] ?? '' );
	}
	foreach ( [ 'label_en', 'title_en' ] as $key ) {
		$result[ $key ] = sanitize_text_field( $input[ $key ] ?? '' );
	}
	foreach ( [ 'message_en', 'note_en' ] as $key ) {
		$result[ $key ] = sanitize_textarea_field( $input[ $key ] ?? '' );
	}

	$illustration           = $input['illustration'] ?? '';
	$result['illustration'] = is_string( $illustration ) && array_key_exists( $illustration, illustrations() ) ? $illustration : 'christmas';
	$result['language']     = in_array( $input['language'] ?? '', LANGUAGES, true ) ? $input['language'] : 'auto';

	foreach ( [ 'start', 'end' ] as $key ) {
		$raw            = sanitize_text_field( $input[ $key ] ?? '' );
		$result[ $key ] = date_value( $raw );
		if ( $raw && ! $result[ $key ] ) {
			add_settings_error( OPTION, 'invalid-date', __( 'Enter valid dates for the display period.', 'wp-hopiday-card' ) );
			return settings();
		}
	}
	if ( $result['start'] && $result['end'] && $result['start'] > $result['end'] ) {
		add_settings_error( OPTION, 'invalid-period', __( 'The end date must be on or after the start date.', 'wp-hopiday-card' ) );
		return settings();
	}

	foreach ( [ 'dispatch', 'delivery' ] as $key ) {
		$result[ $key ] = array_values( array_intersect( range( 0, 6 ), array_map( 'intval', (array) ( $input[ $key ] ?? [] ) ) ) );
	}
	foreach ( DATE_LIST_KEYS as $key ) {
		$value = $input[ $key ] ?? '';
		$raw   = is_array( $value ) ? implode( "\n", array_map( 'sanitize_text_field', $value ) ) : sanitize_textarea_field( $value );
		foreach ( preg_split( '/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY ) as $candidate ) {
			if ( ! date_value( $candidate ) ) {
				add_settings_error( OPTION, 'invalid-exception', __( 'Enter valid exception dates in YYYY-MM-DD format.', 'wp-hopiday-card' ) );
				return settings();
			}
		}
		$result[ $key ] = implode( "\n", date_list( $raw ) );
	}

	foreach ( array_keys( holiday_illustrations() ) as $holiday ) {
		$id = absint( $input['images'][ $holiday ] ?? 0 );
		if ( $id && wp_attachment_is_image( $id ) ) {
			$result['images'][ $holiday ] = $id;
		}
	}
	foreach ( [ 'office', 'address' ] as $key ) {
		$result[ $key ] = max( 0, min( 30, (int) ( $input[ $key ] ?? 1 ) ) );
	}
	$result['auto']      = empty( $input['auto'] ) ? 0 : 1;
	$result['keep_data'] = empty( $input['keep_data'] ) ? 0 : 1;
	$result['placement'] = in_array( $input['placement'] ?? '', [ 'site', 'floating', 'shortcode' ], true ) ? $input['placement'] : 'off';
	return $result;
}

/**
 * Bundled holiday illustrations, keyed by file name.
 *
 * @return array<string, string>
 */
function holiday_illustrations(): array {
	return [
		'christmas'  => __( 'Christmas', 'wp-hopiday-card' ),
		'easter'     => __( 'Easter', 'wp-hopiday-card' ),
		'new-year'   => __( 'New Year', 'wp-hopiday-card' ),
		'valentines' => __( 'Valentine’s Day', 'wp-hopiday-card' ),
		'labour-day' => __( 'Labour Day', 'wp-hopiday-card' ),
		'halloween'  => __( 'Halloween', 'wp-hopiday-card' ),
		'europe-day' => __( 'Europe Day', 'wp-hopiday-card' ),
	];
}

/**
 * Illustration choices, the holidays and none.
 *
 * @return array<string, string>
 */
function illustrations(): array {
	return [ 'none' => __( 'No illustration', 'wp-hopiday-card' ) ] + holiday_illustrations();
}

/**
 * URL of a bundled holiday illustration.
 *
 * @param string $holiday Key of holiday_illustrations().
 */
function illustration_url( string $holiday ): string {
	return WPHC_URL . 'assets/images/holidays/' . $holiday . '.webp';
}

/**
 * The card texts in both languages. An empty English text falls back to the
 * English default, unless the Bulgarian text was customized: then the button
 * and title use the English defaults and the note stays empty, so the English
 * card never shows Bulgarian copy.
 *
 * @param array<string, mixed> $s Settings.
 * @return array{bg: array<string, string>, en: array<string, string>}
 */
function card_copy( array $s ): array {
	$bulgarian = in_language( 'bg', __NAMESPACE__ . '\default_copy' );
	$english   = in_language( 'en', __NAMESPACE__ . '\default_copy' );
	$copy      = [];
	foreach ( COPY_KEYS as $key ) {
		$copy['bg'][ $key ] = $s[ $key ];
		if ( $s[ $key . '_en' ] ) {
			$copy['en'][ $key ] = $s[ $key . '_en' ];
		} elseif ( $s[ $key ] === $bulgarian[ $key ] || 'note' !== $key ) {
			$copy['en'][ $key ] = $english[ $key ];
		} else {
			$copy['en'][ $key ] = '';
		}
	}
	return $copy;
}
