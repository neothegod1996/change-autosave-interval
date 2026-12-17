<?php
/**
 * Plugin Name: Change Autosave Interval
 * Plugin URI: https://carlosmr.com/plugin/ajustar-el-tiempo-de-autoguardado/
 * Description: Choose a positive whole number of seconds. Invalid values do not change the previous setting.
 * Version: 1.0.2
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: change-autosave-interval
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'init', 'cmr_cwasi_load_textdomain', 0 );
add_action( 'admin_init', 'cmr_cwasi_init' );
add_action( 'plugins_loaded', 'cmr_cwasi_execute', 10 );

function cmr_cwasi_load_textdomain() {
    load_plugin_textdomain( 'change-autosave-interval', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

function cmr_cwasi_init() {
    register_setting( 'general', 'cmr_cwasi_settings', 'cmr_cwasi_sanitize_validate_settings' );
    add_settings_field( 'cmr_cwasi_field_one', esc_html__( 'Autosave interval (in seconds)', 'change-autosave-interval' ), 'cmr_cwasi_fields_callback', 'general', 'default', array( 'label_for' => 'cmr_cwasi_one' ) );
}

function cmr_cwasi_parse_integer( $value ) {
    if ( ! is_int( $value ) && ! is_string( $value ) ) {
        return false;
    }
    $digits = trim( (string) $value );
    if ( ! preg_match( '/^[0-9]+$/D', $digits ) ) {
        return false;
    }
    $digits = ltrim( $digits, '0' );
    $digits = '' === $digits ? '0' : $digits;
    $maximum = (string) PHP_INT_MAX;
    if ( strlen( $digits ) > strlen( $maximum ) || ( strlen( $digits ) === strlen( $maximum ) && strcmp( $digits, $maximum ) > 0 ) ) {
        return false;
    }
    $number = (int) $digits;
    return $number < 1 ? false : $number;
}

function cmr_cwasi_get_settings() {
    $settings = get_option( 'cmr_cwasi_settings', array() );
    $settings = is_array( $settings ) ? $settings : array();
    $value = isset( $settings['one'] ) ? cmr_cwasi_parse_integer( $settings['one'] ) : false;
    $settings['one'] = false === $value ? 60 : $value;
    return $settings;
}

function cmr_cwasi_sanitize_validate_settings( $input ) {
    $settings = cmr_cwasi_get_settings();
    if ( ! empty( $GLOBALS['cmr_cwasi_locked'] ) ) {
        return $settings;
    }

    $value = is_array( $input ) && isset( $input['one'] ) ? cmr_cwasi_parse_integer( $input['one'] ) : false;
    if ( false === $value ) {
        add_settings_error( 'cmr_cwasi_settings', 'cmr_cwasi_invalid', __( 'Enter a valid whole number. The previous setting has been kept.', 'change-autosave-interval' ) );
        return $settings;
    }

    $settings['one'] = $value;
    return $settings;
}

function cmr_cwasi_execute() {
    $GLOBALS['cmr_cwasi_locked'] = defined( 'AUTOSAVE_INTERVAL' );
    if ( $GLOBALS['cmr_cwasi_locked'] ) {
        return;
    }
    $stored = get_option( 'cmr_cwasi_settings', array() );
    if ( ! is_array( $stored ) || ! isset( $stored['one'] ) ) {
        return;
    }
    $value = cmr_cwasi_parse_integer( $stored['one'] );
    if ( false !== $value ) {
        define( 'AUTOSAVE_INTERVAL', $value );
    }
}

function cmr_cwasi_fields_callback( $args ) {
    $settings = cmr_cwasi_get_settings();
    $locked = ! empty( $GLOBALS['cmr_cwasi_locked'] );
    echo '<input id="cmr_cwasi_one" type="number" step="1" min="1" name="cmr_cwasi_settings[one]" value="' . esc_attr( $settings['one'] ) . '" aria-describedby="cmr_cwasi_help"' . disabled( $locked, true, false ) . ' />';
    echo '<p id="cmr_cwasi_help" class="description">' . esc_html__( 'Choose a positive whole number of seconds. Invalid values do not change the previous setting.', 'change-autosave-interval' ) . '</p>';
    if ( $locked ) {
        /* translators: %s: Current effective autosave interval in seconds. */
        echo '<p class="description">' . esc_html( sprintf( __( 'This setting is controlled by wp-config.php or another plugin. Effective value: %s.', 'change-autosave-interval' ), (string) constant( 'AUTOSAVE_INTERVAL' ) ) ) . '</p>';
    }

}
