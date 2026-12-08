<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * When populating this file, consider the following flow
 * of control:
 *
 * - This method should be static
 * - Check if the $_REQUEST content actually is the plugin name
 * - Run an admin referrer check to make sure it goes through authentication
 * - Verify the output of $_GET makes sense
 * - Repeat with other user roles. Best directly by using the links/query string parameters.
 * - Repeat things for multisite. Once for a single site in the network, once sitewide.
 *
 * This file may be updated more in future version of the plugin; however, this is the
 * general skeleton and methodology for thinking about how to approach uninstall functionality.
 *
 * For more information, see the following discussion:
 * https://github.com/tommcfarlin/WordPress-Plugin-Boilerplate/pull/123#issuecomment-28541913
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Only proceed with uninstall if user has proper permissions.
 */
if ( ! current_user_can( 'activate_plugins' ) ) {
	exit;
}

/**
 * Check that we are uninstalling the correct plugin.
 */
if ( __FILE__ !== WP_UNINSTALL_PLUGIN ) {
	exit;
}

/**
 * Uninstall WP AI ChatBot plugin.
 * This will remove all plugin data, settings, and database tables.
 */

global $wpdb;

// Delete all plugin options
$options_to_delete = array(
	'sublimitychat_backend_api_url',
	'sublimitychat_backend_api_key',
	'sublimitychat_gemini_api_key',
	'sublimitychat_chatbot_enabled',
	'sublimitychat_chatbot_position',
	'sublimitychat_chatbot_primary_color',
	'sublimitychat_chatbot_title',
	'sublimitychat_chatbot_placeholder',
	'sublimitychat_system_prompt',
	'sublimitychat_response_cache_enabled',
	'sublimitychat_cache_duration_hours',
	'sublimitychat_session_duration_hours',
	'sublimitychat_max_conversation_length',
	'sublimitychat_content_indexing_enabled',
	'sublimitychat_index_post_types',
	'sublimitychat_exclude_private_content',
);

foreach ( $options_to_delete as $option ) {
	delete_option( $option );
	
	// For multisite, also delete from each site
	if ( is_multisite() ) {
		delete_site_option( $option );
	}
}

// Clear scheduled events
wp_clear_scheduled_hook( 'sublimitychat_daily_cleanup' );
wp_clear_scheduled_hook( 'sublimitychat_weekly_reindex' );
wp_clear_scheduled_hook( 'sublimitychat_reindex_content' );

// Delete custom database tables
$tables_to_delete = array(
	$wpdb->prefix . 'ai_chatbot_cache',
	$wpdb->prefix . 'ai_chatbot_sessions',
	$wpdb->prefix . 'ai_chatbot_content_index',
);

foreach ( $tables_to_delete as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS $table" );
}

// Delete any transients created by the plugin
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_sublimitychat_%'" );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_sublimitychat_%'" );

// For multisite installations
if ( is_multisite() ) {
	
	// Get all sites in the network
	$sites = get_sites( array( 'number' => 0 ) );
	
	foreach ( $sites as $site ) {
		switch_to_blog( $site->blog_id );
		
		// Delete options for this site
		foreach ( $options_to_delete as $option ) {
			delete_option( $option );
		}
		
		// Delete tables for this site
		$site_tables_to_delete = array(
			$wpdb->prefix . 'ai_chatbot_cache',
			$wpdb->prefix . 'ai_chatbot_sessions',
			$wpdb->prefix . 'ai_chatbot_content_index',
		);
		
		foreach ( $site_tables_to_delete as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS $table" );
		}
		
		// Delete transients for this site
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_sublimitychat_%'" );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_sublimitychat_%'" );
		
		restore_current_blog();
	}
}

// Delete any uploaded files (if any in future versions)
$upload_dir = wp_upload_dir();
$plugin_upload_dir = $upload_dir['basedir'] . '/wp-ai-chatbot';

if ( is_dir( $plugin_upload_dir ) ) {
	// Recursively delete directory and contents
	function sublimitychat_delete_directory( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return false;
		}
		
		$files = array_diff( scandir( $dir ), array( '.', '..' ) );
		
		foreach ( $files as $file ) {
			$path = $dir . DIRECTORY_SEPARATOR . $file;
			is_dir( $path ) ? sublimitychat_delete_directory( $path ) : unlink( $path );
		}
		
		return rmdir( $dir );
	}
	
	sublimitychat_delete_directory( $plugin_upload_dir );
}

// Log uninstall (if logging is enabled)
if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
	error_log( '[' . current_time( 'mysql' ) . '] WP AI ChatBot: Plugin uninstalled and all data removed' );
} 