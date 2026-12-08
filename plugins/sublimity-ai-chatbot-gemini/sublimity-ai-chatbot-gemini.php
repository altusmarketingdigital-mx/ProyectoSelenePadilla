<?php
/**
 * Plugin Name: Sublimity AI Chatbot for Google Gemini
 * Description: AI-powered chatbot for WordPress that integrates with Google Gemini API and provides intelligent responses based on your website content.
 * Version: 1.0.2
 * Author: SublimitySoft
 * Author URI: https://profiles.wordpress.org/sublimitysoftwares/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: sublimity-ai-chatbot-gemini
 * Requires at least: 5.0
 * Tested up to: 6.9
 * Requires PHP: 7.4
 *
 * @package SublimityChat
 * @version 1.0.0
 * @since   1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'SUBLIMITYCHAT_VERSION', '1.0.2' );

/**
 * Plugin directory path.
 */
define( 'SUBLIMITYCHAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'SUBLIMITYCHAT_PLUGIN_URL', trailingslashit( plugins_url( '', __FILE__ ) ) );

/**
 * Plugin basename.
 */
define( 'SUBLIMITYCHAT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Plugin text domain for internationalization.
 */
define( 'SUBLIMITYCHAT_TEXT_DOMAIN', 'sublimity-ai-chatbot-gemini' );

/**
 * Default managed backend URL.
 */
define( 'SUBLIMITYCHAT_DEFAULT_BACKEND_URL', 'https://omnibot.sublimitysoft.in/api' );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-sublimitychat-activator.php
 */
function sublimitychat_activate() {
	require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat-activator.php';
	SublimityChat_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-sublimitychat-deactivator.php
 */
function sublimitychat_deactivate() {
	require_once SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat-deactivator.php';
	SublimityChat_Deactivator::deactivate();
}

// Register activation and deactivation hooks.
register_activation_hook( __FILE__, 'sublimitychat_activate' );
register_deactivation_hook( __FILE__, 'sublimitychat_deactivate' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require SUBLIMITYCHAT_PLUGIN_DIR . 'includes/class-sublimitychat.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function sublimitychat_run() {

	$plugin = new SublimityChat();
	$plugin->run();

}

// Start the plugin.
sublimitychat_run(); 