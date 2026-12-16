<?php
/**
 * Reads settings through ACF when it is active, and straight from wp_options
 * when it is not, so templates never fatal and never go blank.
 *
 * ACF saves options-page values as `options_{field_name}` rows. Repeaters are
 * saved as a row count plus `options_{repeater}_{index}_{sub_field}` rows.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings reader with ACF and native fallbacks.
 */
final class Settings_Reader {

	/**
	 * Most rows a repeater fallback will read (guards against bad data).
	 */
	private const MAX_ROWS = 50;

	/**
	 * Per-request cache.
	 *
	 * @var array<string, mixed>
	 */
	private static array $cache = array();

	/**
	 * Get a setting value.
	 *
	 * @param string $name    Short field name (e.g. "phone").
	 * @param mixed  $fallback Value returned when the setting is empty or unknown.
	 * @return mixed
	 */
	public static function get( string $name, mixed $fallback = null ): mixed {
		if ( ! Fields::exists( $name ) ) {
			return $fallback;
		}

		if ( ! array_key_exists( $name, self::$cache ) ) {
			self::$cache[ $name ] = self::acf_available() ? self::from_acf( $name ) : self::from_options( $name );
		}

		$value = self::$cache[ $name ];

		if ( null === $value || '' === $value || array() === $value ) {
			return $fallback;
		}

		/**
		 * Filter a setting value before it is returned.
		 *
		 * @param mixed  $value Value.
		 * @param string $name  Short field name.
		 */
		return apply_filters( 'wpaop_setting_value', $value, $name );
	}

	/**
	 * Clear the per-request cache (ACF save hook and tests).
	 */
	public static function flush(): void {
		self::$cache = array();
	}

	/**
	 * Whether ACF (or Secure Custom Fields) can read fields.
	 */
	public static function acf_available(): bool {
		return function_exists( 'get_field' );
	}

	/**
	 * Read through ACF. Unformatted values keep output identical to the fallback.
	 *
	 * @param string $name Short field name.
	 * @return mixed
	 */
	private static function from_acf( string $name ): mixed {
		$value = get_field( Fields::full_name( $name ), 'option', false );

		if ( 'repeater' === Fields::type( $name ) && is_array( $value ) ) {
			// Unformatted repeaters are keyed by field keys; map back to names.
			return self::from_options( $name );
		}

		return $value;
	}

	/**
	 * Read raw values from wp_options.
	 *
	 * @param string $name Short field name.
	 * @return mixed
	 */
	private static function from_options( string $name ): mixed {
		$option = 'options_' . Fields::full_name( $name );

		if ( 'repeater' !== Fields::type( $name ) ) {
			return get_option( $option, null );
		}

		$count = min( absint( get_option( $option, 0 ) ), self::MAX_ROWS );
		$rows  = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$row = array();
			foreach ( Fields::sub_fields( $name ) as $sub ) {
				$row[ $sub ] = get_option( $option . '_' . $i . '_' . $sub, '' );
			}
			$rows[] = $row;
		}

		return $rows;
	}
}
