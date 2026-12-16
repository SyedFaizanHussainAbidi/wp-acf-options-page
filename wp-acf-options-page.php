<?php
/**
 * Plugin Name:       WP ACF Options Page
 * Plugin URI:        https://github.com/SyedFaizanHussainAbidi/wp-acf-options-page
 * Description:       A "Site Settings" options page built with ACF Local JSON, with template helpers that keep working (read-only) when ACF is deactivated.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Syed Faizan Hussain Abidi
 * Author URI:        https://github.com/SyedFaizanHussainAbidi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-acf-options-page
 *
 * @package WPAOP
 */

declare( strict_types=1 );

namespace WPAOP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPAOP_VERSION', '1.0.0' );
define( 'WPAOP_FILE', __FILE__ );
define( 'WPAOP_DIR', plugin_dir_path( __FILE__ ) );

require_once WPAOP_DIR . 'includes/class-fields.php';
require_once WPAOP_DIR . 'includes/class-settings-reader.php';
require_once WPAOP_DIR . 'includes/class-options-page.php';
require_once WPAOP_DIR . 'includes/class-local-json.php';
require_once WPAOP_DIR . 'includes/class-validation.php';
require_once WPAOP_DIR . 'includes/class-renderer.php';
require_once WPAOP_DIR . 'includes/class-shortcode.php';
require_once WPAOP_DIR . 'includes/class-admin-notice.php';
require_once WPAOP_DIR . 'includes/template-functions.php';

Options_Page::init();
Local_Json::init();
Validation::init();
Shortcode::init();
Admin_Notice::init();
