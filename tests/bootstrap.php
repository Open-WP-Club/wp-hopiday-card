<?php

define( 'ABSPATH', __DIR__ );

function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
function sanitize_text_field( $value ) { return is_string( $value ) ? trim( strip_tags( $value ) ) : ''; }
function sanitize_textarea_field( $value ) { return sanitize_text_field( $value ); }
function wp_parse_args( $options, $defaults ) { return array_merge( $defaults, $options ); }
function get_option( $key, $default ) { return $GLOBALS['wphc_test_saved'] ?? $default; }
function add_settings_error( $setting, $code, $message ) { $GLOBALS['wphc_test_errors'][] = $code; }

require dirname( __DIR__ ) . '/wp-hopiday-card.php';

function determine_locale() { return $GLOBALS['wphc_test_locale'] ?? 'bg_BG'; }
function absint( $value ) { return abs( (int) $value ); }
function wp_attachment_is_image( $id ) { return 7 === $id; }
