# WP ACF Options Page

A small WordPress plugin that adds a **Site Settings** page (logo, contact details, header button, social links, footer text) using **ACF Local JSON**, plus escaped template helpers that **keep working when ACF is deactivated**.

![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4) ![WordPress 6.5+](https://img.shields.io/badge/WordPress-6.5%2B-21759b) ![License GPL-2.0](https://img.shields.io/badge/license-GPL--2.0-blue)

## Overview

Almost every client site needs one place to edit the phone number, email, logo and social links that appear in the header and footer. With ACF this is usually an options page, but the usual quick setup has three weak points:

1. The field group lives only in the database, so it is lost between local, staging and live sites.
2. Templates call `get_field()` directly, so the site shows a fatal error (or blank areas) when ACF is deactivated or expires.
3. Values are echoed without escaping, or every template escapes them differently.

This plugin is a clean reference for doing it properly.

## Problem it solves

- **Field groups in Git.** The field group is stored in `acf-json/` (ACF Local JSON). It loads on every site without an import, and edits on a local or development site are saved back into the plugin folder.
- **No fatal errors without ACF.** Template helpers check for ACF and, if it is missing, read the same values ACF saved in `wp_options`. Visitors still see the phone number and social links; only editing needs ACF.
- **Escaping in one place.** Helpers return safe HTML (`tel:` and `mailto:` links, `https`-only social links, `rel="noopener"` on new tabs).

## Market research (December 2026)

| What already exists | What it does | Gap this repo fills |
|---|---|---|
| ACF PRO options pages (also editable in the ACF UI since ACF 6.2) | Creates the page | No fallback for templates when ACF is off, no escaping helpers |
| [Secure Custom Fields](https://wordpress.org/plugins/secure-custom-fields/) | Free fork that includes options pages and repeaters | Same as above |
| "Options Page Admin for ACF" and similar add-ons | Build options pages from a UI | Configuration stays in the database, not in version control |

The angle here is code-first and developer-friendly: version-controlled JSON, a field allowlist, and a safe read path that does not depend on ACF at runtime.

## Key features

- "Site Settings" top-level admin page, visible only to users with `manage_options`.
- Tabs: General, Header, Social, Footer (9 fields, including a repeater and a link field).
- ACF Local JSON loading from the plugin, and saving back to the plugin on `local`/`development` environments only (`wp_get_environment_type()`).
- Fallback reader for when ACF is inactive, including repeater rows (capped at 50 rows).
- Field allowlist: helpers and the shortcode cannot read any option outside this plugin's fields.
- Server-side validation: phone format, `https://` social links.
- `[site_setting name="phone"]` shortcode for Elementor, widgets and the block editor.
- Admin notice when ACF PRO / Secure Custom Fields is missing (shown only to users who can activate plugins).
- Uninstall keeps settings by default; removes them only if you opt in.
- Smoke tests and GitHub Actions CI on PHP 8.1 to 8.5.

## Technology stack

- PHP 8.1+ with `declare( strict_types=1 )` and namespaced classes
- WordPress 6.5+ (tested up to 7.1)
- ACF PRO 6.2+ or Secure Custom Fields (for editing)
- WordPress Coding Standards 3 + PHPCompatibilityWP
- GitHub Actions

## Folder structure

```
wp-acf-options-page/
├── acf-json/
│   └── group_wpaop_site_settings.json   # Field group (ACF Local JSON)
├── includes/
│   ├── class-fields.php                 # Field allowlist and types
│   ├── class-settings-reader.php        # ACF read + wp_options fallback
│   ├── class-options-page.php           # acf_add_options_page()
│   ├── class-local-json.php             # Load/save paths
│   ├── class-validation.php             # Phone and URL validation
│   ├── class-renderer.php               # Escaped output for text fields
│   ├── class-shortcode.php              # [site_setting]
│   ├── class-admin-notice.php           # Dependency notice
│   └── template-functions.php           # wpaop_* template tags
├── tests/smoke-test.php                 # Runs without WordPress
├── .github/workflows/ci.yml
├── phpcs.xml.dist
├── uninstall.php
├── readme.txt
└── wp-acf-options-page.php              # Plugin header and bootstrap
```

**How the files connect:** `wp-acf-options-page.php` loads every file in `includes/` and calls each class's `init()`. `Fields` is the single list of settings; `Settings_Reader` uses it to decide what may be read and how; `Renderer`, the shortcode and the template tags all read through `Settings_Reader`, so escaping and fallbacks work the same everywhere.

## Installation

1. Install and activate **ACF PRO** or **Secure Custom Fields**. (The free ACF plugin has no options pages.)
2. Download this repository as a ZIP (Code > Download ZIP), then in WordPress go to **Plugins > Add New > Upload Plugin**, or clone it into `wp-content/plugins/`:
   ```bash
   cd wp-content/plugins
   git clone https://github.com/SyedFaizanHussainAbidi/wp-acf-options-page.git
   ```
3. Activate **WP ACF Options Page**.
4. Open **Site Settings** in the admin menu and fill in the fields.

## Configuration

| Filter / constant | Default | Purpose |
|---|---|---|
| `wpaop_options_page_args` | see `class-options-page.php` | Change title, menu position, icon, or make it a sub page (`parent_slug`) |
| `wpaop_save_json_to_plugin` | `true` on `local`/`development` | Where field group edits are saved |
| `wpaop_setting_value` | value | Change a value before it is returned |
| `WPAOP_REMOVE_DATA` (constant) | not set | Set to `true` in `wp-config.php` to delete settings on uninstall |

Set the environment in `wp-config.php` on your local site so edits go to the plugin folder:

```php
define( 'WP_ENVIRONMENT_TYPE', 'local' );
```

## Usage examples

In a theme template (`header.php`, `footer.php`):

```php
<?php if ( function_exists( 'wpaop_logo' ) ) : ?>
	<?php echo wpaop_logo( 'medium' ); // Escaped inside the helper. ?>
<?php endif; ?>

<p class="contact">
	<?php wpaop_the( 'phone' ); ?> · <?php wpaop_the( 'email' ); ?>
</p>

<?php echo wpaop_header_cta( 'button button--primary' ); ?>
<?php echo wpaop_social_links(); ?>

<footer><?php wpaop_the( 'footer_text' ); ?></footer>

<?php if ( wpaop_show_back_to_top() ) : ?>
	<a href="#top" class="back-to-top">Back to top</a>
<?php endif; ?>
```

Raw value when you need your own markup (escape it yourself):

```php
$company = wpaop_get( 'company_name', get_bloginfo( 'name' ) );
echo esc_html( $company );
```

In the editor, Elementor or a widget:

```
[site_setting name="phone"]
[site_setting name="email" link="no"]
[site_setting name="footer_text"]
```

The shortcode accepts `company_name`, `phone`, `email`, `address` and `footer_text`. `{year}` in the footer text becomes the current year.

## Screenshots

Not included yet. After activation the page appears under **Site Settings** with four tabs (General, Header, Social, Footer).

## Testing

```bash
php tests/smoke-test.php                     # 53 checks, no WordPress needed
composer global require wp-coding-standards/wpcs:^3 phpcompatibility/phpcompatibility-wp
phpcs --standard=phpcs.xml.dist              # WPCS + PHP 8.1+ compatibility
```

Manual test on a real site: activate with Secure Custom Fields, fill in every field, check the header/footer output, then deactivate Secure Custom Fields and reload the front end. The values should still show.

## Security considerations

Checks performed for this release:

- **Access:** the options page uses the `manage_options` capability; a filter that empties it is reset to `manage_options`. The admin notice is shown only to users with `activate_plugins`.
- **CSRF and saving:** saving is handled by ACF/SCF, which uses its own nonce and capability checks.
- **Validation:** phone numbers (allowed characters, 7 to 20 digits) and `https://`-only social URLs are validated on the server with `acf/validate_value`.
- **Escaping:** all output goes through `esc_html`, `esc_attr` or `esc_url` (with only `tel`/`mailto` allowed for contact links). Text areas are escaped before `nl2br`. Emails are passed through `sanitize_email` and `antispambot`.
- **Allowlist:** `wpaop_get()` and `[site_setting]` only read the plugin's own fields, so a contributor cannot use the shortcode to print other options. Only plain text fields are allowed in the shortcode.
- **Links:** new-tab links get `rel="noopener noreferrer"`; a link `target` other than `_blank` is ignored.
- **Uninstall:** data is kept by default. If opted in, only `options_wpaop_*` rows are removed with a prepared, `esc_like`-escaped query.
- **Static checks:** `php -l`, WPCS 3 and PHPCompatibilityWP (PHP 8.1+) with 0 errors and 0 warnings; 53 smoke tests.

Limitations: the tests use stubbed WordPress functions and were not run against a live WordPress + ACF install. `wpaop_get()` returns raw, unescaped values by design. No plugin can be called completely secure; please report issues through GitHub.

## Compatibility

- PHP 8.1, 8.2, 8.3, 8.4, 8.5 (CI runs on each)
- WordPress 6.5 to 7.1
- ACF PRO 6.2+ (uses the `acf/json/save_paths` filter) or Secure Custom Fields
- Works with any theme, including Hello Elementor and block themes (through the shortcode)

## Future improvements

- An ACF block that shows the contact details.
- Multilingual support (per-language options with WPML/Polylang).
- WP-CLI command to export/import settings between sites.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
