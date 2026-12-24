<?php
/**
 * Removes everything the plugin stored when it is deleted from WordPress: its setting, and the
 * short-lived "Check my salon address" results (only administrators can run a check).
 *
 * @package GlannexaConnect
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'glannexa_connect_settings' );

foreach ( get_users( array( 'capability' => 'manage_options', 'fields' => 'ID' ) ) as $glannexa_connect_user_id ) {
	delete_transient( 'glannexa_connect_check_' . (int) $glannexa_connect_user_id );
}
