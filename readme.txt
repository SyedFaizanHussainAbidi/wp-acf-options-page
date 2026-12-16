=== WP ACF Options Page ===
Contributors: syedfaizanhussainabidi
Tags: acf, options page, theme settings, local json, secure custom fields
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A "Site Settings" options page built with ACF Local JSON, with template helpers that keep working when ACF is deactivated.

== Description ==

Adds a Site Settings page (company name, logo, phone, email, address, header button, social links, footer text) using ACF PRO or Secure Custom Fields. The field group ships as Local JSON, so it is version-controlled and needs no database import.

Theme helpers such as wpaop_the( 'phone' ), wpaop_social_links() and the [site_setting name="phone"] shortcode print escaped output. If ACF is deactivated, the helpers read the saved values straight from the database, so the site does not break or go blank.

== Installation ==

1. Install and activate ACF PRO or Secure Custom Fields.
2. Upload the plugin folder to /wp-content/plugins/ and activate it.
3. Open Site Settings in the admin menu.

== Frequently Asked Questions ==

= Does it work with the free ACF plugin? =

The free ACF plugin has no options pages. Use ACF PRO or Secure Custom Fields (free on WordPress.org).

= Is my data removed on uninstall? =

No, settings are kept. Define WPAOP_REMOVE_DATA as true in wp-config.php before deleting the plugin to remove them.

== Changelog ==

= 1.0.0 =
* First release.
