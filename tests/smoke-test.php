<?php
/**
 * Smoke tests for WP ACF Options Page.
 *
 * Runs without WordPress or ACF: the functions the plugin calls are replaced
 * by small stubs below, so the checks focus on the plugin's own logic
 * (allowlists, fallbacks, escaping, validation, capability checks, uninstall).
 *
 * Run: php tests/smoke-test.php
 *
 * @package WPAOP
 */

// phpcs:ignoreFile -- Test harness with stubs, not plugin code.

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['t_hooks']    = array();
$GLOBALS['t_options']  = array();
$GLOBALS['t_caps']     = array();
$GLOBALS['t_env']      = 'production';
$GLOBALS['t_pages']    = array();
$GLOBALS['t_reads']    = array();
$GLOBALS['t_fails']    = 0;
$GLOBALS['t_passes']   = 0;

// ---- WordPress stubs -----------------------------------------------------
function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function add_action( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['t_hooks'][ $h ][] = $cb; return true; }
function add_filter( $h, $cb, $p = 10, $a = 1 ) { $GLOBALS['t_hooks'][ $h ][] = $cb; return true; }
function apply_filters( $h, $v, ...$args ) { foreach ( $GLOBALS['t_hooks'][ $h ] ?? array() as $cb ) { $v = $cb( $v, ...$args ); } return $v; }
function add_shortcode( $t, $cb ) { $GLOBALS['t_hooks'][ 'shortcode_' . $t ][] = $cb; }
function shortcode_atts( $pairs, $atts, $n = '' ) { $o = array(); foreach ( $pairs as $k => $v ) { $o[ $k ] = $atts[ $k ] ?? $v; } return $o; }
function __( $t, $d = null ) { return $t; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $t, $d = null ) { return esc_attr( $t ); }
function esc_url( $u, $protocols = null ) {
	$u       = (string) $u;
	$allowed = $protocols ?? array( 'http', 'https', 'mailto', 'tel' );
	$scheme  = strtolower( (string) parse_url( $u, PHP_URL_SCHEME ) );
	if ( '' === $scheme || ! in_array( $scheme, $allowed, true ) ) { return ''; }
	return htmlspecialchars( $u, ENT_QUOTES, 'UTF-8' );
}
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_email( $e ) { return filter_var( $e, FILTER_VALIDATE_EMAIL ) ? (string) $e : ''; }
function antispambot( $e ) { return $e; }
function absint( $n ) { return abs( (int) $n ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function get_option( $n, $d = false ) { $GLOBALS['t_reads'][] = $n; return $GLOBALS['t_options'][ $n ] ?? $d; }
function current_user_can( $c ) { return in_array( $c, $GLOBALS['t_caps'], true ); }
function wp_get_environment_type() { return $GLOBALS['t_env']; }
function get_bloginfo( $s ) { return 'Blog'; }
function home_url( $p = '' ) { return 'https://example.test' . $p; }
function wp_get_attachment_image( $id, $size, $icon, $attr ) { return 7 === $id ? '<img src="https://example.test/logo.png" alt="' . esc_attr( $attr['alt'] ) . '">' : ''; }
function acf_add_options_page( $args ) { $GLOBALS['t_pages'][] = $args; }

// ---- Test helpers --------------------------------------------------------
function ok( bool $cond, string $label ): void {
	if ( $cond ) { $GLOBALS['t_passes']++; echo "  ok  $label\n"; return; }
	$GLOBALS['t_fails']++; echo "  FAIL $label\n";
}
function run_hook( string $h, ...$args ) { foreach ( $GLOBALS['t_hooks'][ $h ] ?? array() as $cb ) { $cb( ...$args ); } }
function sc( array $atts ): string { return $GLOBALS['t_hooks']['shortcode_site_setting'][0]( $atts ); }
function reset_state( array $options ): void { $GLOBALS['t_options'] = $options; $GLOBALS['t_reads'] = array(); \WPAOP\Settings_Reader::flush(); }

require dirname( __DIR__ ) . '/wp-acf-options-page.php';

$opts = array(
	'options_wpaop_company_name'              => 'Acme <script>alert(1)</script> & Co',
	'options_wpaop_phone'                     => '+92 (300) 123-4567',
	'options_wpaop_email'                     => 'hello@example.com',
	'options_wpaop_address'                   => "Line 1\nLine <b>2</b>",
	'options_wpaop_footer_text'               => '© {year} Acme',
	'options_wpaop_logo'                      => '7',
	'options_wpaop_show_back_to_top'          => '1',
	'options_wpaop_header_cta'                => array( 'url' => 'https://example.test/contact', 'title' => 'Get "a" quote', 'target' => '_blank' ),
	'options_wpaop_social_links'              => '5',
	'options_wpaop_social_links_0_platform'   => 'linkedin',
	'options_wpaop_social_links_0_url'        => 'https://linkedin.com/in/acme',
	'options_wpaop_social_links_1_platform'   => 'facebook',
	'options_wpaop_social_links_1_url'        => 'javascript:alert(1)',
	'options_wpaop_social_links_2_platform'   => 'myspace',
	'options_wpaop_social_links_2_url'        => 'https://myspace.com/acme',
	'options_wpaop_social_links_3_platform'   => 'x',
	'options_wpaop_social_links_3_url'        => 'http://x.com/acme',
	'options_wpaop_social_links_4_platform'   => 'github',
	'options_wpaop_social_links_4_url'        => 'https://github.com/acme?a="><script>',
	'siteurl'                                 => 'https://secret.example',
);

echo "Field allowlist\n";
reset_state( $opts );
ok( null === wpaop_get( 'siteurl' ), 'unknown name returns fallback' );
ok( 'x' === wpaop_get( '../siteurl', 'x' ), 'odd name returns given fallback' );
ok( ! in_array( 'siteurl', $GLOBALS['t_reads'], true ) && ! in_array( 'options_wpaop_siteurl', $GLOBALS['t_reads'], true ), 'unknown name never reads the database' );

echo "Fallback reader (ACF inactive)\n";
ok( ! function_exists( 'get_field' ), 'ACF is not loaded in this phase' );
ok( '+92 (300) 123-4567' === wpaop_get( 'phone' ), 'scalar read from options_wpaop_phone' );
$rows = wpaop_get( 'social_links' );
ok( is_array( $rows ) && 5 === count( $rows ) && 'linkedin' === $rows[0]['platform'], 'repeater rebuilt from row options' );
reset_state( array( 'options_wpaop_social_links' => '9999' ) );
wpaop_get( 'social_links' );
ok( count( array_filter( $GLOBALS['t_reads'], fn( $r ) => str_starts_with( $r, 'options_wpaop_social_links_' ) ) ) === 100, 'repeater fallback capped at 50 rows' );
reset_state( array() );
ok( 'none' === wpaop_get( 'phone', 'none' ), 'empty value returns fallback' );

echo "Shortcode\n";
reset_state( $opts );
ok( '' === sc( array( 'name' => 'siteurl' ) ), 'unknown field prints nothing' );
ok( '' === sc( array( 'name' => 'logo' ) ), 'non-text field not allowed in shortcode' );
ok( '' === sc( array() ), 'missing name prints nothing' );
$out = sc( array( 'name' => 'company_name' ) );
ok( ! str_contains( $out, '<script>' ) && str_contains( $out, '&lt;script&gt;' ) && str_contains( $out, '&amp; Co' ), 'company name escaped' );
ok( '<a href="tel:+923001234567">+92 (300) 123-4567</a>' === sc( array( 'name' => 'phone' ) ), 'phone becomes tel: link' );
ok( '+92 (300) 123-4567' === sc( array( 'name' => 'phone', 'link' => 'no' ) ), 'link="no" prints plain phone' );
ok( '<a href="mailto:hello@example.com">hello@example.com</a>' === sc( array( 'name' => 'email' ) ), 'email becomes mailto: link' );
ok( str_contains( sc( array( 'name' => 'address' ) ), "Line 1<br />\nLine &lt;b&gt;2&lt;/b&gt;" ), 'textarea escaped then nl2br' );
ok( '© ' . gmdate( 'Y' ) . ' Acme' === sc( array( 'name' => 'footer_text' ) ), '{year} replaced' );
reset_state( array( 'options_wpaop_email' => 'not-an-email"><script>' ) );
ok( '' === sc( array( 'name' => 'email' ) ), 'invalid email prints nothing' );

echo "Template tags\n";
reset_state( $opts );
$social = wpaop_social_links();
ok( str_contains( $social, 'https://linkedin.com/in/acme' ), 'valid https link kept' );
ok( ! str_contains( $social, 'javascript' ), 'javascript: URL dropped' );
ok( ! str_contains( $social, 'myspace' ), 'unknown platform dropped' );
ok( ! str_contains( $social, 'http://x.com' ), 'non-https URL dropped' );
ok( ! str_contains( $social, '"><script>' ) && str_contains( $social, '&quot;&gt;&lt;script&gt;' ), 'URL attribute escaped' );
ok( str_contains( $social, 'rel="noopener noreferrer me"' ) && str_contains( $social, 'aria-label="Social media"' ), 'rel and aria-label present' );
$cta = wpaop_header_cta();
ok( str_contains( $cta, 'Get &quot;a&quot; quote' ) && str_contains( $cta, 'target="_blank" rel="noopener noreferrer"' ), 'CTA escaped, _blank gets rel' );
reset_state( array( 'options_wpaop_header_cta' => array( 'url' => 'javascript:alert(1)', 'title' => 'x', 'target' => '" onclick="x' ) ) );
ok( '' === wpaop_header_cta(), 'javascript: CTA not printed' );
reset_state( array( 'options_wpaop_header_cta' => array( 'url' => 'https://a.test', 'title' => '', 'target' => '" onclick="x' ) ) );
$cta = wpaop_header_cta( 'btn" onclick="x' );
ok( ! str_contains( $cta, '" onclick' ) && ! str_contains( $cta, 'target=' ), 'bad target ignored, class escaped' );
reset_state( $opts );
ok( str_contains( wpaop_logo(), 'href="https://example.test/"' ) && str_contains( wpaop_logo(), 'alt="Acme &lt;script&gt;' ), 'logo linked home, alt escaped' );
ok( true === wpaop_show_back_to_top(), 'true_false read as bool' );
ob_start(); wpaop_the( 'company_name' ); $echoed = ob_get_clean();
ok( ! str_contains( $echoed, '<script>' ), 'wpaop_the() echoes escaped value' );

echo "Validation\n";
ok( \WPAOP\Validation::is_valid_phone( '+92 300 1234567' ), 'valid phone accepted' );
ok( ! \WPAOP\Validation::is_valid_phone( '123' ), 'too short phone rejected' );
ok( ! \WPAOP\Validation::is_valid_phone( '0300<script>' ), 'phone with markup rejected' );
ok( is_string( \WPAOP\Validation::phone( true, 'abc' ) ), 'ACF phone hook returns error message' );
ok( true === \WPAOP\Validation::phone( true, '' ), 'empty phone allowed (not required)' );
ok( 'prev' === \WPAOP\Validation::phone( 'prev', 'abc' ), 'earlier error kept' );
ok( is_string( \WPAOP\Validation::social_url( true, 'http://a.test' ) ), 'http social URL rejected' );
ok( true === \WPAOP\Validation::social_url( true, 'https://a.test/x' ), 'https social URL accepted' );

echo "Options page + capability\n";
run_hook( 'acf/init' );
ok( 1 === count( $GLOBALS['t_pages'] ) && 'manage_options' === $GLOBALS['t_pages'][0]['capability'], 'page registered with manage_options' );
add_filter( 'wpaop_options_page_args', fn( $a ) => array_merge( $a, array( 'capability' => '' ) ) );
run_hook( 'acf/init' );
ok( 'manage_options' === $GLOBALS['t_pages'][1]['capability'], 'empty capability from a filter is restored' );

echo "Admin notice\n";
$GLOBALS['t_caps'] = array();
ob_start(); run_hook( 'admin_notices' ); $n = ob_get_clean();
ok( '' === $n, 'no notice for users without activate_plugins' );
$GLOBALS['t_caps'] = array( 'activate_plugins' );
ob_start(); run_hook( 'admin_notices' ); $n = ob_get_clean();
ok( str_contains( $n, 'Secure Custom Fields' ), 'notice shown to admins when ACF is missing' );

echo "Local JSON\n";
$load = apply_filters( 'acf/settings/load_json', array( '/theme/acf-json' ) );
ok( 2 === count( $load ) && str_ends_with( $load[1], '/acf-json' ), 'plugin folder added to load paths' );
ok( array( '/theme' ) === apply_filters( 'acf/json/save_paths', array( '/theme' ), array( 'key' => 'group_other' ) ), 'other groups not redirected' );
ok( array( '/theme' ) === apply_filters( 'acf/json/save_paths', array( '/theme' ), array( 'key' => 'group_wpaop_site_settings' ) ), 'production keeps default save path' );
$GLOBALS['t_env'] = 'local';
$save = apply_filters( 'acf/json/save_paths', array( '/theme' ), array( 'key' => 'group_wpaop_site_settings' ) );
ok( 1 === count( $save ) && str_ends_with( $save[0], '/acf-json' ), 'local site saves into plugin' );
$json = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/acf-json/group_wpaop_site_settings.json' ), true );
$names = array();
array_walk_recursive( $json, function ( $v, $k ) use ( &$names ) { if ( 'name' === $k && '' !== $v ) { $names[] = $v; } } );
ok( 'group_wpaop_site_settings' === $json['key'], 'JSON group key matches' );
foreach ( array( 'company_name', 'logo', 'phone', 'email', 'address', 'header_cta', 'social_links', 'footer_text', 'show_back_to_top' ) as $f ) {
	if ( ! in_array( 'wpaop_' . $f, $names, true ) ) { ok( false, "field wpaop_$f in JSON" ); }
}
ok( in_array( 'platform', $names, true ) && in_array( 'url', $names, true ), 'every registry field exists in JSON' );

echo "ACF active\n";
eval( 'function get_field( $n, $p = false, $f = true ) { $GLOBALS["t_acf"][] = array( $n, $p, $f ); return "+1 555 0100"; }' );
reset_state( $opts );
ok( '+1 555 0100' === wpaop_get( 'phone' ) && array( 'wpaop_phone', 'option', false ) === $GLOBALS['t_acf'][0], 'get_field( name, "option", false ) used when ACF is active' );
run_hook( 'acf/save_post', 'options' );
wpaop_get( 'phone' );
ok( 2 === count( $GLOBALS['t_acf'] ), 'cache flushed after options save' );
ob_start(); run_hook( 'admin_notices' ); $n = ob_get_clean();
ok( '' === $n, 'no notice when ACF PRO/SCF functions exist' );

echo "Uninstall\n";
final class Fake_WPDB { public $options = 'wp_options'; public array $q = array();
	public function esc_like( $t ) { return addcslashes( $t, '_%\\' ); }
	public function prepare( $sql, ...$a ) { return str_replace( '%s', "'" . $a[0] . "'", $sql ); }
	public function query( $sql ) { $this->q[] = $sql; return 1; } }
function wp_cache_flush() { return true; }
define( 'WP_UNINSTALL_PLUGIN', true );
$GLOBALS['wpdb'] = new Fake_WPDB();
include dirname( __DIR__ ) . '/uninstall.php';
ok( array() === $GLOBALS['wpdb']->q, 'data kept unless WPAOP_REMOVE_DATA is set' );
define( 'WPAOP_REMOVE_DATA', true );
include dirname( __DIR__ ) . '/uninstall.php';
ok( 2 === count( $GLOBALS['wpdb']->q ) && str_contains( $GLOBALS['wpdb']->q[0], "LIKE 'options\\_wpaop\\_%'" ), 'only prefixed rows deleted, LIKE escaped' );

printf( "\n%d passed, %d failed\n", $GLOBALS['t_passes'], $GLOBALS['t_fails'] );
exit( $GLOBALS['t_fails'] > 0 ? 1 : 0 );
