<?php
/**
 * Uninstall: removes the plugin's own settings from this WordPress site.
 *
 * Nothing is deleted on Chatyx: chatbots, conversations and contacts stay in
 * the Chatyx account.
 *
 * @package Chatyx
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes the options of the current site.
 *
 * @return void
 */
function chatyx_uninstall_site() {
	delete_option( 'chatyx_settings' );
	delete_option( 'chatyx_connection' );
}

if ( is_multisite() ) {
	$chatyx_site_ids = get_sites(
		array(
			'fields'                 => 'ids',
			'number'                 => 0,
			'update_site_meta_cache' => false,
		)
	);
	foreach ( $chatyx_site_ids as $chatyx_site_id ) {
		switch_to_blog( $chatyx_site_id );
		chatyx_uninstall_site();
		restore_current_blog();
	}
} else {
	chatyx_uninstall_site();
}
