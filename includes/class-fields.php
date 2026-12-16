<?php
/**
 * Field registry: the single list of settings this plugin knows about.
 *
 * Every public helper checks names against this list, so a typo or a
 * user-supplied name can never read an unrelated option from the database.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Known fields and their types.
 */
final class Fields {

	/**
	 * Prefix used for every ACF field name (avoids clashes with other options).
	 */
	public const PREFIX = 'wpaop_';

	/**
	 * Field group key, must match acf-json/group_wpaop_site_settings.json.
	 */
	public const GROUP_KEY = 'group_wpaop_site_settings';

	/**
	 * Short name => type. Types drive fallback reading and output escaping.
	 *
	 * @var array<string, string>
	 */
	private const MAP = array(
		'company_name'     => 'text',
		'logo'             => 'image',
		'phone'            => 'phone',
		'email'            => 'email',
		'address'          => 'textarea',
		'header_cta'       => 'link',
		'social_links'     => 'repeater',
		'footer_text'      => 'textarea',
		'show_back_to_top' => 'true_false',
	);

	/**
	 * Sub fields of repeaters, used by the fallback reader.
	 *
	 * @var array<string, array<int, string>>
	 */
	private const SUB_FIELDS = array(
		'social_links' => array( 'platform', 'url' ),
	);

	/**
	 * Allowed values for the social platform select.
	 *
	 * @var array<int, string>
	 */
	public const PLATFORMS = array( 'facebook', 'instagram', 'linkedin', 'x', 'youtube', 'github', 'tiktok' );

	/**
	 * Whether a short name is a known field.
	 *
	 * @param string $name Short field name, without prefix.
	 */
	public static function exists( string $name ): bool {
		return isset( self::MAP[ $name ] );
	}

	/**
	 * Type of a known field, or an empty string.
	 *
	 * @param string $name Short field name.
	 */
	public static function type( string $name ): string {
		return self::MAP[ $name ] ?? '';
	}

	/**
	 * Full ACF field name for a short name.
	 *
	 * @param string $name Short field name.
	 */
	public static function full_name( string $name ): string {
		return self::PREFIX . $name;
	}

	/**
	 * Sub field names of a repeater.
	 *
	 * @param string $name Short repeater name.
	 * @return array<int, string>
	 */
	public static function sub_fields( string $name ): array {
		return self::SUB_FIELDS[ $name ] ?? array();
	}

	/**
	 * Fields that may be printed by the shortcode (plain text values only).
	 *
	 * @return array<int, string>
	 */
	public static function shortcode_fields(): array {
		return array( 'company_name', 'phone', 'email', 'address', 'footer_text' );
	}
}
