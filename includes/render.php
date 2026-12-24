<?php
/**
 * Widget HTML. One set of functions used by every way of placing a widget (shortcodes now; Gutenberg and
 * Elementor later call the same functions), so the markup and its security rules exist only once.
 *
 * @package GlannexaConnect
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the small auto-height script. It is only printed on pages that show a widget.
 */
function glannexa_connect_register_assets(): void {
	wp_register_script(
		'glannexa-connect',
		GLANNEXA_CONNECT_URL . 'assets/js/glannexa-connect.js',
		array(),
		GLANNEXA_CONNECT_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'glannexa_connect_register_assets' );
add_action( 'admin_enqueue_scripts', 'glannexa_connect_register_assets' );

/**
 * Validated options for a widget, from shortcode attributes. Unknown or out-of-range values fall back
 * to Glannexa's defaults (the same limits Glannexa applies on its side), and defaults are left out of the URL.
 *
 * @param string               $widget Widget name.
 * @param array<string, mixed> $atts   Raw attributes.
 * @return array<string, string> Query parameters for the widget URL.
 */
function glannexa_connect_widget_query( string $widget, array $atts ): array {
	$no = static fn( $key ) => isset( $atts[ $key ] ) && in_array( strtolower( trim( (string) $atts[ $key ] ) ), array( 'no', '0', 'false', 'off' ), true );

	if ( 'services' === $widget ) {
		$layout = isset( $atts['layout'] ) && 'cards' === strtolower( trim( (string) $atts['layout'] ) ) ? 'cards' : '';
		return array(
			'layout' => $layout,
			'photos' => $no( 'photos' ) ? '0' : '',
			'book'   => $no( 'book' ) ? '0' : '',
		);
	}

	if ( 'gallery' === $widget ) {
		$columns = isset( $atts['columns'] ) ? (int) $atts['columns'] : 3;
		$columns = min( 4, max( 2, $columns ) );
		$limit   = isset( $atts['limit'] ) ? (int) $atts['limit'] : 24;
		$limit   = $limit < 1 ? 24 : min( 60, $limit );
		return array(
			'columns' => 3 === $columns ? '' : (string) $columns,
			'limit'   => 24 === $limit ? '' : (string) $limit,
			'book'    => $no( 'book' ) ? '0' : '',
		);
	}

	return array();
}

/**
 * The notice administrators see where a widget can't be shown because the plugin isn't set up.
 * Visitors see nothing, and nothing is loaded from Glannexa.
 */
function glannexa_connect_setup_notice(): string {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	return '<p class="glannexa-connect-notice">' . esc_html__( 'Glannexa Connect: add your salon address in Settings → Glannexa Connect to show your Glannexa widgets here.', 'glannexa-connect' ) . '</p>';
}

/**
 * HTML for one iframe widget (booking, services, gallery).
 *
 * @param string               $widget Widget name.
 * @param array<string, mixed> $atts   Shortcode attributes (validated here).
 * @return string Safe HTML, or '' (a short notice for administrators) when nothing can be shown.
 */
function glannexa_connect_render_widget( string $widget, array $atts = array() ): string {
	$site = glannexa_connect_settings()['site'];
	$src  = glannexa_connect_widget_url( $site, $widget, glannexa_connect_widget_query( $widget, $atts ) );
	if ( '' === $src ) {
		return glannexa_connect_setup_notice();
	}

	if ( ! wp_script_is( 'glannexa-connect', 'registered' ) ) {
		glannexa_connect_register_assets();
	}
	wp_enqueue_script( 'glannexa-connect' );

	$texts = array(
		'book'     => array( __( 'Book an appointment', 'glannexa-connect' ), '/book', __( 'Booking form not showing? Book online here.', 'glannexa-connect' ) ),
		'services' => array( __( 'Services and prices', 'glannexa-connect' ), '/#menu', __( 'Services not showing? See them on our website.', 'glannexa-connect' ) ),
		'gallery'  => array( __( 'Our work', 'glannexa-connect' ), '/portfolio', __( 'Photos not showing? See our work on our website.', 'glannexa-connect' ) ),
	);
	[ $title, $path, $fallback_text ] = $texts[ $widget ];

	// The fallback link stays visible until the widget reports that it loaded (assets/js/glannexa-connect.js),
	// so visitors still reach the salon if Glannexa can't be reached, scripts are blocked, or the widget is
	// not available (switched off, or not on the salon's plan: Glannexa decides that on its server).
	return sprintf(
		'<div class="glannexa-connect glannexa-connect--%1$s"><iframe class="glannexa-connect__frame" src="%2$s" title="%3$s" loading="lazy" style="width:100%%;height:%4$dpx;border:0;display:block"></iframe><p class="glannexa-connect__fallback"><a href="%5$s" target="_blank" rel="noopener">%6$s</a></p></div>',
		esc_attr( $widget ),
		esc_url( $src ),
		esc_attr( $title ),
		(int) glannexa_connect_widgets()[ $widget ],
		esc_url( glannexa_connect_salon_url( $site, $path ) ),
		esc_html( $fallback_text )
	);
}

/**
 * A "Book Now" button: a plain link to the salon's Glannexa booking page, opened in a new tab.
 * No iframe and no script, so it works everywhere and on every plan.
 *
 * @param array<string, mixed> $atts Shortcode attributes: label (text, up to 40 characters).
 */
function glannexa_connect_render_book_now( array $atts = array() ): string {
	$url = glannexa_connect_booking_page_url( glannexa_connect_settings()['site'] );
	if ( '' === $url ) {
		return glannexa_connect_setup_notice();
	}
	$label = isset( $atts['label'] ) ? trim( wp_strip_all_tags( (string) $atts['label'] ) ) : '';
	$label = '' === $label ? __( 'Book Now', 'glannexa-connect' ) : mb_substr( $label, 0, 40 );

	return sprintf(
		'<div class="glannexa-connect-book-now-wrap"><a class="glannexa-connect-book-now" href="%1$s" target="_blank" rel="noopener" style="display:inline-block;padding:14px 28px;background:#1f1a17;color:#fff;font:600 14px/1 sans-serif;letter-spacing:.08em;text-decoration:none;border-radius:4px">%2$s</a></div>',
		esc_url( $url ),
		esc_html( $label )
	);
}
