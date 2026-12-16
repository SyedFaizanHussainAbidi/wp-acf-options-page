<?php
/**
 * Server-side validation for options page fields.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field validation callbacks.
 */
final class Validation {

	/**
	 * Hook into ACF validation.
	 */
	public static function init(): void {
		add_filter( 'acf/validate_value/name=' . Fields::full_name( 'phone' ), array( self::class, 'phone' ), 10, 2 );
		add_filter( 'acf/validate_value/key=field_wpaop_social_url', array( self::class, 'social_url' ), 10, 2 );
	}

	/**
	 * Phone numbers: digits, spaces, +, -, (, ) and dots, 7 to 20 digits.
	 *
	 * @param bool|string $valid Current validity (true or an error message).
	 * @param mixed       $value Submitted value.
	 * @return bool|string
	 */
	public static function phone( $valid, $value ) {
		if ( true !== $valid || '' === $value || null === $value ) {
			return $valid;
		}

		if ( ! self::is_valid_phone( (string) $value ) ) {
			return __( 'Use digits, spaces, +, -, ( ) or dots only, with 7 to 20 digits.', 'wp-acf-options-page' );
		}

		return $valid;
	}

	/**
	 * Social URLs must be https.
	 *
	 * @param bool|string $valid Current validity.
	 * @param mixed       $value Submitted value.
	 * @return bool|string
	 */
	public static function social_url( $valid, $value ) {
		if ( true !== $valid || '' === $value || null === $value ) {
			return $valid;
		}

		if ( ! self::is_https_url( (string) $value ) ) {
			return __( 'Enter a full https:// address.', 'wp-acf-options-page' );
		}

		return $valid;
	}

	/**
	 * Phone format check.
	 *
	 * @param string $value Phone number.
	 */
	public static function is_valid_phone( string $value ): bool {
		if ( ! preg_match( '/^\+?[0-9 ().\-]+$/', $value ) ) {
			return false;
		}
		$digits = strlen( (string) preg_replace( '/\D/', '', $value ) );
		return $digits >= 7 && $digits <= 20;
	}

	/**
	 * Https URL check.
	 *
	 * @param string $value URL.
	 */
	public static function is_https_url( string $value ): bool {
		return 'https' === wp_parse_url( $value, PHP_URL_SCHEME ) && '' !== (string) wp_parse_url( $value, PHP_URL_HOST );
	}
}
