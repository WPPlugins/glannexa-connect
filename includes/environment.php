<?php
/**
 * Settings, approved Glannexa addresses and the salon address rules.
 *
 * Every widget address is built here, from a fixed list of Glannexa origins and a validated salon
 * subdomain. Nothing typed by a site author can change the host of a widget.
 *
 * @package GlannexaConnect
 */

defined( 'ABSPATH' ) || exit;

const GLANNEXA_CONNECT_OPTION = 'glannexa_connect_settings';

/**
 * The Glannexa addresses widgets may load from. Production is the default; staging is for testing.
 *
 * @return array<string, string> environment key => origin (scheme + host, no trailing slash).
 */
function glannexa_connect_origins(): array {
	$origins = array(
		'production' => 'https://glannexa.com',
	);

	// Glannexa team testing only: the staging server appears only when wp-config.php has
	// define( 'GLANNEXA_CONNECT_STAGING', true ). Public sites always use production, and a saved
	// "staging" choice falls back to production as soon as the constant is removed.
	if ( defined( 'GLANNEXA_CONNECT_STAGING' ) && true === constant( 'GLANNEXA_CONNECT_STAGING' ) ) {
		$origins['staging'] = 'https://glannexa-staging.vercel.app';
	}

	// Plugin developers only: a Glannexa copy running on this computer. Needs a wp-config.php constant,
	// a "local" or "development" WordPress, and a localhost address, so it can never point elsewhere.
	if ( defined( 'GLANNEXA_CONNECT_DEV_ORIGIN' ) && in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
		$dev = (string) constant( 'GLANNEXA_CONNECT_DEV_ORIGIN' );
		if ( preg_match( '#^http://(localhost|127\.0\.0\.1)(:[0-9]{1,5})?$#', $dev ) ) {
			$origins['local'] = $dev;
		}
	}

	return $origins;
}

/**
 * Whether a string is a valid Glannexa salon subdomain. Same rule as isEmbedSiteKey() in Glannexa.
 *
 * @param string $site Candidate subdomain.
 */
function glannexa_connect_is_site_key( string $site ): bool {
	return 1 === preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $site );
}

/**
 * Turns what an owner types into a salon subdomain, or '' when it is not one.
 * Accepts "braidsbyamy", "braidsbyamy.glannexa.com", "https://braidsbyamy.glannexa.com/book"
 * and "glannexa.com/s/braidsbyamy".
 *
 * @param string $input Raw input.
 */
function glannexa_connect_normalize_site( string $input ): string {
	$value = strtolower( trim( $input ) );
	$value = (string) preg_replace( '#^[a-z][a-z0-9+.-]*://#', '', $value );
	if ( preg_match( '#^(?:www\.)?glannexa\.com/s/([^/?\#]+)#', $value, $m ) ) {
		$value = $m[1];
	} else {
		$value = (string) preg_replace( '#[/?\#].*$#', '', $value );
		$value = (string) preg_replace( '#\.glannexa\.com$#', '', $value );
	}
	return glannexa_connect_is_site_key( $value ) ? $value : '';
}

/**
 * The saved settings, always complete and valid.
 *
 * @return array{site: string, environment: string}
 */
function glannexa_connect_settings(): array {
	$saved       = get_option( GLANNEXA_CONNECT_OPTION, array() );
	$saved       = is_array( $saved ) ? $saved : array();
	$site        = isset( $saved['site'] ) && glannexa_connect_is_site_key( (string) $saved['site'] ) ? (string) $saved['site'] : '';
	$environment = isset( $saved['environment'] ) ? (string) $saved['environment'] : 'production';
	if ( ! array_key_exists( $environment, glannexa_connect_origins() ) ) {
		$environment = 'production';
	}
	return array(
		'site'        => $site,
		'environment' => $environment,
	);
}

/**
 * Origin of the chosen Glannexa environment.
 */
function glannexa_connect_origin(): string {
	$origins = glannexa_connect_origins();
	return $origins[ glannexa_connect_settings()['environment'] ];
}

/**
 * The widgets this plugin can show, with their default iframe height. Must match EMBED_WIDGETS in Glannexa.
 *
 * @return array<string, int>
 */
function glannexa_connect_widgets(): array {
	return array(
		'book'     => 900,
		'services' => 700,
		'gallery'  => 700,
	);
}

/**
 * A widget page address, for example https://glannexa.com/embed/braidsbyamy/gallery?columns=4.
 *
 * @param string                $site   Salon subdomain.
 * @param string                $widget Widget name (see glannexa_connect_widgets()).
 * @param array<string, string> $query  Already-validated options.
 * @return string '' when the salon or widget is not valid.
 */
function glannexa_connect_widget_url( string $site, string $widget, array $query = array() ): string {
	if ( ! glannexa_connect_is_site_key( $site ) || ! array_key_exists( $widget, glannexa_connect_widgets() ) ) {
		return '';
	}
	$url = glannexa_connect_origin() . '/embed/' . $site . '/' . $widget;
	$query = array_filter( $query, static fn( $v ) => '' !== (string) $v );
	return $query ? $url . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ) : $url;
}

/**
 * A page of the salon's own Glannexa website, for links and fallbacks.
 * Production: https://braidsbyamy.glannexa.com/book. Staging and local: <origin>/s/braidsbyamy/book.
 *
 * @param string $site Salon subdomain.
 * @param string $path One of '/book', '/portfolio', '/#menu' or ''.
 */
function glannexa_connect_salon_url( string $site, string $path = '' ): string {
	if ( ! glannexa_connect_is_site_key( $site ) || ! in_array( $path, array( '', '/book', '/portfolio', '/#menu' ), true ) ) {
		return '';
	}
	if ( 'production' === glannexa_connect_settings()['environment'] ) {
		return 'https://' . $site . '.glannexa.com' . ( '' === $path ? '/' : $path );
	}
	return glannexa_connect_origin() . '/s/' . $site . $path;
}

/**
 * The salon's own booking page (fallback link and Book Now button).
 *
 * @param string $site Salon subdomain.
 */
function glannexa_connect_booking_page_url( string $site ): string {
	return glannexa_connect_salon_url( $site, '/book' );
}
