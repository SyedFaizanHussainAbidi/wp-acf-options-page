<?php
/**
 * [site_setting name="phone"] shortcode for page builders and widgets.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode handler.
 */
final class Shortcode {

	/**
	 * Register the shortcode.
	 */
	public static function init(): void {
		add_shortcode( 'site_setting', array( self::class, 'render' ) );
	}

	/**
	 * Render a single plain-text setting.
	 *
	 * Only fields listed in Fields::shortcode_fields() can be printed, so an
	 * editor cannot use the shortcode to read arbitrary options.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 */
	public static function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'name' => '',
				'link' => 'yes',
			),
			is_array( $atts ) ? $atts : array(),
			'site_setting'
		);

		$name = sanitize_key( $atts['name'] );

		if ( ! in_array( $name, Fields::shortcode_fields(), true ) ) {
			return '';
		}

		$link = 'no' !== strtolower( (string) $atts['link'] );

		return Renderer::value( $name, $link );
	}
}
