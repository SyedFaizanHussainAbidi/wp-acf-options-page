<?php
/**
 * Registers the "Site Settings" options page.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options page registration.
 */
final class Options_Page {

	/**
	 * Admin page slug.
	 */
	public const SLUG = 'wpaop-site-settings';

	/**
	 * Hook into ACF.
	 */
	public static function init(): void {
		add_action( 'acf/init', array( self::class, 'register' ) );
		add_action( 'acf/save_post', array( self::class, 'after_save' ), 20 );
	}

	/**
	 * Register the page. Needs ACF PRO or Secure Custom Fields.
	 */
	public static function register(): void {
		if ( ! function_exists( 'acf_add_options_page' ) ) {
			return;
		}

		/**
		 * Filter the options page arguments.
		 *
		 * @param array<string, mixed> $args acf_add_options_page() arguments.
		 */
		$args = apply_filters(
			'wpaop_options_page_args',
			array(
				'page_title' => __( 'Site Settings', 'wp-acf-options-page' ),
				'menu_title' => __( 'Site Settings', 'wp-acf-options-page' ),
				'menu_slug'  => self::SLUG,
				'capability' => 'manage_options',
				'icon_url'   => 'dashicons-admin-generic',
				'position'   => 59,
				'redirect'   => false,
				'post_id'    => 'options',
				'autoload'   => true,
			)
		);

		// Never let a filter lower the page below an administrator capability by accident.
		if ( empty( $args['capability'] ) || ! is_string( $args['capability'] ) ) {
			$args['capability'] = 'manage_options';
		}

		acf_add_options_page( $args );
	}

	/**
	 * Clear the reader cache after the options page is saved.
	 *
	 * @param int|string $post_id ACF post id ("options" for options pages).
	 */
	public static function after_save( $post_id ): void {
		if ( 'options' === $post_id ) {
			Settings_Reader::flush();
		}
	}
}
