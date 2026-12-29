<?php
/**
 * Settings page and plugin list links.
 *
 * @package WPHolidayCard
 */

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;

/**
 * Hook suffix of the settings page.
 */
const ADMIN_HOOK = 'settings_page_wphc';

/**
 * Adds Settings → Holiday calendar.
 */
function add_admin_menu(): void {
	add_options_page(
		__( 'Holiday calendar', 'wp-hopiday-card' ),
		__( 'Holiday calendar', 'wp-hopiday-card' ),
		'manage_options',
		'wphc',
		__NAMESPACE__ . '\admin_page'
	);
}

/**
 * Loads the settings page assets on the settings page only.
 *
 * @param string $hook Current admin page.
 */
function enqueue_admin_assets( string $hook ): void {
	if ( ADMIN_HOOK !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'wphc-admin', WPHC_URL . 'assets/css/admin.css', [], WPHC_VERSION );
	wp_enqueue_script( 'wphc-admin', WPHC_URL . 'assets/js/admin.js', [ 'media-editor' ], WPHC_VERSION, true );
}

/**
 * The settings form, grouped in sections: each entry is a label, a field
 * type and the type's options.
 *
 * @return array<string, array{heading: string, fields: array<string, array>}>
 */
function admin_sections(): array {
	$weekdays = [
		1 => _x( 'Mon', 'weekday checkbox', 'wp-hopiday-card' ),
		2 => _x( 'Tue', 'weekday checkbox', 'wp-hopiday-card' ),
		3 => _x( 'Wed', 'weekday checkbox', 'wp-hopiday-card' ),
		4 => _x( 'Thu', 'weekday checkbox', 'wp-hopiday-card' ),
		5 => _x( 'Fri', 'weekday checkbox', 'wp-hopiday-card' ),
		6 => _x( 'Sat', 'weekday checkbox', 'wp-hopiday-card' ),
		0 => _x( 'Sun', 'weekday checkbox', 'wp-hopiday-card' ),
	];
	$copy     = [
		'label'   => [ __( 'Button text', 'wp-hopiday-card' ), 'text' ],
		'title'   => [ __( 'Card title', 'wp-hopiday-card' ), 'text' ],
		'message' => [ __( 'Message and store hours', 'wp-hopiday-card' ), 'textarea' ],
		'note'    => [ __( 'Note below the estimates', 'wp-hopiday-card' ), 'textarea' ],
	];
	$language = [
		'language' => [
			__( 'Card language', 'wp-hopiday-card' ),
			'select',
			[
				'auto' => __( 'Follow the site language', 'wp-hopiday-card' ),
				'bg'   => __( 'Bulgarian', 'wp-hopiday-card' ),
				'en'   => __( 'English', 'wp-hopiday-card' ),
			],
		],
	];
	foreach ( LANGUAGES as $code ) {
		foreach ( $copy as $key => [ $label, $type ] ) {
			$language[ 'bg' === $code ? $key : $key . '_en' ] = [ sprintf( '%s (%s)', $label, strtoupper( $code ) ), $type, $code ];
		}
	}

	return [
		'display'   => [
			'heading' => __( 'Display and dates', 'wp-hopiday-card' ),
			'fields'  => [
				'placement' => [
					__( 'Placement', 'wp-hopiday-card' ),
					'select',
					[
						'off'       => __( 'Disabled', 'wp-hopiday-card' ),
						'site'      => __( 'Sitewide banner', 'wp-hopiday-card' ),
						'floating'  => __( 'Sitewide floating button', 'wp-hopiday-card' ),
						'shortcode' => __( 'Shortcode only', 'wp-hopiday-card' ),
					],
				],
				'auto'      => [ __( 'Automatic opening', 'wp-hopiday-card' ), 'checkbox', __( 'Once per browser tab', 'wp-hopiday-card' ) ],
				'start'     => [ __( 'Show from', 'wp-hopiday-card' ), 'date' ],
				'end'       => [ __( 'Show through (inclusive)', 'wp-hopiday-card' ), 'date' ],
			],
		],
		'copy'      => [
			'heading' => __( 'Language and copy', 'wp-hopiday-card' ),
			'fields'  => $language,
		],
		'dispatch'  => [
			'heading' => __( 'Order dispatch', 'wp-hopiday-card' ),
			'fields'  => [
				'dispatch' => [ __( 'Weekly dispatch schedule', 'wp-hopiday-card' ), 'week', $weekdays ],
				'closed'   => [ __( 'No dispatch on these dates', 'wp-hopiday-card' ), 'dates' ],
				'open'     => [ __( 'Extra dispatch days', 'wp-hopiday-card' ), 'dates' ],
			],
		],
		'delivery'  => [
			'heading' => __( 'Customer delivery', 'wp-hopiday-card' ),
			'fields'  => [
				'delivery'        => [ __( 'Weekly delivery schedule', 'wp-hopiday-card' ), 'week', $weekdays ],
				'delivery_closed' => [ __( 'No delivery on these dates', 'wp-hopiday-card' ), 'dates' ],
				'delivery_open'   => [ __( 'Extra delivery days', 'wp-hopiday-card' ), 'dates' ],
				'office'          => [ __( 'Business days for pickup point delivery', 'wp-hopiday-card' ), 'number', [ 0, 30 ] ],
				'address'         => [ __( 'Business days for home delivery', 'wp-hopiday-card' ), 'number', [ 0, 30 ] ],
			],
		],
		'art'       => [
			'heading' => __( 'Holiday image', 'wp-hopiday-card' ),
			'fields'  => [
				'illustration' => [ __( 'Illustration', 'wp-hopiday-card' ), 'select', illustrations() ],
			],
		],
		'uninstall' => [
			'heading' => __( 'Uninstall', 'wp-hopiday-card' ),
			'fields'  => [
				'keep_data' => [ __( 'Keep data when the plugin is deleted', 'wp-hopiday-card' ), 'checkbox', __( 'Keep the settings and the calendar when the plugin is deleted from the Plugins screen', 'wp-hopiday-card' ) ],
			],
		],
	];
}

/**
 * Renders the settings page.
 */
function admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s        = settings();
	$sections = admin_sections();
	require WPHC_DIR . 'views/settings-page.php';
}

/**
 * One exception date with its remove button.
 *
 * @param string $name  Field name.
 * @param string $label Accessible label.
 * @param string $date  YYYY-MM-DD or empty.
 */
function date_row( string $name, string $label, string $date ): void {
	?>
	<p data-date-row>
		<input type="date" name="<?php echo esc_attr( $name . '[]' ); ?>" value="<?php echo esc_attr( $date ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
		<button type="button" class="button" data-remove-date><?php esc_html_e( 'Remove', 'wp-hopiday-card' ); ?></button>
	</p>
	<?php
}

/**
 * Adds a Settings link to the plugin's row.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function action_links( array $links ): array {
	array_unshift(
		$links,
		sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'options-general.php?page=wphc' ) ), esc_html__( 'Settings', 'wp-hopiday-card' ) )
	);
	return $links;
}

/**
 * Adds the repository links under the plugin's description.
 *
 * @param string[] $links Row meta links.
 * @param string   $file  Plugin file of the row.
 * @return string[]
 */
function row_meta( array $links, string $file ): array {
	if ( plugin_basename( WPHC_FILE ) !== $file ) {
		return $links;
	}
	$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( WPHC_REPOSITORY . '#readme' ), esc_html__( 'Documentation', 'wp-hopiday-card' ) );
	$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( WPHC_REPOSITORY . '/issues' ), esc_html__( 'Report issues', 'wp-hopiday-card' ) );
	return $links;
}
