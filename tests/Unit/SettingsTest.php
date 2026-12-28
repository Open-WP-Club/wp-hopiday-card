<?php

use PHPUnit\Framework\TestCase;
use function WPHolidayCard\card_copy;
use function WPHolidayCard\defaults;
use function WPHolidayCard\in_language;
use function WPHolidayCard\sanitize;
use function WPHolidayCard\script_strings;
use function WPHolidayCard\settings;

final class SettingsTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['wphc_test_saved']  = [];
		$GLOBALS['wphc_test_errors'] = [];
		$GLOBALS['wphc_test_locale'] = 'bg_BG';
	}

	public function testNewInstallationStartsDisabled(): void {
		self::assertSame( 'off', settings()['placement'] );
	}

	public function testDefaultCopyIsBulgarianWhateverTheSiteLanguage(): void {
		$GLOBALS['wphc_test_locale'] = 'en_US';
		self::assertSame( 'Празнично работно време', defaults()['label'] );
		self::assertSame( 'Весели празници!', defaults()['title'] );
	}

	public function testSchedulesNormalizeDatesAndKeepSunday(): void {
		$result = sanitize( [
			'placement' => 'shortcode',
			'start'     => '2028-02-29',
			'closed'    => [ '2028-03-01', '2028-02-29', '2028-03-01', '' ],
			'dispatch'  => [ '0', '6', '7' ],
			'office'    => -1,
		] );

		self::assertSame( 'shortcode', $result['placement'] );
		self::assertSame( '2028-02-29', $result['start'] );
		self::assertSame( "2028-02-29\n2028-03-01", $result['closed'] );
		self::assertSame( [ 0, 6 ], $result['dispatch'] );
		self::assertSame( [], $result['delivery'] );
		self::assertSame( 0, $result['office'] );
	}

	public function testInvalidUpdatesPreservePreviouslySavedSchedule(): void {
		$stored = array_replace( defaults(), [ 'placement' => 'site', 'title' => 'Великден' ] );
		$GLOBALS['wphc_test_saved'] = $stored;

		self::assertSame( $stored, sanitize( [ 'open' => '2027-02-29' ] ) );
		self::assertSame( $stored, sanitize( [ 'start' => '2027-04-04', 'end' => '2027-04-03' ] ) );
		self::assertSame( $stored, sanitize( [ 'start' => '2027-04-31' ] ) );
		self::assertSame( [ 'invalid-exception', 'invalid-period', 'invalid-date' ], $GLOBALS['wphc_test_errors'] );
	}

	public function testFloatingPlacementAndCustomImageAreSaved(): void {
		$result = sanitize( [
			'placement'    => 'floating',
			'illustration' => 'easter',
			'language'     => 'en',
			'title_en'     => 'Happy Easter!',
			'images'       => [ 'easter' => 7, 'christmas' => 25 ],
		] );

		self::assertSame( 'floating', $result['placement'] );
		self::assertSame( 'easter', $result['illustration'] );
		self::assertSame( [ 'easter' => 7 ], $result['images'] );
		self::assertSame( 'Happy Easter!', card_copy( $result )['en']['title'] );
		self::assertSame( 'Happy holidays!', card_copy( defaults() )['en']['title'] );
	}

	public function testEnglishCardNeverShowsCustomBulgarianCopy(): void {
		$copy = card_copy( array_replace( defaults(), [ 'title' => 'Честит Великден!', 'note' => 'Без доставки в неделя.' ] ) )['en'];

		self::assertSame( 'Happy holidays!', $copy['title'] );
		self::assertSame( '', $copy['note'] );
		self::assertSame( 'Dates are estimates and depend on the courier’s schedule.', card_copy( defaults() )['en']['note'] );
	}

	public function testCardStringsFollowTheCardLanguage(): void {
		$english = in_language( 'en', 'WPHolidayCard\script_strings' );
		self::assertSame( 'Sun', $english['weekdays'][0] );
		self::assertSame( 'If you order on %s', $english['orderOn'] );

		$GLOBALS['wphc_test_locale'] = 'en_GB';
		$bulgarian = in_language( 'bg', 'WPHolidayCard\script_strings' );
		self::assertSame( 'нд', $bulgarian['weekdays'][0] );
		self::assertSame( 'яну', $bulgarian['months'][0] );
		self::assertSame( 'Ако поръчате на %s', $bulgarian['orderOn'] );
		self::assertSame( 'Sun', script_strings()['weekdays'][0], 'The language is restored afterwards.' );
	}

	/**
	 * Every string the plugin translates has a Bulgarian translation.
	 */
	public function testEveryStringHasABulgarianTranslation(): void {
		$messages = ( require dirname( __DIR__, 2 ) . '/languages/wp-hopiday-card-bg_BG.l10n.php' )['messages'];
		$files    = array_merge( [ dirname( __DIR__, 2 ) . '/wp-hopiday-card.php' ], glob( dirname( __DIR__, 2 ) . '/{includes,views}/*.php', GLOB_BRACE ) );
		$missing  = [];
		foreach ( $files as $file ) {
			$source = file_get_contents( $file );
			preg_match_all( "/\b(?:__|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*,\s*'wp-hopiday-card'/", $source, $plain );
			preg_match_all( "/\b_x\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*,\s*'([^']*)'\s*,\s*'wp-hopiday-card'/", $source, $context, PREG_SET_ORDER );
			foreach ( $plain[1] as $text ) {
				$key       = stripslashes( $text );
				$missing[] = isset( $messages[ $key ] ) ? null : $key;
			}
			foreach ( $context as [ , $text, $ctx ] ) {
				$key       = $ctx . "\4" . stripslashes( $text );
				$missing[] = isset( $messages[ $key ] ) ? null : $ctx . ': ' . $text;
			}
		}
		self::assertSame( [], array_values( array_filter( $missing ) ) );
	}
}
