<?php
/**
 * Escaped HTML for single text-like settings.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Escaped HTML for single values. Shared by the shortcode and template tags.
 */
final class Renderer {

	/**
	 * HTML for a text-like setting.
	 *
	 * @param string $name Short field name.
	 * @param bool   $link Wrap phone/email in tel:/mailto: links.
	 */
	public static function value( string $name, bool $link = true ): string {
		$value = Settings_Reader::get( $name, '' );

		if ( ! is_scalar( $value ) || '' === (string) $value ) {
			return '';
		}

		$value = (string) $value;

		switch ( Fields::type( $name ) ) {
			case 'phone':
				if ( ! $link ) {
					return esc_html( $value );
				}
				$tel = (string) preg_replace( '/[^0-9+]/', '', $value );
				return sprintf( '<a href="%1$s">%2$s</a>', esc_url( 'tel:' . $tel, array( 'tel' ) ), esc_html( $value ) );

			case 'email':
				$email = sanitize_email( $value );
				if ( '' === $email ) {
					return '';
				}
				if ( ! $link ) {
					return esc_html( antispambot( $email ) );
				}
				return sprintf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . antispambot( $email ), array( 'mailto' ) ), esc_html( antispambot( $email ) ) );

			case 'textarea':
				$value = str_replace( '{year}', gmdate( 'Y' ), $value );
				return nl2br( esc_html( $value ) );

			default:
				return esc_html( $value );
		}
	}
}
