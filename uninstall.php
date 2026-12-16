<?php
/**
 * Uninstall routine.
 *
 * Site settings are content, so they are KEPT by default. To remove them,
 * add `define( 'WPAOP_REMOVE_DATA', true );` to wp-config.php before
 * deleting the plugin.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'WPAOP_REMOVE_DATA' ) || true !== WPAOP_REMOVE_DATA ) {
	return;
}

global $wpdb;

// ACF stores options-page values as options_{name} and _options_{name} (field key reference).
// Repeater rows add options_{name}_{index}_{sub}. A LIKE query is the only way to find them all.
$wpaop_patterns = array(
	$wpdb->esc_like( 'options_wpaop_' ) . '%',
	$wpdb->esc_like( '_options_wpaop_' ) . '%',
);

foreach ( $wpaop_patterns as $wpaop_pattern ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall; no API deletes by prefix.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpaop_pattern ) );
}

wp_cache_flush();
