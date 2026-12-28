<?php
/**
 * Settings page template.
 *
 * @package WPHolidayCard
 *
 * @var array<string, mixed> $s        Settings.
 * @var array<string, array> $sections Sections of admin_sections().
 */

namespace WPHolidayCard;

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap wphc-admin">
	<h1><?php esc_html_e( 'Holiday calendar', 'wp-hopiday-card' ); ?></h1>
	<?php settings_errors( OPTION ); ?>
	<form action="options.php" method="post">
		<?php settings_fields( 'wphc' ); ?>
		<div class="wphc-settings">
			<?php foreach ( $sections as $section => $group ) : ?>
				<section aria-labelledby="wphc-<?php echo esc_attr( $section ); ?>-heading">
					<h2 id="wphc-<?php echo esc_attr( $section ); ?>-heading"><?php echo esc_html( $group['heading'] ); ?></h2>
					<table class="form-table" role="presentation">
						<?php
						foreach ( $group['fields'] as $key => $field ) :
							[ $label, $type ] = $field;
							$options          = $field[2] ?? null;
							$id               = 'wphc-' . $key;
							$name             = OPTION . '[' . $key . ']';
							$copy_language    = in_array( $type, [ 'text', 'textarea' ], true ) ? $options : '';
							?>
							<tr
							<?php if ( $copy_language ) : ?>
								data-copy-language="<?php echo esc_attr( $copy_language ); ?>"
								<?php if ( ! in_array( $s['language'], [ 'auto', $copy_language ], true ) ) : ?>
									hidden
								<?php endif; ?>
							<?php endif; ?>
							>
								<th scope="row">
									<?php if ( 'checkbox' === $type ) : ?>
										<?php echo esc_html( $label ); ?>
									<?php else : ?>
										<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
									<?php endif; ?>
								</th>
								<td>
									<?php if ( 'select' === $type ) : ?>
										<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
											<?php foreach ( $options as $value => $option ) : ?>
												<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s[ $key ], $value ); ?>><?php echo esc_html( $option ); ?></option>
											<?php endforeach; ?>
										</select>
										<?php if ( 'placement' === $key ) : ?>
											<p class="description" data-shortcode-help <?php echo 'shortcode' !== $s['placement'] ? 'hidden' : ''; ?>>
												<?php esc_html_e( 'For selected pages, add [holiday_card] to a Shortcode block.', 'wp-hopiday-card' ); ?>
											</p>
										<?php endif; ?>
									<?php elseif ( 'checkbox' === $type ) : ?>
										<label><input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="checkbox" value="1" <?php checked( $s[ $key ] ); ?>> <?php echo esc_html( $options ); ?></label>
									<?php elseif ( 'week' === $type ) : ?>
										<fieldset id="<?php echo esc_attr( $id ); ?>">
											<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
											<?php foreach ( $options as $day => $weekday ) : ?>
												<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[]" value="<?php echo esc_attr( $day ); ?>" <?php checked( in_array( $day, $s[ $key ], true ) ); ?>> <?php echo esc_html( $weekday ); ?></label>&nbsp;
											<?php endforeach; ?>
										</fieldset>
									<?php elseif ( 'dates' === $type ) : ?>
										<div class="wphc-date-picker" id="<?php echo esc_attr( $id ); ?>">
											<div data-date-rows>
												<?php
												foreach ( date_list( $s[ $key ] ) as $date ) {
													date_row( $name, $label, $date );
												}
												?>
											</div>
											<template><?php date_row( $name, $label, '' ); ?></template>
											<button type="button" class="button" data-add-date><?php esc_html_e( 'Add date', 'wp-hopiday-card' ); ?></button>
										</div>
									<?php elseif ( 'textarea' === $type ) : ?>
										<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="large-text" rows="3"><?php echo esc_textarea( $s[ $key ] ); ?></textarea>
									<?php elseif ( 'number' === $type ) : ?>
										<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="number" value="<?php echo esc_attr( $s[ $key ] ); ?>" min="<?php echo esc_attr( $options[0] ); ?>" max="<?php echo esc_attr( $options[1] ); ?>">
									<?php else : ?>
										<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>">
										<?php if ( 'date' === $type ) : ?>
											<p class="description"><?php esc_html_e( 'Leave blank for no limit in this direction.', 'wp-hopiday-card' ); ?></p>
										<?php endif; ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>

						<?php
						if ( 'art' === $section ) :
							foreach ( holiday_illustrations() as $holiday => $holiday_name ) :
								$image_id  = $s['images'][ $holiday ] ?? 0;
								$thumbnail = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
								$bundled   = illustration_url( $holiday );
								?>
								<tr data-holiday-image="<?php echo esc_attr( $holiday ); ?>" <?php echo $s['illustration'] !== $holiday ? 'hidden' : ''; ?>>
									<th scope="row">
										<?php
										/* translators: %s: holiday name, such as Christmas. */
										echo esc_html( sprintf( __( 'Image for %s', 'wp-hopiday-card' ), $holiday_name ) );
										?>
									</th>
									<td>
										<div class="wphc-image-picker" data-bundled="<?php echo esc_url( $bundled ); ?>" data-title="<?php esc_attr_e( 'Choose an image', 'wp-hopiday-card' ); ?>">
											<input type="hidden" name="<?php echo esc_attr( OPTION . '[images][' . $holiday . ']' ); ?>" value="<?php echo esc_attr( $thumbnail ? $image_id : '' ); ?>">
											<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage -- a bundled plugin asset or a media thumbnail URL the picker swaps. ?>
											<img alt="" width="140" src="<?php echo esc_url( $thumbnail ? $thumbnail : $bundled ); ?>">
											<button type="button" class="button" data-select-image><?php esc_html_e( 'Choose an image', 'wp-hopiday-card' ); ?></button>
											<button type="button" class="button" data-remove-image <?php echo $thumbnail ? '' : 'hidden'; ?>><?php esc_html_e( 'Restore the bundled illustration', 'wp-hopiday-card' ); ?></button>
										</div>
									</td>
								</tr>
								<?php
							endforeach;
						endif;
						?>
					</table>
				</section>
			<?php endforeach; ?>
		</div>
		<?php submit_button(); ?>
	</form>
</div>
