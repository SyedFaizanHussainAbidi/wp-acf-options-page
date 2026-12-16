<?php
/**
 * ACF Local JSON: load the field group from this plugin, and save edits back
 * to the plugin only on local/development sites.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Local JSON paths.
 */
final class Local_Json {

	/**
	 * Hook into ACF.
	 */
	public static function init(): void {
		add_filter( 'acf/settings/load_json', array( self::class, 'add_load_path' ) );
		add_filter( 'acf/json/save_paths', array( self::class, 'save_paths' ), 10, 2 );
	}

	/**
	 * Folder holding this plugin's JSON.
	 */
	public static function path(): string {
		return WPAOP_DIR . 'acf-json';
	}

	/**
	 * Add the plugin folder to ACF's load paths.
	 *
	 * @param array<int, string> $paths Load paths.
	 * @return array<int, string>
	 */
	public static function add_load_path( $paths ): array {
		$paths   = is_array( $paths ) ? $paths : array();
		$paths[] = self::path();
		return $paths;
	}

	/**
	 * Save this plugin's field group back into the plugin, on dev sites only.
	 *
	 * On production the plugin folder is replaced on update, so edits made
	 * there would be lost; ACF's default (theme) path is kept instead.
	 *
	 * @param array<int, string>   $paths Save paths.
	 * @param array<string, mixed> $post  Field group (or other ACF post) being saved.
	 * @return array<int, string>
	 */
	public static function save_paths( $paths, $post ): array {
		$paths = is_array( $paths ) ? $paths : array();

		if ( ! is_array( $post ) || ( $post['key'] ?? '' ) !== Fields::GROUP_KEY ) {
			return $paths;
		}

		if ( ! self::is_dev_site() ) {
			return $paths;
		}

		return array( self::path() );
	}

	/**
	 * Whether JSON should be written into the plugin folder.
	 */
	public static function is_dev_site(): bool {
		$is_dev = in_array( wp_get_environment_type(), array( 'local', 'development' ), true );

		/**
		 * Filter whether field group edits are saved into the plugin's acf-json folder.
		 *
		 * @param bool $is_dev Default: true on "local" and "development" environments.
		 */
		return (bool) apply_filters( 'wpaop_save_json_to_plugin', $is_dev );
	}
}
