<?php
/**
 * Shortcodes. The salon is always the one saved in Settings → Glannexa Connect: no attribute can change
 * the address a widget loads from. Attributes only choose display options, validated in render.php.
 *
 * [glannexa_booking]
 * [glannexa_services layout="list|cards" photos="yes|no" book="yes|no"]
 * [glannexa_gallery columns="2|3|4" limit="1-60" book="yes|no"]
 * [glannexa_book_now label="Book Now"]
 *
 * @package GlannexaConnect
 */

defined( 'ABSPATH' ) || exit;

/**
 * The shortcodes, their attributes and defaults, and which plans show them. Also used by the settings page.
 *
 * @return array<string, array{widget: string, defaults: array<string, string>, plans: string}>
 */
function glannexa_connect_shortcodes(): array {
	return array(
		'glannexa_booking'  => array(
			'widget'   => 'book',
			'defaults' => array(),
			'plans'    => 'all',
		),
		'glannexa_services' => array(
			'widget'   => 'services',
			'defaults' => array(
				'layout' => 'list',
				'photos' => 'yes',
				'book'   => 'yes',
			),
			'plans'    => 'paid',
		),
		'glannexa_gallery'  => array(
			'widget'   => 'gallery',
			'defaults' => array(
				'columns' => '3',
				'limit'   => '24',
				'book'    => 'yes',
			),
			'plans'    => 'paid',
		),
		'glannexa_book_now' => array(
			'widget'   => 'book_now',
			'defaults' => array( 'label' => 'Book Now' ),
			'plans'    => 'link',
		),
	);
}

/**
 * One handler for every shortcode.
 *
 * @param array<string, string>|string $atts Attributes.
 * @param string|null                  $content Unused.
 * @param string                       $tag Shortcode name.
 */
function glannexa_connect_shortcode( $atts, $content, string $tag ): string {
	$codes = glannexa_connect_shortcodes();
	if ( ! isset( $codes[ $tag ] ) ) {
		return '';
	}
	$atts = shortcode_atts( $codes[ $tag ]['defaults'], is_array( $atts ) ? $atts : array(), $tag );
	if ( 'book_now' === $codes[ $tag ]['widget'] ) {
		return glannexa_connect_render_book_now( $atts );
	}
	return glannexa_connect_render_widget( $codes[ $tag ]['widget'], $atts );
}

add_action(
	'init',
	static function (): void {
		foreach ( array_keys( glannexa_connect_shortcodes() ) as $tag ) {
			add_shortcode( $tag, 'glannexa_connect_shortcode' );
		}
	}
);
