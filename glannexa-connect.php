<?php
/**
 * Plugin Name:       Glannexa Connect
 * Plugin URI:        https://glannexa.com/wordpress
 * Description:       Show online booking, services and photos from your Glannexa salon account on your WordPress website. Bookings, prices and plan rules stay in your Glannexa account.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      8.2
 * Author:            Afrique Today LLC
 * Author URI:        https://glannexa.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       glannexa-connect
 *
 * @package GlannexaConnect
 */

/*
 * Glannexa Connect is free software: you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, either version 2 of the License,
 * or (at your option) any later version. See the LICENSE file.
 *
 * This plugin only shows widget pages that Glannexa already serves (/embed/<salon>/<widget>). It holds no
 * secrets, stores no customer data and has no booking logic of its own. See docs/ARCHITECTURE.md.
 */

defined( 'ABSPATH' ) || exit;

define( 'GLANNEXA_CONNECT_VERSION', '1.0.0' );
define( 'GLANNEXA_CONNECT_FILE', __FILE__ );
define( 'GLANNEXA_CONNECT_DIR', plugin_dir_path( __FILE__ ) );
define( 'GLANNEXA_CONNECT_URL', plugin_dir_url( __FILE__ ) );

require_once GLANNEXA_CONNECT_DIR . 'includes/environment.php';
require_once GLANNEXA_CONNECT_DIR . 'includes/render.php';
require_once GLANNEXA_CONNECT_DIR . 'includes/shortcodes.php';
require_once GLANNEXA_CONNECT_DIR . 'includes/blocks.php';
require_once GLANNEXA_CONNECT_DIR . 'includes/elementor.php';

if ( is_admin() ) {
	require_once GLANNEXA_CONNECT_DIR . 'includes/settings.php';
}
