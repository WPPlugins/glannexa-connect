<?php
/**
 * Gutenberg blocks (WP-03). Each block is rendered on the server by the same functions as the shortcodes
 * (includes/render.php), so blocks and shortcodes always show the same thing with the same security rules.
 * Block attributes are turned into the shortcode option format and validated there.
 *
 * @package GlannexaConnect
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the "Glannexa Connect" block category.
 *
 * @param array<int, array<string, string>> $categories Existing categories.
 * @return array<int, array<string, string>>
 */
function glannexa_connect_block_category( array $categories ): array {
	array_unshift(
		$categories,
		array(
			'slug'  => 'glannexa-connect',
			'title' => __( 'Glannexa Connect', 'glannexa-connect' ),
			'icon'  => null,
		)
	);
	return $categories;
}
add_filter( 'block_categories_all', 'glannexa_connect_block_category' );

/**
 * Converts block attributes to the option strings the shared renderer validates.
 *
 * @param array<string, mixed> $attributes Block attributes.
 * @return array<string, string>
 */
function glannexa_connect_block_atts( array $attributes ): array {
	$atts = array();
	foreach ( $attributes as $key => $value ) {
		if ( ! is_string( $key ) || ! preg_match( '/^[a-z]+$/', $key ) ) {
			continue;
		}
		if ( is_bool( $value ) ) {
			$atts[ $key ] = $value ? 'yes' : 'no';
		} elseif ( is_scalar( $value ) ) {
			$atts[ $key ] = (string) $value;
		}
	}
	return $atts;
}

/**
 * Wraps a widget in the block's wrapper (alignment and extra CSS classes chosen in the editor).
 *
 * @param string $html Widget HTML (already escaped by the renderer).
 */
function glannexa_connect_block_wrap( string $html ): string {
	if ( '' === $html ) {
		return '';
	}
	return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
}

/**
 * Registers the blocks and the editor script.
 */
function glannexa_connect_register_blocks(): void {
	wp_register_script(
		'glannexa-connect-blocks',
		GLANNEXA_CONNECT_URL . 'assets/js/blocks.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		GLANNEXA_CONNECT_VERSION,
		array( 'in_footer' => true )
	);
	$settings = glannexa_connect_settings();
	wp_add_inline_script(
		'glannexa-connect-blocks',
		'window.glannexaConnectBlocks = ' . wp_json_encode(
			array(
				'configured'  => '' !== $settings['site'],
				'canManage'   => current_user_can( 'manage_options' ),
				'settingsUrl' => admin_url( 'options-general.php?page=glannexa-connect' ),
				'signupUrl'   => glannexa_connect_origin() . '/signup',
			)
		) . ';',
		'before'
	);
	wp_set_script_translations( 'glannexa-connect-blocks', 'glannexa-connect' );

	$renderers = array(
		'booking'  => static fn( array $a ): string => glannexa_connect_block_wrap( glannexa_connect_render_widget( 'book', array() ) ),
		'book-now' => static fn( array $a ): string => glannexa_connect_block_wrap( glannexa_connect_render_book_now( glannexa_connect_block_atts( $a ) ) ),
		'services' => static fn( array $a ): string => glannexa_connect_block_wrap( glannexa_connect_render_widget( 'services', glannexa_connect_block_atts( $a ) ) ),
		'gallery'  => static fn( array $a ): string => glannexa_connect_block_wrap( glannexa_connect_render_widget( 'gallery', glannexa_connect_block_atts( $a ) ) ),
	);
	foreach ( $renderers as $folder => $render ) {
		register_block_type( GLANNEXA_CONNECT_DIR . 'blocks/' . $folder, array( 'render_callback' => $render ) );
	}
}
add_action( 'init', 'glannexa_connect_register_blocks' );

/**
 * In the editor canvas (an iframe since WordPress 6.3), load the auto-height script so previews resize,
 * and keep clicks on a preview from going into the widget, so the block can be selected.
 */
function glannexa_connect_editor_canvas_assets(): void {
	if ( ! is_admin() ) {
		return;
	}
	if ( ! wp_script_is( 'glannexa-connect', 'registered' ) ) {
		glannexa_connect_register_assets();
	}
	wp_enqueue_script( 'glannexa-connect' );
	wp_register_style( 'glannexa-connect-editor', false, array(), GLANNEXA_CONNECT_VERSION );
	wp_enqueue_style( 'glannexa-connect-editor' );
	wp_add_inline_style( 'glannexa-connect-editor', '.wp-block[data-type^="glannexa-connect/"] iframe,.wp-block[data-type^="glannexa-connect/"] a{pointer-events:none}' );
}
add_action( 'enqueue_block_assets', 'glannexa_connect_editor_canvas_assets' );
