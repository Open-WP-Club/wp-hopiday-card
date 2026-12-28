<?php
/**
 * Holiday card template, rendered in the card language.
 *
 * @package WPHolidayCard
 *
 * @var array<string, mixed>  $config       Calendar settings for assets/js/card.js.
 * @var array<string, string> $copy         Card texts.
 * @var string                $illustration Illustration key.
 * @var string                $custom_image Media library image markup, or empty.
 * @var string                $id           Dialog ID.
 * @var string                $placement    site, floating or empty.
 * @var string                $language     bg or en.
 */

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;
?>
<div class="wphc<?php echo esc_attr( $placement ? ' wphc--' . $placement : '' ); ?>" data-schedule="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" lang="<?php echo esc_attr( $language ); ?>" hidden>
	<button class="wphc-trigger" type="button" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $id ); ?>">
		<span aria-hidden="true">▦</span> <span><?php echo esc_html( $copy['label'] ); ?></span> <span aria-hidden="true">→</span>
	</button>
	<dialog class="wphc-dialog" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-title" lang="<?php echo esc_attr( $language ); ?>">
		<?php if ( $custom_image ) : ?>
			<?php echo $custom_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its markup. ?>
		<?php elseif ( 'none' !== $illustration && isset( holiday_illustrations()[ $illustration ] ) ) : ?>
			<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage -- a bundled plugin asset, not a media attachment. ?>
			<img class="wphc-art" src="<?php echo esc_url( illustration_url( $illustration ) ); ?>" alt="" width="900" height="360">
		<?php endif; ?>
		<div class="wphc-header">
			<form method="dialog" class="wphc-dismiss"><button type="submit" aria-label="<?php esc_attr_e( 'Close', 'wp-hopiday-card' ); ?>" autofocus>×</button></form>
			<p class="wphc-label"><?php echo esc_html( $copy['label'] ); ?></p>
			<h2 id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( $copy['title'] ); ?></h2>
			<?php if ( $copy['message'] ) : ?>
				<p class="wphc-message"><?php echo esc_html( $copy['message'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="wphc-content">
			<div class="wphc-calendar-title">
				<h3><?php esc_html_e( 'Order date', 'wp-hopiday-card' ); ?></h3>
				<div class="wphc-calendar-nav">
					<button type="button" data-prev aria-label="<?php esc_attr_e( 'Previous dates', 'wp-hopiday-card' ); ?>">‹</button>
					<span data-month aria-live="polite"></span>
					<button type="button" data-next aria-label="<?php esc_attr_e( 'Next dates', 'wp-hopiday-card' ); ?>">›</button>
				</div>
			</div>
			<div class="wphc-days" role="group" aria-label="<?php esc_attr_e( 'Choose an order date', 'wp-hopiday-card' ); ?>"></div>
			<p class="wphc-legend"><span><?php esc_html_e( 'Dispatch day', 'wp-hopiday-card' ); ?></span><span><?php esc_html_e( 'No dispatch', 'wp-hopiday-card' ); ?></span></p>
			<section class="wphc-results" aria-live="polite" aria-atomic="true">
				<h3 data-selection></h3>
				<dl>
					<div><dt><?php esc_html_e( 'Dispatch date', 'wp-hopiday-card' ); ?></dt><dd data-dispatch></dd></div>
					<div><dt><?php esc_html_e( 'Pickup point delivery', 'wp-hopiday-card' ); ?></dt><dd data-office></dd></div>
					<div><dt><?php esc_html_e( 'Home delivery', 'wp-hopiday-card' ); ?></dt><dd data-address></dd></div>
				</dl>
			</section>
			<?php if ( $copy['note'] ) : ?>
				<p class="wphc-note"><?php echo esc_html( $copy['note'] ); ?></p>
			<?php endif; ?>
			<form method="dialog" class="wphc-footer"><button type="submit"><?php esc_html_e( 'Back to shop', 'wp-hopiday-card' ); ?></button></form>
		</div>
	</dialog>
</div>
