<?php
/**
 * Translations and the card's language.
 *
 * The card can be shown in Bulgarian or English whatever the site language
 * is, so its strings are rendered through in_language(), which points the
 * plugin's gettext calls at the chosen language for the duration of a
 * callback.
 *
 * @package WPHolidayCard
 */

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;

/**
 * Languages the card is written in.
 */
const LANGUAGES = [ 'bg', 'en' ];

/**
 * Loads the plugin's translations from its languages folder.
 */
function load_textdomain(): void {
	load_plugin_textdomain( 'wp-hopiday-card', false, dirname( plugin_basename( WPHC_FILE ) ) . '/languages' );
}

/**
 * The card language for a WordPress locale: Bulgarian for bg locales,
 * English for every other.
 *
 * @param string $locale A locale such as bg_BG or en_GB.
 */
function locale_language( string $locale ): string {
	return preg_match( '/^bg(?:[_-]|$)/i', $locale ) ? 'bg' : 'en';
}

/**
 * The card language of the current request.
 */
function current_language(): string {
	return locale_language( determine_locale() );
}

/**
 * Runs a callback with the plugin's strings in the given language.
 *
 * @template T
 * @param string        $language bg or en.
 * @param callable(): T $callback Code whose __() calls are translated.
 * @return T
 */
function in_language( string $language, callable $callback ) {
	if ( current_language() === $language ) {
		return $callback();
	}
	$gettext = static fn ( $translation, $text ) => 'en' === $language ? $text : bulgarian( $text );
	$context = static fn ( $translation, $text, $context ) => 'en' === $language ? $text : bulgarian( $text, $context );
	add_filter( 'gettext_wp-hopiday-card', $gettext, 10, 2 );
	add_filter( 'gettext_with_context_wp-hopiday-card', $context, 10, 3 );
	try {
		return $callback();
	} finally {
		remove_filter( 'gettext_wp-hopiday-card', $gettext, 10 );
		remove_filter( 'gettext_with_context_wp-hopiday-card', $context, 10 );
	}
}

/**
 * The Bulgarian translation of a plugin string, read from the bundled
 * translation file even when WordPress runs in another language.
 *
 * @param string $text    English source string.
 * @param string $context Gettext context, if any.
 */
function bulgarian( string $text, string $context = '' ): string {
	static $loaded = false;
	$controller    = \WP_Translation_Controller::get_instance();
	if ( ! $loaded ) {
		$controller->load_file( WPHC_DIR . 'languages/wp-hopiday-card-bg_BG.l10n.php', 'wp-hopiday-card-card', 'bg_BG' );
		$loaded = true;
	}
	$translation = $controller->translate( $text, $context, 'wp-hopiday-card-card', 'bg_BG' );
	return is_string( $translation ) && '' !== $translation ? $translation : $text;
}
