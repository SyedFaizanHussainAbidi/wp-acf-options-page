<?php
/**
 * Tells administrators when the options page cannot be shown.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dependency notice.
 */
final class Admin_Notice {

	/**
	 * Hook the notice.
	 */
	public static function init(): void {
		add_action( 'admin_notices', array( self::class, 'render' ) );
	}

	/**
	 * Print the notice for users who can install plugins.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$message = self::message();
		if ( '' === $message ) {
			return;
		}

		printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $message ) );
	}

	/**
	 * Notice text, or empty when everything needed is active.
	 */
	public static function message(): string {
		if ( ! function_exists( 'get_field' ) ) {
			return __( 'WP ACF Options Page: activate ACF PRO or Secure Custom Fields to edit Site Settings. Your saved settings still show on the site.', 'wp-acf-options-page' );
		}

		if ( ! function_exists( 'acf_add_options_page' ) ) {
			return __( 'WP ACF Options Page: the free ACF plugin has no options pages. Use ACF PRO or Secure Custom Fields to edit Site Settings.', 'wp-acf-options-page' );
		}

		return '';
	}
}
