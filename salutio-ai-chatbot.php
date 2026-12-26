<?php
/**
 * Plugin Name:       Salutio AI Chatbot for Chatyx
 * Plugin URI:        https://chatyx.fr/integrations
 * Description:       The official WordPress plugin of Chatyx: add your Chatyx AI chatbot without touching code, as a floating chat bubble on every page or a chat embedded in a page with the [chatyx] shortcode.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Chatyx
 * Author URI:        https://chatyx.fr/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       salutio-ai-chatbot
 * Domain Path:       /languages
 *
 * @package Chatyx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CHATYX_VERSION', '1.0.0' );
define( 'CHATYX_PLUGIN_FILE', __FILE__ );
define( 'CHATYX_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CHATYX_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CHATYX_PLUGIN_DIR . 'includes/class-chatyx-service.php';
require_once CHATYX_PLUGIN_DIR . 'includes/class-chatyx-settings.php';
require_once CHATYX_PLUGIN_DIR . 'includes/class-chatyx-connection.php';
require_once CHATYX_PLUGIN_DIR . 'includes/class-chatyx-frontend.php';

if ( is_admin() ) {
	require_once CHATYX_PLUGIN_DIR . 'includes/class-chatyx-admin.php';
}

register_activation_hook( __FILE__, array( 'Chatyx_Settings', 'activate' ) );

add_action( 'plugins_loaded', 'chatyx_bootstrap' );

/**
 * Wires the plugin hooks once WordPress and the other plugins are loaded.
 *
 * @return void
 */
function chatyx_bootstrap() {
	Chatyx_Settings::init();
	Chatyx_Connection::init();
	Chatyx_Frontend::init();

	if ( is_admin() ) {
		Chatyx_Admin::init();
	}
}
