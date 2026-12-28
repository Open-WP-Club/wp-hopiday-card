<?php
/**
 * Plugin Name: Празничен календар за доставки
 * Description: Празнично съобщение с интерактивен календар за изпращане и доставка.
 * Version: 1.2.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: wp-hopiday-card
 */

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/assets/translations.php';

const OPTION = 'wphc_schedule';

function defaults() {
	return [
		'placement' => 'off',
		'illustration' => 'christmas',
		'images' => [],
		'language' => 'auto',
		'label_en' => '',
		'title_en' => '',
		'message_en' => '',
		'note_en' => '',
		'start' => '',
		'end' => '',
		'label' => 'Празнично работно време',
		'title' => 'Весели празници!',
		'message' => '',
		'note' => 'Датите са ориентировъчни и зависят от графика на куриера.',
		'dispatch' => [ 1, 2, 3, 4, 5 ],
		'delivery' => [ 1, 2, 3, 4, 5 ],
		'closed' => '',
		'open' => '',
		'delivery_closed' => '',
		'delivery_open' => '',
		'office' => 1,
		'address' => 1,
		'auto' => 0,
	];
}

function settings() {
	return wp_parse_args( get_option( OPTION, [] ), defaults() );
}

function date_value( $value ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts ) ) {
		return '';
	}
	return checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ? $value : '';
}

function date_list( $value ) {
	$dates = array_filter( array_map( __NAMESPACE__ . '\date_value', preg_split( '/[\s,;]+/', $value ) ) );
	$dates = array_unique( $dates );
	sort( $dates );
	return $dates;
}

