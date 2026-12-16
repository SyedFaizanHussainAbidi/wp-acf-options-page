<?php
/**
 * Template tags for themes. All output is escaped here, so theme files can
 * call these without wrapping them in escaping functions again.
 *
 * Every function is wrapped in function_exists() so a theme can override it.
 *
 * @package WPAOP
 */

declare( strict_types=1 );

use WPAOP\Fields;
use WPAOP\Renderer;
use WPAOP\Settings_Reader;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wpaop_get' ) ) {
	/**
	 * Raw setting value (not escaped). Escape it yourself when printing.
	 *
	 * @param string $name     Short field name, e.g. "phone".
	 * @param mixed  $fallback Returned when empty.
	 * @return mixed
	 */
	function wpaop_get( string $name, mixed $fallback = null ): mixed {
		return Settings_Reader::get( $name, $fallback );
	}
}

if ( ! function_exists( 'wpaop_the' ) ) {
	/**
	 * Echo an escaped text setting (company_name, phone, email, address, footer_text).
	 *
	 * @param string $name Short field name.
	 * @param bool   $link Link phone and email.
	 */
	function wpaop_the( string $name, bool $link = true ): void {
		echo Renderer::value( $name, $link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Renderer::value().
	}
}

if ( ! function_exists( 'wpaop_logo' ) ) {
	/**
	 * Logo image HTML, linked to the home page.
	 *
	 * @param string $size Image size.
	 */
	function wpaop_logo( string $size = 'medium' ): string {
		$id = absint( Settings_Reader::get( 'logo', 0 ) );
		if ( ! $id ) {
			return '';
		}

		$name = (string) Settings_Reader::get( 'company_name', get_bloginfo( 'name' ) );
		$img  = wp_get_attachment_image( $id, $size, false, array( 'alt' => $name ) );

		if ( '' === $img ) {
			return '';
		}

		return sprintf( '<a class="wpaop-logo" href="%1$s" rel="home">%2$s</a>', esc_url( home_url( '/' ) ), $img );
	}
}

if ( ! function_exists( 'wpaop_header_cta' ) ) {
	/**
	 * Header call-to-action button from the ACF link field.
	 *
	 * @param string $css_class Extra CSS class.
	 */
	function wpaop_header_cta( string $css_class = 'button' ): string {
		$link = Settings_Reader::get( 'header_cta', array() );

		if ( ! is_array( $link ) || empty( $link['url'] ) ) {
			return '';
		}

		$url = esc_url( (string) $link['url'] );
		if ( '' === $url ) {
			return '';
		}

		$title  = '' !== (string) ( $link['title'] ?? '' ) ? (string) $link['title'] : __( 'Contact us', 'wp-acf-options-page' );
		$target = '_blank' === ( $link['target'] ?? '' ) ? ' target="_blank" rel="noopener noreferrer"' : '';

		return sprintf(
			'<a class="%1$s" href="%2$s"%3$s>%4$s</a>',
			esc_attr( trim( 'wpaop-cta ' . $css_class ) ),
			$url,
			$target,
			esc_html( $title )
		);
	}
}

if ( ! function_exists( 'wpaop_social_links' ) ) {
	/**
	 * Social links list. Unknown platforms and non-https URLs are skipped.
	 */
	function wpaop_social_links(): string {
		$rows = Settings_Reader::get( 'social_links', array() );

		if ( ! is_array( $rows ) ) {
			return '';
		}

		$items = '';
		foreach ( $rows as $row ) {
			$platform = sanitize_key( (string) ( $row['platform'] ?? '' ) );
			$url      = (string) ( $row['url'] ?? '' );

			if ( ! in_array( $platform, Fields::PLATFORMS, true ) || ! \WPAOP\Validation::is_https_url( $url ) ) {
				continue;
			}

			$label = 'x' === $platform ? 'X' : ucfirst( $platform );

			$items .= sprintf(
				'<li class="wpaop-social__item wpaop-social__item--%1$s"><a href="%2$s" target="_blank" rel="noopener noreferrer me">%3$s</a></li>',
				esc_attr( $platform ),
				esc_url( $url ),
				esc_html( $label )
			);
		}

		if ( '' === $items ) {
			return '';
		}

		return sprintf(
			'<ul class="wpaop-social" aria-label="%1$s">%2$s</ul>',
			esc_attr__( 'Social media', 'wp-acf-options-page' ),
			$items
		);
	}
}

if ( ! function_exists( 'wpaop_show_back_to_top' ) ) {
	/**
	 * Whether the "back to top" link is switched on.
	 */
	function wpaop_show_back_to_top(): bool {
		return (bool) Settings_Reader::get( 'show_back_to_top', false );
	}
}
