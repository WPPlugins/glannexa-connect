<?php
/**
 * Elementor widgets (WP-04). Loaded only when Elementor is active: the hooks below are fired by Elementor,
 * so without Elementor nothing here runs and nothing is loaded.
 *
 * Each widget is rendered by the same functions as the shortcodes and blocks (includes/render.php), so all
 * three show the same thing with the same security rules. Widget settings are turned into the shortcode
 * option format and validated there. No booking logic, no secrets, no extra requests.
 *
 * @package GlannexaConnect
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the "Glannexa Connect" category to the Elementor widget panel.
 *
 * @param \Elementor\Elements_Manager $elements_manager Elementor's elements manager.
 */
function glannexa_connect_elementor_category( $elements_manager ): void {
	$elements_manager->add_category(
		'glannexa-connect',
		array(
			'title' => __( 'Glannexa Connect', 'glannexa-connect' ),
			'icon'  => 'eicon-calendar',
		)
	);
}
add_action( 'elementor/elements/categories_registered', 'glannexa_connect_elementor_category' );

/**
 * Registers the four widgets.
 *
 * @param \Elementor\Widgets_Manager $widgets_manager Elementor's widgets manager.
 */
function glannexa_connect_elementor_widgets( $widgets_manager ): void {
	if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
		return;
	}
	require_once GLANNEXA_CONNECT_DIR . 'includes/elementor/widgets.php';
	foreach ( array( 'Booking', 'Book_Now', 'Services', 'Gallery' ) as $name ) {
		$class = '\GlannexaConnect\Elementor\\' . $name;
		$widgets_manager->register( new $class() );
	}
}
add_action( 'elementor/widgets/register', 'glannexa_connect_elementor_widgets' );

/**
 * Converts Elementor switcher values ('yes' or '') to the shortcode format ('yes' or 'no').
 *
 * @param array<string, mixed> $settings Widget settings.
 * @param string[]             $keys     Switcher keys.
 * @return array<string, string>
 */
function glannexa_connect_elementor_atts( array $settings, array $keys ): array {
	$atts = array();
	foreach ( $keys as $key ) {
		if ( ! array_key_exists( $key, $settings ) ) {
			continue;
		}
		$value = $settings[ $key ];
		if ( in_array( $key, array( 'photos', 'book' ), true ) ) {
			$atts[ $key ] = 'yes' === $value ? 'yes' : 'no';
		} elseif ( is_scalar( $value ) ) {
			$atts[ $key ] = (string) $value;
		}
	}
	return $atts;
}

/**
 * What the Elementor editor shows when the plugin isn't set up yet. Visitors never see this.
 */
function glannexa_connect_elementor_setup_box( string $title ): string {
	$html  = '<div class="glannexa-connect-elementor-setup" style="padding:24px;border:1px dashed #c9b8a6;background:#fbf8f4;font:14px/1.5 sans-serif;color:#1f1a17">';
	$html .= '<p style="margin:0 0 8px;font-weight:600">' . esc_html( $title ) . '</p>';
	$html .= '<p style="margin:0 0 12px">' . esc_html__( 'Add your Glannexa salon address first. New to Glannexa? A free account is enough for the booking widget and Book Now button.', 'glannexa-connect' ) . '</p>';
	if ( current_user_can( 'manage_options' ) ) {
		$html .= '<p style="margin:0"><a href="' . esc_url( admin_url( 'options-general.php?page=glannexa-connect' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open Glannexa Connect settings', 'glannexa-connect' ) . '</a> · ';
		$html .= '<a href="' . esc_url( glannexa_connect_origin() . '/signup' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Create a Free Glannexa Account', 'glannexa-connect' ) . '</a></p>';
	} else {
		$html .= '<p style="margin:0">' . esc_html__( 'Ask a site administrator to set up Glannexa Connect (Settings → Glannexa Connect).', 'glannexa-connect' ) . '</p>';
	}
	return $html . '</div>';
}

/**
 * In the Elementor editor preview only: clicks on a widget select it instead of going into the widget
 * (the booking form, links), the same as in the block editor.
 */
function glannexa_connect_elementor_preview_styles(): void {
	wp_register_style( 'glannexa-connect-elementor-preview', false, array(), GLANNEXA_CONNECT_VERSION );
	wp_enqueue_style( 'glannexa-connect-elementor-preview' );
	wp_add_inline_style( 'glannexa-connect-elementor-preview', '[data-widget_type^="glannexa-connect-"] iframe,[data-widget_type^="glannexa-connect-"] a{pointer-events:none}' );
}
add_action( 'elementor/preview/enqueue_styles', 'glannexa_connect_elementor_preview_styles' );