function sanitize( $input ) {
	$input = is_array( $input ) ? $input : [];
	$result = defaults();
	foreach ( [ 'label', 'title' ] as $key ) {
		$result[$key] = sanitize_text_field( $input[$key] ?? '' ) ?: $result[$key];
	}
	foreach ( [ 'message', 'note' ] as $key ) {
		$result[$key] = sanitize_textarea_field( $input[$key] ?? '' );
	}
	foreach ( [ 'label_en', 'title_en' ] as $key ) {
		$result[$key] = sanitize_text_field( $input[$key] ?? '' );
	}
	foreach ( [ 'message_en', 'note_en' ] as $key ) {
		$result[$key] = sanitize_textarea_field( $input[$key] ?? '' );
	}
	$result['illustration'] = isset( $input['illustration'] ) && is_string( $input['illustration'] ) && array_key_exists( $input['illustration'], illustrations() ) ? $input['illustration'] : 'christmas';
	$result['language'] = in_array( $input['language'] ?? '', [ 'bg', 'en' ], true ) ? $input['language'] : 'auto';

	foreach ( [ 'start', 'end' ] as $key ) {
		$raw = sanitize_text_field( $input[$key] ?? '' );
		$result[$key] = date_value( $raw );
		if ( $raw && ! $result[$key] ) {
			add_settings_error( OPTION, 'invalid-date', tr( 'Въведете валидни дати за периода.' ) );
			return settings();
		}
	}
	if ( $result['start'] && $result['end'] && $result['start'] > $result['end'] ) {
		add_settings_error( OPTION, 'invalid-period', tr( 'Краят на периода трябва да е на или след началната дата.' ) );
		return settings();
	}
	foreach ( [ 'dispatch', 'delivery' ] as $key ) {
		$result[$key] = array_values( array_intersect( range( 0, 6 ), array_map( 'intval', (array) ( $input[$key] ?? [] ) ) ) );
	}
	foreach ( [ 'closed', 'open', 'delivery_closed', 'delivery_open' ] as $key ) {
		$value = $input[$key] ?? '';
		$raw = is_array( $value ) ? implode( "\n", array_map( 'sanitize_text_field', $value ) ) : sanitize_textarea_field( $value );
		foreach ( preg_split( '/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY ) as $candidate ) {
			if ( ! date_value( $candidate ) ) {
				add_settings_error( OPTION, 'invalid-exception', tr( 'Въведете валидни дати във формат ГГГГ-ММ-ДД за изключенията.' ) );
				return settings();
			}
		}
		$result[$key] = implode( "\n", date_list( $raw ) );
	}
	foreach ( array_keys( holiday_illustrations() ) as $holiday ) {
		$id = absint( $input['images'][$holiday] ?? 0 );
		if ( $id && wp_attachment_is_image( $id ) ) {
			$result['images'][$holiday] = $id;
		}
	}
	foreach ( [ 'office', 'address' ] as $key ) {
		$result[$key] = max( 0, min( 30, (int) ( $input[$key] ?? 1 ) ) );
	}
	$result['auto'] = empty( $input['auto'] ) ? 0 : 1;
	$result['placement'] = in_array( $input['placement'] ?? '', [ 'site', 'floating', 'shortcode' ], true ) ? $input['placement'] : 'off';
	return $result;
}

add_action( 'admin_init', function () {
	register_setting( 'wphc', OPTION, [ 'sanitize_callback' => __NAMESPACE__ . '\sanitize' ] );
} );

add_action( 'admin_menu', function () {
	add_options_page( tr( 'Празничен календар' ), tr( 'Празничен календар' ), 'manage_options', 'wphc', __NAMESPACE__ . '\admin_page' );
} );

function illustrations() {
	return [ 'none' => 'Без илюстрация' ] + holiday_illustrations();
}

function holiday_illustrations() {
	return [
		'christmas' => 'Коледа',
		'easter' => 'Великден',
		'new-year' => 'Нова година',
	];
}

function card_copy( $s ) {
	$copy = array_intersect_key( $s, array_flip( [ 'label', 'title', 'message', 'note' ] ) );
	$english = [];
	foreach ( $copy as $key => $value ) {
		$english[$key] = $s[$key . '_en'] ?: ( 'message' === $key ? '' : english( $value ) );
		// Custom Bulgarian text needs its own English version.
		if ( $value !== defaults()[$key] && $english[$key] === $value && ! $s[$key . '_en'] ) {
			$english[$key] = 'note' === $key ? '' : english( defaults()[$key] );
		}
	}
	return [ 'bg' => $copy, 'en' => $english ];
}

function admin_page() {
	$s = settings();
	$fields = [
		'illustration' => [ 'Илюстрация', 'select', illustrations() ],
		'language' => [ 'Език на карето', 'select', [ 'auto' => 'Според езика на сайта', 'bg' => 'Български', 'en' => 'Английски' ] ],
		'start' => [ 'Показване от', 'date' ],
		'end' => [ 'Показване до (включително)', 'date' ],
		'label' => [ 'Текст на бутона', 'text' ],
		'title' => [ 'Заглавие на карето', 'text' ],
		'message' => [ 'Съобщение и работно време на магазина', 'textarea' ],
		'note' => [ 'Уточнение под прогнозата', 'textarea' ],
		'label_en' => [ 'Текст на бутона (EN)', 'text' ],
		'title_en' => [ 'Заглавие на карето (EN)', 'text' ],
		'message_en' => [ 'Съобщение и работно време на магазина (EN)', 'textarea' ],
		'note_en' => [ 'Уточнение под прогнозата (EN)', 'textarea' ],
		'dispatch' => [ 'Седмичен график за изпращане', 'week' ],
		'closed' => [ 'Без изпращане на тези дати', 'dates' ],
		'open' => [ 'Извънредно изпращане на тези дати', 'dates' ],
		'delivery' => [ 'Седмичен график за доставки', 'week' ],
		'delivery_closed' => [ 'Без доставки на тези дати', 'dates' ],
		'delivery_open' => [ 'Извънредни доставки на тези дати', 'dates' ],
		'office' => [ 'Работни дни за доставка до офис', 'number', 0, 30 ],
		'address' => [ 'Работни дни за доставка на адрес', 'number', 0, 30 ],
	];
	?>
	<div class="wrap">
		<h1><?php echo esc_html( tr( 'Празничен календар' ) ); ?></h1>
		<?php settings_errors( OPTION ); ?>
		<form action="options.php" method="post">
			<?php settings_fields( 'wphc' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="wphc-placement"><?php echo esc_html( tr( 'Показване' ) ); ?></label></th><td>
					<select id="wphc-placement" name="<?php echo esc_attr( OPTION ); ?>[placement]">
						<?php foreach ( [ 'off' => 'Изключено', 'site' => 'Лента в целия сайт', 'floating' => 'Плаващ бутон в целия сайт', 'shortcode' => 'Само чрез shortcode' ] as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['placement'], $value ); ?>><?php echo esc_html( tr( $label ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">За избрани страници добавете <code>[holiday_card]</code> в блок „Кратък код“.</p>
				</td></tr>
				<tr><th scope="row"><?php echo esc_html( tr( 'Автоматично отваряне' ) ); ?></th><td>
					<label><input name="<?php echo esc_attr( OPTION ); ?>[auto]" type="checkbox" value="1" <?php checked( $s['auto'] ); ?>> <?php echo esc_html( tr( 'Веднъж при посещение в рамките на същия таб' ) ); ?></label>
				</td></tr>
				<?php foreach ( $fields as $key => $field ) :
					[ $label, $type ] = $field;
					$label = substr( $key, -3 ) === '_en' ? tr( substr( $label, 0, -5 ) ) . ' (EN)' : tr( $label );
					$id = 'wphc-' . $key;
					$name = OPTION . '[' . $key . ']';
					?>
					<tr><th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
						<?php if ( 'select' === $type ) : ?>
							<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
								<?php foreach ( $field[2] as $value => $option ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s[$key], $value ); ?>><?php echo esc_html( tr( $option ) ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php elseif ( 'week' === $type ) : ?>
							<fieldset id="<?php echo esc_attr( $id ); ?>">
								<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
								<?php foreach ( [ 1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 0 => 'Нд' ] as $day => $weekday ) : ?>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[]" value="<?php echo esc_attr( $day ); ?>" <?php checked( in_array( $day, $s[$key], true ) ); ?>> <?php echo esc_html( tr( $weekday ) ); ?></label>&nbsp;
								<?php endforeach; ?>
							</fieldset>
						<?php elseif ( 'dates' === $type ) : ?>
							<div class="wphc-date-picker" id="<?php echo esc_attr( $id ); ?>">
								<div data-date-rows>
									<?php foreach ( array_merge( date_list( $s[$key] ), [ '' ] ) as $date ) : ?>
										<?php date_row( $name, $label, $date ); ?>
									<?php endforeach; ?>
								</div>
								<template><?php date_row( $name, $label, '' ); ?></template>
								<button type="button" class="button" data-add-date><?php echo esc_html( tr( 'Добави дата' ) ); ?></button>
							</div>
						<?php elseif ( 'textarea' === $type ) : ?>
							<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="large-text" rows="3"><?php echo esc_textarea( $s[$key] ); ?></textarea>
						<?php else : ?>
							<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $s[$key] ); ?>"
							<?php if ( 'number' === $type ) : ?> min="<?php echo esc_attr( $field[2] ); ?>" max="<?php echo esc_attr( $field[3] ); ?>" <?php endif; ?>>
							<?php if ( 'date' === $type ) : ?><p class="description"><?php echo esc_html( tr( 'Оставете празно за неограничен период в тази посока.' ) ); ?></p><?php endif; ?>
						<?php endif; ?>
					</td></tr>
				<?php endforeach; ?>
				<?php foreach ( holiday_illustrations() as $holiday => $label ) :
					$image_id = $s['images'][$holiday] ?? 0;
					$thumbnail = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
					?>
					<tr><th scope="row"><?php echo esc_html( tr( 'Собствено изображение' ) . ' — ' . tr( $label ) ); ?></th><td>
						<div class="wphc-image-picker" data-title="<?php echo esc_attr( tr( 'Избери изображение' ) ); ?>">
							<input type="hidden" name="<?php echo esc_attr( OPTION . '[images][' . $holiday . ']' ); ?>" value="<?php echo esc_attr( $thumbnail ? $image_id : '' ); ?>">
							<img alt="" width="90" <?php if ( $thumbnail ) : ?>src="<?php echo esc_url( $thumbnail ); ?>"<?php else : ?>hidden<?php endif; ?>>
							<button type="button" class="button" data-select-image><?php echo esc_html( tr( 'Избери изображение' ) ); ?></button>
							<button type="button" class="button" data-remove-image <?php if ( ! $thumbnail ) : ?>hidden<?php endif; ?>><?php echo esc_html( tr( 'Върни вградената илюстрация' ) ); ?></button>
						</div>
					</td></tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function date_row( $name, $label, $date ) {
	?>
	<p data-date-row>
		<input type="date" name="<?php echo esc_attr( $name . '[]' ); ?>" value="<?php echo esc_attr( $date ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
		<button type="button" class="button" data-remove-date><?php echo esc_html( tr( 'Премахни' ) ); ?></button>
	</p>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'settings_page_wphc' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'wphc-admin', plugins_url( 'assets/admin.js', __FILE__ ), [ 'media-editor' ], '1.2.0', true );
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( 'off' === settings()['placement'] ) {
		return;
	}
	wp_enqueue_style( 'wphc', plugins_url( 'assets/card.css', __FILE__ ), [], '1.2.0' );
	wp_enqueue_script( 'wphc', plugins_url( 'assets/card.js', __FILE__ ), [], '1.2.0', true );
} );

add_shortcode( 'holiday_card', function () {
	$s = settings();
	return 'shortcode' === $s['placement'] ? render( $s ) : '';
} );

add_action( 'wp_body_open', function () {
	$s = settings();
	if ( in_array( $s['placement'], [ 'site', 'floating' ], true ) ) {
		echo render( $s, $s['placement'] ); // Dynamic content is escaped in render().
	}
} );

function render( $s, $placement = '' ) {
	$config = array_intersect_key( $s, array_flip( [ 'start', 'end', 'dispatch', 'delivery', 'office', 'address', 'auto' ] ) );
	foreach ( [ 'closed', 'open', 'delivery_closed', 'delivery_open' ] as $key ) {
		$config[$key] = date_list( $s[$key] );
	}
	$config['timezone'] = wp_timezone_string();
	$config['language'] = 'auto' === $s['language'] ? locale_language( determine_locale() ) : $s['language'];
	$config['copy'] = card_copy( $s );
	$config['english'] = array_map( __NAMESPACE__ . '\english', [
		'close' => 'Затвори', 'calendar' => 'Дата на поръчката', 'choose' => 'Изберете дата на поръчката',
		'yes' => 'Изпращаме', 'no' => 'Не изпращаме', 'sent' => 'Изпращаме на',
		'office' => 'Получавате до офис', 'address' => 'Получавате на адрес', 'back' => 'Към магазина',
		'language' => 'Език', 'prev' => 'Предишни дати', 'next' => 'Следващи дати',
	] );
	$illustration = $s['illustration'];
	$custom_id = $s['images'][$illustration] ?? 0;
	$custom_image = $custom_id ? wp_get_attachment_image( $custom_id, 'large', false, [ 'class' => 'wphc-art', 'alt' => '' ] ) : '';
	$config['campaign'] = md5( wp_json_encode( $s ) );
	$id = wp_unique_id( 'wphc-dialog-' );
	ob_start();
	?>
	<div class="wphc<?php echo esc_attr( $placement ? ' wphc--' . $placement : '' ); ?>" data-schedule="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" hidden>
		<button class="wphc-trigger" type="button" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $id ); ?>">
			<span aria-hidden="true">▦</span> <span data-copy="label"></span> <span aria-hidden="true">→</span>
		</button>
		<dialog class="wphc-dialog" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-title" lang="<?php echo esc_attr( $config['language'] ); ?>">
			<?php if ( $custom_image ) : ?>
				<?php echo $custom_image; // WordPress generates and escapes the image markup. ?>
			<?php elseif ( 'none' !== $illustration && isset( illustrations()[$illustration] ) ) : ?>
				<img class="wphc-art" src="<?php echo esc_url( plugins_url( 'assets/holidays/' . $illustration . '.webp', __FILE__ ) ); ?>" alt="" width="900" height="360">
			<?php endif; ?>
			<div class="wphc-header">
				<div class="wphc-languages" role="group" aria-label="Език">
					<button type="button" lang="bg" data-language="bg" aria-label="Български">BG</button>
					<button type="button" lang="en" data-language="en" aria-label="English">EN</button>
				</div>
				<form method="dialog" class="wphc-dismiss"><button type="submit" aria-label="Затвори" autofocus>×</button></form>
				<p class="wphc-label" data-copy="label"></p>
				<h2 id="<?php echo esc_attr( $id ); ?>-title" data-copy="title"></h2>
				<p class="wphc-message" data-copy="message" hidden></p>
			</div>
			<div class="wphc-content">
				<div class="wphc-calendar-title">
					<h3 data-text="calendar">Дата на поръчката</h3>
					<div class="wphc-calendar-nav">
						<button type="button" data-prev aria-label="Предишни дати">‹</button>
						<span data-month aria-live="polite"></span>
						<button type="button" data-next aria-label="Следващи дати">›</button>
					</div>
				</div>
				<div class="wphc-days" role="group" aria-label="Изберете дата на поръчката"></div>
				<p class="wphc-legend"><span data-text="yes">Изпращаме</span><span data-text="no">Не изпращаме</span></p>
				<section class="wphc-results" aria-live="polite" aria-atomic="true">
					<h3 data-selection></h3>
					<dl>
						<div><dt data-text="sent">Изпращаме на</dt><dd data-dispatch></dd></div>
						<div><dt data-text="office">Получавате до офис</dt><dd data-office></dd></div>
						<div><dt data-text="address">Получавате на адрес</dt><dd data-address></dd></div>
					</dl>
				</section>
				<p class="wphc-note" data-copy="note" hidden></p>
				<form method="dialog" class="wphc-footer"><button type="submit" data-text="back">Към магазина</button></form>
			</div>
		</dialog>
	</div>
	<?php
	return ob_get_clean();
}
