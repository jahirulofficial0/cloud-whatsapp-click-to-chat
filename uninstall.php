<?php
/**
 * Remove plugin data when the plugin is deleted from WordPress.
 *
 * @package CloudWhatsAppClickToChat
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'cwctc_settings' );
