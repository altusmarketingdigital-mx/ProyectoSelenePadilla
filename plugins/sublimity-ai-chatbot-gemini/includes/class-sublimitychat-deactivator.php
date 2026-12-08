<?php
/**
 * Fired during plugin deactivation
 *
 * @link       https://sublimitysoft.com
 * @since      1.0.0
 *
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    SublimityChat
 * @subpackage SublimityChat/includes
 * @author     Rakesh Sharma <support@sublimitysoft.com>
 */
class SublimityChat_Deactivator {

	/**
	 * Plugin deactivation tasks.
	 *
	 * Clears scheduled tasks and performs cleanup operations
	 * that should happen when the plugin is deactivated.
	 *
	 * @since    1.0.0
	 */
	public static function deactivate() {
		
		// Clear scheduled events
		self::clear_scheduled_events();
		
		// Clear temporary data (keep permanent data for reactivation)
		self::clear_temporary_data();

	}

	/**
	 * Clear all scheduled events for the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private static function clear_scheduled_events() {
		
		// Clear daily cleanup task
		$timestamp = wp_next_scheduled( 'sublimitychat_daily_cleanup' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'sublimitychat_daily_cleanup' );
		}

		// Clear weekly reindex task
		$timestamp = wp_next_scheduled( 'sublimitychat_weekly_reindex' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'sublimitychat_weekly_reindex' );
		}

		// Clear content reindex task
		$timestamp = wp_next_scheduled( 'sublimitychat_reindex_content' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'sublimitychat_reindex_content' );
		}
	}

	/**
	 * Clear temporary data but preserve settings and important data.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private static function clear_temporary_data() {
		global $wpdb;

		// Clear expired cache entries
		$cache_table = $wpdb->prefix . 'ai_chatbot_cache';
		$wpdb->query( $wpdb->prepare( 
			"DELETE FROM $cache_table WHERE expires_at < %s",
			current_time( 'mysql' )
		) );

		// Clear expired sessions
		$sessions_table = $wpdb->prefix . 'ai_chatbot_sessions';
		$wpdb->query( $wpdb->prepare( 
			"DELETE FROM $sessions_table WHERE expires_at < %s",
			current_time( 'mysql' )
		) );

		// Clear WordPress transients related to the plugin
		delete_transient( 'sublimitychat_content_index_status' );
		delete_transient( 'sublimitychat_api_status' );
	}

} 