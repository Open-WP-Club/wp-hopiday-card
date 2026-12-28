<?php

use PHPUnit\Framework\TestCase;
use function WPHolidayCard\defaults;
use function WPHolidayCard\sanitize;

final class SettingsTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['wphc_test_saved'] = [];
		$GLOBALS['wphc_test_errors'] = [];
	}

	public function testNewInstallationStartsDisabled(): void {
		self::assertSame( 'off', WPHolidayCard\settings()['placement'] );
	}

	public function testSchedulesNormalizeDatesAndKeepSunday(): void {
		$result = sanitize( [
			'placement' => 'shortcode',
			'start' => '2028-02-29',
			'closed' => [ '2028-03-01', '2028-02-29', '2028-03-01', '' ],
			'dispatch' => [ '0', '6', '7' ],
			'office' => -1,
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
			'placement' => 'floating',
			'illustration' => 'easter',
			'language' => 'en',
			'title_en' => 'Happy Easter!',
			'images' => [ 'easter' => 7, 'christmas' => 25 ],
		] );

		self::assertSame( 'floating', $result['placement'] );
		self::assertSame( 'easter', $result['illustration'] );
		self::assertSame( [ 'easter' => 7 ], $result['images'] );
		self::assertSame( 'Happy Easter!', WPHolidayCard\card_copy( $result )['en']['title'] );
		self::assertSame( 'Happy holidays!', WPHolidayCard\card_copy( defaults() )['en']['title'] );
	}
}
