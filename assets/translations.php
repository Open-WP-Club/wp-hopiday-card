<?php

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;

function english( $text ) {
	static $strings = [
		'Празничен календар' => 'Holiday calendar',
		'Празнично работно време' => 'Holiday opening hours',
		'Весели празници!' => 'Happy holidays!',
		'Датите са ориентировъчни и зависят от графика на куриера.' => 'Dates are estimates and depend on the courier’s schedule.',
		'Въведете валидни дати за периода.' => 'Enter valid dates for the display period.',
		'Краят на периода трябва да е на или след началната дата.' => 'The end date must be on or after the start date.',
		'Въведете валидни дати във формат ГГГГ-ММ-ДД за изключенията.' => 'Enter valid exception dates in YYYY-MM-DD format.',
		'Показване от' => 'Show from',
		'Показване до (включително)' => 'Show through (inclusive)',
		'Текст на бутона' => 'Button text',
		'Заглавие на карето' => 'Card title',
		'Съобщение и работно време на магазина' => 'Message and store hours',
		'Уточнение под прогнозата' => 'Note below the estimates',
		'Брой дни в календара' => 'Number of days in the calendar',
		'Седмичен график за изпращане' => 'Weekly dispatch schedule',
		'Без изпращане на тези дати' => 'No dispatch on these dates',
		'Извънредно изпращане на тези дати' => 'Extra dispatch days',
		'Седмичен график за доставки' => 'Weekly delivery schedule',
		'Без доставки на тези дати' => 'No delivery on these dates',
		'Извънредни доставки на тези дати' => 'Extra delivery days',
		'Работни дни за доставка до офис' => 'Business days for pickup point delivery',
		'Работни дни за доставка на адрес' => 'Business days for home delivery',
		'Показване' => 'Placement',
		'Плаващ бутон в целия сайт' => 'Sitewide floating button',
		'Добави дата' => 'Add date',
		'Премахни' => 'Remove',
		'Предишни дати' => 'Previous dates',
		'Следващи дати' => 'Next dates',
		'Собствено изображение' => 'Custom image',
		'Избери изображение' => 'Choose an image',
		'Върни вградената илюстрация' => 'Restore the bundled illustration',
		'Изключено' => 'Disabled',
		'Лента в целия сайт' => 'Sitewide banner',
		'Само чрез shortcode' => 'Shortcode only',
		'За избрани страници добавете [holiday_card] в блок „Кратък код“.' => 'For selected pages, add [holiday_card] to a Shortcode block.',
		'Автоматично отваряне' => 'Automatic opening',
		'Веднъж при посещение в рамките на същия таб' => 'Once per browser tab',
		'Въведете по една дата на ред във формат ГГГГ-ММ-ДД. При съвпадение почивният ден има предимство.' => 'Enter one date per line in YYYY-MM-DD format. A closure takes precedence over an extra working day.',
		'Оставете празно за неограничен период в тази посока.' => 'Leave blank for no limit in this direction.',
		'Затвори' => 'Close',
		'Дата на поръчката' => 'Order date',
		'Изберете дата на поръчката' => 'Choose an order date',
		'Изпращаме' => 'Dispatch day',
		'Не изпращаме' => 'No dispatch',
		'Изпращаме на' => 'Dispatch date',
		'Получавате до офис' => 'Pickup point delivery',
		'Получавате на адрес' => 'Home delivery',
		'Към магазина' => 'Back to shop',
		'Илюстрация' => 'Illustration',
		'Без илюстрация' => 'No illustration',
		'Коледа' => 'Christmas',
		'Великден' => 'Easter',
		'Нова година' => 'New Year',
		'Език на карето' => 'Card language',
		'Според езика на сайта' => 'Follow the site language',
		'Български' => 'Bulgarian',
		'Английски' => 'English',
		'Български текстове' => 'Bulgarian copy',
		'Английски текстове' => 'English copy',
		'Език' => 'Language',
		'Пн' => 'Mon', 'Вт' => 'Tue', 'Ср' => 'Wed', 'Чт' => 'Thu',
		'Пт' => 'Fri', 'Сб' => 'Sat', 'Нд' => 'Sun',
	];
	return $strings[$text] ?? $text;
}

function locale_language( $locale ) {
	return preg_match( '/^bg(?:[_-]|$)/i', $locale ) ? 'bg' : 'en';
}

function tr( $text ) {
	return 'bg' === locale_language( determine_locale() ) ? $text : english( $text );
}
